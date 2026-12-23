<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Planning type d'une formule (soirée, réception…) : ses étapes dans l'ordre (dîner, début de soirée, milieu, fin).
 * Repris dans le planning de chaque soirée vendue avec cette formule.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tarif_formule_etapes')) {
            Schema::create('tarif_formule_etapes', function (Blueprint $t) {
                $t->id();
                $t->foreignId('id_formule')->constrained('tarif_formules')->cascadeOnDelete();
                $t->unsignedSmallInteger('ordre')->default(0);
                $t->string('nom', 60);
                $t->time('heure_debut');
                $t->time('heure_fin');
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_formule_etapes');
    }
};
