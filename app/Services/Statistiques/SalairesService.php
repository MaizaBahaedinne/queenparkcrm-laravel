<?php

namespace App\Services\Statistiques;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Salaires du personnel (employés à salaire fixe : serveurs.type_employe = 'personnel').
 * Le cycle de paie va du 06 d'un mois au 05 du suivant (« 2026-12 » = du 06/12/2026 au 05/01/2027).
 * L'ancienne application ne gardait que le salaire actuel : `salaires_mois` garde celui de chaque cycle.
 * Les cycles passés ne changent plus ; seul le cycle en cours suit les modifications (comme qp_salaires_sync).
 */
class SalairesService
{
    public static function cycle(?CarbonInterface $jour = null): string
    {
        $jour ??= now();

        return ($jour->day < 6 ? $jour->copy()->startOfMonth()->subMonth() : $jour)->format('Y-m');
    }

    public function synchroniser(): void
    {
        $cycle = self::cycle();
        try {
            DB::transaction(function () use ($cycle) {
                DB::statement("INSERT INTO salaires_mois (cycle, id_employe, nom, salaire)
                    SELECT ?, id, nom, COALESCE(salaire, 0) FROM serveurs WHERE type_employe = 'personnel'
                    ON DUPLICATE KEY UPDATE nom = VALUES(nom), salaire = VALUES(salaire)", [$cycle]);
                // Un employé retiré du personnel (ou supprimé) pendant le cycle en cours n'est plus compté.
                DB::statement("DELETE sm FROM salaires_mois sm
                    LEFT JOIN serveurs s ON s.id = sm.id_employe AND s.type_employe = 'personnel'
                    WHERE sm.cycle = ? AND s.id IS NULL", [$cycle]);
            });
        } catch (Throwable $e) {
            report($e);
        }
    }
}
