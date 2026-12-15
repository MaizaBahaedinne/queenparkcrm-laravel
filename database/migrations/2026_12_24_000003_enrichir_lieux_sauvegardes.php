<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 📍 Base des lieux (coiffeurs, hôtels, salles, points shooting…) : type, adresse, ville, contact, note pratique, usage.
// Les maisons des clients n'y vont pas : elles restent seulement sur leur réservation.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lieux_sauvegardes', function (Blueprint $t) {
            $t->string('type', 30)->nullable()->after('nom_lieu');
            $t->string('adresse', 255)->nullable()->after('type');
            $t->string('gouvernorat', 60)->nullable()->after('adresse');
            $t->string('ville', 100)->nullable()->after('gouvernorat');
            $t->string('telephone', 40)->nullable();
            $t->string('note', 500)->nullable();
            $t->unsignedInteger('utilisations')->default(0);
            $t->boolean('archive')->default(false);
            $t->timestamp('modifie_le')->nullable();
            $t->index(['archive', 'utilisations']);
        });
    }

    public function down(): void
    {
        Schema::table('lieux_sauvegardes', function (Blueprint $t) {
            $t->dropIndex(['archive', 'utilisations']);
            $t->dropColumn(['type', 'adresse', 'gouvernorat', 'ville', 'telephone', 'note', 'utilisations', 'archive', 'modifie_le']);
        });
    }
};
