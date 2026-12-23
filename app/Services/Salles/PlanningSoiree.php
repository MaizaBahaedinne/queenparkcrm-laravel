<?php

namespace App\Services\Salles;

use App\Models\Reservation;
use App\Services\Tarifs\GrilleTarifaire;
use App\Services\Troupe\ProgrammeScene;
use App\Support\DetailsService;
use App\Support\TrajetLimousine;
use Illuminate\Support\Facades\DB;

/**
 * Planning général d'une soirée de salle : la salle et chaque service lié (troupe avec son programme de scène,
 * artiste, photographe, limousine) et les entrées du couple (gâteaux, jus… placés à leur moment) sur une même ligne de temps, pour l'administration et l'équipe de salle.
 *
 * Les heures après minuit (avant 06:00) comptent pour la nuit de la soirée : 01:30 vient après 23:00.
 */
final class PlanningSoiree
{
    /** Durée retenue quand un service n'a qu'une heure de début (artiste, limousine…). */
    public const DUREE_DEFAUT = 45;

    public const COULEURS = [
        'salle' => ['#4B1F5C', '#f3e8f7'],
        'troupe' => ['#db2777', '#fdf2f8'],
        'prestation' => ['#d97706', '#fef3c7'],
        'photographe' => ['#475569', '#e2e8f0'],
        'limousine' => ['#6610f2', '#ede9fe'],
        'entrees' => ['#0284c7', '#e0f2fe'],
    ];

    /** Couleurs des étapes de la formule (comme sur la page des formules). */
    public const COULEURS_ETAPES = ['#7e3a99', '#4B1F5C', '#C3A477', '#211527', '#0f766e', '#db2777'];

    public function __construct(private ProgrammeScene $programmes, private GrilleTarifaire $grille) {}

    /**
     * Lignes du planning (une par service) et bornes de la ligne de temps, en minutes depuis minuit du jour de la soirée.
     *
     * @return array{debut: int, fin: int, lignes: list<array{service: string, libelle: string, icone: string, couleur: string, fond: string, detail: string,
     *     blocs: list<array{debut: int, fin: int, titre: string, type: string, approx: bool}>}>}
     */
    public function pour(Reservation $contrat): array
    {
        $lignes = [];
        $debutSalle = self::minutes($contrat->heure_debut);
        $finSalle = self::fin($debutSalle, $contrat->heure_fin);

        $formule = $this->formuleDe($debutSalle, $finSalle);
        $etapes = $this->etapesSalle($debutSalle, $finSalle, $formule);
        $phases = $this->phasesDe($debutSalle, $finSalle, $etapes, $formule);
        if ($debutSalle !== null) {
            // les phases de la soirée (étapes de la formule reconnue, sinon une seule phase) : la distribution des entrées s'y aligne
            $blocs = $finSalle === null ? [$this->bloc($debutSalle, null, $phases[0]['nom'], 'salle', true)]
                : array_map(fn ($ph, $i) => $this->bloc($ph['debut'], $ph['fin'], $ph['nom'], 'etape') + ['couleur' => self::COULEURS_ETAPES[$i % count(self::COULEURS_ETAPES)]], $phases, array_keys($phases));
            $lignes[] = $this->ligne('salle', 'Salle', 'bi-shop', trim(($contrat->relationLoaded('salle') ? (string) $contrat->salle?->nom : '').' · '.($formule ? 'formule '.$formule->nom : 'aucune formule pour cet horaire'), ' ·'), $blocs);
        }
        if ($entrees = $this->entrees($contrat, $phases)) {
            $lignes[] = $entrees;
        }

        $services = $contrat->relationLoaded('services') ? $contrat->services : $contrat->services()->get();
        $services = $services->reject(fn (Reservation $s) => $s->estAnnulee())->sortBy('heure_debut')->values();
        $programmes = $this->programmes->pour($services->where('type_service', 'troupe')->pluck('id'));

        foreach ($services as $s) {
            $details = DetailsService::depuis($s);
            $debut = self::minutes($s->heure_debut);
            $fin = self::fin($debut, $s->heure_fin);

            switch ($s->type_service) {
                case 'troupe':
                    $blocs = [];
                    foreach ($programmes->get($s->id, collect()) as $p) {
                        $d = self::minutes($p->heure_debut);
                        if ($d !== null) {
                            $type = (string) $p->type;
                            $nom = ProgrammeScene::sansNom($type) ? '' : trim((string) $p->nom);
                            $blocs[] = $this->bloc($d, $d + max(5, (int) $p->duree), $nom ?: (ProgrammeScene::TYPES[$type][0] ?? ucfirst($type)), $type);
                        }
                    }
                    if (! $blocs && $debut !== null) {
                        $blocs[] = $this->bloc($debut, $fin, 'Troupe', 'troupe', $fin === null);
                    }
                    $detail = trim(($details->musiciens ? $details->musiciens.' musiciens' : '').($details->chanteurs ? ' · '.implode(', ', $details->chanteurs) : ''), ' ·');
                    $lignes[] = $this->ligne('troupe', 'Troupe', 'bi-music-note-beamed', $detail, $blocs);
                    break;

                case 'prestation':
                    $artiste = $details->artiste ?: 'Artiste';
                    $lignes[] = $this->ligne('prestation', 'Artiste', 'bi-mic-fill', $artiste,
                        // l'artiste n'a qu'une heure de passage (pas d'heure de fin)
                        $debut !== null ? [$this->bloc($debut, null, $artiste, 'prestation', true)] : []);
                    break;

                case 'photographe':
                    // le photographe suit toute la soirée
                    $d = $debut ?? $debutSalle;
                    $f = $debut !== null ? $fin : $finSalle;
                    $lignes[] = $this->ligne('photographe', 'Photographe', 'bi-camera-fill', $details->pack,
                        $d !== null ? [$this->bloc($d, $f, 'Photos', 'photographe', $f === null)] : []);
                    break;

                case 'limousine':
                    $trajet = TrajetLimousine::depuis($s);
                    // de la prise en charge (heure de la réservation, au 1er point) à l'arrivée, arrêts compris, d'après l'itinéraire calculé ;
                    // un ancien calcul (sans ce détail) garde sa durée totale jusqu'au prochain enregistrement du trajet
                    $it = (array) ($trajet->itineraire ?? []);
                    $allerMin = (int) ($it['cortege_minutes'] ?? $it['aller_minutes'] ?? 0);
                    $retourMin = (int) ($it['retour_trajet_minutes'] ?? $it['retour_minutes'] ?? 0);
                    $blocs = [];
                    if ($debut !== null) {
                        $blocs[] = $allerMin > 0 ? $this->bloc($debut, $debut + $allerMin, 'Cortège', 'limousine') + ['estime' => true]
                            : $this->bloc($debut, $fin, 'Cortège', 'limousine', $fin === null);
                    }
                    $retour = self::minutes($trajet->heureTransfert);
                    if ($trajet->aRetour && $retour !== null) {
                        $blocs[] = $retourMin > 0 ? $this->bloc($retour, $retour + $retourMin, 'Retour des mariés', 'limousine') + ['estime' => true]
                            : $this->bloc($retour, null, 'Retour des mariés', 'limousine', true);
                    }
                    $lignes[] = $this->ligne('limousine', 'Limousine', 'bi-car-front-fill', $trajet->voiture, $blocs);
                    break;
            }
        }

        $tous = collect($lignes)->flatMap(fn ($l) => $l['blocs']);
        if ($tous->isEmpty()) {
            return ['debut' => 0, 'fin' => 0, 'lignes' => $lignes, 'date' => $contrat->date_reservation?->toDateString()];
        }

        // bornes arrondies à l'heure
        return [
            'debut' => intdiv($tous->min('debut'), 60) * 60,
            'fin' => (int) ceil($tous->max('fin') / 60) * 60,
            'lignes' => $lignes,
            // jour de la soirée : l'aiguille « maintenant » n'avance que ce soir-là
            'date' => $contrat->date_reservation?->toDateString(),
        ];
    }

    /** « 21:30 » / « 21:30:00 » → minutes ; avant 06:00 = après minuit (nuit de la soirée). Vide ou 00:00 → null. */
    public static function minutes(?string $heure): ?int
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})/', (string) $heure, $m) || ($m[1] === '00' && $m[2] === '00')) {
            return null;
        }
        $total = (int) $m[1] * 60 + (int) $m[2];

        return $total < 360 ? $total + 1440 : $total;
    }

    /** Fin d'un créneau : après le début (passe minuit si besoin) ; « 00:00 » après un début connu = minuit. */
    private static function fin(?int $debut, ?string $heure): ?int
    {
        if ($debut === null) {
            return null;
        }
        $fin = str_starts_with((string) $heure, '00:00') ? 1440 : self::minutes($heure);
        if ($fin === $debut) {
            return null; // fin = début (souvent pour la limousine) : pas d'heure de fin connue, pas une durée de 24 h
        }

        return $fin !== null && $fin < $debut ? $fin + 1440 : $fin;
    }

    /**
     * Étapes de la formule vendue (dîner, début, milieu, fin de soirée), ramenées à l'horaire de la soirée :
     * une soirée plus longue ou plus courte que la formule garde les mêmes proportions (arrondi à 5 min).
     */
    /** La formule vendue pour cet horaire : celle qui recouvre le plus l'horaire du contrat (null si aucune ne le touche). */
    private function formuleDe(?int $debut, ?int $fin): ?object
    {
        if ($debut === null) {
            return null;
        }
        $fin ??= $debut + 60;
        $hh = fn (int $m) => sprintf('%02d:%02d', intdiv($m, 60) % 24, $m % 60);

        return $this->grille->formulePour($hh(min($debut, 1439)), $fin >= 1440 ? '23:59' : $hh($fin));
    }

    private function etapesSalle(?int $debut, ?int $fin, ?object $formule): array
    {
        if ($debut === null || $fin === null || $formule === null) {
            return [];
        }
        $etapes = $formule ? $this->grille->etapes()->get($formule->id, collect()) : collect();
        $fd = self::minutes($formule?->heure_debut);
        $ff = self::fin($fd, $formule?->heure_fin);
        if ($etapes->isEmpty() || $fd === null || $ff === null || $ff <= $fd) {
            return [];
        }
        $echelle = ($fin - $debut) / ($ff - $fd);
        $place = fn (int $m) => $debut + (int) (round(($m - $fd) * $echelle / 5) * 5);

        return $etapes->map(function ($e) use ($place) {
            $a = self::minutes($e->heure_debut);
            $b = self::fin($a, $e->heure_fin);
            if ($a === null || $b === null) {
                return null;
            }

            return $this->bloc($place($a), $place($b), (string) $e->nom, 'etape');
        })->filter()->values()
            ->map(fn ($b, $i) => $b + ['couleur' => self::COULEURS_ETAPES[$i % count(self::COULEURS_ETAPES)]])->all();
    }

    /**
     * Phases de la soirée pour la distribution des entrées : les étapes de la formule vendue (dîner, début, milieu,
     * fin de soirée…), ramenées à l'horaire du contrat. Formule sans étapes : une seule phase à son nom (« Réception »…) ;
     * aucune formule pour cet horaire : une seule phase « Événement ». Rien n'est inventé.
     * Sans horaire, la phase n'a pas d'heures (debut / fin null).
     *
     * @return list<array{nom: string, debut: ?int, fin: ?int}>
     */
    public function phases(Reservation $contrat): array
    {
        $debut = self::minutes($contrat->heure_debut);
        $fin = self::fin($debut, $contrat->heure_fin);

        $formule = $this->formuleDe($debut, $fin);

        return $this->phasesDe($debut, $fin, $this->etapesSalle($debut, $fin, $formule), $formule);
    }

    private function phasesDe(?int $debut, ?int $fin, array $etapes, ?object $formule): array
    {
        if ($etapes) {
            return array_map(fn ($b) => ['nom' => $b['titre'], 'debut' => $b['debut'], 'fin' => $b['fin']], $etapes);
        }

        return [['nom' => trim((string) $formule?->nom) ?: 'Événement', 'debut' => $fin !== null ? $debut : null, 'fin' => $debut !== null ? $fin : null]];
    }

    /**
     * Entrées du couple d'après leur distribution : dans chaque phase, les étapes se partagent la durée de la phase
     * dans l'ordre ; les entrées d'une même étape (en parallèle) sont l'une sous l'autre (« piste »).
     * Les entrées pas encore prévues sont listées à part (« sans_heure »).
     *
     * @param  list<array{nom: string, debut: ?int, fin: ?int}>  $phases
     */
    private function entrees(Reservation $contrat, array $phases): ?array
    {
        $liste = DB::table('reservation_entrees')->where('id_reservation', $contrat->id)->orderBy('id')->get()->keyBy('id');
        if ($liste->isEmpty()) {
            return null;
        }
        $texte = fn ($e, ?string $quantite = null) => trim((trim((string) $quantite) ?: trim((string) $e->quantite)).' '.trim((string) $e->nature));
        $plan = DistributionEntrees::planDe($phases, $liste,
            DB::table('reservation_distributions')->where('id_reservation', $contrat->id)->orderBy('ordre')->orderBy('id')->get());
        $prevues = [];
        $blocs = [];
        foreach ($phases as $p => $phase) {
            $etapes = $plan[$p] ?? [];
            if (! $etapes || $phase['debut'] === null || $phase['fin'] === null) {
                continue;
            }
            $part = ($phase['fin'] - $phase['debut']) / count($etapes);
            foreach (array_values($etapes) as $k => $ensemble) {
                foreach (array_values($ensemble) as $piste => $d) {
                    $prevues[(int) $d['entree']] = true;
                    $blocs[] = $this->bloc($phase['debut'] + (int) round($k * $part), $phase['debut'] + (int) round(($k + 1) * $part),
                        $texte($liste[(int) $d['entree']], $d['quantite']), 'entree_couple') + ['piste' => $piste, 'phase' => $phase['nom']];
                }
            }
        }
        $sansHeure = $liste->reject(fn ($e) => isset($prevues[$e->id]))->map(fn ($e) => $texte($e))->values()->all();
        $ligne = $this->ligne('entrees', 'Entrées du couple', 'bi-box-seam', $liste->count().' entrée'.($liste->count() > 1 ? 's' : ''), $blocs);
        $ligne['sans_heure'] = $sansHeure;
        $ligne['pistes'] = $blocs ? max(array_column($blocs, 'piste')) + 1 : 1;

        return $ligne;
    }

    /** Minutes → « 21:30 » (01:30 après minuit). */
    public static function heure(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
    }

    private function bloc(int $debut, ?int $fin, string $titre, string $type, bool $approx = false): array
    {
        return ['debut' => $debut, 'fin' => $fin ?? $debut + self::DUREE_DEFAUT, 'titre' => $titre, 'type' => $type, 'approx' => $approx];
    }

    private function ligne(string $service, string $libelle, string $icone, string $detail, array $blocs): array
    {
        [$couleur, $fond] = self::COULEURS[$service];

        return ['service' => $service, 'libelle' => $libelle, 'icone' => $icone, 'couleur' => $couleur, 'fond' => $fond, 'detail' => $detail,
            'blocs' => collect($blocs)->sortBy('debut')->values()->all()];
    }
}
