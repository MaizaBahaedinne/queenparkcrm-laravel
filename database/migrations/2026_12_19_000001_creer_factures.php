<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🧾 Factures sur demande : établies à la demande du client (bouton sur la fiche du contrat), une par contrat de salle.
 * Numéro qui se suit dans l'année (FAC-2026-0001…), lignes et montants figés à l'émission, taux de TVA de l'époque.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('factures')) {
            Schema::create('factures', function (Blueprint $t) {
                $t->id();
                $t->integer('id_reservation')->unique();
                $t->unsignedSmallInteger('annee');
                $t->unsignedInteger('numero');
                $t->json('lignes');
                $t->decimal('total_ttc', 12, 3);
                $t->decimal('taux_tva', 5, 2);
                $t->timestamp('emise_le');
                $t->string('emise_par', 100)->nullable();

                $t->unique(['annee', 'numero']);
                $t->foreign('id_reservation')->references('id')->on('reservations')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('factures');
    }
};
