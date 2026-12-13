<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🖨️ Impression de test : une fiche d'exemple envoyée à un PC précis, sans réservation.
 * id_reservation devient facultatif ; `test` marque ces impressions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('impressions', function (Blueprint $t) {
            $t->integer('id_reservation')->nullable()->change();
            if (! Schema::hasColumn('impressions', 'test')) {
                $t->boolean('test')->default(false)->after('id_reservation');
            }
        });
    }

    public function down(): void
    {
        Schema::table('impressions', fn (Blueprint $t) => $t->dropColumn('test'));
    }
};
