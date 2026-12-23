<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demandes importantes du couple : pour quels services (salle, troupe, limousine, photographe, prestation).
 * Vide = la salle seulement (comme avant).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('clients_messages', 'services')) {
            Schema::table('clients_messages', function (Blueprint $t) {
                $t->string('services', 200)->nullable()->after('note_rappel')->comment('salle,troupe,… (vide = salle)');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('clients_messages', 'services')) {
            Schema::table('clients_messages', fn (Blueprint $t) => $t->dropColumn('services'));
        }
    }
};
