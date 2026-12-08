<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\DB;

/** Réglages clé / valeur de la table `parametres` (partagée avec l'ancienne application). */
class Parametres
{
    public static function lire(string $cle, ?string $defaut = null): ?string
    {
        $v = DB::table('parametres')->where('cle', $cle)->value('valeur');

        return $v === null ? $defaut : (string) $v;
    }

    public static function ecrire(string $cle, string $valeur): void
    {
        DB::table('parametres')->upsert([['cle' => $cle, 'valeur' => $valeur]], ['cle'], ['valeur']);
    }
}
