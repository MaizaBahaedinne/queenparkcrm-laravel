<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 📱 Espace client par numéro de téléphone :
 *  - clients_espaces : un compte par numéro (8 chiffres) ; il voit tous les contrats où ce numéro figure
 *    (téléphones 1, 2, 3 ou WhatsApp). Pas de mot de passe tant que le client ne s'est pas connecté une première fois ;
 *  - clients_codes : codes à 6 chiffres envoyés par WhatsApp / SMS (première connexion, mot de passe oublié), gardés hachés ;
 *  - sav_demandes / sav_messages : service après-vente (demande, échanges avec l'équipe, statut) ;
 *  - preparations_mariage : « Préparer mon mariage » (horaires, musique, invités, demandes, checklist), une par contrat ;
 *  - reservations.espace_client_ferme : l'équipe peut fermer l'espace d'un contrat.
 * L'ancienne table clients_comptes (identifiant par contrat) reste en place mais ne sert plus à se connecter.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clients_espaces')) {
            Schema::create('clients_espaces', function (Blueprint $t) {
                $t->id();
                $t->char('telephone', 8)->unique();
                $t->string('mot_de_passe')->nullable();
                $t->unsignedTinyInteger('tentatives')->default(0);
                $t->dateTime('bloque_jusqu')->nullable();
                $t->dateTime('derniere_connexion')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('clients_codes')) {
            Schema::create('clients_codes', function (Blueprint $t) {
                $t->id();
                $t->char('telephone', 8)->index();
                $t->string('code');
                $t->string('canal', 20)->nullable();
                $t->unsignedTinyInteger('essais')->default(0);
                $t->dateTime('expire_a');
                $t->dateTime('utilise_a')->nullable();
                $t->string('ip', 45)->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }
        if (! Schema::hasTable('sav_demandes')) {
            Schema::create('sav_demandes', function (Blueprint $t) {
                $t->id();
                $t->integer('id_reservation')->index();
                $t->char('telephone', 8)->index();
                $t->string('categorie', 30);
                $t->string('sujet', 150);
                $t->string('statut', 20)->default('ouverte')->index();
                $t->boolean('lu_equipe')->default(false);
                $t->boolean('lu_client')->default(true);
                $t->dateTime('ferme_a')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('sav_messages')) {
            Schema::create('sav_messages', function (Blueprint $t) {
                $t->id();
                $t->foreignId('id_demande')->constrained('sav_demandes')->cascadeOnDelete();
                $t->string('auteur', 10); // client | equipe
                $t->string('auteur_nom', 100)->nullable();
                $t->text('texte');
                $t->timestamp('created_at')->useCurrent();
            });
        }
        if (! Schema::hasTable('preparations_mariage')) {
            Schema::create('preparations_mariage', function (Blueprint $t) {
                $t->id();
                $t->integer('id_reservation')->unique();
                $t->json('donnees');
                $t->char('modifie_par', 8)->nullable();
                $t->dateTime('vu_equipe_a')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasColumn('reservations', 'espace_client_ferme')) {
            Schema::table('reservations', function (Blueprint $t) {
                $t->boolean('espace_client_ferme')->default(false);
            });
        }

        DB::table('whatsapp_modeles')->insertOrIgnore([
            ['code' => 'code_connexion', 'titre' => 'Client : code de connexion à l\'espace client', 'actif' => 1,
                'texte' => 'Queen Park : votre code de connexion est {code}. Il expire dans 10 minutes. Ne le communiquez à personne.'],
        ]);
        // Les accès ne sont plus un identifiant + mot de passe : le client se connecte avec son numéro.
        DB::table('whatsapp_modeles')->where('code', 'acces_client')
            ->where('texte', "Bonjour {client},\nVoici vos accès à votre espace client Queen Park (contrat, paiements, messages) :\n{acces}\nQueen Park")
            ->update(['texte' => "Bonjour {client},\nVotre espace client Queen Park (contrats, paiements, messages, préparation du mariage, service après-vente) :\n{acces}\nQueen Park"]);
    }

    public function down(): void
    {
        Schema::dropIfExists('sav_messages');
        Schema::dropIfExists('sav_demandes');
        Schema::dropIfExists('preparations_mariage');
        Schema::dropIfExists('clients_codes');
        Schema::dropIfExists('clients_espaces');
        if (Schema::hasColumn('reservations', 'espace_client_ferme')) {
            Schema::table('reservations', fn (Blueprint $t) => $t->dropColumn('espace_client_ferme'));
        }
        DB::table('whatsapp_modeles')->where('code', 'code_connexion')->delete();
    }
};
