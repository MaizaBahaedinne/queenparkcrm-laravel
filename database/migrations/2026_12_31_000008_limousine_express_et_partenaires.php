<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Limousine :
 *  - réservation express (dernière minute) : le strict minimum, à compléter ensuite ; pas de contrat tant qu'elle est express ;
 *  - partenaires apporteurs (hôtels, agences, organisateurs…) qui réservent pour leurs clients, avec leur espace
 *    (téléphone + code à 6 chiffres) pour envoyer des demandes et suivre leurs réservations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $t) {
            if (! Schema::hasColumn('reservations', 'express')) {
                $t->boolean('express')->default(false)->comment('réservation express : à compléter, pas de contrat');
            }
            if (! Schema::hasColumn('reservations', 'id_apporteur')) {
                $t->integer('id_apporteur')->nullable()->index()->comment('partenaires_apporteurs.id : commandé par');
            }
            if (! Schema::hasColumn('reservations', 'paye_par')) {
                $t->string('paye_par', 20)->nullable()->comment('passager | partenaire');
            }
        });

        if (! Schema::hasTable('partenaires_apporteurs')) {
            Schema::create('partenaires_apporteurs', function (Blueprint $t) {
                $t->id();
                $t->string('nom', 150);
                $t->string('type', 30)->nullable()->comment('hotel | agence | organisateur | autre');
                $t->string('contact', 150)->nullable()->comment('personne à contacter');
                $t->string('telephone', 20)->unique()->comment('8 chiffres : sert à la connexion');
                $t->string('email', 150)->nullable();
                $t->text('code_acces')->comment('code à 6 chiffres, chiffré');
                $t->unsignedTinyInteger('tentatives')->default(0);
                $t->dateTime('bloque_jusqu')->nullable();
                $t->dateTime('derniere_connexion')->nullable();
                $t->boolean('actif')->default(true);
                $t->text('notes')->nullable();
                $t->string('ajoute_par', 100)->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('demandes_limousine')) {
            Schema::create('demandes_limousine', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('id_apporteur')->index();
                $t->string('passager_nom', 150);
                $t->string('passager_telephone', 20);
                $t->date('date_course')->index();
                $t->time('heure');
                $t->mediumText('trajet')->comment('même JSON que reservations.options_choisies');
                $t->text('remarque')->nullable();
                $t->string('statut', 20)->default('en_attente')->index()->comment('en_attente | acceptee | refusee | annulee');
                $t->text('motif_refus')->nullable();
                $t->integer('id_reservation')->nullable()->index();
                $t->string('traite_par', 100)->nullable();
                $t->dateTime('traite_le')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes_limousine');
        Schema::dropIfExists('partenaires_apporteurs');
        Schema::table('reservations', function (Blueprint $t) {
            foreach (['express', 'id_apporteur', 'paye_par'] as $c) {
                if (Schema::hasColumn('reservations', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
    }
};
