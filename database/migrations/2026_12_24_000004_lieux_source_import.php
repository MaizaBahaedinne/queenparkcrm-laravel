<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 📍 Lieux importés d'un annuaire (ex. « mariage.com.tn:1043 ») : relancer l'import met à jour au lieu de créer des doublons.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lieux_sauvegardes', fn (Blueprint $t) => $t->string('source', 60)->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('lieux_sauvegardes', function (Blueprint $t) {
            $t->dropUnique(['source']);
            $t->dropColumn('source');
        });
    }
};
