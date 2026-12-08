<?php

namespace App\Services\Salles;

use App\Models\Reservation;
use App\Models\Salle;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Disponibilité des salles : une salle est occupée si une réservation non annulée
 * chevauche l'horaire demandé le même jour (contrat ou pré-contrat).
 */
class Disponibilite
{
    /** Réservation qui occupe déjà la salle sur cet horaire, ou null si elle est libre. */
    public function conflit(int $salleId, string $date, string $debut, string $fin, ?int $exclure = null): ?Reservation
    {
        return Reservation::query()
            ->deType('salle')
            ->actives()->nonExpirees()
            ->where('service_id', $salleId)
            ->whereDate('date_reservation', $date)
            ->where('heure_debut', '<', self::heure($fin))
            ->where('heure_fin', '>', self::heure($debut))
            ->when($exclure, fn ($q) => $q->where('id', '!=', $exclure))
            ->orderByDesc('id')
            ->first();
    }

    /** @return Collection<int, Salle> salles ouvertes et libres sur cet horaire */
    public function sallesLibres(string $date, string $debut, string $fin): Collection
    {
        $occupees = Reservation::query()
            ->deType('salle')->actives()->nonExpirees()
            ->whereNotNull('service_id')
            ->whereDate('date_reservation', $date)
            ->where('heure_debut', '<', self::heure($fin))
            ->where('heure_fin', '>', self::heure($debut))
            ->pluck('service_id');

        return Salle::where('active', true)->whereNotIn('id', $occupees)->orderBy('id')->get();
    }

    /**
     * Exécute $action en tenant le verrou « une salle + une date ».
     * Même nom de verrou que l'ancienne application (traiter_salles.php) : tant que les deux
     * versions tournent sur la même base, elles ne peuvent pas réserver la même salle en même temps.
     *
     * @template T
     *
     * @param  Closure(): T  $action
     * @return T
     */
    public function sousVerrou(int $salleId, string $date, Closure $action): mixed
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return $action();
        }

        $nom = 'qp_salle_'.$salleId.'_'.preg_replace('/[^0-9-]/', '', $date);
        $obtenu = DB::selectOne('SELECT GET_LOCK(?, ?) AS ok', [$nom, (int) config('queenpark.salles.secondes_verrou')])->ok ?? 0;
        if ((int) $obtenu !== 1) {
            throw new RuntimeException('La salle est en cours de réservation par quelqu\'un d\'autre. Réessayez dans un instant.');
        }

        try {
            return $action();
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$nom]);
        }
    }

    /** « 19:00 » → « 19:00:00 » */
    public static function heure(string $heure): string
    {
        return strlen($heure) === 5 ? $heure.':00' : $heure;
    }
}
