<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Distribution des entrées du couple pendant la soirée : dans chaque phase (dîner, début, milieu, fin de soirée…),
 * des étapes dans l'ordre ; les entrées d'une même étape sont servies en même temps (en parallèle).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reservation_distributions')) {
            Schema::create('reservation_distributions', function (Blueprint $t) {
                $t->id();
                $t->integer('id_reservation')->index();
                $t->integer('id_entree')->index()->comment('reservation_entrees.id');
                $t->string('phase', 60)->comment('nom de l\'étape de la formule');
                $t->unsignedSmallInteger('ordre')->default(1)->comment('étape dans la phase ; même ordre = en parallèle');
                $t->string('quantite', 50)->nullable()->comment('vide = toute l\'entrée');
                $t->string('modifie_par', 100)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_distributions');
    }
};
