<?php

namespace App\Services\Messages;

use App\Exceptions\RegleMetier;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Services\Activite\Activite;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Discussions avec les clients depuis leur espace client (ancien messages_clients.php, conversation.php, messages_vu.php) :
 *  - un message du client reste « non lu » (lu = 0) tant que l'équipe ne répond pas ou ne le traite pas ;
 *  - ouvrir la discussion marque les messages « vus par » le compte (le premier qui les voit est gardé) ;
 *  - un message « important » est rappelé le jour de l'événement, jusqu'au « C'est bon ».
 */
class MessagesClientsService
{
    public const LONGUEUR_MAX = 2000;

    private const ANNULE = "COALESCE(r.statut, '') LIKE 'annul%'";

    public static function nombreNonLus(): int
    {
        return MessageClient::where('auteur', 'client')->where('lu', false)->count();
    }

    /**
     * Discussions (une par contrat), celles avec des messages non lus d'abord, puis les plus récentes.
     * $tous = false : seulement « à traiter » (non lus ou demandes importantes pas encore faites).
     */
    public function discussions(bool $tous, string $recherche = '', int $parPage = 30): LengthAwarePaginator
    {
        $q = DB::table('clients_messages as m')
            ->join('reservations as r', 'r.id', '=', 'm.id_reservation')
            ->leftJoin('salles as s', function ($j) {
                $j->on('s.id', '=', 'r.service_id')->where('r.type_service', 'salle');
            })
            ->groupBy('m.id_reservation', 'r.numero', 'r.noms_maries', 'r.nom_client', 'r.prenom_client', 'r.date_reservation', 'r.type_service', 'r.statut', 's.nom')
            ->selectRaw("m.id_reservation, r.numero, r.noms_maries, r.nom_client, r.prenom_client, r.date_reservation, r.type_service, r.statut, s.nom AS salle,
                COUNT(*) AS nb, SUM(m.auteur = 'client' AND m.lu = 0) AS non_lus, SUM(m.important = 1 AND m.date_regle IS NULL) AS importants,
                MAX(m.date_message) AS derniere");
        foreach (preg_split('/\s+/', trim($recherche), -1, PREG_SPLIT_NO_EMPTY) as $mot) {
            $like = '%'.addcslashes($mot, '%_\\').'%';
            $q->where(fn ($w) => $w->where('r.noms_maries', 'like', $like)->orWhere('r.nom_client', 'like', $like)
                ->orWhere('r.prenom_client', 'like', $like)->orWhere('r.numero', 'like', $like)->orWhere('r.telephone', 'like', $like));
        }
        if (! $tous) {
            $q->havingRaw('non_lus > 0 OR importants > 0');
        }
        $page = $q->orderByRaw("SUM(m.auteur = 'client' AND m.lu = 0) > 0 DESC")->orderByDesc('derniere')->paginate($parPage, pageName: 'page');

        // Dernier message de chaque discussion affichée (aperçu)
        $derniers = MessageClient::whereIn('id', function ($s) use ($page) {
            $s->selectRaw('MAX(id)')->from('clients_messages')->whereIn('id_reservation', $page->pluck('id_reservation'))->groupBy('id_reservation');
        })->withCount('fichiers')->get()->keyBy('id_reservation');
        $page->getCollection()->transform(function ($d) use ($derniers) {
            $d->dernier = $derniers[$d->id_reservation] ?? null;

            return $d;
        });

        return $page;
    }

    /** Toute la discussion d'un contrat, dans l'ordre, avec les photos / vidéos. */
    public function conversation(Reservation $r): Collection
    {
        return MessageClient::where('id_reservation', $r->id)->with('fichiers')->orderBy('date_message')->orderBy('id')->get();
    }

    /** Ouvrir la discussion : les messages du client sont « vus » par ce compte (on garde le premier). */
    public function marquerVus(Reservation $r, string $par): int
    {
        return MessageClient::where('id_reservation', $r->id)->where('auteur', 'client')->whereNull('vu_par')
            ->update(['vu_par' => mb_substr($par, 0, 100), 'date_vu' => now()]);
    }

    /** Écrire au client (il le voit dans son espace). Répondre = les messages du client sont traités. */
    public function ecrire(Reservation $r, string $texte, string $par): MessageClient
    {
        $texte = $this->texte($texte);

        return DB::transaction(function () use ($r, $texte, $par) {
            $m = MessageClient::create(['id_reservation' => $r->id, 'message' => $texte, 'auteur' => 'admin', 'auteur_nom' => mb_substr($par, 0, 100),
                'lu' => true, 'vu_par' => mb_substr($par, 0, 100), 'date_vu' => now(), 'date_message' => now()]);
            $this->traiter($r, $par);

            return $m;
        });
    }

    /**
     * Une demande dite par le client au bureau ou au téléphone : notée comme une demande importante (rappel le jour J),
     * pour les services choisis (salle, troupe, limousine…).
     *
     * @param  list<string>  $services
     */
    public function noterDemande(Reservation $r, string $texte, string $par, array $services = ['salle']): MessageClient
    {
        $par = mb_substr($par, 0, 100);

        $m = MessageClient::create(['id_reservation' => $r->id, 'message' => $this->texte($texte), 'auteur' => 'client', 'auteur_nom' => $par,
            'lu' => true, 'vu_par' => $par, 'date_vu' => now(), 'important' => true, 'important_par' => $par, 'date_message' => now(),
            'services' => MessageClient::normaliserServices($services)]);
        $this->prevenirServices($m);

        return $m;
    }

    /**
     * 🔔 Une demande importante est prévenue dans l'espace de chaque service concerné : le partenaire de la troupe,
     * de la limousine… réservé sur ce contrat, et pour la salle les chefs d'équipe.
     */
    private function prevenirServices(MessageClient $m): void
    {
        $r = Reservation::find($m->id_reservation);
        if (! $r || $r->estAnnulee()) {
            return;
        }
        $texte = Str::limit(trim(($m->note_rappel ? $m->note_rappel.' · ' : '').$m->message), 180) ?: null;
        foreach ($m->listeServices() as $service) {
            $cible = $r->type_service === $service ? $r
                : Reservation::query()->where('id_contrat_salle', $r->id)->where('type_service', $service)->actives()->orderBy('id')->first();
            if ($cible) {
                app(Activite::class)->partenaires('demande_service', $service, $cible, 'Demande importante du couple · '.Activite::decrireCouple($cible), $texte);
            }
        }
    }

    /** Les messages du client sont traités sans réponse écrite (« pas besoin de répondre »). */
    public function traiter(Reservation $r, string $par): int
    {
        return MessageClient::where('id_reservation', $r->id)->where('auteur', 'client')->where('lu', false)
            ->update(['lu' => true, 'vu_par' => DB::raw('COALESCE(vu_par, '.DB::getPdo()->quote(mb_substr($par, 0, 100)).')'), 'date_vu' => DB::raw('COALESCE(date_vu, NOW())')]);
    }

    /**
     * Marquer « important » (rappel le jour de l'événement) pour les services choisis, avec une note facultative ; ou retirer.
     *
     * @param  list<string>  $services
     */
    public function important(MessageClient $m, bool $important, ?string $note, string $par, array $services = ['salle']): void
    {
        $par = mb_substr($par, 0, 100);
        if (! $important) {
            $m->update(['important' => false, 'note_rappel' => null, 'important_par' => null, 'services' => null]);

            return;
        }
        if (! $m->deClient()) {
            throw new RegleMetier('Seule une demande du client peut être marquée importante.');
        }
        $note = mb_substr(trim((string) $note), 0, 255);
        $m->update(['important' => true, 'note_rappel' => $note !== '' ? $note : null, 'important_par' => $par, 'lu' => true, 'services' => MessageClient::normaliserServices($services),
            'regle_par' => null, 'date_regle' => null, 'vu_par' => $m->vu_par ?? $par, 'date_vu' => $m->date_vu ?? now()]);
        $this->prevenirServices($m);
    }

    /** « C'est bon » : la demande importante est faite et quitte les rappels (on garde qui et quand). */
    public function regler(MessageClient $m, string $par): bool
    {
        return MessageClient::whereKey($m->id)->where('important', true)->whereNull('date_regle')
            ->update(['regle_par' => mb_substr($par, 0, 100), 'date_regle' => now()]) > 0;
    }

    /** Demandes importantes des événements de ce jour (contrats non annulés) : à faire, puis déjà faites. $service : seulement celles de ce service. */
    public function demandesDuJour(string $date, ?string $service = null): Collection
    {
        return DB::table('clients_messages as m')
            ->join('reservations as r', 'r.id', '=', 'm.id_reservation')
            ->leftJoin('salles as s', function ($j) {
                $j->on('s.id', '=', 'r.service_id')->where('r.type_service', 'salle');
            })
            ->where('m.important', 1)->where('r.date_reservation', $date)->whereRaw('NOT '.self::ANNULE)
            ->when($service, fn ($q) => MessageClient::conditionService($q, $service, 'm.services'))
            ->orderByRaw('m.date_regle IS NOT NULL')->orderBy('r.heure_debut')->orderBy('m.date_message')
            ->select('m.id', 'm.id_reservation', 'm.message', 'm.note_rappel', 'm.services', 'm.regle_par', 'm.date_regle', 'r.noms_maries', 'r.nom_client', 'r.prenom_client',
                'r.heure_debut', 'r.type_service', 's.nom as salle')
            ->get();
    }

    /**
     * Demandes importantes du couple pour les réservations d'un service (troupe, limousine…) : celles de la discussion
     * de la réservation elle-même ou de son contrat de salle, marquées pour ce service. Clé : id de la réservation du service.
     *
     * @param  iterable<Reservation>  $reservations
     * @return Collection<int, Collection<int, MessageClient>>
     */
    public function pourService(iterable $reservations, string $service): Collection
    {
        $liens = collect($reservations)->mapWithKeys(fn (Reservation $r) => [$r->id => array_values(array_filter([$r->id, $r->id_contrat_salle ? (int) $r->id_contrat_salle : null]))]);
        if ($liens->isEmpty()) {
            return collect();
        }
        $demandes = MessageClient::query()->where('important', true)->whereIn('id_reservation', $liens->flatten()->unique()->values())
            ->where(fn ($q) => MessageClient::conditionService($q, $service))
            ->orderByRaw('date_regle IS NOT NULL')->orderBy('date_message')->get()->groupBy('id_reservation');

        return $liens->map(fn (array $ids) => collect($ids)->flatMap(fn ($id) => $demandes->get($id, collect()))->values())
            ->filter(fn (Collection $c) => $c->isNotEmpty());
    }

    /**
     * Accueil d'un espace de service : les demandes importantes de ses prochaines fêtes, regroupées par fête
     * (dans l'ordre des dates). Seules les demandes pas encore réglées et les fêtes qui en ont sont gardées.
     *
     * @param  iterable<Reservation>  $reservations
     * @param  (callable(Reservation): ?string)|null  $lien  lien vers la fête (ou null)
     * @return Collection<int, array{id: int, date: Carbon, titre: string, heure: string, lieu: ?string, lien: ?string, demandes: Collection}>
     */
    public function notesDuService(iterable $reservations, string $service, ?callable $lien = null): Collection
    {
        $reservations = collect($reservations)->sortBy(fn (Reservation $r) => $r->date_reservation?->format('Y-m-d').' '.$r->heure_debut)->values();
        // déjà réglées (« C'est bon ») : plus affichées
        $demandes = $this->pourService($reservations, $service)
            ->map(fn (Collection $c) => $c->whereNull('date_regle')->values())->filter(fn (Collection $c) => $c->isNotEmpty());

        return $reservations->filter(fn (Reservation $r) => $demandes->has($r->id))->map(function (Reservation $r) use ($demandes, $lien) {
            // seulement les relations déjà chargées (pas de requête par fête)
            $contrat = $r->relationLoaded('contratSalle') ? $r->contratSalle : null;
            $salle = $r->relationLoaded('salle') ? $r->salle : null;

            return [
                'id' => $r->id,
                'date' => $r->date_reservation,
                'titre' => $r->noms_maries ?: ($contrat?->noms_maries ?: (trim($r->prenom_client.' '.$r->nom_client) ?: 'Événement')),
                'heure' => substr((string) $r->heure_debut, 0, 5),
                'lieu' => ($contrat && $contrat->relationLoaded('salle') ? $contrat->salle?->nom : null) ?? $salle?->nom,
                'lien' => $lien ? $lien($r) : null,
                'demandes' => $demandes->get($r->id),
            ];
        })->values();
    }

    private function texte(string $texte): string
    {
        $texte = trim($texte);
        if ($texte === '') {
            throw new RegleMetier('Écrivez le message.', 'texte');
        }
        if (mb_strlen($texte) > self::LONGUEUR_MAX) {
            throw new RegleMetier('Le message est trop long ('.self::LONGUEUR_MAX.' caractères au plus).', 'texte');
        }

        return $texte;
    }
}
