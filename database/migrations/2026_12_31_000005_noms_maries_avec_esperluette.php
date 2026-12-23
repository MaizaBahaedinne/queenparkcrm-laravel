<?php

use App\Support\NomsMaries;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Noms des mariés existants : « Sami - Rim », « Sami-Rim », « Sami / Rim »… → « Sami & Rim ». */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('reservations')->whereNotNull('noms_maries')->where('noms_maries', '!=', '')
            ->select(['id', 'noms_maries'])->orderBy('id')
            ->chunkById(500, function ($lignes) {
                foreach ($lignes as $l) {
                    $propre = mb_substr((string) NomsMaries::normaliser($l->noms_maries), 0, 150);
                    if ($propre !== $l->noms_maries) {
                        DB::table('reservations')->where('id', $l->id)->update(['noms_maries' => $propre]);
                    }
                }
            });
    }

    public function down(): void
    {
        // pas de retour : l'ancienne écriture n'est pas gardée
    }
};
