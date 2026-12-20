<?php

namespace App\Services\Meta;

use App\Models\MetaEvenement;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * 💬 Webhook Meta : vérifie la signature, puis range chaque message, écho ou commentaire dans meta_evenements
 * (une seule fois : Meta renvoie parfois le même événement). Le traitement (réponse de l'IA) se fait ensuite.
 */
class Recepteur
{
    /** Signature « sha256=… » calculée par Meta avec le secret de l'application. */
    public static function signatureValide(string $corps, ?string $entete, string $secret): bool
    {
        if ($secret === '' || ! $entete || ! str_starts_with($entete, 'sha256=')) {
            return false;
        }

        return hash_equals('sha256='.hash_hmac('sha256', $corps, $secret), $entete);
    }

    /**
     * @return list<int> identifiants des événements nouveaux
     */
    public function enregistrer(array $charge): array
    {
        $c = Graph::reglages();
        $canal = match ($charge['object'] ?? '') {
            'page' => 'facebook',
            'instagram' => 'instagram',
            default => null,
        };
        if (! $canal) {
            return [];
        }
        $nouveaux = [];
        foreach ($charge['entry'] ?? [] as $entree) {
            foreach ($entree['messaging'] ?? [] as $m) {
                $msg = $m['message'] ?? null;
                if (! $msg || empty($msg['mid'])) {
                    continue; // accusés de lecture, réactions… : rien à faire
                }
                $echo = ! empty($msg['is_echo']);
                $texte = trim((string) ($msg['text'] ?? ''));
                if ($texte === '' && ! empty($msg['attachments'])) {
                    $texte = '[pièce jointe : '.($msg['attachments'][0]['type'] ?? 'fichier').']';
                }
                $nouveaux[] = $this->ranger($echo ? 'echo' : 'message', $canal, $msg['mid'], [
                    'id_client' => (string) ($echo ? ($m['recipient']['id'] ?? '') : ($m['sender']['id'] ?? '')),
                    'texte' => $texte,
                    'app_id' => $msg['app_id'] ?? null,
                    'horodatage' => $m['timestamp'] ?? null,
                ]);
            }
            foreach ($entree['changes'] ?? [] as $ch) {
                $v = $ch['value'] ?? [];
                if ($canal === 'facebook' && ($ch['field'] ?? '') === 'feed' && ($v['item'] ?? '') === 'comment' && ($v['verb'] ?? '') === 'add') {
                    $auteur = (string) ($v['from']['id'] ?? '');
                    if ($auteur === '' || $auteur === $c['page_id']) {
                        continue; // nos propres commentaires
                    }
                    $nouveaux[] = $this->ranger('commentaire', $canal, (string) $v['comment_id'], [
                        'id_commentaire' => (string) $v['comment_id'], 'auteur' => (string) ($v['from']['name'] ?? ''), 'id_auteur' => $auteur,
                        'texte' => trim((string) ($v['message'] ?? '')), 'publication' => (string) ($v['post_id'] ?? ''),
                        'reponse_a' => ($v['parent_id'] ?? '') !== ($v['post_id'] ?? '') ? (string) ($v['parent_id'] ?? '') : '',
                    ]);
                } elseif ($canal === 'instagram' && ($ch['field'] ?? '') === 'comments') {
                    $auteur = (string) ($v['from']['id'] ?? '');
                    if ($auteur === '' || $auteur === $c['instagram_id'] || ($v['from']['self_ig_scoped_id'] ?? null)) {
                        continue;
                    }
                    $nouveaux[] = $this->ranger('commentaire', $canal, (string) $v['id'], [
                        'id_commentaire' => (string) $v['id'], 'auteur' => (string) ($v['from']['username'] ?? ''), 'id_auteur' => $auteur,
                        'texte' => trim((string) ($v['text'] ?? '')), 'publication' => (string) ($v['media']['id'] ?? ''),
                        'reponse_a' => (string) ($v['parent_id'] ?? ''),
                    ]);
                }
            }
        }

        return array_values(array_filter($nouveaux));
    }

    private function ranger(string $type, string $canal, string $cle, array $donnees): ?int
    {
        try {
            return MetaEvenement::create(['cle' => $type.':'.$cle, 'type' => $type, 'canal' => $canal, 'donnees' => $donnees])->id;
        } catch (UniqueConstraintViolationException) {
            return null; // déjà reçu
        }
    }
}
