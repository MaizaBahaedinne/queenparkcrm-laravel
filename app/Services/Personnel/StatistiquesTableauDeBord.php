<?php

namespace App\Services\Personnel;

use App\Models\Reservation;
use App\Support\LienReservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Chiffres du tableau de bord, mêmes règles que l'ancien dashboard.php :
 * cartes du haut, planning de la semaine, source clients, performance des salles, pré-réservations,
 * pics de vente, évolution mensuelle des contrats (+ liste d'une barre), origine (wilayas).
 */
class StatistiquesTableauDeBord
{
    public const ACTIVE = "(statut IS NULL OR statut NOT LIKE 'annul%')";

    public const ANNULEE = "statut LIKE 'annul%'";

    /** Une ligne par fête : la salle, ou un service vendu seul (sans contrat de salle). */
    private const UNE_PAR_FETE = "(type_service = 'salle' OR id_contrat_salle IS NULL)";

    /** Contrats signés (pas les pré-contrats), un par fête : graphique et pics de vente. */
    private const CONTRATS_SIGNES = "(type_contrat != 'pre_contrat' OR type_contrat IS NULL) AND (id_contrat_salle IS NULL OR id_contrat_salle = 0)";

    private const CLIENT = "CONCAT(LOWER(TRIM(COALESCE(nom_client, ''))), LOWER(TRIM(COALESCE(prenom_client, ''))))";

    /** @return list<int> années des fêtes, de la plus récente à la plus ancienne (l'année en cours toujours là) */
    public function annees(): array
    {
        $annees = DB::table('reservations')->whereNotNull('date_reservation')
            ->selectRaw('DISTINCT YEAR(date_reservation) AS a')->pluck('a')->map(fn ($a) => (int) $a)->all();
        $annees[] = (int) date('Y');
        $annees = array_values(array_unique($annees));
        rsort($annees);

        return $annees;
    }

    /** @return array{total: int, total_annee: int, clients: array<string, int>, annulations: array<string, int>} */
    public function cartes(int $annee): array
    {
        $r = fn () => DB::table('reservations');

        $clients = $r()->whereRaw(self::ACTIVE)->whereNotNull('date_reservation')
            ->selectRaw('YEAR(date_reservation) a, COUNT(DISTINCT '.self::CLIENT.') n')->groupBy('a')->pluck('n', 'a')->map(fn ($n) => (int) $n)->all();
        $annulations = $r()->whereRaw(self::ANNULEE)->whereRaw(self::UNE_PAR_FETE)->whereNotNull('date_reservation')
            ->selectRaw('YEAR(date_reservation) a, COUNT(*) n')->groupBy('a')->pluck('n', 'a')->map(fn ($n) => (int) $n)->all();

        return [
            'total' => $r()->whereRaw(self::ACTIVE)->whereRaw(self::UNE_PAR_FETE)->count(),
            'total_annee' => $r()->whereRaw(self::ACTIVE)->whereRaw(self::UNE_PAR_FETE)->whereYear('date_reservation', $annee)->count(),
            'clients' => $clients + ['tout' => (int) $r()->whereRaw(self::ACTIVE)->selectRaw('COUNT(DISTINCT '.self::CLIENT.') n')->value('n')],
            'annulations' => $annulations + ['tout' => $r()->whereRaw(self::ANNULEE)->whereRaw(self::UNE_PAR_FETE)->count()],
        ];
    }

    /** @return array{valides: int, expirees: int} */
    public function preReservations(): array
    {
        return [
            'valides' => DB::table('reservations')->where('type_contrat', 'pre_contrat')->whereRaw(self::ACTIVE)->whereDate('date_limite', '>=', today())->count(),
            'expirees' => DB::table('reservations')->where('type_contrat', 'pre_contrat')->whereRaw(self::ANNULEE)->whereDate('date_limite', '<', today())->count(),
        ];
    }

    /**
     * Les 7 jours de la semaine (lundi → dimanche) avec les fêtes en salle non annulées, pré-contrats compris.
     *
     * @return array<string, Collection<int, Reservation>>
     */
    public function semaine(Carbon $lundi): array
    {
        $fetes = Reservation::with('salle')->actives()->deType('salle')
            ->whereBetween('date_reservation', [$lundi->toDateString(), $lundi->copy()->addDays(6)->toDateString()])
            ->orderBy('date_reservation')->orderBy('heure_debut')->get();
        $services = Reservation::actives()->whereIn('id_contrat_salle', $fetes->pluck('id'))->get(['id_contrat_salle', 'type_service'])
            ->groupBy('id_contrat_salle')->map(fn ($s) => $s->pluck('type_service')->map(fn ($t) => mb_strtolower((string) $t))->unique()->values()->all());

        $jours = [];
        for ($i = 0; $i < 7; $i++) {
            $jour = $lundi->copy()->addDays($i)->toDateString();
            $jours[$jour] = $fetes->filter(fn (Reservation $r) => $r->date_reservation->toDateString() === $jour)
                ->each(fn (Reservation $r) => $r->setAttribute('services_lies', $services[$r->id] ?? []))->values();
        }

        return $jours;
    }

    /** @return array<int, list<array{nom: string, total: int}>> contrats de chaque salle, par année, du plus au moins vendu */
    public function performanceSalles(array $annees): array
    {
        $salles = DB::table('salles')->orderBy('id')->get(['id', 'nom']);
        $comptes = [];
        DB::table('reservations')->where('type_service', 'salle')->whereRaw(self::ACTIVE)->whereNotNull('date_reservation')
            ->selectRaw('YEAR(date_reservation) a, service_id, COUNT(*) n')->groupBy('a', 'service_id')->get()
            ->each(function ($c) use (&$comptes) {
                $comptes[(int) $c->a][(int) $c->service_id] = (int) $c->n;
            });

        $resultat = [];
        foreach ($annees as $a) {
            $lignes = $salles->values()->map(fn ($s, $i) => ['nom' => $s->nom, 'total' => $comptes[$a][$s->id] ?? 0, 'i' => $i])->all();
            usort($lignes, fn ($x, $y) => [$y['total'], $x['i']] <=> [$x['total'], $y['i']]);
            $resultat[$a] = array_map(fn ($l) => ['nom' => $l['nom'], 'total' => $l['total']], $lignes);
        }

        return $resultat;
    }

    /** @return array<int, list<array{mois: int, total: int}>> contrats signés chaque mois (date de création), du plus au moins vendu */
    public function picsDeVente(): array
    {
        $resultat = [];
        DB::table('reservations')->whereNotNull('date_creation')->whereRaw(self::CONTRATS_SIGNES)->whereRaw(self::ACTIVE)
            ->selectRaw('YEAR(date_creation) a, MONTH(date_creation) m, COUNT(*) n')->groupBy('a', 'm')
            ->orderByDesc('a')->orderByDesc('n')->orderBy('m')->get()
            ->each(function ($l) use (&$resultat) {
                $resultat[(int) $l->a][] = ['mois' => (int) $l->m, 'total' => (int) $l->n];
            });

        return $resultat;
    }

    /** @return array<int, list<array{source: string, total: int}>> */
    public function sources(array $annees): array
    {
        $parAnnee = [];
        DB::table('reservations')->whereNotNull('source_client')->where('source_client', '!=', '')->whereRaw(self::ACTIVE)->whereNotNull('date_reservation')
            ->selectRaw('YEAR(date_reservation) a, source_client s, COUNT(*) n')->groupBy('a', 's')->orderBy('a')->orderByDesc('n')->get()
            ->each(function ($l) use (&$parAnnee) {
                $parAnnee[(int) $l->a][] = ['source' => html_entity_decode((string) $l->s, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'total' => (int) $l->n];
            });

        return collect($annees)->mapWithKeys(fn ($a) => [$a => $parAnnee[$a] ?? []])->all();
    }

    /** @return array<int, list<array{wilaya: string, total: int, pourcentage: float}>> part de chaque wilaya dans les salles de l'année */
    public function wilayas(array $annees): array
    {
        $parAnnee = [];
        DB::table('reservations')->where('type_service', 'salle')->whereNotNull('wilaya')->where('wilaya', '!=', '')->whereRaw(self::ACTIVE)->whereNotNull('date_reservation')
            ->selectRaw('YEAR(date_reservation) a, wilaya w, COUNT(*) n')->groupBy('a', 'w')->orderByDesc('n')->orderBy('w')->get()
            ->each(function ($l) use (&$parAnnee) {
                $parAnnee[(int) $l->a][] = ['wilaya' => (string) $l->w, 'total' => (int) $l->n];
            });

        return collect($annees)->mapWithKeys(function ($a) use ($parAnnee) {
            $lignes = $parAnnee[$a] ?? [];
            $total = array_sum(array_column($lignes, 'total'));

            return [$a => array_map(fn ($l) => $l + ['pourcentage' => $total > 0 ? round($l['total'] / $total * 100, 1) : 0], $lignes)];
        })->all();
    }

    /** @return array<int, array<int, array{paye: int, attente: int, annule: int}>> par année (récente d'abord) puis mois 1-12, date de la fête */
    public function evolutionMensuelle(): array
    {
        $resultat = [];
        DB::table('reservations')->whereRaw(self::CONTRATS_SIGNES)->whereNotNull('date_reservation')
            ->selectRaw('YEAR(date_reservation) a, MONTH(date_reservation) m')
            ->selectRaw('SUM(CASE WHEN '.self::ACTIVE.' AND (reste <= 0 OR reste IS NULL) THEN 1 ELSE 0 END) paye')
            ->selectRaw('SUM(CASE WHEN '.self::ACTIVE.' AND reste > 0 THEN 1 ELSE 0 END) attente')
            ->selectRaw('SUM(CASE WHEN '.self::ANNULEE.' THEN 1 ELSE 0 END) annule')
            ->groupBy('a', 'm')->get()
            ->each(function ($l) use (&$resultat) {
                $a = (int) $l->a;
                $resultat[$a] ??= array_fill(1, 12, ['paye' => 0, 'attente' => 0, 'annule' => 0]);
                $resultat[$a][(int) $l->m] = ['paye' => (int) $l->paye, 'attente' => (int) $l->attente, 'annule' => (int) $l->annule];
            });
        krsort($resultat);

        return $resultat;
    }

    /**
     * Contrats d'une barre (ou d'un total) du graphique : payés, en attente ou annulés.
     *
     * @return list<array{numero: string, lien: string, date: string, client: string, maries: string, salle: string, prix: float, paye: float, reste: float}>
     */
    public function contratsDuGraphique(string $statut, string $annee, int $mois): array
    {
        $condition = match ($statut) {
            'paye' => self::ACTIVE.' AND (r.reste <= 0 OR r.reste IS NULL)',
            'attente' => self::ACTIVE.' AND r.reste > 0',
            'annule' => self::ANNULEE,
        };
        $condition = str_replace(['statut', 'type_contrat', 'id_contrat_salle'], ['r.statut', 'r.type_contrat', 'r.id_contrat_salle'], $condition);
        $signes = str_replace(['type_contrat', 'id_contrat_salle'], ['r.type_contrat', 'r.id_contrat_salle'], self::CONTRATS_SIGNES);

        $q = DB::table('reservations as r')
            ->leftJoin('salles as s', function ($j) {
                $j->on('s.id', '=', 'r.service_id')->where('r.type_service', 'salle');
            })
            ->whereRaw($signes)->whereNotNull('r.date_reservation')->whereRaw($condition)
            ->orderBy('r.date_reservation')->orderBy('r.id')->limit(1000)
            ->select('r.id', 'r.numero', 'r.type_service', 'r.date_reservation', 'r.nom_client', 'r.prenom_client', 'r.noms_maries', 'r.prix_total', 'r.avance', 'r.reste', 's.nom as salle');
        if ($annee !== 'tout') {
            $q->whereYear('r.date_reservation', (int) $annee);
        }
        if ($mois > 0) {
            $q->whereMonth('r.date_reservation', $mois);
        }

        return $q->get()->map(fn ($r) => [
            'numero' => LienReservation::numero($r->type_service, $r->numero, (int) $r->id),
            'lien' => LienReservation::fiche($r->type_service, (int) $r->id),
            'date' => Carbon::parse($r->date_reservation)->format('d/m/Y'),
            'client' => trim($r->nom_client.' '.$r->prenom_client) ?: '—',
            'maries' => (string) $r->noms_maries,
            'salle' => $r->salle ?: ucfirst((string) $r->type_service),
            'prix' => (float) $r->prix_total,
            'paye' => (float) $r->avance,
            'reste' => max(0, (float) $r->reste),
        ])->all();
    }
}
