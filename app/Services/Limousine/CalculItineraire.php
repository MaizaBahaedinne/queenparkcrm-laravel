<?php

namespace App\Services\Limousine;

use App\Support\TrajetLimousine;
use App\Support\Tunisie;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Itinéraire de la limousine : distance (km) et durée.
 *  - aller  : Queen Park → étapes (chaque arrêt compte jusqu'à 30 min) → arrivée → Queen Park ;
 *  - retour : Queen Park → salle (heure de départ du transfert) → lieu du retour → Queen Park.
 * Les trajets depuis et vers Queen Park sont comptés mais jamais affichés comme des étapes.
 *
 * Position d'un lieu : son point sur la carte, sinon sa ville (OpenStreetMap), sinon le centre du gouvernorat.
 * Distance par la route avec OSRM ; sans réponse, estimation (vol d'oiseau × détour, vitesse moyenne).
 * Seules des coordonnées et des noms de villes sont envoyés : jamais le nom ni l'adresse du client.
 */
class CalculItineraire
{
    /**
     * @param  string|null  $coordsArrivee  position imposée de l'arrivée (salle de Queen Park), sinon celle du lieu d'arrivée
     * @return array{complet: bool, manquants: list<string>, aller: ?array, retour: ?array, km: float, minutes: int, estime: bool, approx: bool}
     */
    public function calculer(TrajetLimousine $t, ?string $coordsArrivee = null, ?string $heureDepart = null): array
    {
        $qp = (string) config('queenpark.limousine.itineraire.queen_park');
        $manquants = [];
        $approx = false;

        $points = [];
        foreach ($t->etapes as $i => $e) {
            if (trim($e['nom'] ?? '') === '' && trim($e['ville'] ?? '') === '') {
                continue;
            }
            $p = $this->localiser($e);
            if ($p === null) {
                $manquants[] = 'étape '.($i + 1);

                continue;
            }
            $approx = $approx || $p['approx'];
            $points[] = $p['coords'];
        }
        if ($points === [] && $manquants === []) {
            $manquants[] = 'première étape';
        }

        $arrivee = $coordsArrivee;
        if ($arrivee === null) {
            if (str_contains(mb_strtolower($t->arrivee), 'queen park')) {
                $arrivee = $qp;
            } elseif ($p = $this->localiser($t->arriveeLieu + ['nom' => $t->arrivee])) {
                $arrivee = $p['coords'];
                $approx = $approx || $p['approx'];
            } else {
                $manquants[] = 'arrivée';
            }
        }

        $retour = null;
        if ($t->aRetour) {
            $p = $this->localiser($t->retour);
            if ($p === null) {
                $manquants[] = 'lieu du retour';
            } else {
                $retour = $p['coords'];
                $approx = $approx || $p['approx'];
            }
        }

        $vide = ['complet' => false, 'manquants' => $manquants, 'aller' => null, 'retour' => null, 'km' => 0.0, 'minutes' => 0, 'estime' => false, 'approx' => $approx];
        if ($manquants !== []) {
            return $vide;
        }

        $estime = false;
        $route = $this->route([$qp, ...$points, $arrivee, $qp]);
        $estime = $estime || $route['estime'];
        $arrets = count($points) * (int) config('queenpark.limousine.itineraire.arret_minutes');
        // L'heure de la réservation est la prise en charge au 1er point : la voiture quitte Queen Park avant (trajet d'approche).
        [$approche, $rentree] = [$route['legs'][0] ?? 0, count($route['legs']) > 1 ? end($route['legs']) : 0];
        $aller = [
            'km' => $route['km'], 'conduite' => $route['minutes'], 'arrets' => $arrets, 'nb_arrets' => count($points),
            'total' => $route['minutes'] + $arrets, 'cortege' => max(0, $route['minutes'] - $approche - $rentree) + $arrets,
            'prise_en_charge' => $this->heure($heureDepart), 'depart' => $this->ajouter($heureDepart, -$approche),
            'arrivee' => $this->ajouter($heureDepart, max(0, $route['minutes'] - $approche - $rentree) + $arrets),
            'fin' => $this->ajouter($heureDepart, $route['minutes'] - $approche + $arrets),
        ];

        $leRetour = null;
        if ($t->aRetour) {
            $route = $this->route([$qp, $arrivee, $retour, $qp]);
            $estime = $estime || $route['estime'];
            // l'heure du transfert est le départ de la salle avec les mariés
            [$approche, $rentree] = [$route['legs'][0] ?? 0, count($route['legs']) > 1 ? end($route['legs']) : 0];
            $leRetour = [
                'km' => $route['km'], 'conduite' => $route['minutes'], 'arrets' => 0, 'nb_arrets' => 0, 'total' => $route['minutes'],
                'cortege' => max(0, $route['minutes'] - $approche - $rentree),
                'prise_en_charge' => $this->heure($t->heureTransfert), 'depart' => $this->ajouter($t->heureTransfert, -$approche),
                'arrivee' => $this->ajouter($t->heureTransfert, max(0, $route['minutes'] - $approche - $rentree)),
                'fin' => $this->ajouter($t->heureTransfert, $route['minutes'] - $approche),
            ];
        }

        return [
            'complet' => true, 'manquants' => [],
            'aller' => $aller, 'retour' => $leRetour,
            'km' => round($aller['km'] + ($leRetour['km'] ?? 0), 1),
            'minutes' => $aller['total'] + ($leRetour['total'] ?? 0),
            'estime' => $estime, 'approx' => $approx,
        ];
    }

    /**
     * 🗺 Itinéraire à dessiner sur la carte de la fiche : chaque point avec son heure d'arrivée estimée (et de départ après l'arrêt),
     * chaque tronçon avec son tracé par la route, sa durée et sa distance.
     *  - aller : départ de Queen Park à l'heure de la réservation → étapes (arrêt compté à chacune) → arrivée ;
     *  - retour : départ de la salle à l'heure du transfert → lieu du retour.
     * Le trajet à vide vers Queen Park après la course n'est pas dessiné.
     *
     * @return array{complet: bool, manquants: list<string>, points: list<array>, troncons: list<array>, estime: bool, approx: bool}
     */
    public function carte(TrajetLimousine $t, ?string $coordsArrivee = null, ?string $heureDepart = null): array
    {
        $qp = (string) config('queenpark.limousine.itineraire.queen_park');
        $arret = (int) config('queenpark.limousine.itineraire.arret_minutes');
        $manquants = [];
        $approx = false;
        $points = [['type' => 'depart', 'nom' => 'Départ de Queen Park', 'coords' => $qp, 'approx' => false]];

        foreach ($t->etapes as $i => $e) {
            if (trim($e['nom'] ?? '') === '' && trim($e['ville'] ?? '') === '') {
                continue;
            }
            if (! $p = $this->localiser($e)) {
                $manquants[] = 'étape '.($i + 1);

                continue;
            }
            $approx = $approx || $p['approx'];
            $points[] = ['type' => 'etape', 'index' => $i, 'nom' => trim($e['nom'] ?? '') ?: trim($e['ville'] ?? ''), 'coords' => $p['coords'], 'approx' => $p['approx']];
        }
        if (count($points) === 1 && $manquants === []) {
            $manquants[] = 'première étape';
        }

        $arrivee = $coordsArrivee === null ? null : ['coords' => $coordsArrivee, 'approx' => false];
        if ($arrivee === null) {
            $arrivee = str_contains(mb_strtolower($t->arrivee), 'queen park') ? ['coords' => $qp, 'approx' => false] : $this->localiser($t->arriveeLieu + ['nom' => $t->arrivee]);
        }
        if ($arrivee === null) {
            $manquants[] = 'arrivée';
        } else {
            $approx = $approx || $arrivee['approx'];
            $points[] = ['type' => 'arrivee', 'nom' => 'Arrivée : '.($t->arrivee ?: 'Queen Park'), 'coords' => $arrivee['coords'], 'approx' => $arrivee['approx']];
        }

        $retour = null;
        if ($t->aRetour && $arrivee !== null) {
            $retour = $this->localiser($t->retour);
            if ($retour === null) {
                $manquants[] = 'lieu du retour';
            }
        }
        if ($manquants !== []) {
            return ['complet' => false, 'manquants' => $manquants, 'points' => [], 'troncons' => [], 'estime' => false, 'approx' => $approx];
        }

        // aller, tronçon par tronçon
        $route = $this->traces(array_column($points, 'coords'));
        $estime = $route['estime'];
        $troncons = [];
        // l'heure de la réservation = prise en charge au 1er point ; départ de Queen Park avant, le temps de l'approche
        $prise = $this->enMinutes($heureDepart);
        $horloge = $prise === null ? null : $prise - $route['legs'][0]['minutes'];
        $points[0]['depart'] = self::horloge($horloge);
        for ($k = 1; $k < count($points); $k++) {
            $leg = $route['legs'][$k - 1];
            $troncons[] = $leg + ['groupe' => $k === 1 ? 'approche' : 'aller', 'libelle' => self::libelleTroncon($leg),
                'couleur' => $k === 1 ? self::GRIS_APPROCHE : self::COULEURS_TRONCONS[($k - 2) % count(self::COULEURS_TRONCONS)]];
            $horloge = $horloge === null ? null : $horloge + $leg['minutes'];
            $points[$k]['arrivee'] = self::horloge($horloge);
            $points[$k]['trajet'] = self::libelleTroncon($leg);
            if ($points[$k]['type'] === 'etape') {
                $horloge = $horloge === null ? null : $horloge + $arret;
                $points[$k]['depart'] = self::horloge($horloge);
            }
        }

        if ($retour !== null) {
            $leg = $this->traces([$arrivee['coords'], $retour['coords']])['legs'][0] ?? null;
            if ($leg) {
                $estime = $estime || $leg['estime'];
                $approx = $approx || $retour['approx'];
                $depart = $this->enMinutes($t->heureTransfert);
                $points[count($points) - 1]['transfert'] = self::horloge($depart);
                $troncons[] = $leg + ['groupe' => 'retour', 'libelle' => self::libelleTroncon($leg), 'couleur' => self::COULEUR_RETOUR];
                $points[] = ['type' => 'retour', 'nom' => 'Retour : '.($t->retour['nom'] ?: 'à préciser'), 'coords' => $retour['coords'], 'approx' => $retour['approx'],
                    'arrivee' => self::horloge($depart === null ? null : $depart + $leg['minutes']), 'trajet' => self::libelleTroncon($leg)];
            }
        }

        foreach ($points as $k => &$p) {
            // couleur du tronçon qui arrive à ce point (rappelée dans la liste de la fiche)
            $p['couleur'] = $k === 0 ? null : $troncons[$k - 1]['couleur'] ?? null;
            [$p['lat'], $p['lng']] = array_map('floatval', explode(',', $p['coords']));
            $p += ['arrivee' => null, 'depart' => null, 'transfert' => null, 'trajet' => null, 'index' => null];
        }
        unset($p);
        foreach ($troncons as &$tr) {
            unset($tr['estime']);
        }
        unset($tr);

        return ['complet' => true, 'manquants' => [], 'points' => $points, 'troncons' => $troncons, 'estime' => $estime, 'approx' => $approx];
    }

    /** Une couleur par tronçon du cortège (bien distinctes, pour suivre les tracés qui se superposent). */
    public const COULEURS_TRONCONS = ['#7c3aed', '#db2777', '#ea580c', '#16a34a', '#0891b2', '#ca8a04', '#4f46e5', '#be123c'];

    public const GRIS_APPROCHE = '#9ca3af';

    public const COULEUR_RETOUR = '#0284c7';

    /** « 25 min · 18,4 km » */
    private static function libelleTroncon(array $leg): string
    {
        return self::duree((int) $leg['minutes']).' · '.number_format((float) $leg['km'], 1, ',', ' ').' km';
    }

    private function enMinutes(?string $h): ?int
    {
        $h = $this->heure($h);

        return $h === null || $h === '00:00' ? null : (int) substr($h, 0, 2) * 60 + (int) substr($h, 3, 2);
    }

    private static function horloge(?int $minutes): ?string
    {
        if ($minutes === null) {
            return null;
        }
        $minutes = (($minutes % 1440) + 1440) % 1440;

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Tracé par la route de chaque tronçon (OSRM), sinon lignes droites à la vitesse moyenne.
     *
     * @param  list<string>  $points  « lat,lng »
     * @return array{legs: list<array{km: float, minutes: int, trace: list<array{0: float, 1: float}>, estime: bool}>, estime: bool}
     */
    private function traces(array $points): array
    {
        $url = rtrim((string) config('queenpark.limousine.itineraire.osrm_url'), '/');
        if ($url !== '') {
            $chemin = implode(';', array_map(function ($p) {
                [$lat, $lng] = explode(',', $p);

                return ((float) $lng).','.((float) $lat);
            }, $points));
            $cle = 'itineraire:carte2:'.md5($chemin);
            if ($trouve = Cache::get($cle)) {
                return $trouve;
            }
            try {
                $r = Http::timeout(6)->withHeaders(['User-Agent' => 'QueenPark-CRM/1.0'])
                    ->get($url.'/route/v1/driving/'.$chemin, ['overview' => 'false', 'steps' => 'true', 'geometries' => 'geojson']);
                $route = $r->successful() && $r->json('code') === 'Ok' ? $r->json('routes.0') : null;
                if ($route && count($route['legs'] ?? []) === count($points) - 1) {
                    $legs = [];
                    foreach ($route['legs'] as $leg) {
                        $trace = [];
                        foreach ($leg['steps'] ?? [] as $s) {
                            foreach ($s['geometry']['coordinates'] ?? [] as $c) {
                                $pt = [round((float) $c[1], 5), round((float) $c[0], 5)];
                                if ($trace === [] || end($trace) !== $pt) {
                                    $trace[] = $pt;
                                }
                            }
                        }
                        $legs[] = ['km' => round($leg['distance'] / 1000, 1), 'minutes' => (int) round($leg['duration'] / 60), 'trace' => $trace, 'estime' => false];
                    }
                    $resultat = ['legs' => $legs, 'estime' => false];
                    Cache::put($cle, $resultat, now()->addDays(30));

                    return $resultat;
                }
            } catch (Throwable) {
                // lignes droites ci-dessous
            }
        }

        $legs = [];
        for ($i = 1; $i < count($points); $i++) {
            $e = $this->estimation([$points[$i - 1], $points[$i]]);
            $legs[] = ['km' => $e['km'], 'minutes' => $e['legs'][0], 'estime' => true,
                'trace' => array_map(fn ($p) => array_map(fn ($v) => round((float) $v, 5), explode(',', $p)), [$points[$i - 1], $points[$i]])];
        }

        return ['legs' => $legs, 'estime' => true];
    }

    /** Résumé gardé dans la réservation (options_choisies.itineraire). */
    public function resume(array $calcul): ?array
    {
        if (! $calcul['complet']) {
            return null;
        }

        return [
            'km' => $calcul['km'], 'minutes' => $calcul['minutes'],
            'aller_km' => $calcul['aller']['km'], 'aller_minutes' => $calcul['aller']['total'], 'arrets' => $calcul['aller']['nb_arrets'],
            'cortege_minutes' => $calcul['aller']['cortege'], 'retour_trajet_minutes' => $calcul['retour']['cortege'] ?? null,
            'retour_km' => $calcul['retour']['km'] ?? null, 'retour_minutes' => $calcul['retour']['total'] ?? null,
            'estime' => $calcul['estime'] || $calcul['approx'], 'calcule_le' => now()->toDateTimeString(),
        ];
    }

    /** 95 → « 1 h 35 min » */
    public static function duree(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h > 0 ? $h.' '.__('h').($m ? ' '.str_pad((string) $m, 2, '0', STR_PAD_LEFT).' '.__('min') : '') : $m.' '.__('min');
    }

    /**
     * @param  array<string, string>  $lieu  coords, ville, gouvernorat
     * @return array{coords: string, approx: bool}|null
     */
    public function localiser(array $lieu): ?array
    {
        $z = $this->zone($lieu);

        return $z ? ['coords' => $z['coords'], 'approx' => $z['niveau'] !== 'point'] : null;
    }

    /** Rayon (m) de la zone affichée quand le lieu n'a pas de point précis. */
    public const RAYON_ZONE = ['point' => 0, 'ville' => 1000, 'gouvernorat' => 8000];

    /**
     * Où montrer un lieu sur la carte : son point s'il en a un, sinon sa zone géographique —
     * la ville (OpenStreetMap), sinon le centre du gouvernorat. Sans ville ni gouvernorat saisis,
     * on les cherche dans le nom et l'adresse du lieu (« Coiffeur La Marsa »).
     *
     * @param  array<string, string>  $lieu  nom, coords, adresse, ville, gouvernorat
     * @return array{coords: string, niveau: string, zone: string, rayon: int, contour: list<array{0: float, 1: float}>, ville: string, gouvernorat: string}|null
     */
    public function zone(array $lieu): ?array
    {
        $coords = (string) ($lieu['coords'] ?? '');
        if (Tunisie::contient($coords)) {
            return ['coords' => $coords, 'niveau' => 'point', 'zone' => '', 'rayon' => 0, 'contour' => [], 'ville' => '', 'gouvernorat' => ''];
        }
        $gouvernorat = (string) ($lieu['gouvernorat'] ?? '');
        $ville = (string) ($lieu['ville'] ?? '');
        if (Tunisie::centre($gouvernorat) === null) {
            $devine = Tunisie::devinerLieu(trim(($lieu['nom'] ?? '').' '.($lieu['adresse'] ?? '').' '.$ville));
            [$gouvernorat, $ville] = [$devine['gouvernorat'] ?? '', $devine['ville'] ?? ''];
        }
        $valide = $ville !== '' && Tunisie::villeValide($gouvernorat, $ville);
        // la ville seule (son contour), pas les villes voisines
        if ($valide && ($v = Tunisie::zoneVille($gouvernorat, $ville))) {
            return ['coords' => $v['centre'], 'niveau' => 'ville', 'zone' => $ville.' ('.$gouvernorat.')', 'rayon' => $v['rayon'], 'contour' => $v['contour'], 'ville' => $ville, 'gouvernorat' => $gouvernorat];
        }
        if ($valide && ($c = $this->geocoder($ville, $gouvernorat))) {
            return ['coords' => $c, 'niveau' => 'ville', 'zone' => $ville.' ('.$gouvernorat.')', 'rayon' => self::RAYON_ZONE['ville'], 'contour' => [], 'ville' => $ville, 'gouvernorat' => $gouvernorat];
        }
        if ($c = Tunisie::centre($gouvernorat)) {
            return ['coords' => $c, 'niveau' => 'gouvernorat', 'zone' => ($ville !== '' ? $ville.', ' : '').__('gouvernorat de').' '.$gouvernorat, 'rayon' => self::RAYON_ZONE['gouvernorat'], 'contour' => [], 'ville' => $ville, 'gouvernorat' => $gouvernorat];
        }

        return null;
    }

    /**
     * La position est-elle arrivée au lieu ? À moins de $rayonKm de son point, ou, pour un lieu sans point précis,
     * dans sa zone : à l'intérieur du contour de la ville, sinon dans le cercle de la zone.
     *
     * @param  array{coords: string, rayon?: int, contour?: list<array{0: float, 1: float}>}  $lieu
     */
    public static function dansLaZone(string $ici, array $lieu, float $rayonKm): bool
    {
        if (self::distanceKm($ici, $lieu['coords']) <= $rayonKm) {
            return true;
        }
        if ($contour = $lieu['contour'] ?? []) {
            [$y, $x] = array_map('floatval', explode(',', $ici));
            $dedans = false;
            for ($i = 0, $j = count($contour) - 1; $i < count($contour); $j = $i++) {
                [$yi, $xi] = $contour[$i];
                [$yj, $xj] = $contour[$j];
                if (($yi > $y) !== ($yj > $y) && $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi) {
                    $dedans = ! $dedans;
                }
            }

            return $dedans;
        }

        return self::distanceKm($ici, $lieu['coords']) * 1000 <= ($lieu['rayon'] ?? 0);
    }

    /** Centre d'une ville (OpenStreetMap), gardé en cache. */
    private function geocoder(string $ville, string $gouvernorat): ?string
    {
        $url = rtrim((string) config('queenpark.limousine.itineraire.geocodage_url'), '/');
        if ($url === '') {
            return null;
        }
        $cle = 'itineraire:ville:'.md5($ville.'|'.$gouvernorat);
        if (Cache::has($cle)) {
            return Cache::get($cle) ?: null;
        }
        try {
            $r = Http::timeout(5)->withHeaders(['User-Agent' => 'QueenPark-CRM/1.0'])->get($url.'/search', [
                'q' => $ville.', '.$gouvernorat.', Tunisie', 'format' => 'json', 'limit' => 1, 'countrycodes' => 'tn',
            ]);
            $premier = $r->successful() ? ($r->json()[0] ?? null) : null;
        } catch (Throwable) {
            Cache::put($cle, '', now()->addMinutes(10)); // service injoignable : nouvel essai dans 10 min (la carte ne doit pas attendre à chaque fois)

            return null;
        }
        $coords = $premier ? sprintf('%.6f,%.6f', (float) $premier['lat'], (float) $premier['lon']) : '';
        $coords = Tunisie::contient($coords) ? $coords : '';
        Cache::forever($cle, $coords);

        return $coords ?: null;
    }

    /**
     * @param  list<string>  $points  « lat,lng »
     * @return array{km: float, minutes: int, estime: bool}
     */
    /**
     * Distance et durée par la route entre deux points (suivi en direct : position arrondie à ~100 m pour réutiliser le cache).
     *
     * @return array{km: float, minutes: int, estime: bool}
     */
    public function entre(string $de, string $vers): array
    {
        [$lat, $lng] = array_map('floatval', explode(',', $de));

        return $this->route([round($lat, 3).','.round($lng, 3), $vers]);
    }

    /** Distance à vol d'oiseau en km. */
    public static function distanceKm(string $a, string $b): float
    {
        [$lat1, $lng1] = array_map('deg2rad', array_map('floatval', explode(',', $a)));
        [$lat2, $lng2] = array_map('deg2rad', array_map('floatval', explode(',', $b)));
        $h = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lng2 - $lng1) / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($h)));
    }

    private function route(array $points): array
    {
        $url = rtrim((string) config('queenpark.limousine.itineraire.osrm_url'), '/');
        if ($url !== '') {
            $chemin = implode(';', array_map(function ($p) {
                [$lat, $lng] = explode(',', $p);

                return ((float) $lng).','.((float) $lat);
            }, $points));
            $cle = 'itineraire:route2:'.md5($chemin);
            if ($trouve = Cache::get($cle)) {
                return $trouve;
            }
            try {
                $r = Http::timeout(6)->withHeaders(['User-Agent' => 'QueenPark-CRM/1.0'])->get($url.'/route/v1/driving/'.$chemin, ['overview' => 'false']);
                $route = $r->successful() && $r->json('code') === 'Ok' ? $r->json('routes.0') : null;
                if ($route) {
                    $resultat = ['km' => round($route['distance'] / 1000, 1), 'minutes' => (int) ceil($route['duration'] / 60), 'estime' => false,
                        'legs' => array_map(fn ($l) => (int) round($l['duration'] / 60), $route['legs'] ?? [])];
                    Cache::put($cle, $resultat, now()->addDays(30));

                    return $resultat;
                }
            } catch (Throwable) {
                // estimation ci-dessous
            }
        }

        return $this->estimation($points);
    }

    /** Vol d'oiseau × détour, à la vitesse moyenne. */
    private function estimation(array $points): array
    {
        $km = 0.0;
        for ($i = 1; $i < count($points); $i++) {
            $km += $this->volOiseau($points[$i - 1], $points[$i]);
        }
        $km *= (float) config('queenpark.limousine.itineraire.facteur_detour');

        $vitesse = (float) config('queenpark.limousine.itineraire.vitesse_kmh');
        $detour = (float) config('queenpark.limousine.itineraire.facteur_detour');
        $legs = [];
        for ($i = 1; $i < count($points); $i++) {
            $legs[] = (int) round($this->volOiseau($points[$i - 1], $points[$i]) * $detour / $vitesse * 60);
        }

        return ['km' => round($km, 1), 'minutes' => (int) ceil($km / $vitesse * 60), 'estime' => true, 'legs' => $legs];
    }

    private function volOiseau(string $a, string $b): float
    {
        [$lat1, $lng1] = array_map('deg2rad', array_map('floatval', explode(',', $a)));
        [$lat2, $lng2] = array_map('deg2rad', array_map('floatval', explode(',', $b)));
        $h = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lng2 - $lng1) / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($h)));
    }

    private function heure(?string $h): ?string
    {
        return $h && preg_match('/^\d{2}:\d{2}/', $h) ? substr($h, 0, 5) : null;
    }

    private function ajouter(?string $h, int $minutes): ?string
    {
        return ($h = $this->heure($h)) ? Carbon::createFromFormat('H:i', $h)->addMinutes($minutes)->format('H:i') : null;
    }
}
