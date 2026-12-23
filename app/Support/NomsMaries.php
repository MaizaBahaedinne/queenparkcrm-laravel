<?php

namespace App\Support;

/**
 * Noms des mariés : toujours « Prénom & Prénom ».
 * « Sami - Rim », « Sami-Rim », « Sami / Rim », « Sami + Rim », « Sami et Rim », « Sami&Rim » → « Sami & Rim ».
 * Un prénom composé reste intact quand il y a déjà un autre séparateur : « Jean-Pierre & Marie ».
 */
class NomsMaries
{
    public const SEPARATEUR = ' & ';

    public static function normaliser(?string $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }
        $v = trim((string) preg_replace('/\s+/u', ' ', $valeur));
        if ($v === '') {
            return $v;
        }
        // séparateurs clairs : &, +, /, « et », un tiret avec un espace d'un côté au moins
        $v = (string) preg_replace('/\s*(?:&|\+|\/|\s(?:et|and|و)\s|\s[-–—]+\s*|\s*[-–—]+\s)\s*/iu', '&', $v);
        // « Sami-Rim » : un seul tiret collé et aucun autre séparateur → les deux prénoms
        if (! str_contains($v, '&') && preg_match_all('/[-–—]/u', $v) === 1) {
            $v = (string) preg_replace('/\s*[-–—]\s*/u', '&', $v);
        }
        $parties = array_values(array_filter(array_map('trim', explode('&', $v)), fn ($p) => $p !== ''));

        return implode(self::SEPARATEUR, $parties);
    }
}
