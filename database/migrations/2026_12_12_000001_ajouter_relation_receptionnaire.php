<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Décharge : lien du réceptionnaire avec les mariés (père, sœur, ami…). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reservation_satisfaction', 'relation_receptionnaire')) {
            Schema::table('reservation_satisfaction', function (Blueprint $t) {
                $t->string('relation_receptionnaire', 30)->nullable()->after('nom_receptionnaire');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('reservation_satisfaction', 'relation_receptionnaire')) {
            Schema::table('reservation_satisfaction', fn (Blueprint $t) => $t->dropColumn('relation_receptionnaire'));
        }
    }
};
