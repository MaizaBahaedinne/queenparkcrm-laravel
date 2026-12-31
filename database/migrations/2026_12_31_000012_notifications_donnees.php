<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🔔 Notifications des partenaires (troupe…) : la fête avant / après le changement
 * (date, espace, musiciens, chanteurs), pour afficher l'ancienne valeur barrée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('notifications_activite', 'donnees')) {
            Schema::table('notifications_activite', function (Blueprint $t) {
                $t->text('donnees')->nullable()->after('texte');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('notifications_activite', 'donnees')) {
            Schema::table('notifications_activite', fn (Blueprint $t) => $t->dropColumn('donnees'));
        }
    }
};
