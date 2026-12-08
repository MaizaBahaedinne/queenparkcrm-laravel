<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tarifs de la troupe par nombre de musiciens, comme l'ancienne migration :
 * ajoutés seulement si la table est vide (la vraie base garde ses prix).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('tarifs_musiciens')->exists()) {
            return;
        }
        DB::table('tarifs_musiciens')->insert(collect([6 => 2000, 7 => 2250, 8 => 2500, 9 => 2750, 10 => 3000, 11 => 3250, 12 => 3500])
            ->map(fn ($prix, $nombre) => ['nombre' => $nombre, 'prix' => $prix])->values()->all());
    }

    public function down(): void
    {
        // Rien : on ne supprime pas des tarifs qui ont pu être modifiés depuis.
    }
};
