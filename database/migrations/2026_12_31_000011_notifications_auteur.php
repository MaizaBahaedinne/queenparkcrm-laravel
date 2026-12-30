<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 🔔 Notifications : le compte de la personne qui a agi (pour afficher son avatar).
 * Les anciennes notifications sont reliées par le nom enregistré.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('notifications_activite', 'id_auteur')) {
            Schema::table('notifications_activite', function (Blueprint $t) {
                $t->integer('id_auteur')->nullable()->after('auteur');
            });
        }
        foreach (DB::table('utilisateurs')->get(['id', 'nom']) as $u) {
            DB::table('notifications_activite')->whereNull('id_auteur')->where('auteur', $u->nom)->update(['id_auteur' => $u->id]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('notifications_activite', 'id_auteur')) {
            Schema::table('notifications_activite', fn (Blueprint $t) => $t->dropColumn('id_auteur'));
        }
    }
};
