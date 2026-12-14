<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🔔 Notifications d'activité : une ligne par personne qui la reçoit (lu / non lu),
 * les réglages de chacun par type d'événement, et les téléphones abonnés aux notifications push.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications_activite')) {
            Schema::create('notifications_activite', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->integer('id_utilisateur');
                $t->string('type', 50);
                $t->string('titre', 190);
                $t->string('texte', 255)->nullable();
                $t->string('lien', 255)->nullable();
                $t->integer('id_reservation')->nullable()->index();
                $t->string('auteur', 100)->nullable();
                $t->dateTime('lu_le')->nullable();
                $t->dateTime('cree_le')->useCurrent()->index();
                $t->index(['id_utilisateur', 'lu_le'], 'idx_notif_utilisateur_lu');
                $t->foreign('id_utilisateur', 'fk_notif_utilisateur')->references('id')->on('utilisateurs')->cascadeOnDelete()->cascadeOnUpdate();
                $t->foreign('id_reservation', 'fk_notif_reservation')->references('id')->on('reservations')->nullOnDelete()->cascadeOnUpdate();
            });
        }
        if (! Schema::hasTable('notifications_reglages')) {
            Schema::create('notifications_reglages', function (Blueprint $t) {
                $t->integer('id_utilisateur');
                $t->string('type', 50);
                $t->boolean('actif')->default(true);
                $t->boolean('push')->default(true);
                $t->string('portee', 10)->default('equipe')->comment('equipe = sa branche, tous = toute l\'activité');
                $t->primary(['id_utilisateur', 'type']);
                $t->foreign('id_utilisateur', 'fk_notif_reglage_utilisateur')->references('id')->on('utilisateurs')->cascadeOnDelete()->cascadeOnUpdate();
            });
        }
        if (! Schema::hasTable('push_abonnements')) {
            Schema::create('push_abonnements', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->integer('id_utilisateur')->index();
                $t->char('cle', 64)->unique()->comment('sha256 de l\'adresse d\'envoi');
                $t->text('endpoint');
                $t->string('p256dh', 255);
                $t->string('auth', 255);
                $t->string('appareil', 255)->nullable();
                $t->dateTime('cree_le')->useCurrent();
                $t->foreign('id_utilisateur', 'fk_push_utilisateur')->references('id')->on('utilisateurs')->cascadeOnDelete()->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('push_abonnements');
        Schema::dropIfExists('notifications_reglages');
        Schema::dropIfExists('notifications_activite');
    }
};
