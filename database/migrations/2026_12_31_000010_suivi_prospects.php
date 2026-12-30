<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🎯 CRM : détail de chaque étape du prospect — agent en charge (désigné par la direction), résultat du contact
 * (répondu / non joignable), date et heure de la visite, devis envoyé (canal + détail).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prospects', function (Blueprint $t) {
            if (! Schema::hasColumn('prospects', 'id_agent')) {
                $t->unsignedInteger('id_agent')->nullable()->index()->after('statut');
            }
            if (! Schema::hasColumn('prospects', 'contact_resultat')) {
                $t->string('contact_resultat', 20)->nullable()->after('id_agent');
            }
            if (! Schema::hasColumn('prospects', 'date_visite')) {
                $t->dateTime('date_visite')->nullable()->after('contact_resultat');
            }
            if (! Schema::hasColumn('prospects', 'devis_canal')) {
                $t->string('devis_canal', 20)->nullable()->after('date_visite');
            }
            if (! Schema::hasColumn('prospects', 'devis_detail')) {
                $t->text('devis_detail')->nullable()->after('devis_canal');
            }
            if (! Schema::hasColumn('prospects', 'devis_envoye_le')) {
                $t->date('devis_envoye_le')->nullable()->after('devis_detail');
            }
        });
    }

    public function down(): void
    {
        Schema::table('prospects', function (Blueprint $t) {
            foreach (['id_agent', 'contact_resultat', 'date_visite', 'devis_canal', 'devis_detail', 'devis_envoye_le'] as $c) {
                if (Schema::hasColumn('prospects', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
    }
};
