<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 📊 Journal de l'espace client : connexions, pages ouvertes, actions (message, document, préparation,
 * invitations partagées…) et ouvertures des cartes d'invitation par les invités. Sert aux statistiques d'usage.
 * Ni nom ni contenu : le compte (numéro), le contrat, ce qui a été fait, l'appareil, l'heure.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('espace_client_journal')) {
            Schema::create('espace_client_journal', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedBigInteger('id_espace')->nullable()->comment('clients_espaces.id ; vide pour un invité qui ouvre une carte');
                $t->integer('id_reservation')->nullable();
                $t->string('type', 10)->comment('page | action');
                $t->string('cle', 40);
                $t->string('detail', 60)->nullable();
                $t->string('appareil', 10)->nullable()->comment('mobile | ordinateur');
                $t->dateTime('cree_le')->useCurrent();
                $t->index(['cree_le', 'cle'], 'idx_journal_date_cle');
                $t->index(['id_espace', 'cree_le'], 'idx_journal_espace');
                $t->index('id_reservation', 'idx_journal_reservation');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('espace_client_journal');
    }
};
