<?php

namespace App\Support;

/**
 * Noms de personnes (mariés, clients, artistes, chanteurs, personnel…) : la première lettre de chaque mot
 * toujours en majuscule. « sami ben ali » → « Sami Ben Ali », « jean-pierre & rim » → « Jean-Pierre & Rim ».
 * Le reste du mot n'est pas touché (« DJ hamza » → « DJ Hamza », « McDonald » reste tel quel) ;
 * l'arabe n'a pas de majuscules et reste identique.
 */
class NomPropre
{
    public static function majuscules(?string $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }
        $v = trim((string) preg_replace('/[ \t]+/u', ' ', $valeur));

        // début du texte, ou après un espace, un tiret, « & », une parenthèse, une barre ou un point
        return (string) preg_replace_callback('/(^|[\s\-–&(\/.])(\p{Ll})/u', fn (array $m) => $m[1].mb_strtoupper($m[2]), $v);
    }
}
