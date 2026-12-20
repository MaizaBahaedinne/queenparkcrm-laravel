<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 💬 Assistant Facebook / Instagram : les événements reçus de Meta (messages, commentaires), les conversations
 * et leurs messages (client, IA, équipe). Une conversation peut être reprise par l'équipe : l'IA se tait alors.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('meta_evenements')) {
            Schema::create('meta_evenements', function (Blueprint $t) {
                $t->id();
                $t->string('cle', 191)->unique()->comment('identifiant Meta du message ou du commentaire (évite les doublons)');
                $t->string('type', 30)->comment('message | echo | commentaire');
                $t->string('canal', 20)->comment('facebook | instagram');
                $t->json('donnees');
                $t->string('statut', 20)->default('a_traiter')->index()->comment('a_traiter | traite | ignore | erreur');
                $t->unsignedTinyInteger('essais')->default(0);
                $t->text('erreur')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('meta_conversations')) {
            Schema::create('meta_conversations', function (Blueprint $t) {
                $t->id();
                $t->string('canal', 20);
                $t->string('id_client', 64)->comment('identifiant de la personne pour la page (PSID / IGSID)');
                $t->string('nom', 150)->nullable();
                $t->unsignedBigInteger('id_prospect')->nullable()->index();
                $t->boolean('ia_active')->default(true)->comment('false : l\'équipe a repris la main');
                $t->dateTime('pause_jusqu_a')->nullable()->comment('l\'équipe a répondu depuis Meta : l\'IA attend');
                $t->string('raison_equipe', 255)->nullable();
                $t->dateTime('derniere_activite')->nullable()->index();
                $t->timestamps();
                $t->unique(['canal', 'id_client']);
            });
        }

        if (! Schema::hasTable('meta_messages')) {
            Schema::create('meta_messages', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('id_conversation')->index();
                $t->string('auteur', 20)->comment('client | ia | equipe');
                $t->text('texte');
                $t->string('meta_id', 191)->nullable()->index();
                $t->string('statut', 20)->default('ok')->comment('ok | erreur');
                $t->text('erreur')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_messages');
        Schema::dropIfExists('meta_conversations');
        Schema::dropIfExists('meta_evenements');
    }
};
