<?php

namespace App\Services\Statistiques;

use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\EspaceClient\ContratsClient;
use App\Services\EspaceClient\Journal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 📊 Usage de l'espace client : adoption, visites, pages et actions, parcours, invitations envoyées,
 * moment avant la fête, appareils. Lu dans espace_client_journal (rempli depuis la mise en ligne du journal).
 */
class UsageEspaceClient
{
    /** Deux événements à plus de 30 minutes d'écart = deux visites. */
    public const PAUSE_VISITE = 30;

    /** Avant la fête : tranches (jours) → libellé. */
    public const MOMENTS = [
        'loin' => 'Plus de 3 mois avant',
        'trois_mois' => '1 à 3 mois avant',
        'mois' => '8 à 30 jours avant',
        'semaine' => 'La dernière semaine',
        'apres' => 'Après la fête',
    ];

    private ?Carbon $depuis;

    /** @return array<string, mixed> */
    public function calculer(?Carbon $depuis): array
    {
        $this->depuis = $depuis;
        $evenements = $this->journal()->whereNotNull('id_espace')->orderBy('id_espace')->orderBy('cree_le')
            ->get(['id_espace', 'id_reservation', 'type', 'cle', 'detail', 'appareil', 'cree_le']);
        $visites = $this->visites($evenements);

        return [
            'adoption' => $this->adoption(),
            'resume' => $this->resume($evenements, $visites),
            'semaines' => $this->semaines($visites),
            'pages' => $this->pages($evenements),
            'actions' => $this->actions(),
            'parcours' => $this->parcours($evenements),
            'invitations' => $this->invitations(),
            'moments' => $this->moments($evenements),
            'appareils' => $evenements->whereNotNull('appareil')->groupBy('id_espace')
                ->map(fn ($e) => $e->countBy('appareil')->sortDesc()->keys()->first())->countBy()->sortDesc()->all(),
            'connexions' => $evenements->where('cle', 'connexion')->countBy(fn ($e) => $e->detail === 'lien' ? 'Lien ou QR code du contrat' : 'Numéro + code')->all(),
        ];
    }

    private function journal()
    {
        return DB::table('espace_client_journal')->when($this->depuis, fn ($q, $d) => $q->where('cree_le', '>=', $d));
    }

    /**
     * Visites : événements d'un même compte sans pause de plus de 30 minutes.
     *
     * @return Collection<int, array{espace: int, debut: Carbon, fin: Carbon, pages: int}>
     */
    private function visites(Collection $evenements): Collection
    {
        $visites = [];
        $courante = null;
        foreach ($evenements as $e) {
            $t = Carbon::parse($e->cree_le);
            if (! $courante || $courante['espace'] !== (int) $e->id_espace || $courante['fin']->diffInMinutes($t, true) > self::PAUSE_VISITE) {
                if ($courante) {
                    $visites[] = $courante;
                }
                $courante = ['espace' => (int) $e->id_espace, 'debut' => $t, 'fin' => $t, 'pages' => 0];
            }
            $courante['fin'] = $t;
            $courante['pages'] += $e->type === 'page' ? 1 : 0;
        }
        if ($courante) {
            $visites[] = $courante;
        }

        return collect($visites);
    }

    /**
     * Clients concernés : contrats de salle signés, fête à venir ou du dernier mois. Combien ont ouvert leur espace,
     * et combien de jours après la signature (première connexion notée dans le journal).
     */
    private function adoption(): array
    {
        $contrats = Reservation::contrats()->actives()->where('type_service', 'salle')
            ->whereDate('date_reservation', '>=', today()->subDays(30))->get(['id', 'telephone', 'date_creation']);
        $parNumero = $contrats->groupBy(fn (Reservation $r) => ContratsClient::normaliser($r->telephone) ?? '');
        $parNumero->forget('');
        $espaces = EspaceClient::whereIn('telephone', $parNumero->keys())->get(['id', 'telephone', 'derniere_connexion'])->keyBy('telephone');
        $premieres = DB::table('espace_client_journal')->where('cle', 'connexion')->whereIn('id_espace', $espaces->pluck('id'))
            ->groupBy('id_espace')->selectRaw('id_espace, MIN(cree_le) AS premiere')->pluck('premiere', 'id_espace');

        $connectes = 0;
        $delais = [];
        foreach ($parNumero as $numero => $liste) {
            $e = $espaces[$numero] ?? null;
            if (! $e?->derniere_connexion) {
                continue;
            }
            $connectes++;
            $signe = $liste->pluck('date_creation')->filter()->min();
            if ($signe && isset($premieres[$e->id]) && Carbon::parse($premieres[$e->id])->gte($signe)) {
                $delais[] = (int) $signe->diffInDays(Carbon::parse($premieres[$e->id]));
            }
        }
        sort($delais);

        return [
            'clients' => $parNumero->count(),
            'connectes' => $connectes,
            'taux' => $parNumero->count() ? (int) round(100 * $connectes / $parNumero->count()) : 0,
            'delai_median' => $delais ? $delais[intdiv(count($delais), 2)] : null,
            'delais_mesures' => count($delais),
        ];
    }

    private function resume(Collection $evenements, Collection $visites): array
    {
        $longues = $visites->filter(fn ($v) => $v['fin']->gt($v['debut']));

        return [
            'visiteurs' => $evenements->pluck('id_espace')->unique()->count(),
            'visites' => $visites->count(),
            'pages' => $evenements->where('type', 'page')->count(),
            'pages_par_visite' => $visites->count() ? round($visites->avg('pages'), 1) : 0,
            'duree' => $longues->count() ? (int) round($longues->avg(fn ($v) => $v['debut']->diffInSeconds($v['fin']))) : null,
        ];
    }

    /** Visites et visiteurs par semaine (12 dernières semaines au plus). */
    private function semaines(Collection $visites): array
    {
        $debut = now()->startOfWeek()->subWeeks(11);
        if ($this->depuis && $this->depuis->gt($debut)) {
            $debut = $this->depuis->copy()->startOfWeek();
        }
        $semaines = [];
        for ($s = $debut->copy(); $s->lte(now()); $s->addWeek()) {
            $semaines[$s->toDateString()] = ['debut' => $s->copy(), 'visites' => 0, 'visiteurs' => []];
        }
        foreach ($visites as $v) {
            $cle = $v['debut']->copy()->startOfWeek()->toDateString();
            if (isset($semaines[$cle])) {
                $semaines[$cle]['visites']++;
                $semaines[$cle]['visiteurs'][$v['espace']] = true;
            }
        }

        return array_values(array_map(fn ($s) => ['debut' => $s['debut'], 'visites' => $s['visites'], 'visiteurs' => count($s['visiteurs'])], $semaines));
    }

    /** Chaque page : vues et clients ; celles que personne n'ouvre restent dans la liste (0). */
    private function pages(Collection $evenements): array
    {
        $pages = $evenements->where('type', 'page');
        $total = max(1, $evenements->pluck('id_espace')->unique()->count());

        return collect(Journal::PAGES)->map(function ($p, $cle) use ($pages, $total) {
            $vues = $pages->where('cle', $cle);
            $clients = $vues->pluck('id_espace')->unique()->count();

            return ['cle' => $cle, 'libelle' => $p[0], 'icone' => $p[1], 'vues' => $vues->count(), 'clients' => $clients, 'part' => (int) round(100 * $clients / $total)];
        })->sortByDesc('vues')->values()->all();
    }

    private function actions(): array
    {
        $parCle = $this->journal()->where('type', 'action')->where('cle', '!=', 'connexion')
            ->groupBy('cle')->selectRaw('cle, COUNT(*) n, COUNT(DISTINCT COALESCE(id_espace, id_reservation)) clients')->get()->keyBy('cle');

        return collect(Journal::ACTIONS)->except(['connexion', 'invitation_vue'])->map(fn ($a, $cle) => [
            'libelle' => $a[0], 'icone' => $a[1], 'nombre' => (int) ($parCle[$cle]->n ?? 0), 'clients' => (int) ($parCle[$cle]->clients ?? 0),
        ])->sortByDesc('nombre')->values()->all();
    }

    /** Parcours : combien de clients connectés vont jusqu'à chaque étape. */
    private function parcours(Collection $evenements): array
    {
        $qui = fn (callable $filtre) => $evenements->filter($filtre)->pluck('id_espace')->unique()->count();
        $etapes = [
            ['Se sont connectés', $evenements->pluck('id_espace')->unique()->count()],
            ['Ont ouvert leur contrat', $qui(fn ($e) => $e->type === 'page' && $e->cle === 'contrat')],
            ['Ont ouvert « Préparer mon mariage »', $qui(fn ($e) => $e->type === 'page' && $e->cle === 'preparation')],
            ['Ont enregistré leur préparation', $qui(fn ($e) => $e->type === 'action' && $e->cle === 'preparation')],
            ['Ont ouvert leurs invitations', $qui(fn ($e) => $e->type === 'page' && $e->cle === 'invitations')],
            ['Ont envoyé leur invitation', $qui(fn ($e) => $e->type === 'action' && in_array($e->cle, ['invitation_partagee', 'invitation_lien'], true))],
        ];
        $base = max(1, $etapes[0][1]);

        return array_map(fn ($e) => ['libelle' => $e[0], 'nombre' => $e[1], 'part' => (int) round(100 * $e[1] / $base)], $etapes);
    }

    /** Invitations : envoyées (par canal), liens copiés, ouvertes par les invités. */
    private function invitations(): array
    {
        $j = fn () => $this->journal()->where('type', 'action');
        $envois = $j()->where('cle', 'invitation_partagee')->pluck('detail');
        $ouvertures = $j()->where('cle', 'invitation_vue')->get(['id_reservation', 'detail']);
        $couples = $j()->whereIn('cle', ['invitation_partagee', 'invitation_lien'])->distinct()->count('id_reservation');

        return [
            'cartes' => DB::table('invitations')->when($this->depuis, fn ($q, $d) => $q->where('created_at', '>=', $d))->count(),
            'couples' => $couples,
            'envois' => $envois->count(),
            'liens' => $j()->where('cle', 'invitation_lien')->count(),
            'personnalisees' => $envois->filter(fn ($d) => str_contains((string) $d, 'personnalisée'))->count()
                + $j()->where('cle', 'invitation_lien')->where('detail', 'personnalisée')->count(),
            'canaux' => $envois->countBy(fn ($d) => trim(explode('·', (string) $d)[0]) ?: 'Autre')->sortDesc()->all(),
            'ouvertures' => $ouvertures->count(),
            'ouvertures_perso' => $ouvertures->where('detail', 'personnalisée')->count(),
            'par_couple' => $couples ? round($ouvertures->count() / $couples, 1) : null,
        ];
    }

    /** Quand les clients viennent : pages vues selon le temps qui reste avant la fête. */
    private function moments(Collection $evenements): array
    {
        $pages = $evenements->where('type', 'page')->whereNotNull('id_reservation');
        $dates = Reservation::whereIn('id', $pages->pluck('id_reservation')->unique())->pluck('date_reservation', 'id');
        $compte = array_fill_keys(array_keys(self::MOMENTS), 0);
        foreach ($pages as $e) {
            $fete = $dates[$e->id_reservation] ?? null;
            if (! $fete) {
                continue;
            }
            $jours = (int) Carbon::parse($e->cree_le)->startOfDay()->diffInDays(Carbon::parse($fete)->startOfDay(), false);
            $compte[match (true) {
                $jours < 0 => 'apres',
                $jours <= 7 => 'semaine',
                $jours <= 30 => 'mois',
                $jours <= 90 => 'trois_mois',
                default => 'loin',
            }]++;
        }

        return $compte;
    }

    /**
     * Pour la fiche d'un contrat : l'usage de l'espace par ce client (son numéro).
     *
     * @return array{derniere: ?Carbon, visites: int (jours de visite), pages: array<string, int>, envois: int, ouvertures: int}|null
     */
    public static function client(?string $telephone, int $idContrat): ?array
    {
        $numero = ContratsClient::normaliser($telephone);
        $espace = $numero ? EspaceClient::firstWhere('telephone', $numero) : null;
        if (! $espace) {
            return null;
        }
        $j = DB::table('espace_client_journal');

        return [
            'derniere' => $espace->derniere_connexion,
            'visites' => (int) (clone $j)->where('id_espace', $espace->id)->selectRaw('COUNT(DISTINCT DATE(cree_le)) n')->value('n'), // jours de visite
            'pages' => (clone $j)->where('id_espace', $espace->id)->where('type', 'page')->groupBy('cle')->selectRaw('cle, COUNT(*) n')
                ->orderByDesc('n')->pluck('n', 'cle')->map(fn ($n) => (int) $n)->all(),
            'envois' => (clone $j)->where('id_reservation', $idContrat)->where('cle', 'invitation_partagee')->count(),
            'ouvertures' => (clone $j)->where('id_reservation', $idContrat)->where('cle', 'invitation_vue')->count(),
        ];
    }
}
