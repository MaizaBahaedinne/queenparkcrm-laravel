<?php

namespace App\Services\Limousine;

use App\Models\Reservation;
use App\Support\TrajetLimousine;
use App\Support\Tunisie;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * 🚘 Course de la limousine en direct, comme une course Uber / Bolt, vue par le chauffeur :
 *  1. préparation : le chauffeur appelle le client et confirme le point de prise en charge ;
 *  2. en route : itinéraire jusqu'au prochain point (instructions en français), heure d'arrivée estimée à chaque point ;
 *     à chaque point : « Je suis arrivé » (attente du client), puis « Client à bord, repartir » ;
 *  3. terminée.
 *
 * Le client peut partager sa position en direct par un lien secret (envoyé par le chauffeur sur WhatsApp) :
 * le chauffeur la voit sur sa carte pour vérifier qu'il attend à la bonne adresse.
 *
 * Tout est gardé en cache, jamais en base : les positions disparaissent 12 h après la dernière mise à jour.
 * Seules des coordonnées partent vers le calcul d'itinéraire (OSRM) : jamais le nom ni l'adresse du client.
 */
final class Course
{
    public const HEURES = 12;

    /** Position du client plus vieille que ça : plus affichée comme « en direct ». */
    public const POSITION_MINUTES = 3;

    /**
     * Courses du jour pour le chauffeur : réservations d'aujourd'hui, et celles d'hier dont le retour n'est pas fini.
     *
     * @return Collection<int, Reservation>
     */
    public static function duJour(): Collection
    {
        return Reservation::query()->deType('limousine')->actives()->with(['contratSalle.salle'])
            ->whereBetween('date_reservation', [today()->subDay()->toDateString(), today()->toDateString()])
            ->orderBy('date_reservation')->orderBy('heure_debut')->get()
            ->filter(fn (Reservation $r) => $r->date_reservation->isToday() || now()->lt(SuiviGps::fenetre($r)[1]))
            ->values();
    }

    /**
     * Points de la course dans l'ordre : étapes (prise en charge…), arrivée à la salle, puis le retour.
     * Un lieu sans point précis est placé dans sa zone géographique (ville, sinon gouvernorat) : approx = true,
     * rayon de la zone en mètres ; sans zone connue non plus, coords = ''.
     *
     * @return list<array{nom: string, libelle: string, coords: string, approx: bool, zone: string, rayon: int, type: string, cible: string, index: int, arret: bool}>
     */
    public static function points(Reservation $r): array
    {
        $t = TrajetLimousine::depuis($r);
        $calcul = app(CalculItineraire::class);
        $points = [];
        // le détail du lieu, s'il dit autre chose que le nom (« Coiffeur / Coiffeuse — Rue X »)
        $detail = fn (string $nom, string $libelle) => mb_strtolower(trim($libelle)) === mb_strtolower(trim($nom)) ? '' : $libelle;
        $place = function (array $lieu) use ($calcul): array {
            $z = $calcul->zone($lieu);

            return $z ? ['coords' => $z['coords'], 'approx' => $z['niveau'] !== 'point', 'zone' => $z['zone'], 'rayon' => $z['rayon'], 'contour' => $z['contour']]
                : ['coords' => '', 'approx' => false, 'zone' => '', 'rayon' => 0, 'contour' => []];
        };
        foreach ($t->etapes as $i => $e) {
            if ($e['nom'] === '') {
                continue;
            }
            $points[] = ['nom' => $e['nom'], 'libelle' => $detail($e['nom'], TrajetLimousine::libelle($e))] + $place($e) + [
                'type' => $i === 0 ? 'prise_en_charge' : 'etape', 'cible' => 'etape', 'index' => $i, 'arret' => true,
            ];
        }
        $nomArrivee = $t->arrivee ?: ($r->contratSalle?->salle?->nom ?: 'Queen Park');
        $lieuArrivee = ($t->arriveeLieu['coords'] ?? '') === '' && $t->lienArrivee() !== null
            ? ['coords' => (string) config('queenpark.limousine.itineraire.queen_park')] // arrivée dans une de nos salles
            : $t->arriveeLieu + ['nom' => $t->arrivee];
        $points[] = ['nom' => $nomArrivee, 'libelle' => __('Arrivée à la fête')] + $place($lieuArrivee) + [
            'type' => 'arrivee', 'cible' => 'arrivee', 'index' => 0, 'arret' => false,
        ];
        if ($t->aRetour && $t->retour['nom'] !== '') {
            $points[] = ['nom' => $t->retour['nom'], 'libelle' => __('Retour des mariés').($t->heureTransfert ? ' · '.__('départ à :heure', ['heure' => $t->heureTransfert]) : '')] + $place($t->retour) + [
                'type' => 'retour', 'cible' => 'retour', 'index' => 0, 'arret' => false,
            ];
        }

        return $points;
    }

    // ── État de la course ─────────────────────────────────────────────────────────────

    /**
     * @return array{etape: string, point: int, sur_place: ?string, confirme_a: ?string, demarre_a: ?string, termine_a: ?string, jeton: ?string, chauffeur: ?array, client: ?array}
     */
    public function etat(Reservation $r): array
    {
        // les positions ont leur propre clé : un envoi GPS ne peut pas écraser « Démarrer » (requêtes simultanées)
        return [
            'chauffeur' => Cache::get(self::cle($r->id).':chauffeur'),
            'client' => Cache::get(self::cle($r->id).':client'),
        ] + (Cache::get(self::cle($r->id)) ?? []) + [
            'etape' => 'preparation', 'point' => 0, 'sur_place' => null,
            'confirme_a' => null, 'demarre_a' => null, 'termine_a' => null, 'jeton' => null,
        ];
    }

    private function garder(Reservation $r, array $etat): array
    {
        Cache::put(self::cle($r->id), array_diff_key($etat, ['chauffeur' => 0, 'client' => 0]), now()->addHours(self::HEURES));

        return $etat;
    }

    /** Le chauffeur a appelé le client : le point de prise en charge est vérifié. */
    public function confirmerPoint(Reservation $r): array
    {
        $e = $this->etat($r);
        if ($e['etape'] === 'preparation') {
            $e['confirme_a'] = now()->format('H:i');
        }

        return $this->garder($r, $e);
    }

    public function demarrer(Reservation $r): array
    {
        $e = $this->etat($r);
        // seulement après l'appel au client (point de prise en charge vérifié)
        if ($e['etape'] === 'preparation' && $e['confirme_a']) {
            $e = ['etape' => 'en_route', 'point' => 0, 'sur_place' => null, 'demarre_a' => now()->format('H:i')] + $e;
        }

        return $this->garder($r, $e);
    }

    /** « Je suis arrivé » au point en cours : début de l'attente. */
    public function arrive(Reservation $r): array
    {
        $e = $this->etat($r);
        if ($e['etape'] === 'en_route' && $e['sur_place'] === null) {
            $e['sur_place'] = now()->toIso8601String();
        }

        return $this->garder($r, $e);
    }

    /** « Client à bord, repartir » : point suivant, ou fin de la course après le dernier. */
    public function repartir(Reservation $r): array
    {
        $e = $this->etat($r);
        if ($e['etape'] !== 'en_route') {
            return $e;
        }
        $e['sur_place'] = null;
        $e['point']++;
        if ($e['point'] >= count(self::points($r))) {
            $e['etape'] = 'termine';
            $e['termine_a'] = now()->format('H:i');
        }

        return $this->garder($r, $e);
    }

    public function terminer(Reservation $r): array
    {
        $e = $this->etat($r);
        if ($e['etape'] !== 'termine') {
            $e = ['etape' => 'termine', 'sur_place' => null, 'termine_a' => now()->format('H:i')] + $e;
        }

        return $this->garder($r, $e);
    }

    /** Retour à la préparation (course démarrée par erreur). Les positions sont gardées. */
    public function reprendre(Reservation $r): array
    {
        $e = $this->etat($r);

        return $this->garder($r, ['etape' => 'preparation', 'point' => 0, 'sur_place' => null, 'demarre_a' => null, 'termine_a' => null] + $e);
    }

    /** Position du téléphone du chauffeur. */
    public function positionChauffeur(Reservation $r, float $lat, float $lng, ?float $precision = null, ?float $cap = null, ?float $vitesse = null): bool
    {
        if (! Tunisie::contient(sprintf('%.6f,%.6f', $lat, $lng))) {
            return false;
        }
        Cache::put(self::cle($r->id).':chauffeur', [
            'lat' => round($lat, 6), 'lng' => round($lng, 6), 'precision' => $precision !== null ? (int) round(min(max($precision, 0), 5000)) : null,
            'cap' => $cap !== null && $cap >= 0 && $cap <= 360 ? (int) round($cap) : null,
            'vitesse' => $vitesse !== null && $vitesse >= 0 ? (int) round(min($vitesse * 3.6, 250)) : null, 'a' => now()->toIso8601String(),
        ], now()->addHours(self::HEURES));

        return true;
    }

    // ── Partage de la position du client ─────────────────────────────────────────────────

    /** Lien secret du client pour partager sa position (créé une fois par course). */
    public function jeton(Reservation $r): string
    {
        $e = $this->etat($r);
        if (! $e['jeton'] || ! Cache::has(self::clePartage($e['jeton']))) {
            $e['jeton'] = Str::random(40);
            $this->garder($r, $e);
        }
        Cache::put(self::clePartage($e['jeton']), $r->id, now()->addHours(self::HEURES));

        return $e['jeton'];
    }

    /** Réservation d'un lien de partage encore valable (course non terminée depuis plus de 30 min). */
    public function reservationDuJeton(string $jeton): ?Reservation
    {
        if (! preg_match('/^[A-Za-z0-9]{40}$/', $jeton) || ! ($id = Cache::get(self::clePartage($jeton)))) {
            return null;
        }
        $r = Reservation::query()->deType('limousine')->actives()->find($id);
        $e = $r ? $this->etat($r) : null;
        if (! $r || ! $e || ! hash_equals((string) $e['jeton'], $jeton)) {
            return null;
        }

        return $r;
    }

    public function positionClient(Reservation $r, float $lat, float $lng, ?float $precision = null): bool
    {
        if (! Tunisie::contient(sprintf('%.6f,%.6f', $lat, $lng))) {
            return false;
        }
        Cache::put(self::cle($r->id).':client', ['lat' => round($lat, 6), 'lng' => round($lng, 6), 'precision' => $precision !== null ? (int) round(min(max($precision, 0), 5000)) : null, 'a' => now()->toIso8601String()], now()->addHours(self::HEURES));

        return true;
    }

    public function arreterPartage(Reservation $r): void
    {
        Cache::forget(self::cle($r->id).':client');
    }

    /** Position du client si elle est récente, sinon null. */
    public function clientEnDirect(array $etat): ?array
    {
        $c = $etat['client'] ?? null;
        if (! $c || Carbon::parse($c['a'])->lt(now()->subMinutes(self::POSITION_MINUTES))) {
            return null;
        }

        return $c + ['il_y_a' => Carbon::parse($c['a'])->diffInSeconds(now(), true)];
    }

    // ── Itinéraire ───────────────────────────────────────────────────────────────────

    /**
     * Itinéraire par la route depuis la position du chauffeur, jusqu'aux points suivants (tant qu'ils sont localisés) :
     * tracé, distance et durée de chaque tronçon, instructions (dans la langue de l'écran) du premier tronçon.
     *
     * @param  list<string>  $vers  « lat,lng »
     * @return array{trace: list<array{0: float, 1: float}>, troncons: list<array{km: float, minutes: int}>, instructions: list<array>, estime: bool}|null
     */
    public function itineraire(string $depuis, array $vers): ?array
    {
        if ($vers === [] || ! Tunisie::contient($depuis)) {
            return null;
        }
        $points = [$depuis, ...$vers];
        $url = rtrim((string) config('queenpark.limousine.itineraire.osrm_url'), '/');
        if ($url !== '') {
            $chemin = implode(';', array_map(fn ($p) => implode(',', array_reverse(array_map('floatval', explode(',', $p)))), $points));
            // départ arrondi à ~50 m pour la clé : le même itinéraire sert pendant quelques secondes
            [$la, $lo] = array_map('floatval', explode(',', $depuis));
            $cle = 'limousine:course:route:'.md5(round($la, 4).','.round($lo, 4).'|'.implode(';', $vers).'|'.app()->getLocale());
            if ($trouve = Cache::get($cle)) {
                return $trouve;
            }
            try {
                $r = Http::timeout(6)->withHeaders(['User-Agent' => 'QueenPark-CRM/1.0'])
                    ->get($url.'/route/v1/driving/'.$chemin, ['overview' => 'full', 'geometries' => 'geojson', 'steps' => 'true']);
                $route = $r->successful() && $r->json('code') === 'Ok' ? $r->json('routes.0') : null;
                if ($route) {
                    $resultat = [
                        'trace' => array_map(fn ($c) => [round((float) $c[1], 5), round((float) $c[0], 5)], $route['geometry']['coordinates'] ?? []),
                        'troncons' => array_map(fn ($l) => ['km' => round($l['distance'] / 1000, 1), 'minutes' => (int) ceil($l['duration'] / 60)], $route['legs'] ?? []),
                        'instructions' => InstructionsFr::depuisEtapes($route['legs'][0]['steps'] ?? []),
                        'estime' => false,
                    ];
                    Cache::put($cle, $resultat, now()->addSeconds(30));

                    return $resultat;
                }
            } catch (Throwable) {
                // ligne droite ci-dessous
            }
        }

        // Sans réponse de la route : lignes droites, à la vitesse moyenne (× détour)
        $troncons = [];
        for ($i = 1; $i < count($points); $i++) {
            $km = CalculItineraire::distanceKm($points[$i - 1], $points[$i]) * (float) config('queenpark.limousine.itineraire.facteur_detour');
            $troncons[] = ['km' => round($km, 1), 'minutes' => (int) ceil($km / (float) config('queenpark.limousine.itineraire.vitesse_kmh') * 60)];
        }

        return [
            'trace' => array_map(fn ($p) => array_map('floatval', explode(',', $p)), $points),
            'troncons' => $troncons, 'instructions' => [], 'estime' => true,
        ];
    }

    /**
     * Tout ce que l'écran du chauffeur affiche : état, points avec heure d'arrivée estimée, itinéraire, client en direct.
     *
     * @return array<string, mixed>
     */
    public function tableau(Reservation $r): array
    {
        $etat = $this->etat($r);
        $points = self::points($r);
        $courant = min($etat['point'], max(0, count($points) - 1));
        $chauffeur = $etat['chauffeur'] && Carbon::parse($etat['chauffeur']['a'])->gt(now()->subMinutes(5)) ? $etat['chauffeur'] : null;
        $client = $this->clientEnDirect($etat);
        $rayon = (int) config('queenpark.limousine.gps.rayon_arrivee_m');
        $arret = (int) config('queenpark.limousine.itineraire.arret_minutes');

        // Points restants localisés, à la suite (on s'arrête au premier sans localisation)
        $restants = [];
        if ($etat['etape'] !== 'termine') {
            for ($i = $courant; $i < count($points) && $points[$i]['coords'] !== ''; $i++) {
                $restants[] = $i;
            }
        }
        $route = null;
        if ($chauffeur && $restants !== [] && $etat['sur_place'] === null) {
            $route = $this->itineraire($chauffeur['lat'].','.$chauffeur['lng'], array_map(fn ($i) => $points[$i]['coords'], $restants));
        } elseif ($etat['sur_place'] !== null && count($restants) > 1) {
            // attente au point : estimation des suivants depuis ce point
            $route = $this->itineraire($points[$courant]['coords'], array_map(fn ($i) => $points[$i]['coords'], array_slice($restants, 1)));
            $route && array_unshift($route['troncons'], ['km' => 0.0, 'minutes' => 0]);
        }

        // Heure d'arrivée estimée à chaque point : conduite cumulée + attente prévue à chaque arrêt
        $minutes = 0;
        if ($etat['sur_place'] !== null) {
            $attendu = (int) Carbon::parse($etat['sur_place'])->diffInMinutes(now(), true);
            $minutes = max(0, $arret - $attendu); // reste de l'attente au point en cours
        }
        foreach ($points as $i => &$p) {
            $p['statut'] = $etat['etape'] === 'termine' || ($etat['etape'] === 'en_route' && $i < $courant) ? 'fait'
                : ($etat['etape'] === 'en_route' && $i === $courant ? ($etat['sur_place'] ? 'sur_place' : 'en_cours') : 'a_venir');
            $p['eta'] = null;
            $p['dans'] = null;
            $p['km'] = null;
            $k = array_search($i, $restants, true);
            if ($route && $k !== false && isset($route['troncons'][$k])) {
                if ($k > 0 && $points[$restants[$k - 1]]['arret'] && ! ($k === 1 && $etat['sur_place'] !== null)) {
                    $minutes += $arret;
                }
                $minutes += $route['troncons'][$k]['minutes'];
                $p['km'] = $route['troncons'][$k]['km'];
                $p['dans'] = $minutes;
                $p['eta'] = now()->addMinutes($minutes)->format('H:i');
            }
            [$p['lat'], $p['lng']] = $p['coords'] !== '' ? array_map('floatval', explode(',', $p['coords'])) : [null, null];
        }
        unset($p);

        // Le client est-il au bon endroit ? Distance entre sa position et le point en cours
        $cible = $points[$courant] ?? null;
        $ecart = null;
        if ($client && $cible && $cible['coords'] !== '' && ! $cible['approx']) {
            $m = (int) round(CalculItineraire::distanceKm($client['lat'].','.$client['lng'], $cible['coords']) * 1000);
            $ecart = ['metres' => $m, 'bon_endroit' => $m <= max(150, (int) ($client['precision'] ?? 0))];
        }
        // point précis : à moins de 250 m ; zone seulement : dans la zone
        $proche = $chauffeur && $cible && $cible['coords'] !== ''
            && CalculItineraire::dansLaZone($chauffeur['lat'].','.$chauffeur['lng'], $cible, $rayon / 1000);

        return [
            'etape' => $etat['etape'], 'courant' => $courant, 'sur_place' => $etat['sur_place'] ? Carbon::parse($etat['sur_place'])->format('H:i') : null,
            'attente_minutes' => $etat['sur_place'] ? (int) Carbon::parse($etat['sur_place'])->diffInMinutes(now(), true) : null,
            'confirme_a' => $etat['confirme_a'], 'demarre_a' => $etat['demarre_a'], 'termine_a' => $etat['termine_a'],
            'points' => $points, 'chauffeur' => $chauffeur, 'client' => $client, 'ecart' => $ecart, 'proche' => $proche,
            'trace' => $route['trace'] ?? [], 'instructions' => $etat['sur_place'] === null ? ($route['instructions'] ?? []) : [],
            'estime' => (bool) ($route['estime'] ?? false), 'partage' => (bool) $etat['jeton'],
            'queen_park' => array_map('floatval', explode(',', (string) config('queenpark.limousine.itineraire.queen_park'))),
            'heure' => now()->format('H:i'),
        ];
    }

    /**
     * Ce que voit le client sur sa page de partage : où en est la limousine, sans les autres points du trajet.
     *
     * @return array<string, mixed>
     */
    public function vueClient(Reservation $r): array
    {
        $t = $this->tableau($r);
        $p = $t['points'][$t['courant']] ?? null;
        $statut = match (true) {
            $t['etape'] === 'termine' => 'termine',
            $t['etape'] === 'preparation' => 'bientot',
            $t['sur_place'] !== null => 'arrive',
            default => 'en_route',
        };

        return [
            'statut' => $statut, 'point' => $p ? $p['nom'] : null, 'eta' => $p['eta'] ?? null, 'dans' => $p['dans'] ?? null,
            'chauffeur' => $t['etape'] === 'en_route' && $t['chauffeur'] ? ['lat' => $t['chauffeur']['lat'], 'lng' => $t['chauffeur']['lng'], 'cap' => $t['chauffeur']['cap']] : null,
            'cible' => $p && $p['lat'] !== null && ! $p['approx'] ? [$p['lat'], $p['lng']] : null, // une zone n'est pas montrée comme un point
            'partage' => $this->clientEnDirect($this->etat($r)) !== null,
        ];
    }

    /**
     * Ce que voit le couple dans son espace client (connecté) : l'avancement de toute sa course, point par point
     * (fait, en cours, à venir, heure d'arrivée estimée), la limousine sur la carte et la route devant elle.
     *
     * @return array<string, mixed>
     */
    public function vueEspaceClient(Reservation $r): array
    {
        $t = $this->tableau($r);
        $p = $t['points'][$t['courant']] ?? null;
        $statut = match (true) {
            $t['etape'] === 'termine' => 'termine',
            $t['etape'] === 'preparation' => 'bientot',
            $t['sur_place'] !== null => 'arrive',
            default => 'en_route',
        };
        $faits = collect($t['points'])->where('statut', 'fait')->count();

        return [
            'statut' => $statut, 'heure' => $t['heure'], 'demarre_a' => $t['demarre_a'], 'termine_a' => $t['termine_a'], 'sur_place' => $t['sur_place'],
            'point' => $p ? $p['nom'] : null, 'eta' => $p['eta'] ?? null, 'dans' => $p['dans'] ?? null,
            'progression' => count($t['points']) ? (int) round(100 * ($statut === 'termine' ? count($t['points']) : $faits) / count($t['points'])) : 0,
            'points' => array_map(fn ($q) => [
                'nom' => $q['nom'], 'type' => $q['type'], 'statut' => $q['statut'], 'eta' => $q['eta'],
                // une zone (lieu sans point précis) n'est pas montrée comme un point
                'lat' => $q['approx'] ? null : $q['lat'], 'lng' => $q['approx'] ? null : $q['lng'],
            ], $t['points']),
            'chauffeur' => $statut === 'en_route' && $t['chauffeur'] ? ['lat' => $t['chauffeur']['lat'], 'lng' => $t['chauffeur']['lng'], 'cap' => $t['chauffeur']['cap']] : null,
            'trace' => $statut === 'en_route' ? $t['trace'] : [],
        ];
    }

    private static function cle(int $id): string
    {
        return 'limousine:course:'.$id;
    }

    private static function clePartage(string $jeton): string
    {
        return 'limousine:partage:'.$jeton;
    }
}
