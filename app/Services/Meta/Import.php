<?php

namespace App\Services\Meta;

use App\Models\MetaConversation;
use App\Models\MetaEvenement;
use App\Models\MetaMessage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

/**
 * 💬 Import des anciennes conversations Messenger et Instagram de la page, et des commentaires de ses publications,
 * pour les ranger dans le CRM.
 *
 * Rien n'est envoyé aux clients : les messages sont seulement copiés (Meta ne donne que les 20 derniers de chaque
 * conversation). Chaque conversation importée est ensuite relue par l'IA (tâche planifiée) : si la personne a demandé
 * une fête à venir et a laissé son numéro, un prospect est créé pour que l'équipe la rappelle.
 * Relancer l'import ne recopie rien : les messages déjà présents sont reconnus par leur identifiant Meta.
 */
class Import
{
    /** Messages par conversation : Meta ne donne pas le détail au-delà des 20 derniers */
    public const MESSAGES = 20;

    /** Pages de 25 conversations lues au plus par canal (1000 conversations) */
    public const PAGES = 40;

    public function __construct(private readonly Graph $graph) {}

    /**
     * Importe les conversations dont le dernier message date de moins de $mois mois (0 : toutes).
     *
     * @return array{conversations: int, nouvelles: int, messages: int, a_analyser: int, commentaires: int, sans_reponse: int, erreur: string}
     */
    public function importer(int $mois): array
    {
        $c = Graph::reglages();
        $bilan = ['conversations' => 0, 'nouvelles' => 0, 'messages' => 0, 'a_analyser' => 0, 'commentaires' => 0, 'sans_reponse' => 0, 'erreur' => ''];
        if (! Graph::pret($c)) {
            return ['erreur' => 'Renseignez d\'abord la page et ses clés.'] + $bilan;
        }
        $depuis = $mois > 0 ? now()->subMonths($mois) : null;
        $nous = array_values(array_filter([$c['page_id'], $c['instagram_id']]));

        foreach (array_filter(['messenger' => 'facebook', 'instagram' => $c['instagram_id'] !== '' ? 'instagram' : null]) as $plateforme => $canal) {
            $chemin = $c['page_id'].'/conversations?platform='.$plateforme.'&limit=25'
                .'&fields=participants,updated_time,messages.limit('.self::MESSAGES.'){id,message,from,created_time}';
            for ($page = 0; $chemin && $page < self::PAGES; $page++) {
                $r = $this->graph->appel($chemin, null, $c);
                if (! $r['ok']) {
                    // Instagram non relié ou permission manquante : on garde ce qui a été importé de Messenger
                    $bilan['erreur'] = trim($bilan['erreur'].' '.($canal === 'instagram' ? 'Instagram : ' : 'Messenger : ').$r['erreur'].'.');
                    break;
                }
                foreach ($r['data']['data'] ?? [] as $conv) {
                    if ($depuis && isset($conv['updated_time']) && Carbon::parse($conv['updated_time'])->lt($depuis)) {
                        break 2; // conversations rangées de la plus récente à la plus ancienne
                    }
                    $this->conversation($canal, $conv, $nous, $bilan);
                }
                $chemin = $r['data']['paging']['next'] ?? null;
            }
        }

        $this->commentairesFacebook($c, $depuis, $bilan);
        if ($c['instagram_id'] !== '') {
            $this->commentairesInstagram($c, $depuis, $bilan);
        }

        return $bilan;
    }

    /**
     * Commentaires des publications de la page (celles de la période), avec la réponse de la page s'il y en a une.
     * Rangés comme ceux du webhook (même clé : pas de doublon), au statut « importe » : l'IA n'y répond jamais.
     */
    private function commentairesFacebook(array $c, ?Carbon $depuis, array &$bilan): void
    {
        $chemin = $c['page_id'].'/published_posts?limit=25&fields=id,created_time,permalink_url,'
            .'comments.filter(stream).limit(100){id,message,from,created_time,parent{id}}';
        for ($page = 0; $chemin && $page < self::PAGES; $page++) {
            $r = $this->graph->appel($chemin, null, $c);
            if (! $r['ok']) {
                $bilan['erreur'] = trim($bilan['erreur'].' Commentaires Facebook : '.$r['erreur'].'.');

                return;
            }
            foreach ($r['data']['data'] ?? [] as $pub) {
                if ($depuis && isset($pub['created_time']) && Carbon::parse($pub['created_time'])->lt($depuis)) {
                    return; // publications de la plus récente à la plus ancienne
                }
                $tous = collect($pub['comments']['data'] ?? []);
                // Réponses de la page, rangées par commentaire auquel elles répondent
                $reponses = $tous->filter(fn ($m) => ($m['from']['id'] ?? '') === $c['page_id'] && isset($m['parent']['id']))->groupBy(fn ($m) => $m['parent']['id']);
                foreach ($tous as $m) {
                    if (($m['from']['id'] ?? '') === $c['page_id'] || isset($m['parent']['id'])) {
                        continue; // nos réponses, et les réponses entre personnes
                    }
                    $this->commentaire('facebook', (string) $m['id'], [
                        'id_commentaire' => (string) $m['id'], 'auteur' => (string) ($m['from']['name'] ?? ''), 'id_auteur' => (string) ($m['from']['id'] ?? ''),
                        'texte' => trim((string) ($m['message'] ?? '')), 'publication' => (string) $pub['id'], 'reponse_a' => '',
                        'lien' => (string) ($pub['permalink_url'] ?? ''),
                    ], $m['created_time'] ?? null, (string) ($reponses->get($m['id'])?->last()['message'] ?? ''), $bilan);
                }
            }
            $chemin = $r['data']['paging']['next'] ?? null;
        }
    }

    /** Commentaires des publications Instagram (celles de la période), avec notre réponse s'il y en a une. */
    private function commentairesInstagram(array $c, ?Carbon $depuis, array &$bilan): void
    {
        $chemin = $c['instagram_id'].'/media?limit=25&fields=id,timestamp,permalink,'
            .'comments.limit(100){id,text,username,from,timestamp,replies{text,username,from}}';
        $nous = (string) ($this->graph->appel($c['instagram_id'].'?fields=username', null, $c)['data']['username'] ?? '');
        for ($page = 0; $chemin && $page < self::PAGES; $page++) {
            $r = $this->graph->appel($chemin, null, $c);
            if (! $r['ok']) {
                $bilan['erreur'] = trim($bilan['erreur'].' Commentaires Instagram : '.$r['erreur'].'.');

                return;
            }
            foreach ($r['data']['data'] ?? [] as $pub) {
                if ($depuis && isset($pub['timestamp']) && Carbon::parse($pub['timestamp'])->lt($depuis)) {
                    return;
                }
                foreach ($pub['comments']['data'] ?? [] as $m) {
                    $auteur = (string) ($m['username'] ?? ($m['from']['username'] ?? ''));
                    if ($auteur !== '' && $auteur === $nous) {
                        continue;
                    }
                    $reponse = collect($m['replies']['data'] ?? [])->last(fn ($x) => $nous !== '' && ($x['username'] ?? ($x['from']['username'] ?? '')) === $nous);
                    $this->commentaire('instagram', (string) $m['id'], [
                        'id_commentaire' => (string) $m['id'], 'auteur' => $auteur, 'id_auteur' => (string) ($m['from']['id'] ?? ''),
                        'texte' => trim((string) ($m['text'] ?? '')), 'publication' => (string) $pub['id'], 'reponse_a' => '',
                        'lien' => (string) ($pub['permalink'] ?? ''),
                    ], $m['timestamp'] ?? null, (string) ($reponse['text'] ?? ''), $bilan);
                }
            }
            $chemin = $r['data']['paging']['next'] ?? null;
        }
    }

    private function commentaire(string $canal, string $id, array $donnees, ?string $quand, string $reponse, array &$bilan): void
    {
        if ($id === '' || $donnees['texte'] === '' || ! $quand) {
            return;
        }
        $e = MetaEvenement::where('cle', 'commentaire:'.$id)->first();
        if ($e) {
            // Déjà là : on note seulement la réponse faite depuis Meta entre-temps
            if ($e->statut === 'importe' && $reponse !== '' && empty($e->donnees['reponse']['public'])) {
                $e->update(['donnees' => ['reponse' => ['action' => 'repondre', 'public' => $reponse, 'prive' => '']] + $e->donnees]);
            }

            return;
        }
        $e = new MetaEvenement(['cle' => 'commentaire:'.$id, 'type' => 'commentaire', 'canal' => $canal, 'statut' => 'importe',
            'donnees' => $donnees + ['importe' => true] + ($reponse !== '' ? ['reponse' => ['action' => 'repondre', 'public' => $reponse, 'prive' => '']] : [])]);
        $e->created_at = $e->updated_at = Carbon::parse($quand)->setTimezone(config('app.timezone'));
        $e->save();
        $bilan['commentaires']++;
        $reponse === '' && $bilan['sans_reponse']++;
    }

    private function conversation(string $canal, array $donnees, array $nous, array &$bilan): void
    {
        $client = collect($donnees['participants']['data'] ?? [])->first(fn ($p) => ! in_array((string) ($p['id'] ?? ''), $nous, true));
        $idClient = (string) ($client['id'] ?? '');
        if ($idClient === '') {
            return;
        }
        $messages = collect($donnees['messages']['data'] ?? [])
            ->filter(fn ($m) => trim((string) ($m['message'] ?? '')) !== '' && ($m['id'] ?? '') !== '' && isset($m['created_time']))
            ->sortBy('created_time')->values();
        if ($messages->isEmpty()) {
            return; // seulement des photos ou des pièces jointes
        }

        $nom = mb_substr((string) (($client['name'] ?? '') ?: ($client['username'] ?? '')), 0, 150) ?: null;
        $conv = MetaConversation::firstOrCreate(['canal' => $canal, 'id_client' => $idClient], ['nom' => $nom]);
        $bilan['conversations']++;
        $conv->wasRecentlyCreated && $bilan['nouvelles']++;
        if (! $conv->nom && $nom) {
            $conv->update(['nom' => $nom]);
        }

        $deja = MetaMessage::where('id_conversation', $conv->id)->whereIn('meta_id', $messages->pluck('id'))->pluck('meta_id')->all();
        $ajoutes = 0;
        foreach ($messages as $m) {
            if (in_array($m['id'], $deja, true)) {
                continue;
            }
            $quand = Carbon::parse($m['created_time'])->setTimezone(config('app.timezone'));
            $message = new MetaMessage(['id_conversation' => $conv->id, 'meta_id' => $m['id'], 'texte' => trim((string) $m['message']),
                'auteur' => in_array((string) ($m['from']['id'] ?? ''), $nous, true) ? 'equipe' : 'client']);
            $message->created_at = $message->updated_at = $quand;
            $message->save();
            $ajoutes++;
        }
        $bilan['messages'] += $ajoutes;

        $derniere = Carbon::parse($messages->last()['created_time'])->setTimezone(config('app.timezone'));
        if (! $conv->derniere_activite || $conv->derniere_activite->lt($derniere)) {
            $conv->update(['derniere_activite' => $derniere]);
        }

        // Relecture par l'IA pour trouver les demandes à rappeler (une fois par état de la conversation)
        if (! $conv->id_prospect && Graph::reglages()['cle_ia'] !== '') {
            try {
                MetaEvenement::create(['cle' => 'analyse:'.$conv->id.':'.md5($messages->last()['id']), 'type' => 'analyse', 'canal' => $canal,
                    'donnees' => ['id_conversation' => $conv->id]]);
                $bilan['a_analyser']++;
            } catch (UniqueConstraintViolationException) {
                // déjà relue dans cet état
            }
        }
    }
}
