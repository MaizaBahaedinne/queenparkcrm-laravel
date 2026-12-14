<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 👥 Chaque membre du personnel peut avoir un manager (une autre fiche, poste « manager ») : c'est son équipe. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('serveurs', 'id_manager')) {
            Schema::table('serveurs', function (Blueprint $t) {
                $t->integer('id_manager')->nullable()->index();
                $t->foreign('id_manager', 'fk_serveurs_manager')->references('id')->on('serveurs')->nullOnDelete()->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::table('serveurs', function (Blueprint $t) {
            $t->dropForeign('fk_serveurs_manager');
            $t->dropColumn('id_manager');
        });
    }
};
