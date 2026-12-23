<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Programme de scène d'une soirée de la troupe : l'ordre et l'heure de passage des chanteurs, de l'artiste,
 * de l'extra, et les pauses techniques. Organisé par la troupe depuis son espace.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('programmes_scene')) {
            Schema::create('programmes_scene', function (Blueprint $t) {
                $t->id();
                $t->integer('id_reservation')->index()->comment('réservation de la troupe');
                $t->unsignedSmallInteger('ordre')->default(0);
                $t->string('type', 20)->comment('chanteur | artiste | extra | pause');
                $t->string('nom', 120)->nullable();
                $t->time('heure_debut');
                $t->unsignedSmallInteger('duree')->comment('minutes');
                $t->string('modifie_par', 100)->nullable();
                $t->dateTime('modifie_le')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('programmes_scene');
    }
};
