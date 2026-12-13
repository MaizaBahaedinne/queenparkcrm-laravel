<?php

namespace App\Support;

/**
 * Les prix Queen Park sont TTC : on en tire le hors taxe et la TVA (arrondis au millime, HT + TVA = TTC).
 */
final class Tva
{
    public static function taux(): float
    {
        return (float) config('queenpark.societe.taux_tva', 19);
    }

    /** @return array{ht: float, tva: float, ttc: float} */
    public static function decomposer(float $ttc, ?float $taux = null): array
    {
        $taux ??= self::taux();
        $ht = round($ttc / (1 + $taux / 100), 3);

        return ['ht' => $ht, 'tva' => round($ttc - $ht, 3), 'ttc' => round($ttc, 3)];
    }
}
