<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;

/**
 * Vérification des mots de passe stockés par l'ancienne application.
 * Les hachages `password_hash()` (bcrypt) sont compatibles avec Laravel.
 * Quelques très anciens comptes ont un mot de passe en clair : il est accepté une fois,
 * puis remplacé par un hachage (même règle qu'avant).
 */
final class MotDePasse
{
    public static function estEnClair(string $stocke): bool
    {
        return password_get_info($stocke)['algo'] === null;
    }

    public static function verifier(string $saisi, string $stocke): bool
    {
        if ($stocke === '') {
            return false;
        }
        if (self::estEnClair($stocke)) {
            return hash_equals($stocke, $saisi);
        }

        return password_verify($saisi, $stocke);
    }

    public static function doitEtreRehache(string $stocke): bool
    {
        return self::estEnClair($stocke) || Hash::needsRehash($stocke);
    }
}
