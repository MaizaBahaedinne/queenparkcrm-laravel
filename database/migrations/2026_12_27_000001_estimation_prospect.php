<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 🎯 CRM : estimation des coûts enregistrée sur la fiche du prospect (choix de salle, formules, troupe, artistes, photo…). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('prospects', 'estimation')) {
            Schema::table('prospects', fn (Blueprint $t) => $t->json('estimation')->nullable()->after('notes'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('prospects', 'estimation')) {
            Schema::table('prospects', fn (Blueprint $t) => $t->dropColumn('estimation'));
        }
    }
};
