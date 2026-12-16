<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Grille tarifaire des salles :
 *  - tarif_saisons : Haute saison, Basse saison… et leurs périodes (tarif_periodes : du … au …) ;
 *  - tarif_formules : créneaux vendus (Soirée 21:00 → 23:59, Réception 16:00 → 19:00…) ;
 *  - tarif_lignes : dans une saison, une formule pour une ou plusieurs salles (tarif_ligne_salle) : prix + supplément de chaque option.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_saisons', function (Blueprint $t) {
            $t->id();
            $t->string('nom', 60);
            $t->string('couleur', 20)->default('violet');
            $t->timestamps();
        });
        Schema::create('tarif_periodes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_saison')->constrained('tarif_saisons')->cascadeOnDelete();
            $t->date('date_debut');
            $t->date('date_fin');
            $t->index(['date_debut', 'date_fin']);
        });
        Schema::create('tarif_formules', function (Blueprint $t) {
            $t->id();
            $t->string('nom', 60);
            $t->time('heure_debut');
            $t->time('heure_fin');
            $t->unsignedSmallInteger('ordre')->default(0);
            $t->timestamps();
        });
        Schema::create('tarif_lignes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_saison')->constrained('tarif_saisons')->cascadeOnDelete();
            $t->foreignId('id_formule')->constrained('tarif_formules')->cascadeOnDelete();
            $t->decimal('prix', 10, 3);
            $t->json('options')->nullable()->comment('{"Cuisine": 500, …} : supplément de chaque option');
            $t->string('note', 255)->nullable();
            $t->timestamps();
        });
        Schema::create('tarif_ligne_salle', function (Blueprint $t) {
            $t->foreignId('id_ligne')->constrained('tarif_lignes')->cascadeOnDelete();
            $t->integer('id_salle');
            $t->primary(['id_ligne', 'id_salle']);
            $t->foreign('id_salle')->references('id')->on('salles')->cascadeOnDelete();
        });

        DB::table('tarif_formules')->insert([
            ['nom' => 'Soirée', 'heure_debut' => '21:00', 'heure_fin' => '23:59', 'ordre' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['nom' => 'Réception', 'heure_debut' => '16:00', 'heure_fin' => '19:00', 'ordre' => 2, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_ligne_salle');
        Schema::dropIfExists('tarif_lignes');
        Schema::dropIfExists('tarif_formules');
        Schema::dropIfExists('tarif_periodes');
        Schema::dropIfExists('tarif_saisons');
    }
};
