<?php

namespace Tests\Feature\Reprise;

use App\Models\Reservation;
use App\Models\Salle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;

/** 📦 Import de l'ancienne application QueenOnline : une petite ancienne base fictive est créée sur le même serveur. */
class ImportAncienneBaseTest extends TestCase
{
    use RefreshDatabase;

    private const SOURCE = 'queenpark_ancienne_test';

    /** PNG 1×1 */
    private const PHOTO = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('serveurs');
        $this->creerAncienneBase();
    }

    protected function tearDown(): void
    {
        $this->pdo()->exec('DROP DATABASE IF EXISTS `'.self::SOURCE.'`');
        parent::tearDown();
    }

    /** Connexion à part : le CREATE/DROP ne doit pas fermer la transaction du test. */
    private function pdo(): PDO
    {
        $c = config('database.connections.'.config('database.default'));

        return new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }

    private function creerAncienneBase(): void
    {
        $db = $this->pdo();
        $db->exec('DROP DATABASE IF EXISTS `'.self::SOURCE.'`');
        $db->exec('CREATE DATABASE `'.self::SOURCE.'` CHARACTER SET utf8mb4');
        $db->exec('USE `'.self::SOURCE.'`');
        $photo = self::PHOTO;
        $db->exec(<<<SQL
            CREATE TABLE tbl_roles (roleId INT, role VARCHAR(50));
            CREATE TABLE tbl_users (userId INT PRIMARY KEY, email VARCHAR(128), password VARCHAR(128), name VARCHAR(128), nom VARCHAR(100), prenom VARCHAR(100),
                mobile VARCHAR(20), mobile2 VARCHAR(20), cin VARCHAR(50), dateCin DATE, roleId INT, n VARCHAR(10), rue VARCHAR(100), ville VARCHAR(100),
                codePostal VARCHAR(10), source VARCHAR(30), birthday DATE, Sexe VARCHAR(10), matricule VARCHAR(50), raisonSocial VARCHAR(100),
                isDeleted TINYINT DEFAULT 0, avatar LONGTEXT, createdDtm DATETIME);
            CREATE TABLE tbl_salle (salleID INT, nom VARCHAR(100));
            CREATE TABLE tbl_reservation (reservationID INT, salleId INT, clientId INT, dateDebut DATE, dateFin DATE, heureDebut TIME, heureFin TIME, type VARCHAR(50),
                titre VARCHAR(150), nbPlace INT, prix DECIMAL(10,3), cuisine TINYINT, tableCM TINYINT, gateau TINYINT, statut INT, noteAdmin TEXT,
                demandeEcheance DATE, createdBy INT, createdDTM DATETIME);
            CREATE TABLE tbl_contrat (contratID INT, reservationID INT, createdDate DATETIME, createdBy INT);
            CREATE TABLE tbl_paiement (paiementId INT, reservationId INT, valeur DECIMAL(10,3), recepteurId INT, libele VARCHAR(100), createdDate DATETIME);
            CREATE TABLE tbl_reservation_voiture (reservationVId INT, reservationId INT, clientId INT, date DATETIME, depart VARCHAR(10), l1 VARCHAR(100), l2 VARCHAR(100),
                l3 VARCHAR(100), l4 VARCHAR(100), voitureName VARCHAR(50), mobile1 VARCHAR(20), mobile2 VARCHAR(20), prix DECIMAL(10,3), avance DECIMAL(10,3), statut INT,
                noteAdmin TEXT, createdBy INT, createdDTM DATETIME);
            CREATE TABLE tbl_paiement_voiture (paiementId INT, reservationVId INT, valeur DECIMAL(10,3), recepteurId INT, libele VARCHAR(100), createdDate DATETIME);
            CREATE TABLE tbl_reservation_troupe (reservationTId INT, reservationId INT, clientId INT, packId INT, chanteurs VARCHAR(255), date DATE, heure TIME, prix DECIMAL(10,3),
                statut INT, noteAdmin TEXT, createdBy INT, createdDTM DATETIME);
            CREATE TABLE tbl_pack_troupe (packId INT, nom VARCHAR(100));
            CREATE TABLE tbl_paiement_troupe (paiementId INT, reservationTroupeId INT, valeur DECIMAL(10,3), recepteurId INT, libele VARCHAR(100), createdDate DATETIME);
            CREATE TABLE tbl_satisfaction (satisfactionId INT, reservationId INT, salle INT, service INT, proprete INT, lumiere INT, decoration INT, photographe INT,
                musicale INT, voiture INT, entre INT, sortie INT, reclamation TEXT, createdBy INT, createdDTM DATETIME);
            CREATE TABLE tbl_services_feedbacks (id INT, reservationId INT, note_salle INT, note_service INT, nom VARCHAR(100), commentaire TEXT, photo_user LONGTEXT);
            CREATE TABLE tbl_services_entrees (entreeId INT, reservationId INT, quantite INT, nature VARCHAR(100), moment_service VARCHAR(50), note TEXT, createdBy INT);
            CREATE TABLE tbl_services_retours (retourId INT, entreeId INT, quantiteRetournee INT, noteRetour TEXT, createdBy INT, createdDTM DATETIME);
            CREATE TABLE tbl_service_affectation (reservationId INT, userId INT, createdDTM INT, createdBy INT, isChef TINYINT);
            CREATE TABLE tbl_relance (relanceId INT, reservationId INT, createdBy INT, createdDTM DATETIME);
            CREATE TABLE tbl_sms (smsId INT, destination VARCHAR(30), text TEXT, type VARCHAR(30), statut INT, createdBy INT, createdDtm DATETIME);

            INSERT INTO tbl_roles VALUES (1, 'System Administrator'), (9, 'Serveur');
            INSERT INTO tbl_users (userId, email, name, nom, prenom, mobile, mobile2, cin, dateCin, roleId, n, rue, ville, codePostal, source, birthday, Sexe,
                matricule, raisonSocial, isDeleted, avatar, createdDtm) VALUES
                (1, 'admin@ancien.tn', 'Hatem Gérant', NULL, NULL, NULL, NULL, NULL, NULL, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '2019-01-01'),
                (2, 'x@ancien.tn', 'Ali Serveur', NULL, NULL, '22111222', NULL, NULL, NULL, 9, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, '$photo', '2019-01-01'),
                (3, 'y@ancien.tn', 'Sami Déjà Là', NULL, NULL, NULL, NULL, NULL, NULL, 9, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '2019-01-01'),
                (10, 'sarra@client.tn', NULL, 'Ben Salah', 'Sarra', '98 765 432', '5123456', '09876543', '2015-05-05', 4, '12', 'Rue Habib', 'Sousse', '4000',
                    'amis', '1995-02-03', 'F', NULL, NULL, 0, NULL, '2023-01-10 10:00:00'),
                (11, 'pas-un-email', NULL, 'Trabelsi', 'Youssef', '20000001', NULL, 'ENC1:abc', NULL, 4, NULL, NULL, NULL, NULL, 'reseaux', NULL, 'M',
                    'MF123', 'Société Y', 1, NULL, '2023-02-10 10:00:00'),
                (12, NULL, NULL, 'Client', 'Existant', '55000111', NULL, NULL, NULL, 4, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL);
            INSERT INTO tbl_salle VALUES (1, 'Soltana'), (2, 'Terrasse Soltana'), (3, 'Laylina');
            INSERT INTO tbl_reservation VALUES
                (100, 1, 10, '2030-06-20', '2030-06-20', '20:00', '02:00', 'Marriage', 'Sarra & Youssef', 300, 12000, 1, 0, 1, 1, 'Client VIP', NULL, 1, '2023-01-10'),
                (101, 2, 11, '2030-07-01', '2030-07-01', NULL, NULL, '\tHena\t', 'Henna Y', 0, 5000, 0, 1, 0, 2, NULL, '2030-05-01', 1, '2023-02-11'),
                (102, 3, 12, '2020-08-01', '2020-08-01', '21:00', '23:00', 'fete', NULL, 100, 3000, 0, 0, 0, 3, 'Report', NULL, 1, '2020-01-01');
            INSERT INTO tbl_contrat VALUES (7, 100, '2023-01-01', 1), (55, 100, '2023-01-12', 1);
            INSERT INTO tbl_paiement VALUES (1, 100, 3000, 1, 'Espèces', '2023-01-12'), (2, 100, 2000, 2, 'Chèque 123', '2023-03-01'),
                (3, 100, -500, 1, 'Rendu', '2023-04-01'), (4, 101, 0, 1, NULL, '2023-02-11');
            INSERT INTO tbl_reservation_voiture VALUES (1, 100, 10, '2030-06-20 00:00:00', '18:30', 'Maison', 'Coiffeuse', '.', 'Hôtel', 'BMW', NULL, NULL, 800, 300, 1,
                'Décorer la voiture', 1, '2023-01-15');
            INSERT INTO tbl_reservation_voiture (reservationVId, reservationId, date, prix, statut) VALUES (3, 100, NULL, 900, 1);
            INSERT INTO tbl_paiement_voiture VALUES (1, 1, 300, 1, 'Avance limousine', '2023-01-15'), (3, 3, 700, 1, NULL, '2023-01-16');
            INSERT INTO tbl_pack_troupe VALUES (4, 'Pack 8 musiciens');
            INSERT INTO tbl_reservation_troupe VALUES (1, 100, 10, 4, 'Ahmed, Mohamed', '2030-06-20', NULL, 2500, 1, NULL, 1, '2023-01-16');
            INSERT INTO tbl_satisfaction VALUES (1, 100, 5, 4, 3, 5, 5, 0, 4, 0, 5, 4, 'Retard du DJ', 1, '2030-06-21');
            INSERT INTO tbl_services_feedbacks VALUES (1, 100, 5, 5, 'Sarra B.', 'Soirée parfaite', '$photo');
            INSERT INTO tbl_services_entrees VALUES (1, 100, 24, 'Coca', 'Dîner', 'Frigo 2', 1), (2, 100, 10, 'Eau', 'Soirée', NULL, 1);
            INSERT INTO tbl_services_retours VALUES (1, 1, 4, 'Cassées', 1, '2030-06-21'), (2, 1, 2, NULL, 1, '2030-06-21');
            INSERT INTO tbl_service_affectation VALUES (100, 2, 1782000000, 1, 0), (100, 3, 1782000000, 1, 1), (100, 2, 1782000001, 1, 0);
            INSERT INTO tbl_relance VALUES (1, 101, 1, '2023-03-05 09:00:00');
            INSERT INTO tbl_sms VALUES (1, '98765432', 'Merci pour votre avance', 'paiement', 1, 1, '2023-01-12'), (2, '20000001', 'Rappel', 'relance', 0, 1, '2023-03-05');
            SQL);
    }

    public function test_import_complet_selon_le_mapping(): void
    {
        // Données de la nouvelle application : réservations et paiements effacés, le reste gardé
        $soltana = Salle::factory()->create(['nom' => 'Soltana']);
        $test = Reservation::factory()->create(['service_id' => $soltana->id, 'prix_total' => 100, 'avance' => 50, 'reste' => 50]);
        DB::table('paiements')->insert(['id_reservation' => $test->id, 'type_service' => 'Salle', 'montant' => 50, 'recu_par' => 'Test']);
        DB::table('prospects')->insert(['nom' => 'Prospect gardé', 'id_reservation' => $test->id, 'created_at' => now(), 'updated_at' => now()] + $this->champsProspect());
        DB::table('clients')->insert(['nom' => 'Client', 'prenom' => 'Existant', 'telephone' => '55000111']);
        $sami = DB::table('serveurs')->insertGetId(['nom' => 'Sami Déjà Là', 'photo' => 'default.png']);

        $this->artisan('queenpark:importer-ancienne-base', ['--source' => self::SOURCE, '--confirmer' => true])
            ->expectsOutputToContain('Comparaison ancienne base / nouvelle base')
            ->expectsOutputToContain('Aucun écart.')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('reservations', ['id' => $test->id, 'ancienne_ref' => null]);
        $this->assertDatabaseHas('prospects', ['nom' => 'Prospect gardé', 'id_reservation' => null]);
        $this->assertDatabaseHas('salles', ['nom' => 'Laylina', 'active' => 0]);

        // Clients : nouveaux champs ; client déjà là complété, pas en double ; e-mail invalide ignoré
        $this->assertDatabaseHas('clients', ['nom' => 'Ben Salah', 'prenom' => 'Sarra', 'telephone' => '98765432', 'telephone2' => '05123456',
            'email' => 'sarra@client.tn', 'date_naissance' => '1995-02-03', 'sexe' => 'F', 'adresse' => '12 Rue Habib 4000']);
        $this->assertDatabaseHas('clients', ['nom' => 'Trabelsi', 'cin' => null, 'email' => null, 'matricule_fiscal' => 'MF123', 'raison_sociale' => 'Société Y']);
        $this->assertSame(1, DB::table('clients')->where('telephone', '55000111')->count());

        // Personnel : fiche créée (sans compte, avec photo) ou rapprochée par le nom
        $ali = DB::table('serveurs')->where('nom', 'Ali Serveur')->first();
        $this->assertNotNull($ali);
        $this->assertSame('serveur', $ali->poste);
        $this->assertNull($ali->id_utilisateur);
        $this->assertSame('22111222', $ali->telephone);
        Storage::disk('serveurs')->assertExists($ali->photo);
        $this->assertSame(1, DB::table('serveurs')->where('nom', 'Sami Déjà Là')->count());
        $this->assertSame('manager', DB::table('serveurs')->where('nom', 'Hatem Gérant')->value('poste')); // ancien rôle « Manager »

        // Contrat de salle : n° du dernier contrat, options, heures, e-mail, note
        $c = Reservation::findOrFail(55);
        $this->assertSame('salle:100', $c->ancienne_ref);
        $this->assertSame($soltana->id, $c->service_id);
        $this->assertSame('Mariage', $c->type_evenement); // « Marriage » dans l'ancienne liste
        $this->assertSame('Sousse', $c->wilaya); // la « Ville » de l'ancienne fiche = le gouvernorat
        $this->assertSame('12 Rue Habib 4000', $c->adresse);
        $this->assertSame('Henna', Reservation::where('ancienne_ref', 'salle:101')->value('type_evenement'));
        $this->assertSame('Cuisine, Gâteau', $c->options_choisies);
        $this->assertSame('23:59:00', substr((string) $c->heure_fin, -8));
        $this->assertSame('sarra@client.tn', $c->email);
        $this->assertEquals(4500, (float) $c->avance); // 3000 + 2000 − 500 rendus
        $this->assertEquals(7500, (float) $c->reste);
        $this->assertSame('Hatem Gérant', $c->ajoute_par);
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => 55, 'action' => 'Note', 'details_nouveau' => 'Client VIP']);
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => 55, 'action' => 'Remboursement', 'modifie_par' => 'Hatem Gérant']);
        $this->assertDatabaseHas('paiements', ['id_reservation' => 55, 'montant' => 2000, 'recu_par' => 'Ali Serveur', 'libelle' => 'Chèque 123']);
        $this->assertSame(2, DB::table('paiements')->where('id_reservation', 55)->count());

        // Pré-réservation (terrasse, sans contrat) et annulation
        $pre = Reservation::where('ancienne_ref', 'salle:101')->firstOrFail();
        $this->assertSame('pre_contrat', $pre->type_contrat);
        $this->assertSame('Table Contrat de Mariage, Terrasse', $pre->options_choisies);
        $this->assertSame('Réseaux sociaux', $pre->source_client);
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => $pre->id, 'action' => 'Relance']);
        $annule = Reservation::where('ancienne_ref', 'salle:102')->firstOrFail();
        $this->assertSame('annule', $annule->statut);
        $this->assertStringContainsString('Report', (string) $annule->motif_annulation);

        // Services liés
        $limo = Reservation::where('ancienne_ref', 'limousine:1')->firstOrFail();
        $this->assertSame(55, (int) $limo->id_contrat_salle);
        $this->assertSame('18:30:00', substr((string) $limo->heure_debut, -8));
        $opt = json_decode((string) $limo->options_choisies, true);
        $this->assertSame(['Maison', 'Coiffeuse'], $opt['destinations']);
        $this->assertSame('Hôtel', $opt['lieu_retour']);
        $this->assertSame('Ben Salah', $limo->nom_client);
        $this->assertSame('Sousse', $limo->wilaya);
        $this->assertDatabaseHas('paiements', ['id_reservation' => $limo->id, 'type_service' => 'Limousine', 'libelle' => 'Avance limousine']);
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => $limo->id, 'details_nouveau' => 'Décorer la voiture']);
        // limousine sans date : date de la fête, paiement repris
        $sansDate = Reservation::where('ancienne_ref', 'limousine:3')->firstOrFail();
        $this->assertSame('2030-06-20', substr((string) $sansDate->date_reservation, 0, 10));
        $this->assertDatabaseHas('paiements', ['id_reservation' => $sansDate->id, 'montant' => 700]);
        $troupe = Reservation::where('ancienne_ref', 'troupe:1')->firstOrFail();
        $this->assertSame(['nom_troupe' => 'Troupe Lahmedi', 'chanteurs' => ['Ahmed', 'Mohamed'], 'musiciens' => '8'], json_decode((string) $troupe->options_choisies, true));
        $this->assertSame((string) $c->heure_debut, (string) $troupe->heure_debut);

        // Satisfaction : avis du client + évaluation de l'équipe sur la même fiche
        $s = DB::table('reservation_satisfaction')->where('id_reservation', 55)->first();
        $this->assertSame(5, (int) $s->note_salle);
        $this->assertSame('Sarra B.', $s->nom_prenom_client);
        $this->assertSame('4,4/5', $s->niveau);
        $this->assertStringContainsString('Soirée parfaite', $s->remarque);
        $this->assertStringContainsString('Réclamation : Retard du DJ', $s->remarque);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $s->photo_client);

        // Entrées et retours
        $this->assertDatabaseHas('reservation_entrees', ['id_reservation' => 55, 'quantite' => '24', 'nature' => 'Coca — Frigo 2 — retour : Cassées',
            'moment' => 'Dîner', 'quantite_restante' => '6', 'quantite_consommee' => '18']);
        $this->assertDatabaseHas('reservation_entrees', ['id_reservation' => 55, 'nature' => 'Eau', 'quantite_restante' => null]);

        // Affectations (sans doublon)
        $equipe = DB::table('reservation_serveurs')->where('id_reservation', 55)->pluck('id_serveur')->map(fn ($v) => (int) $v)->sort()->values()->all();
        $this->assertSame(collect([(int) $ali->id, $sami])->sort()->values()->all(), $equipe);

        // SMS : historique, jamais renvoyés
        $this->assertDatabaseHas('sms_messages', ['cle' => 'queenonline-sms-1', 'statut' => 'envoye', 'telephone' => '98765432']);
        $this->assertDatabaseHas('sms_messages', ['cle' => 'queenonline-sms-2', 'statut' => 'non_envoye']);
        $this->assertSame(0, DB::table('sms_messages')->whereIn('statut', ['en_attente', 'erreur'])->count());

        // Codes de l'espace client et pas de WhatsApp pour l'ancien
        $this->assertDatabaseHas('clients_espaces', ['telephone' => '98765432']);
        $this->assertSame((string) DB::table('paiements')->max('id'), DB::table('parametres')->where('cle', 'notif_paiement_min_id')->value('valeur'));
    }

    public function test_corriger_un_import_deja_fait_sans_rien_effacer(): void
    {
        Salle::factory()->create(['nom' => 'Soltana']);
        $this->artisan('queenpark:importer-ancienne-base', ['--source' => self::SOURCE, '--confirmer' => true])->assertExitCode(0);
        // état laissé par la 1re version de l'import
        DB::table('reservations')->whereIn('ancienne_ref', ['salle:100', 'salle:101'])->update(['type_evenement' => 'Événement']);
        DB::table('reservations')->whereNotNull('ancienne_ref')->update(['wilaya' => null]);
        DB::table('reservations')->where('ancienne_ref', 'salle:100')->orWhere('id_contrat_salle', 55)->update(['adresse' => '12 Rue Habib Sousse 4000']);
        DB::table('clients')->where('telephone', '98765432')->update(['adresse' => '12 Rue Habib Sousse 4000']);
        // modifié depuis dans la nouvelle application : pas touché
        DB::table('reservations')->where('ancienne_ref', 'limousine:1')->update(['adresse' => 'Nouvelle adresse', 'wilaya' => 'Monastir']);
        $nouvelle = Reservation::factory()->create(['type_evenement' => 'Événement', 'wilaya' => null]);

        $this->artisan('queenpark:corriger-reprise', ['--source' => self::SOURCE, '--essai' => true])->expectsOutputToContain('rien n\'a été gardé')->assertExitCode(0);
        $this->assertSame('Événement', Reservation::find(55)->type_evenement);

        $this->artisan('queenpark:corriger-reprise', ['--source' => self::SOURCE, '--confirmer' => true])
            ->expectsOutputToContain('Correction terminée')->assertExitCode(0);

        $c = Reservation::findOrFail(55);
        $this->assertSame(['Mariage', 'Sousse', '12 Rue Habib 4000'], [$c->type_evenement, $c->wilaya, $c->adresse]);
        $this->assertSame('Henna', Reservation::where('ancienne_ref', 'salle:101')->value('type_evenement'));
        $this->assertSame('Sousse', Reservation::where('ancienne_ref', 'troupe:1')->value('wilaya'));
        $this->assertSame('12 Rue Habib 4000', Reservation::where('ancienne_ref', 'troupe:1')->value('adresse'));
        $limo = Reservation::where('ancienne_ref', 'limousine:1')->firstOrFail();
        $this->assertSame(['Nouvelle adresse', 'Monastir'], [$limo->adresse, $limo->wilaya]);
        $this->assertSame('12 Rue Habib 4000', DB::table('clients')->where('telephone', '98765432')->value('adresse'));
        $this->assertSame('Événement', $nouvelle->fresh()->type_evenement);
        $this->assertNull($nouvelle->fresh()->wilaya);
    }

    public function test_un_essai_ne_garde_rien(): void
    {
        $salle = Salle::factory()->create(['nom' => 'Soltana']);
        $r = Reservation::factory()->create(['service_id' => $salle->id]);
        // limousine sans date, sans fête et sans date de création : pas importée, son paiement non plus → écart signalé
        $db = $this->pdo();
        $db->exec('USE `'.self::SOURCE.'`');
        $db->exec('INSERT INTO tbl_reservation_voiture (reservationVId, reservationId, date, prix, statut) VALUES (2, 999, NULL, 500, 1)');
        $db->exec("INSERT INTO tbl_paiement_voiture VALUES (2, 2, 150, 1, NULL, '2023-01-20')");

        $this->artisan('queenpark:importer-ancienne-base', ['--source' => self::SOURCE, '--essai' => true])
            ->expectsOutputToContain('écart(s) : à vérifier')
            ->expectsOutputToContain('rien n\'a été gardé')->assertExitCode(0);

        $this->assertDatabaseHas('reservations', ['id' => $r->id]);
        $this->assertSame(0, DB::table('reservations')->whereNotNull('ancienne_ref')->count());
        Storage::disk('serveurs')->assertDirectoryEmpty('');
    }

    public function test_sans_confirmer_ni_essai_rien_ne_se_passe(): void
    {
        $this->artisan('queenpark:importer-ancienne-base', ['--source' => self::SOURCE])->assertExitCode(1);
        $this->artisan('queenpark:importer-ancienne-base', ['--source' => 'mauvais nom', '--confirmer' => true])->assertExitCode(1);
    }

    /** @return array<string, mixed> colonnes obligatoires des prospects */
    private function champsProspect(): array
    {
        $cols = collect(DB::select("SELECT COLUMN_NAME c, COLUMN_DEFAULT d, IS_NULLABLE n, DATA_TYPE t FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prospects'"));

        return $cols->filter(fn ($c) => $c->n === 'NO' && $c->d === null && ! in_array($c->c, ['id', 'nom', 'id_reservation', 'created_at', 'updated_at'], true))
            ->mapWithKeys(fn ($c) => [$c->c => in_array($c->t, ['int', 'bigint', 'tinyint', 'decimal'], true) ? 0 : (in_array($c->t, ['date', 'datetime', 'timestamp'], true) ? now() : 'x')])
            ->all();
    }
}
