<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Informations RH essentielles sur la fiche d'une personne du personnel (toutes facultatives). */
return new class extends Migration
{
    private const COLONNES = ['telephone', 'cin', 'date_naissance', 'adresse', 'date_embauche', 'date_fin_contrat', 'contrat', 'cnss', 'rib', 'urgence_nom', 'urgence_telephone', 'notes_rh'];

    public function up(): void
    {
        Schema::table('serveurs', function (Blueprint $t) {
            $t->string('telephone', 20)->nullable();
            $t->string('cin', 20)->nullable();
            $t->date('date_naissance')->nullable();
            $t->string('adresse', 255)->nullable();
            $t->date('date_embauche')->nullable();
            $t->date('date_fin_contrat')->nullable();
            $t->string('contrat', 20)->nullable();
            $t->string('cnss', 30)->nullable();
            $t->string('rib', 30)->nullable();
            $t->string('urgence_nom', 255)->nullable();
            $t->string('urgence_telephone', 20)->nullable();
            $t->text('notes_rh')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('serveurs', fn (Blueprint $t) => $t->dropColumn(self::COLONNES));
    }
};
