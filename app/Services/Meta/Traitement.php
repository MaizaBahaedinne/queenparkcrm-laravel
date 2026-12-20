<?php

namespace App\Services\Meta;

use App\Models\MetaConversation;
use App\Models\MetaEvenement;
use App\Models\MetaMessage;
use Illuminate\Support\Facades\Cache;

/**
 * 💬 Traite les événements reçus de Meta :
 *  - message du client : rangé dans sa conversation ; l'IA répond au dernier message (si le client écrit
 *    plusieurs messages de suite, une seule réponse) ;
 *  - écho : un message envoyé par la page. S'il ne vient pas de l'IA, c'est l'équipe qui a répondu depuis Meta :
 *    il est rangé dans la conversation et l'IA se tait pendant PAUSE_EQUIPE heures ;
 *  - commentaire : réponse publique courte et message privé, ou rien, ou laissé à l'équipe ;
 *  - analyse : une ancienne conversation importée, relue par l'IA pour en tirer un prospect (rien n'est envoyé).
 * Rien ne part tant que l'assistant est éteint dans la connexion : les messages sont seulement gardés.
 */
class Traitement
{
    public const PAUSE_EQUIPE = 12;

    /** Essais au plus pour un événement en erreur (repris par la tâche planifiée) */
    public const ESSAIS = 3;

    public function __construct(private readonly Graph $graph, private readonly Assistant $assistant) {}

    /** Traite les événements donnés, ou tous ceux en attente. Retour : nombre traités. */
    public function traiter(?array $ids = null): int
    {
        $requete = MetaEvenement::query()->orderBy('id')
            ->where(fn ($q) => $q->where('statut', 'a_traiter')->orWhere(fn ($q) => $q->where('statut', 'erreur')->where('essais', '<', self::ESSAIS)));
        if ($ids !== null) {
            $requete->whereIn('id', $ids);
        } else {
            $requete->where('created_at', '<', now()->subMinute()); // les récents sont traités par le webhook lui-même
        }
        $n = 0;
        foreach ($requete->limit(50)->get() as $e) {
            // Un seul traitement à la fois par événement (webhook et tâche planifiée)
            $verrou = Cache::lock('meta:evenement:'.$e->id, 120);
            if (! $verrou->get()) {
                continue;
            }
            try {
                $e->refresh();
                if (! in_array($e->statut, ['a_traiter', 'erreur'], true)) {
                    continue;
                }
                $statut = match ($e->type) {
                    'message' => $this->message($e),
                    'echo' => $this->echo($e),
                    'commentaire' => $this->commentaire($e),
                    'analyse' => $this->analyse($e),
                    default => 'ignore',
                };
                $e->update(['statut' => $statut, 'erreur' => null]);
                $n++;
            } catch (\Throwable $ex) {
                report($ex);
                $e->update(['statut' => 'erreur', 'essais' => $e->essais + 1, 'erreur' => mb_substr($ex->getMessage(), 0, 1000)]);
            } finally {
                $verrou->release();
            }
        }

        return $n;
    }

    private function conversation(string $canal, string $idClient): MetaConversation
    {
        $conv = MetaConversation::firstOrCreate(['canal' => $canal, 'id_client' => $idClient]);
        if (! $conv->nom && Graph::pret(Graph::reglages())) {
            $conv->update(['nom' => $this->graph->nom($canal, $idClient)]);
        }

        return $conv;
    }

    private function message(MetaEvenement $e): string
    {
        $d = $e->donnees;
        if (($d['id_client'] ?? '') === '' || ($d['texte'] ?? '') === '') {
            return 'ignore';
        }
        $conv = $this->conversation($e->canal, $d['id_client']);
        $mid = substr($e->cle, strlen('message:'));
        $msg = MetaMessage::firstOrCreate(['id_conversation' => $conv->id, 'meta_id' => $mid], ['auteur' => 'client', 'texte' => $d['texte']]);
        $conv->update(['derniere_activite' => now()]);

        $c = Graph::reglages();
        if (! $c['actif'] || $c['cle_ia'] === '' || ! Graph::pret($c) || ! $conv->iaPeutRepondre()) {
            return 'traite';
        }
        // Le client a écrit autre chose depuis : la réponse sera faite pour son dernier message
        if (MetaMessage::where('id_conversation', $conv->id)->where('auteur', 'client')->where('id', '>', $msg->id)->where('created_at', '>=', $msg->created_at)->exists()) {
            return 'traite';
        }
        // Déjà répondu après ce message (événement repris)
        if (MetaMessage::where('id_conversation', $conv->id)->whereIn('auteur', ['ia', 'equipe'])->where('id', '>', $msg->id)->where('created_at', '>=', $msg->created_at)->exists()) {
            return 'traite';
        }

        $texte = $this->assistant->repondre($conv);
        if ($texte === null) {
            return 'traite';
        }
        $r = $this->graph->envoyer($conv->canal, $conv->id_client, $texte);
        MetaMessage::create(['id_conversation' => $conv->id, 'auteur' => 'ia', 'texte' => Graph::couper($texte, $conv->canal),
            'meta_id' => $r['data']['message_id'] ?? null, 'statut' => $r['ok'] ? 'ok' : 'erreur', 'erreur' => $r['ok'] ? null : $r['erreur']]);
        if (! $r['ok']) {
            throw new \RuntimeException('Envoi à Meta : '.$r['erreur']);
        }

        return 'traite';
    }

    /** Ancienne conversation importée : l'IA la relit (sans répondre) pour en tirer un prospect. */
    private function analyse(MetaEvenement $e): string
    {
        $conv = MetaConversation::find($e->donnees['id_conversation'] ?? 0);
        if (! $conv || Graph::reglages()['cle_ia'] === '') {
            return 'ignore';
        }

        return $this->assistant->analyser($conv) === 'rien' ? 'ignore' : 'traite';
    }

    private function echo(MetaEvenement $e): string
    {
        $d = $e->donnees;
        $mid = substr($e->cle, strlen('echo:'));
        if (($d['id_client'] ?? '') === '' || ($d['texte'] ?? '') === '' || MetaMessage::where('meta_id', $mid)->exists()) {
            return 'ignore'; // message de l'IA (déjà rangé)
        }
        $conv = $this->conversation($e->canal, $d['id_client']);
        MetaMessage::create(['id_conversation' => $conv->id, 'auteur' => 'equipe', 'texte' => $d['texte'], 'meta_id' => $mid]);
        $conv->update(['pause_jusqu_a' => now()->addHours(self::PAUSE_EQUIPE), 'derniere_activite' => now()]);

        return 'traite';
    }

    private function commentaire(MetaEvenement $e): string
    {
        $d = $e->donnees;
        $c = Graph::reglages();
        if (($d['texte'] ?? '') === '' || ($d['reponse_a'] ?? '') !== '' || ! $c['actif'] || $c['cle_ia'] === '' || ! Graph::pret($c)) {
            return ($d['texte'] ?? '') === '' || ($d['reponse_a'] ?? '') !== '' ? 'ignore' : 'traite'; // réponses à un commentaire : pas de réponse automatique
        }
        // Le choix et chaque envoi réussi sont gardés : un nouvel essai ne publie rien deux fois
        $choix = $d['reponse'] ?? $this->assistant->commentaire($e->canal, $d);
        $d['reponse'] = $choix;
        $e->update(['donnees' => $d]);
        $erreurs = [];
        if ($choix['action'] !== 'equipe' && $choix['public'] !== '' && empty($d['public_envoye'])) {
            $r = $this->graph->repondreCommentaire($e->canal, $d['id_commentaire'], $choix['public']);
            if ($r['ok']) {
                $d['public_envoye'] = true;
            } else {
                $erreurs[] = 'Réponse publique : '.$r['erreur'];
            }
        }
        if ($choix['action'] === 'repondre' && $choix['prive'] !== '' && empty($d['prive_envoye'])) {
            $r = $this->graph->reponsePrivee($e->canal, $d['id_commentaire'], $choix['prive']);
            if ($r['ok']) {
                $d['prive_envoye'] = true;
                // La réponse privée ouvre la conversation : l'IA la retrouvera quand la personne répondra
                if ($id = (string) ($r['data']['recipient_id'] ?? '')) {
                    $conv = MetaConversation::firstOrCreate(['canal' => $e->canal, 'id_client' => $id], ['nom' => $d['auteur'] ?: null]);
                    MetaMessage::create(['id_conversation' => $conv->id, 'auteur' => 'client', 'texte' => '[Commentaire public] '.$d['texte']]);
                    MetaMessage::create(['id_conversation' => $conv->id, 'auteur' => 'ia', 'texte' => Graph::couper($choix['prive'], $e->canal),
                        'meta_id' => $r['data']['message_id'] ?? null]);
                    $conv->update(['derniere_activite' => now()]);
                }
            } else {
                $erreurs[] = 'Message privé : '.$r['erreur'];
            }
        }
        $e->update(['donnees' => $d]);
        if ($erreurs) {
            throw new \RuntimeException(implode(' · ', $erreurs));
        }

        return $choix['action'] === 'equipe' ? 'equipe' : 'traite';
    }
}
