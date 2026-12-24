<?php

namespace App\Services\Statistiques;

use App\Models\Utilisateur;
use App\Support\DetailsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Statistiques (ancien statistiques_services.php), sur une période (année ou toutes, mois ou tous) :
 *  - salles : prix, payé, reste, masrouf serveurs, salaires du personnel, résultat ; annulations à part ;
 *  - comptes : contrats de salle de chaque compte (selon la date de la fête) et leur 1ère avance ;
 *  - prestataires : nombre d'événements par service et par artiste / chanteur / pack / voiture / troupe.
 * Les pré-contrats ne sont jamais comptés. Une réservation est annulée si son statut commence par « annul ».
 */
class StatistiquesService
{
    public const SERVICES = ['troupe', 'limousine', 'photographe', 'prestation'];

    /** Contrats de salle officiels (pas les pré-contrats). */
    private const SALLE = "r.type_service = 'salle' AND (r.type_contrat IS NULL OR r.type_contrat <> 'pre_contrat')";

    private const ANNULE = "COALESCE(r.statut, '') LIKE 'annul%'";

    /** Journée : début à partir de 12h et fin avant 20h (prioritaire sur la cuisine). */
    /** Heures ou options vides (anciens contrats) : comptées comme « non » (soirée, sans cuisine). */
    private const JOURNEE = "COALESCE(TIME(r.heure_debut) >= '12:00:00' AND TIME(r.heure_fin) <= '20:00:00' AND TIME(r.heure_fin) > TIME(r.heure_debut), 0)";

    private const CUISINE = "COALESCE(r.options_choisies LIKE '%cuisine%' OR r.options_choisies LIKE '%مطبخ%', 0)";

    public const SANS_AUTEUR = "Non noté — l'ancienne app n'a pas enregistré qui";

    public const NON_IDENTIFIE = 'Non identifié';

    public function __construct(private readonly SalairesService $salaires) {}

    /** @return array{cuisine: int, sans_cuisine: int, journee: int} */
    public static function masrouf(): array
    {
        return array_map('intval', config('queenpark.masrouf'));
    }

    /** Années où il y a des réservations (salles et services, ou seulement services). @return list<int> */
    public function annees(bool $servicesSeulement = false): array
    {
        $types = $servicesSeulement ? self::SERVICES : ['salle', ...self::SERVICES];

        return DB::table('reservations')->whereIn('type_service', $types)->selectRaw('DISTINCT YEAR(date_reservation) AS a')
            ->having('a', '>', 2000)->orderByDesc('a')->pluck('a')->map(fn ($a) => (int) $a)->all();
    }

    /** Années où il y a des contrats de salle (pour la comparaison). @return list<int> */
    public function anneesSalles(): array
    {
        return DB::table('reservations as r')->whereRaw(self::SALLE)->selectRaw('DISTINCT YEAR(r.date_reservation) AS a')
            ->having('a', '>', 2000)->orderByDesc('a')->pluck('a')->map(fn ($a) => (int) $a)->all();
    }

    /** Filtre période sur une colonne date. @return array{0: string, 1: list<int>} */
    private function periode(?int $annee, int $mois, string $colonne): array
    {
        $sql = '1';
        $params = [];
        if ($annee) {
            $sql .= " AND YEAR($colonne) = ?";
            $params[] = $annee;
        }
        if ($mois) {
            $sql .= " AND MONTH($colonne) = ?";
            $params[] = $mois;
        }

        return [$sql, $params];
    }

    private function colonnesSalle(): string
    {
        ['cuisine' => $c, 'sans_cuisine' => $s, 'journee' => $j] = self::masrouf();
        $a = self::ANNULE;
        $masrouf = 'CASE WHEN '.self::JOURNEE." THEN $j WHEN ".self::CUISINE." THEN $c ELSE $s END";

        return "COUNT(*) - SUM($a) AS nb,
            SUM(IF($a, 0, $masrouf)) AS masrouf,
            SUM(IF($a, 0, r.prix_total - ($masrouf))) AS net,
            SUM(NOT ($a) AND ".self::JOURNEE.") AS nb_journee,
            SUM(NOT ($a) AND NOT ".self::JOURNEE.' AND '.self::CUISINE.") AS nb_cuisine,
            SUM(NOT ($a) AND NOT ".self::JOURNEE.' AND NOT '.self::CUISINE.") AS nb_sans_cuisine,
            SUM(IF($a, 0, r.prix_total)) AS prix,
            SUM(IF($a, 0, r.avance)) AS paye,
            SUM(IF($a, 0, GREATEST(r.prix_total - r.avance, 0))) AS reste,
            SUM($a) AS nb_annul,
            SUM(IF($a, r.avance, 0)) AS annul_garde,
            SUM(IF($a, r.prix_total, 0)) AS annul_prix";
    }

    /** Ligne de totaux salle en nombres (les SUM d'une période vide valent NULL). */
    private function nombres(?object $r): array
    {
        $cles = ['nb', 'masrouf', 'net', 'nb_journee', 'nb_cuisine', 'nb_sans_cuisine', 'prix', 'paye', 'reste', 'nb_annul', 'annul_garde', 'annul_prix'];
        $l = [];
        foreach ($cles as $k) {
            $l[$k] = str_starts_with($k, 'nb') ? (int) ($r->{$k} ?? 0) : round((float) ($r->{$k} ?? 0), 3);
        }

        return $l + ['a' => isset($r->a) ? (int) $r->a : null, 'm' => isset($r->m) ? (int) $r->m : null];
    }

    /**
     * Vue « Salles » sur la période.
     *
     * @param  list<int>  $comparer  années à comparer
     */
    public function salles(?int $annee, int $mois, array $comparer): array
    {
        $this->salaires->synchroniser();
        $cols = $this->colonnesSalle();
        [$p, $params] = $this->periode($annee, $mois, 'r.date_reservation');
        $base = fn () => DB::table('reservations as r')->whereRaw(self::SALLE);

        $total = $this->nombres($base()->whereRaw($p, $params)->selectRaw($cols)->first());
        $parMois = $base()->whereRaw($p, $params)->selectRaw("YEAR(r.date_reservation) AS a, MONTH(r.date_reservation) AS m, $cols")
            ->groupByRaw('a, m')->orderByRaw('a, m')->get()->map(fn ($r) => $this->nombres($r));
        $parAnnee = $base()->selectRaw("YEAR(r.date_reservation) AS a, $cols")->groupByRaw('a')->orderByDesc('a')->get()->map(fn ($r) => $this->nombres($r));

        // Argent réellement reçu chaque mois (date du paiement) ; celui des contrats annulés à part.
        [$pr, $paramsR] = $this->periode($annee, $mois, 'p.date_paiement');
        $recu = DB::table('paiements as p')->join('reservations as r', 'r.id', '=', 'p.id_reservation')->whereRaw(self::SALLE)->whereRaw($pr, $paramsR)
            ->selectRaw('YEAR(p.date_paiement) AS a, MONTH(p.date_paiement) AS m, COUNT(*) AS nb_paiements,
                SUM(IF('.self::ANNULE.', 0, p.montant)) AS recu, SUM(IF('.self::ANNULE.', p.montant, 0)) AS recu_annul')
            ->groupByRaw('a, m')->orderByRaw('a, m')->get()
            ->map(fn ($r) => ['a' => (int) $r->a, 'm' => (int) $r->m, 'nb' => (int) $r->nb_paiements, 'recu' => (float) $r->recu, 'recu_annul' => (float) $r->recu_annul]);

        // Salaires du personnel, par cycle de paie « YYYY-MM ».
        $salairesCycles = DB::table('salaires_mois')
            ->when($annee, fn ($q) => $q->whereRaw('LEFT(cycle, 4) = ?', [(string) $annee]))
            ->when($mois, fn ($q) => $q->whereRaw('SUBSTRING(cycle, 6, 2) = ?', [sprintf('%02d', $mois)]))
            ->selectRaw('cycle, SUM(salaire) AS total, COUNT(*) AS nb')->groupBy('cycle')->orderBy('cycle')->get()
            ->mapWithKeys(fn ($r) => [$r->cycle => ['total' => (float) $r->total, 'nb' => (int) $r->nb]]);
        $salairesAnnees = DB::table('salaires_mois')->selectRaw('LEFT(cycle, 4) AS a, SUM(salaire) AS total')->groupByRaw('a')
            ->pluck('total', 'a')->mapWithKeys(fn ($t, $a) => [(int) $a => (float) $t]);

        $avecResultat = function (array $l, float $salaires) {
            return $l + ['salaires' => $salaires, 'resultat' => round($l['net'] - $salaires, 3)];
        };
        $total = $avecResultat($total, (float) $salairesCycles->sum('total'));
        $parAnnee = $parAnnee->map(fn ($l) => $avecResultat($l, $salairesAnnees[$l['a']] ?? 0));
        $parMois = $parMois->map(fn ($l) => $l + ['salaires' => $salairesCycles[sprintf('%04d-%02d', $l['a'], $l['m'])]['total'] ?? 0]);

        // Comparaison entre années : totaux et prix par mois.
        $comparaison = ['annees' => [], 'mois' => []];
        if ($comparer) {
            $comparaison['annees'] = $base()->whereIn(DB::raw('YEAR(r.date_reservation)'), $comparer)
                ->selectRaw("YEAR(r.date_reservation) AS a, $cols")->groupByRaw('a')->get()
                ->mapWithKeys(fn ($r) => [(int) $r->a => $avecResultat($this->nombres($r), $salairesAnnees[(int) $r->a] ?? 0)])->all();
            foreach ($base()->whereIn(DB::raw('YEAR(r.date_reservation)'), $comparer)
                ->selectRaw("YEAR(r.date_reservation) AS a, MONTH(r.date_reservation) AS m, $cols")->groupByRaw('a, m')->get() as $r) {
                $comparaison['mois'][(int) $r->m][(int) $r->a] = $this->nombres($r);
            }
        }

        return [
            'total' => $total,
            'parMois' => $parMois,
            'parAnnee' => $parAnnee,
            'recu' => $recu,
            'salairesCycles' => $salairesCycles,
            'premierCycle' => DB::table('salaires_mois')->min('cycle'),
            'comparaison' => $comparaison,
        ];
    }

    /**
     * Vue « Comptes » : contrats de salle (annulés compris) par compte qui les a faits, rangés par date de la fête,
     * avec la 1ère avance (premier paiement ; anciens contrats sans paiement : l'avance du contrat).
     */
    public function comptes(?int $annee, int $mois): array
    {
        [$p, $params] = $this->periode($annee, $mois, 'r.date_reservation');
        $utilisateurs = Utilisateur::orderBy('id')->get(['id', 'nom', 'email', 'role', 'autorisations', 'permissions']);

        // Le compte est retrouvé à partir du nom enregistré : nom complet, e-mail, début de l'e-mail, ou prénom s'il est unique.
        $cles = [];
        $prenoms = [];
        foreach ($utilisateurs as $u) {
            $nom = trim((string) $u->nom);
            $email = mb_strtolower(trim((string) $u->email));
            $cles[mb_strtolower($nom)] = $nom;
            if ($email !== '') {
                $cles[$email] = $nom;
                $cles[explode('@', $email)[0]] = $nom;
            }
            $prenoms[mb_strtolower(explode(' ', $nom)[0])][] = $nom;
        }
        foreach ($prenoms as $k => $noms) {
            if (count($noms) === 1 && ! isset($cles[$k])) {
                $cles[$k] = $noms[0];
            }
        }
        $vrai = function ($nom) use ($cles): ?string {
            $k = mb_strtolower(trim((string) $nom));

            return $k === '' || $k === 'admin' ? null : ($cles[$k] ?? null);
        };
        $compteDe = function ($par, $premier) use ($vrai): string {
            $k = mb_strtolower(trim((string) $par));
            if (in_array($k, ['ancienne application', 'non noté (ancienne app)'], true)) {
                return self::SANS_AUTEUR;
            }
            if ($c = $vrai($par)) {
                return $c;
            }
            if ($k !== '' && $k !== 'admin') {
                return trim((string) $par);
            }
            $k2 = mb_strtolower(trim((string) $premier));

            return $vrai($premier) ?? ($k2 !== '' && $k2 !== 'admin' ? trim((string) $premier) : self::NON_IDENTIFIE);
        };

        $vide = fn () => ['nb' => 0, 'avance' => 0.0, 'annules' => 0, 'salles' => []];
        // Les comptes qui peuvent signer un contrat de salle apparaissent même à 0.
        $comptes = [];
        foreach ($utilisateurs as $u) {
            if ($u->estSuperAdmin() || ($u->role === 'admin' && $u->peutVoir('salle'))) {
                $comptes[trim((string) $u->nom)] = $vide();
            }
        }

        $lignes = DB::table('reservations as r')->leftJoin('salles as sa', 'sa.id', '=', 'r.service_id')
            ->where('r.type_service', 'salle')->where('r.type_contrat', 'contrat')->whereRaw($p, $params)
            ->selectRaw("r.id, r.date_reservation, r.nom_client, r.prenom_client, r.noms_maries, r.motif_annulation, r.annule_par, r.ajoute_par, r.avance,
                COALESCE(sa.nom, CONCAT('Salle #', r.service_id)) AS salle, ".self::ANNULE.' AS annule,
                (SELECT p.montant FROM paiements p WHERE p.id_reservation = r.id ORDER BY p.id LIMIT 1) AS premiere,
                (SELECT p.recu_par FROM paiements p WHERE p.id_reservation = r.id ORDER BY p.id LIMIT 1) AS premier_par')
            ->get();

        $total = ['nb' => 0, 'avance' => 0.0, 'annules' => 0, 'avance_annules' => 0.0];
        $annulations = [];
        foreach ($lignes as $r) {
            $compte = $compteDe($r->ajoute_par, $r->premier_par);
            $c = $comptes[$compte] ?? $vide();
            $avance = round($r->premiere !== null ? (float) $r->premiere : (float) $r->avance, 3);
            if ($r->annule) {
                $c['annules']++;
                $total['annules']++;
                $total['avance_annules'] += $avance;
                $annulations[] = ['id' => (int) $r->id, 'date' => $r->date_reservation, 'compte' => $compte, 'salle' => $r->salle, 'avance' => $avance,
                    'client' => trim($r->prenom_client.' '.$r->nom_client) ?: (string) $r->noms_maries,
                    'motif' => (string) $r->motif_annulation, 'par' => (string) $r->annule_par];
            }
            $c['nb']++;
            $c['avance'] += $avance;
            $s = $c['salles'][$r->salle] ?? ['nb' => 0, 'avance' => 0.0, 'annules' => 0];
            $c['salles'][$r->salle] = ['nb' => $s['nb'] + 1, 'avance' => $s['avance'] + $avance, 'annules' => $s['annules'] + ($r->annule ? 1 : 0)];
            $comptes[$compte] = $c;
            $total['nb']++;
            $total['avance'] += $avance;
        }

        $horsPersonne = [self::SANS_AUTEUR => true, self::NON_IDENTIFIE => true];
        // Les personnes d'abord (plus de contrats en haut), les lignes « non noté » / « non identifié » à la fin.
        uksort($comptes, fn ($x, $y) => (isset($horsPersonne[$x]) <=> isset($horsPersonne[$y]))
            ?: ($comptes[$y]['nb'] <=> $comptes[$x]['nb']) ?: ($comptes[$y]['avance'] <=> $comptes[$x]['avance']));
        foreach ($comptes as &$c) {
            uasort($c['salles'], fn ($a, $b) => $b['nb'] <=> $a['nb']);
        }
        unset($c);
        usort($annulations, fn ($a, $b) => strcmp($a['date'], $b['date']) ?: $a['id'] <=> $b['id']);

        return [
            'comptes' => $comptes,
            'total' => $total,
            'annulations' => $annulations,
            'horsPersonne' => $horsPersonne,
            'avecCompte' => $utilisateurs->mapWithKeys(fn ($u) => [trim((string) $u->nom) => true])->all(),
        ];
    }

    /** Vue « Prestataires » : nombre d'événements par service, puis par artiste, chanteur, pack, voiture et troupe. */
    public function prestataires(?int $annee, int $mois): array
    {
        [$p, $params] = $this->periode($annee, $mois, 'r.date_reservation');
        $base = fn () => DB::table('reservations as r')->whereIn('r.type_service', self::SERVICES)->whereRaw($p, $params);
        $actif = 'NOT ('.self::ANNULE.')';
        $aujourdhui = today()->toDateString();

        $compteurs = $base()->selectRaw("r.type_service,
                SUM($actif) AS total, SUM($actif AND r.date_reservation < ?) AS realises,
                SUM($actif AND r.date_reservation >= ?) AS a_venir, SUM(".self::ANNULE.') AS annules', [$aujourdhui, $aujourdhui])
            ->groupBy('r.type_service')->get()->keyBy('type_service')
            ->map(fn ($r) => ['total' => (int) $r->total, 'realises' => (int) $r->realises, 'a_venir' => (int) $r->a_venir, 'annules' => (int) $r->annules]);

        $detail = ['prestation' => [], 'chanteurs' => [], 'photographe' => [], 'limousine' => [], 'troupe' => []];
        // nom de la liste des tarifs (même nom aux majuscules et espaces près), sinon tel quel
        $officiels = ['prestation' => DetailsService::officiels('artistes'), 'chanteurs' => DetailsService::officiels('chanteurs'), 'photographe' => DetailsService::officiels('packs')];
        $compter = function (string $liste, $nom, string $date) use (&$detail, $aujourdhui, $officiels) {
            $nom = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode((string) $nom, ENT_QUOTES, 'UTF-8'))) ?: 'Non précisé';
            $cle = mb_strtolower($nom);
            $nom = $officiels[$liste][$cle] ?? $nom;
            $detail[$liste][$cle] ??= ['nom' => $nom, 'total' => 0, 'realises' => 0, 'a_venir' => 0];
            $detail[$liste][$cle]['total']++;
            $detail[$liste][$cle][$date < $aujourdhui ? 'realises' : 'a_venir']++;
        };
        foreach ($base()->whereRaw($actif)->get(['r.type_service', 'r.date_reservation', 'r.options_choisies']) as $r) {
            $o = json_decode((string) $r->options_choisies, true) ?: [];
            $d = substr((string) $r->date_reservation, 0, 10);
            match ($r->type_service) {
                'troupe' => (function () use ($compter, $o, $d) {
                    $compter('troupe', $o['nom_troupe'] ?? '', $d);
                    foreach ((array) ($o['chanteurs'] ?? []) as $ch) {
                        $compter('chanteurs', $ch, $d);
                    }
                })(),
                // sans voiture notée : la voiture de Queen Park (comme la page Limousine)
                'limousine' => $compter('limousine', ($o['voiture'] ?? '') ?: config('queenpark.limousine.voiture'), $d),
                'photographe' => $compter('photographe', $o['pack'] ?? '', $d),
                default => $compter('prestation', $o['artiste'] ?? '', $d),
            };
        }
        $detail = array_map(fn ($l) => collect($l)->sortBy([['total', 'desc'], ['nom', 'asc']])->values(), $detail);

        return ['compteurs' => $compteurs, 'detail' => $detail, 'total' => (int) $compteurs->sum('total')];
    }

    /** Évolution d'une année à l'autre : [texte, hausse ?] ou null. */
    public static function evolution(float $nouveau, float $ancien): ?array
    {
        if ($ancien == 0) {
            return $nouveau > 0 ? ['nouveau', true] : null;
        }
        $p = (int) round(($nouveau - $ancien) / $ancien * 100);

        return [$p >= 0 ? "▲ +$p %" : "▼ $p %", $p >= 0];
    }

    /** @return Collection<int, string> */
    public static function nomsMois(): Collection
    {
        return collect([1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']);
    }
}
