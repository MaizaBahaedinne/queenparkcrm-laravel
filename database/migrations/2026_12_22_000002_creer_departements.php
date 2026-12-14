<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 🏢 Départements du personnel (Salle, Cuisine, Administration…) : une liste qu'on gère dans Équipe & accès. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('departements')) {
            Schema::create('departements', function (Blueprint $t) {
                $t->integer('id', true);
                $t->string('nom', 100)->unique();
            });
        }
        if (! Schema::hasColumn('serveurs', 'id_departement')) {
            Schema::table('serveurs', function (Blueprint $t) {
                $t->integer('id_departement')->nullable()->index();
                $t->foreign('id_departement', 'fk_serveurs_departement')->references('id')->on('departements')->nullOnDelete()->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::table('serveurs', function (Blueprint $t) {
            $t->dropForeign('fk_serveurs_departement');
            $t->dropColumn('id_departement');
        });
        Schema::dropIfExists('departements');
    }
};
