<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Schéma de référence Queen Park (équivalent des versions 1 à 27 de l'ancien config/migrations.php).
 *
 * Chaque table est créée seulement si elle n'existe pas : sur une copie de la base historique
 * `queen-park-v2`, cette migration ne modifie rien. Sur une base vide, elle recrée la même structure
 * (identifiants INT signés, mêmes clés étrangères et index).
 *
 * Non repris : `reservation_sorties` (jamais utilisée, QA R24) et `qp_schema_migrations`
 * (remplacée par la table `migrations` de Laravel).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->create('salles', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('nom', 255);
            $t->boolean('active')->default(true)->comment('0 = salle fermée, gardée pour les anciens contrats');
        });

        $this->create('utilisateurs', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('nom', 100);
            $t->string('email', 150)->unique();
            $t->string('mot_de_passe', 255);
            $t->string('role', 50)->nullable()->default('admin');
            $t->text('permissions')->nullable();
            $t->text('autorisations')->nullable();
            $t->text('webauthn_id')->nullable();
            $t->string('photo', 255)->nullable();
            $t->timestamp('date_creation')->useCurrent();
        });

        $this->create('reservations', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('numero')->nullable()->comment('Numéro affiché : une suite par type de service');
            $t->integer('id_contrat_salle')->nullable()->index();
            $t->string('type_service', 50);
            $t->integer('service_id')->nullable();
            $t->date('date_reservation')->index();
            $t->time('heure_debut');
            $t->time('heure_fin');
            $t->string('cin', 20)->nullable()->index();
            $t->date('date_delivrance')->nullable();
            $t->string('nom_client', 100)->nullable()->index();
            $t->string('prenom_client', 100)->nullable();
            $t->mediumText('adresse')->nullable();
            $t->string('telephone', 100)->nullable()->index();
            $t->string('telephone2', 100)->nullable();
            $t->string('telephone3', 100)->nullable();
            $t->string('whatsapp', 20)->nullable();
            $t->string('type_evenement', 50)->nullable();
            $t->string('noms_maries', 150)->nullable();
            $t->integer('nombre_invites')->nullable();
            $t->mediumText('options_choisies')->nullable();
            $t->string('source_connaissance', 100)->nullable();
            $t->decimal('prix_total', 10, 3)->nullable()->default(0);
            $t->decimal('avance', 10, 3)->nullable()->default(0);
            $t->decimal('reste', 10, 3)->nullable()->default(0);
            $t->string('type_contrat', 50)->nullable()->index();
            $t->timestamp('date_creation')->useCurrent()->index('idx_resa_creation');
            $t->string('statut', 20)->nullable()->default('valide')->index();
            $t->string('source_client', 255)->nullable();
            $t->date('date_limite')->nullable()->index();
            $t->string('ajoute_par', 100)->nullable()->index();
            $t->mediumText('motif_annulation')->nullable();
            $t->string('annule_par', 100)->nullable();
            $t->string('wilaya', 100)->nullable();

            $t->index(['type_service', 'date_reservation'], 'idx_resa_service_date');
            $t->index(['type_service', 'numero'], 'idx_type_numero');
            $t->foreign('id_contrat_salle', 'fk_reservations_contrat_salle')
                ->references('id')->on('reservations')->nullOnDelete()->cascadeOnUpdate();
        }, function () {
            // Numéro suivant dans la suite du service, si l'insertion n'en donne pas (même trigger que l'ancienne base).
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::unprepared('CREATE TRIGGER reservations_numero BEFORE INSERT ON reservations FOR EACH ROW
                    SET NEW.numero = IFNULL(NEW.numero, (SELECT COALESCE(MAX(r.numero), 0) + 1 FROM reservations r WHERE r.type_service = NEW.type_service))');
            }
        });

        $this->create('paiements', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('id_reservation');
            $t->string('type_service', 50)->nullable();
            $t->decimal('montant', 10, 3)->default(0);
            $t->string('recu_par', 100)->nullable();
            $t->timestamp('date_paiement')->useCurrent()->index('idx_paiements_date');

            $t->index('id_reservation', 'idx_paiements_reservation');
            $t->foreign('id_reservation', 'fk_paiements_reservation')
                ->references('id')->on('reservations')->restrictOnDelete()->cascadeOnUpdate();
        }, function () {
            if (DB::getDriverName() !== 'sqlite') {
                DB::statement('ALTER TABLE paiements ADD CONSTRAINT chk_paiements_montant CHECK (montant > 0)');
            }
        });

        $this->create('historique_modifications', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('id_reservation')->nullable();
            $t->string('modifie_par', 100)->nullable();
            $t->text('action')->nullable();
            $t->timestamp('date_modification')->useCurrent();
            $t->text('details_ancien')->nullable();
            $t->text('details_nouveau')->nullable();

            $t->index('id_reservation', 'idx_historique_reservation');
            $t->foreign('id_reservation', 'fk_historique_reservation')
                ->references('id')->on('reservations')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('clients', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('cin', 50)->nullable()->index('idx_clients_cin');
            $t->date('date_delivrance')->nullable();
            $t->string('nom', 100);
            $t->string('prenom', 100);
            $t->string('telephone', 100);
            $t->string('telephone2', 100)->nullable();
            $t->text('adresse')->nullable();
            $t->timestamp('date_ajout')->useCurrent();
        });

        $this->create('clients_comptes', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('id_reservation')->unique('uq_cc_reservation');
            $t->string('identifiant', 80)->unique('uq_cc_identifiant');
            $t->string('mot_de_passe', 255);
            $t->boolean('doit_changer')->default(true);
            $t->boolean('actif')->default(true);
            $t->integer('tentatives')->default(0);
            $t->dateTime('bloque_jusqu')->nullable();
            $t->dateTime('derniere_connexion')->nullable();
            $t->timestamp('date_creation')->useCurrent();

            $t->foreign('id_reservation', 'fk_cc_reservation')
                ->references('id')->on('reservations')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('clients_messages', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('id_reservation');
            $t->text('message');
            $t->timestamp('date_message')->useCurrent();
            $t->boolean('lu')->default(false)->index('idx_cm_lu');
            $t->text('reponse')->nullable();
            $t->string('repondu_par', 100)->nullable();
            $t->dateTime('date_reponse')->nullable();
            $t->string('vu_par', 100)->nullable();
            $t->dateTime('date_vu')->nullable();
            $t->boolean('important')->default(false);
            $t->string('note_rappel', 255)->nullable();
            $t->string('important_par', 100)->nullable();
            $t->enum('auteur', ['client', 'admin'])->default('client');
            $t->string('auteur_nom', 100)->nullable();
            $t->dateTime('date_vu_client')->nullable();
            $t->string('regle_par', 100)->nullable();
            $t->dateTime('date_regle')->nullable();

            $t->foreign('id_reservation', 'fk_cm_reservation')
                ->references('id')->on('reservations')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('clients_messages_fichiers', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('id_reservation');
            $t->integer('id_message')->nullable()->index('idx_cmf_message');
            $t->char('jeton', 32)->unique('uq_cmf_jeton');
            $t->string('nom_original', 255);
            $t->string('fichier', 100);
            $t->string('apercu', 100)->nullable();
            $t->enum('type', ['photo', 'video']);
            $t->string('mime', 100)->default('');
            $t->bigInteger('taille')->default(0);
            $t->bigInteger('recu')->default(0);
            $t->decimal('duree', 8, 2)->nullable();
            $t->enum('statut', ['en_cours', 'pret', 'lie'])->default('en_cours');
            $t->timestamp('date_creation')->useCurrent();

            $t->index(['id_reservation', 'statut'], 'idx_cmf_resa_statut');
            $t->foreign('id_reservation', 'fk_cmf_reservation')
                ->references('id')->on('reservations')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('clients_avis', function (Blueprint $t) {
            $t->integer('id_reservation')->primary();
            $t->tinyInteger('note_salle');
            $t->tinyInteger('note_service');
            $t->text('reclamation')->nullable();
            $t->dateTime('date_avis');

            $t->foreign('id_reservation', 'fk_avis_reservation')
                ->references('id')->on('reservations')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('serveurs', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('nom', 255)->index('idx_serveurs_nom');
            $t->string('photo', 255)->nullable();
            $t->timestamp('date_ajout')->useCurrent();
            $t->string('type_employe', 50)->nullable()->default('serveur');
            $t->decimal('salaire', 10, 3)->nullable()->default(0);
            $t->decimal('avance', 10, 3)->nullable()->default(0);
            $t->string('dernier_reset', 20)->nullable()->default('');
            $t->string('derniere_avance_note', 255)->nullable()->default('');
            $t->string('type_acces', 50)->nullable()->default('affecte');
            $t->string('poste', 100)->nullable();
            $t->integer('id_utilisateur')->nullable()->unique('uq_serveurs_utilisateur');

            $t->foreign('id_utilisateur', 'fk_serveurs_utilisateur')
                ->references('id')->on('utilisateurs')->nullOnDelete()->cascadeOnUpdate();
        });

        $this->create('reservation_serveurs', function (Blueprint $t) {
            $t->integer('id_reservation');
            $t->integer('id_serveur')->index('idx_resa_serveurs_serveur');
            $t->primary(['id_reservation', 'id_serveur']);

            $t->foreign('id_reservation', 'fk_resa_serveurs_reservation')
                ->references('id')->on('reservations')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('id_serveur', 'fk_resa_serveurs_serveur')
                ->references('id')->on('serveurs')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('reservation_entrees', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('id_reservation')->nullable()->index('idx_entrees_reservation');
            $t->string('quantite', 50)->nullable();
            $t->string('nature', 255)->nullable();
            $t->string('moment', 50)->nullable();
            $t->string('ajoute_par', 100)->nullable()->default('Admin');
            $t->timestamp('date_ajout')->useCurrent();
            $t->string('quantite_restante', 50)->nullable();
            $t->string('quantite_consommee', 50)->nullable();

            $t->foreign('id_reservation', 'fk_entrees_reservation')
                ->references('id')->on('reservations')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('reservation_satisfaction', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('id_reservation')->nullable()->unique('uq_satisfaction_reservation');
            $t->string('niveau', 50)->nullable();
            $t->text('remarque')->nullable();
            $t->string('ajoute_par', 100)->nullable();
            $t->timestamp('date_ajout')->useCurrent();
            $t->integer('note_salle')->nullable()->default(0);
            $t->integer('note_service')->nullable()->default(0);
            $t->string('nom_prenom_client', 255)->nullable();
            $t->longText('photo_client')->nullable();
            $t->boolean('afficher_diaporama')->nullable()->default(false);
            $t->string('nom_receptionnaire', 255)->nullable();

            $t->foreign('id_reservation', 'fk_satisfaction_reservation')
                ->references('id')->on('reservations')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('salaires_mois', function (Blueprint $t) {
            $t->char('cycle', 7)->comment('YYYY-MM = cycle qui commence le 06 de ce mois');
            $t->integer('id_employe');
            $t->string('nom', 255)->default('');
            $t->decimal('salaire', 10, 3)->default(0);
            $t->timestamp('maj')->useCurrent()->useCurrentOnUpdate();
            $t->primary(['cycle', 'id_employe']);
        });

        foreach (['artistes' => ['nom_artiste', '#f59e0b'], 'photographes' => ['nom_pack', '#64748b'], 'chanteurs' => ['nom_chanteur', '#ec4899']] as $table => [$nom, $couleur]) {
            $this->create($table, function (Blueprint $t) use ($table, $nom, $couleur) {
                $t->integer('id', true);
                $t->string($nom, 255);
                $t->decimal('prix', 10, 3)->default(0);
                $t->string('couleur', 7)->nullable()->default($couleur);
                $t->string('telephone', 20)->nullable();
                $t->integer('ordre')->default(0);
                if ($table !== 'photographes') {
                    $t->string('photo', 120)->nullable();
                }
            });
        }

        $this->create('tarifs_musiciens', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('nombre');
            $t->decimal('prix', 10, 3)->default(0);
        });

        $this->create('depenses_limousine', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('categorie', 50)->nullable()->default('Autre');
            $t->string('description', 255)->default('');
            $t->decimal('montant', 10, 3);
            $t->date('date_depense');
            $t->string('ajoute_par', 100)->nullable();
            $t->timestamp('date_enregistrement')->useCurrent();
            $t->timestamp('date_saisie')->useCurrent();
        });

        $this->create('lieux_sauvegardes', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('nom_lieu', 255);
            $t->decimal('latitude', 10, 8);
            $t->decimal('longitude', 10, 8);
            $t->timestamp('date_ajout')->useCurrent();
        });

        $this->create('contacts_prestataires', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('type', 20);
            $t->string('nom', 255);
            $t->string('telephone', 20)->nullable();
            $t->unique(['type', 'nom'], 'uq_contact');
        });

        $this->create('parametres', function (Blueprint $t) {
            $t->string('cle', 100)->primary();
            $t->text('valeur')->nullable();
        });

        $this->create('whatsapp_messages', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('cle', 190)->unique('uq_wa_cle');
            $t->string('type', 50);
            $t->integer('id_reservation')->nullable()->index('idx_wa_reservation');
            $t->string('destinataire', 255)->nullable();
            $t->string('source', 60)->nullable();
            $t->string('telephone', 20)->nullable();
            $t->string('telephone_brut', 100)->nullable();
            $t->text('message');
            $t->string('statut', 20)->default('en_attente')->index('idx_wa_statut');
            $t->text('erreur')->nullable();
            $t->integer('tentatives')->default(0);
            $t->string('envoye_par', 100)->nullable();
            $t->timestamp('date_creation')->useCurrent();
            $t->dateTime('date_envoi')->nullable();
            $t->string('groupe', 100)->nullable();

            $t->index(['groupe', 'telephone'], 'idx_wa_groupe_tel');
            $t->index(['statut', 'source'], 'idx_wa_statut_source');
            $t->foreign('id_reservation', 'fk_wa_reservation')
                ->references('id')->on('reservations')->nullOnDelete()->cascadeOnUpdate();
        });

        $this->create('sms_messages', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('cle', 190)->unique('uq_sms_cle');
            $t->string('type', 50);
            $t->integer('id_reservation')->nullable()->index('idx_sms_reservation');
            $t->string('destinataire', 255)->nullable();
            $t->string('source', 60)->nullable();
            $t->string('telephone', 20)->nullable();
            $t->string('telephone_brut', 100)->nullable();
            $t->text('message');
            $t->string('statut', 20)->default('en_attente')->index('idx_sms_statut');
            $t->text('erreur')->nullable();
            $t->integer('tentatives')->default(0);
            $t->string('envoye_par', 100)->nullable();
            $t->timestamp('date_creation')->useCurrent();
            $t->dateTime('date_envoi')->nullable();

            $t->foreign('id_reservation', 'fk_sms_reservation')
                ->references('id')->on('reservations')->nullOnDelete()->cascadeOnUpdate();
        });

        $this->create('whatsapp_modeles', function (Blueprint $t) {
            $t->string('code', 50)->primary();
            $t->string('titre', 150);
            $t->text('texte');
            $t->boolean('actif')->default(true);
            $t->string('template_meta', 100)->nullable();
        });

        $this->create('whatsapp_admins', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('nom', 150);
            $t->string('telephone', 20)->nullable();
            $t->string('services', 255)->default('');
            $t->string('evenements', 100)->default('');
            $t->boolean('actif')->default(true);
        });

        $this->create('whatsapp_presta_etat', function (Blueprint $t) {
            $t->integer('id_reservation');
            $t->string('contact', 60);
            $t->char('empreinte', 32);
            $t->boolean('annule')->default(false);
            $t->primary(['id_reservation', 'contact']);

            $t->foreign('id_reservation', 'fk_wa_etat_reservation')
                ->references('id')->on('reservations')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('cin_recherches', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('id_utilisateur');
            $t->string('utilisateur', 150)->nullable();
            $t->string('cin', 20);
            $t->boolean('trouve')->default(false);
            $t->string('ip', 45)->nullable();
            $t->timestamp('date_recherche')->useCurrent();
            $t->index(['id_utilisateur', 'date_recherche'], 'idx_cin_user_date');
        });
    }

    public function down(): void
    {
        // Volontairement vide : ces tables portent les données historiques de Queen Park.
        // On ne les supprime jamais par un rollback.
    }

    private function create(string $table, Closure $definition, ?Closure $after = null): void
    {
        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $t) use ($definition) {
            $t->engine = 'InnoDB';
            $definition($t);
        });

        if ($after) {
            $after();
        }
    }
};
