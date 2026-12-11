<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 💌 Invitations en ligne : le couple crée, depuis son espace client, le lien de sa carte d'invitation
 * (une par contrat de salle) et le partage à ses invités (Facebook, Messenger, WhatsApp, Instagram, TikTok…).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('invitations')) {
            Schema::create('invitations', function (Blueprint $t) {
                $t->id();
                $t->integer('id_reservation')->unique();
                $t->char('jeton', 32)->unique();
                $t->string('prenom_1', 60);
                $t->string('prenom_2', 60);
                $t->boolean('actif')->default(true);
                $t->unsignedInteger('vues')->default(0);
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
