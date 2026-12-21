<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notes publiées par l'administration pour un ou plusieurs services (salle, troupe, limousine…),
 * affichées dans l'espace de ce service, avec qui les a lues.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notes_services')) {
            Schema::create('notes_services', function (Blueprint $t) {
                $t->id();
                $t->string('titre', 160);
                $t->text('texte')->nullable();
                $t->string('services', 200)->comment('liste « salle,troupe,… »');
                $t->string('importance', 20)->default('normale')->comment('normale | importante | urgente');
                $t->boolean('epinglee')->default(false);
                $t->date('visible_jusqu_au')->nullable()->comment('cachée après cette date (vide = toujours)');
                $t->unsignedBigInteger('id_auteur')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('notes_services_lues')) {
            Schema::create('notes_services_lues', function (Blueprint $t) {
                $t->unsignedBigInteger('id_note');
                $t->unsignedBigInteger('id_utilisateur');
                $t->dateTime('lu_le');
                $t->primary(['id_note', 'id_utilisateur']);
                $t->index('id_utilisateur');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notes_services_lues');
        Schema::dropIfExists('notes_services');
    }
};
