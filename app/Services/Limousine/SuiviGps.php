<?php

namespace App\Services\Limousine;

use App\Models\Reservation;
use App\Support\Format;
use App\Support\TrajetLimousine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 🛰 Suivi en direct de la limousine par son boîtier GPS (plateforme GPS-tunisie / winnou.tn, lien de partage).
 *
 * Le serveur lit la position (jamais le navigateur : le lien de partage reste secret) au plus toutes les 15 s,
 * la garde dans `limousine_positions` (parcours), et calcule l'avancement du trajet d'une réservation :
 * points atteints (à moins de 250 m), prochain point, distance et temps restant (OSRM).
 */
class SuiviGps
{
    public function __construct(private readonly CalculItineraire $itineraire) {}

    public static function actif(): bool
    {
        return self::code() !== null;
    }

    /** Code « su » du lien de partage (lien complet ou code seul dans .env). */
    private static function code(): ?string
    {
        $v = trim((string) config('queenpark.limousine.gps.partage'));
        if (preg_match('/[?&]su=([A-Za-z0-9]+)/', $v, $m)) {
            return $m[1];
        }

        return preg_match('/^[A-Za-z0-9]{16,64}$/', $v) ? $v : null;
    }

    /**
     * Dernière position du boîtier (lue au plus toutes les 15 s, puis gardée en cache), ou null.
     *
     * @return array{lat: float, lng: float, vitesse: int, angle: int, date_gps: Carbon}|null
     */
    public function position(): ?array
    {
        if (! self::actif()) {
            return null;
        }
        $p = Cache::remember('limousine:gps', (int) config('queenpark.limousine.gps.secondes') - 2, fn () => $this->lire() ?? false);

        return $p ? $p + ['date_gps' => Carbon::parse($p['date'])] : null;
    }

    /** @return array{lat: float, lng: float, vitesse: int, angle: int, date: string}|null */
    private function lire(): ?array
    {
        try {
            // winnou.tn utilise une ancienne clé de chiffrement (DH trop courte) refusée par OpenSSL récent :
            // on accepte ce niveau pour cette seule connexion (toujours chiffrée, le lien de partage ne passe pas en clair).
            $r = Http::timeout(8)->asForm()->withHeaders(['User-Agent' => 'QueenPark-CRM/1.0'])
                ->withOptions(['curl' => [CURLOPT_SSL_CIPHER_LIST => 'DEFAULT@SECLEVEL=1']])
                ->post(rtrim((string) config('queenpark.limousine.gps.url'), '/').'/mod/share/fn_objects.php?su='.self::code(), ['cmd' => 'load_object_data']);
            if (! $r->successful()) {
                return $this->echec('la plateforme GPS répond HTTP '.$r->status());
            }
            $objet = is_array($r->json()) ? collect($r->json())->first() : null;
            $d = $objet['d'][0] ?? null;
            if (! is_array($d) || ! is_numeric($d[2] ?? null) || ! is_numeric($d[3] ?? null)) {
                return $this->echec($r->json() === null ? 'réponse illisible (lien de partage expiré ou supprimé ?)' : 'aucune voiture dans ce partage');
            }
            // [date serveur, date du boîtier, lat, lng, altitude, angle, vitesse, paramètres]
            $p = ['lat' => (float) $d[2], 'lng' => (float) $d[3], 'angle' => (int) ($d[5] ?? 0), 'vitesse' => (int) ($d[6] ?? 0), 'date' => (string) $d[1]];
            if (abs($p['lat']) < 0.001 && abs($p['lng']) < 0.001) {
                return $this->echec('le boîtier n\'a pas encore de position GPS valide');
            }
            Cache::forget('limousine:gps:erreur');
            DB::table('limousine_positions')->insertOrIgnore([
                'lat' => $p['lat'], 'lng' => $p['lng'], 'vitesse' => min(65535, max(0, $p['vitesse'])), 'angle' => min(65535, max(0, $p['angle'])),
                'date_gps' => Carbon::parse($p['date']), 'cree_le' => now(),
            ]);

            return $p;
        } catch (Throwable $e) {
            return $this->echec(str_contains($e->getMessage(), 'cURL error 60') ? 'certificat SSL refusé par le serveur' : 'plateforme GPS injoignable ('.mb_substr($e->getMessage(), 0, 120).')');
        }
    }

    /** Lecture ratée : notée dans le journal et affichée sur la carte. */
    private function echec(string $raison): null
    {
        Log::warning('Suivi GPS limousine : lecture impossible', ['erreur' => $raison]);
        Cache::put('limousine:gps:erreur', $raison, now()->addMinutes(5));

        return null;
    }

    /**
     * Période de suivi d'une réservation : 1 h 30 avant le départ → 2 h après la fin prévue.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function fenetre(Reservation $r): array
    {
        $jour = $r->date_reservation->format('Y-m-d');
        $depart = Carbon::parse($jour.' '.($r->heure_debut ?: '12:00:00'));
        $t = TrajetLimousine::depuis($r);
        $fin = $depart->copy()->addMinutes(max(120, (int) ($t->itineraire['minutes'] ?? 0)));
        if ($t->aRetour && $t->heureTransfert !== '') {
            $transfert = Carbon::parse($jour.' '.$t->heureTransfert);
            if ($transfert->lt($depart)) {
                $transfert->addDay(); // retour après minuit
            }
            $fin = $transfert->addMinutes(90);
        }

        return [$depart->copy()->subMinutes((int) config('queenpark.limousine.gps.avant_minutes')), $fin->addMinutes((int) config('queenpark.limousine.gps.apres_minutes'))];
    }

    /** Réservations de limousine (non annulées) dont la période de suivi est en cours. */
    public static function reservationsEnCours(): Collection
    {
        return Reservation::query()->deType('limousine')->actives()
            ->whereBetween('date_reservation', [today()->subDay()->toDateString(), today()->toDateString()])->get()
            ->filter(fn (Reservation $r) => now()->between(...self::fenetre($r)))->values();
    }

    /**
     * Points du trajet dans l'ordre, avec leur position : étapes, arrivée (salle), puis retour.
     * Un lieu sans point sur la carte est placé dans sa zone (ville, sinon gouvernorat) : rayon > 0.
     *
     * @return list<array{nom: string, coords: string, type: string, rayon: int, zone: string}>
     */
    public static function points(Reservation $r): array
    {
        $t = TrajetLimousine::depuis($r);
        $calcul = app(CalculItineraire::class);
        $placer = function (array $lieu, string $nom, string $type) use ($calcul): ?array {
            $z = $calcul->zone($lieu);

            return $z ? ['nom' => $nom, 'coords' => $z['coords'], 'type' => $type, 'rayon' => $z['rayon'], 'zone' => $z['zone']] : null;
        };
        $points = [];
        foreach ($t->etapes as $i => $e) {
            if ($e['nom'] !== '' && ($p = $placer($e, 'Point '.($i + 1).' · '.(TrajetLimousine::libelle($e) ?: $e['nom']), 'etape'))) {
                $points[] = $p;
            }
        }
        $nomArrivee = 'Arrivée · '.($t->arrivee ?: 'Queen Park');
        if (($t->arriveeLieu['coords'] ?? '') === '' && $t->lienArrivee() !== null) {
            $points[] = ['nom' => $nomArrivee, 'coords' => (string) config('queenpark.limousine.itineraire.queen_park'), 'type' => 'arrivee', 'rayon' => 0, 'zone' => '']; // arrivée à la salle
        } elseif ($p = $placer($t->arriveeLieu + ['nom' => $t->arrivee], $nomArrivee, 'arrivee')) {
            $points[] = $p;
        }
        if ($t->aRetour && $t->retour['nom'] !== '' && ($p = $placer($t->retour, 'Retour · '.(TrajetLimousine::libelle($t->retour) ?: $t->retour['nom']), 'retour'))) {
            $points[] = $p;
        }

        return $points;
    }

    /**
     * Tout ce que la carte affiche pour une réservation : position, parcours, points atteints, prochain point, statut.
     *
     * @return array<string, mixed>
     */
    public function suivi(Reservation $r): array
    {
        [$debut, $fin] = self::fenetre($r);
        $maintenant = now();
        $enCours = $maintenant->between($debut, $fin);
        $position = $enCours || $maintenant->lt($debut) ? $this->position() : null;

        $trace = DB::table('limousine_positions')->whereBetween('date_gps', [$debut, min($fin, $maintenant)])
            ->orderBy('date_gps')->limit(3000)->get(['lat', 'lng', 'vitesse', 'date_gps']);

        // Points atteints, dans l'ordre : on cherche chaque point dans le parcours après le précédent
        $rayon = (int) config('queenpark.limousine.gps.rayon_arrivee_m') / 1000;
        $points = self::points($r);
        $depuis = 0;
        foreach ($points as $i => $p) {
            $points[$i]['atteint_a'] = null;
            for ($k = $depuis; $k < $trace->count(); $k++) {
                if (CalculItineraire::distanceKm($trace[$k]->lat.','.$trace[$k]->lng, $p['coords']) <= max($rayon, $p['rayon'] / 1000)) {
                    $points[$i]['atteint_a'] = Format::heure(Carbon::parse($trace[$k]->date_gps)->format('H:i'));
                    $depuis = $k;
                    break;
                }
            }
            if ($points[$i]['atteint_a'] === null) {
                break; // les suivants ne peuvent pas être atteints avant celui-ci
            }
        }
        foreach ($points as $i => $p) {
            $points[$i]['atteint_a'] ??= null;
        }
        $prochain = collect($points)->search(fn ($p) => $p['atteint_a'] === null);

        $horsLigne = $position === null || $position['date_gps']->lt($maintenant->copy()->subMinutes((int) config('queenpark.limousine.gps.hors_ligne_minutes')));
        $vers = null;
        if ($position && $prochain !== false && ! $horsLigne) {
            $ici = $position['lat'].','.$position['lng'];
            $reste = $this->itineraire->entre($ici, $points[$prochain]['coords']);
            $vers = ['nom' => $points[$prochain]['nom'], 'km' => $reste['km'], 'minutes' => $reste['minutes'],
                'arrivee_vers' => $maintenant->copy()->addMinutes($reste['minutes'])->format('H:i'),
                'sur_place' => CalculItineraire::distanceKm($ici, $points[$prochain]['coords']) <= max($rayon, $points[$prochain]['rayon'] / 1000)];
        }

        return [
            'actif' => self::actif(),
            'en_cours' => $enCours,
            'phase' => $enCours ? 'en_cours' : ($maintenant->lt($debut) ? 'avant' : 'apres'),
            'erreur' => $position === null && ($enCours || $maintenant->lt($debut)) ? Cache::get('limousine:gps:erreur') : null,
            'debut' => $debut->format('d/m H:i'),
            'fin' => $fin->format('d/m H:i'),
            'depart' => Format::heure($r->heure_debut),
            'position' => $position ? [
                'lat' => $position['lat'], 'lng' => $position['lng'], 'vitesse' => $position['vitesse'], 'angle' => $position['angle'],
                'heure' => $position['date_gps']->format('H:i'), 'il_y_a' => $position['date_gps']->diffForHumans(),
            ] : null,
            'hors_ligne' => $horsLigne,
            'en_route' => ! $horsLigne && $position && $position['vitesse'] > 3,
            'trace' => $trace->map(fn ($p) => [(float) $p->lat, (float) $p->lng])->all(),
            'points' => array_map(fn ($p) => ['nom' => $p['nom'], 'type' => $p['type'], 'atteint_a' => $p['atteint_a'], 'rayon' => $p['rayon'], 'zone' => $p['zone'],
                'lat' => (float) explode(',', $p['coords'])[0], 'lng' => (float) explode(',', $p['coords'])[1]], $points),
            'termine' => $points !== [] && $prochain === false,
            'vers' => $vers,
            'queen_park' => array_map('floatval', explode(',', (string) config('queenpark.limousine.itineraire.queen_park'))),
        ];
    }
}
