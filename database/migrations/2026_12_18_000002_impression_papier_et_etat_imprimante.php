<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🖨️ PC d'impression : format du papier (A4 : la fiche A7 en haut à gauche, à découper ; A7 : la fiche seule)
 * et dernier état de l'imprimante signalé par le PC (ok, hors_ligne, introuvable…).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('impression_postes', function (Blueprint $t) {
            if (! Schema::hasColumn('impression_postes', 'papier')) {
                $t->string('papier', 5)->default('A4')->after('nom');
            }
            if (! Schema::hasColumn('impression_postes', 'etat_imprimante')) {
                $t->string('etat_imprimante', 30)->nullable()->after('version');
            }
        });
    }

    public function down(): void
    {
        Schema::table('impression_postes', fn (Blueprint $t) => $t->dropColumn(['papier', 'etat_imprimante']));
    }
};
