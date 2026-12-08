<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🎯 CRM : prospects (personnes intéressées, pas encore clientes) et leur historique d'échanges.
 * Nouvelles tables : l'ancienne application ne les utilise pas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('prospects')) {
            Schema::create('prospects', function (Blueprint $t) {
                $t->id();
                $t->string('nom', 100);
                $t->string('prenom', 100)->nullable();
                $t->string('telephone', 40);
                $t->string('telephone2', 40)->nullable();
                $t->string('source', 100)->nullable();
                $t->string('wilaya', 100)->nullable();
                $t->string('type_evenement', 50)->nullable();
                $t->date('date_souhaitee')->nullable();
                $t->unsignedInteger('id_salle')->nullable();
                $t->unsignedInteger('nombre_invites')->nullable();
                $t->decimal('budget', 12, 3)->nullable();
                $t->string('statut', 20)->default('nouveau')->index();
                $t->date('date_relance')->nullable()->index();
                $t->string('motif_perte', 255)->nullable();
                $t->text('notes')->nullable();
                $t->unsignedInteger('id_reservation')->nullable()->index();
                $t->string('cree_par', 100)->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('prospects_echanges')) {
            Schema::create('prospects_echanges', function (Blueprint $t) {
                $t->id();
                $t->foreignId('id_prospect')->constrained('prospects')->cascadeOnDelete();
                $t->string('type', 20); // appel | whatsapp | visite | note | statut
                $t->text('texte');
                $t->string('par', 100)->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects_echanges');
        Schema::dropIfExists('prospects');
    }
};
