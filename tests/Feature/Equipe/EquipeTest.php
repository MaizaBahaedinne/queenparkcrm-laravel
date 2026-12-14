<?php

namespace Tests\Feature\Equipe;

use App\Livewire\Equipe\Page;
use App\Models\Departement;
use App\Models\Reservation;
use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Support\MotDePasse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EquipeTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('serveurs');
        $this->gerant = Utilisateur::factory()->avecPermissions(['service', 'utilisateur', 'dashboard'])->create(['nom' => 'Sonia', 'role' => 'admin']);
    }

    public function test_acces_aux_deux_vues(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('equipe'))->assertForbidden();

        $personnel = Utilisateur::factory()->avecPermissions('service')->create();
        $this->actingAs($personnel)->get(route('equipe', ['vue' => 'acces']))->assertOk()->assertSee('Nouvel employé')->assertDontSee('Comptes & accès');

        // « Comptes & accès » : permission utilisateur ET compte de l'administration (comme avant)
        $troupe = Utilisateur::factory()->avecPermissions(['utilisateur', 'service'])->create(['role' => 'troupe']);
        $this->actingAs($troupe)->get(route('equipe', ['vue' => 'acces']))->assertOk()->assertDontSee('Nouveau compte');
        $this->actingAs($this->gerant)->get(route('equipe', ['vue' => 'acces']))->assertOk()->assertSee('Nouveau compte');
    }

    public function test_la_liste_des_comptes_montre_la_photo_de_profil(): void
    {
        Storage::fake('avatars');
        Storage::disk('avatars')->put('photo-karim.jpg', 'x');
        Utilisateur::factory()->create(['nom' => 'Karim', 'role' => 'admin', 'photo' => 'photo-karim.jpg']);
        Utilisateur::factory()->create(['nom' => 'Zied', 'role' => 'admin', 'photo' => 'disparue.jpg']);

        $this->actingAs($this->gerant)->get(route('equipe', ['vue' => 'acces', 'onglet' => 'admin']))->assertOk()
            ->assertSee('uploads/avatars/photo-karim.jpg?v=', false)
            ->assertDontSee('uploads/avatars/disparue.jpg', false);
    }

    public function test_personnel_groupe_par_categorie_avec_recherche(): void
    {
        foreach ([['yassine', 'serveur', 'serveur'], ['zineb', 'femme_menage', 'serveur'], ['walid', 'securite', 'serveur'], ['mehdi', 'maintenance', 'serveur'], ['lina', 'animation', 'serveur'], ['xavier', null, 'serveur']] as [$nom, $poste, $type]) {
            DB::table('serveurs')->insert(['nom' => $nom, 'poste' => $poste, 'type_employe' => $type]);
        }
        $t = Livewire::actingAs($this->gerant)->test(Page::class)->call('choisirVue', 'personnel')->call('choisirOnglet', 'serveurs')
            ->assertSeeInOrder(['Serveurs', 'xavier', 'yassine', 'Femme de m', 'zineb', 'curit', 'walid', 'Maintenance', 'mehdi', 'Animation soir', 'lina']);

        // Recherche par nom ou par poste, sans accents ni majuscules
        $t->set('recherche', 'MEHDI')->assertSee('mehdi')->assertDontSee('zineb');
        $t->set('recherche', 'securite')->assertSee('walid')->assertDontSee('yassine');
        $t->set('recherche', 'personne')->assertSee('Aucun r')->assertDontSee('walid');
        $t->set('recherche', '')->assertSee('zineb')->assertSee('lina');
    }

    public function test_ajouter_un_salarie_avec_son_compte_et_sa_photo(): void
    {
        Utilisateur::factory()->create(['email' => 'mohamedali@queenpark.tn']);

        Livewire::actingAs($this->gerant)->test(Page::class)
            ->call('nouvelEmploye')->set('type_employe', 'personnel')->set('nom', 'Mohamed Ali')
            ->set('mot_de_passe', 'abc')->call('enregistrerEmploye')->assertHasErrors(['poste', 'salaire', 'mot_de_passe'])
            ->set('poste', 'securite')->set('salaire', '1200')->set('type_acces', 'permanent')->set('mot_de_passe', 'secret12')
            ->set('photo', UploadedFile::fake()->image('moi.png', 200, 200))
            ->call('enregistrerEmploye')->assertHasNoErrors()->assertSet('onglet', 'tous')
            ->assertSee('mohamedali2@queenpark.tn');

        $e = Serveur::where('nom', 'Mohamed Ali')->sole();
        $this->assertSame(['personnel', 'permanent', 'securite', '1200.000'], [$e->type_employe, $e->type_acces, $e->poste, (string) $e->salaire]);
        Storage::disk('serveurs')->assertExists($e->photo);
        $compte = Utilisateur::find($e->id_utilisateur);
        $this->assertSame(['serveur', 'mohamedali2@queenpark.tn'], [$compte->role, $compte->email]);
        $this->assertTrue(MotDePasse::verifier('secret12', $compte->mot_de_passe));
    }

    public function test_modifier_puis_supprimer_un_serveur(): void
    {
        $compte = Utilisateur::factory()->serveur()->create(['nom' => 'Ali']);
        $e = Serveur::create(['nom' => 'Ali', 'type_employe' => 'serveur', 'id_utilisateur' => $compte->id, 'poste' => 'serveur']);

        $t = Livewire::actingAs($this->gerant)->test(Page::class)
            ->call('modifierEmploye', $e->id)->assertSet('nom', 'Ali')->assertSet('salaire', '')
            ->set('nom', 'Ali Ben Salah')->set('mot_de_passe', 'nouveau1')->call('enregistrerEmploye')->assertHasNoErrors();
        $this->assertSame('Ali Ben Salah', $compte->fresh()->nom);
        $this->assertTrue(MotDePasse::verifier('nouveau1', $compte->fresh()->mot_de_passe));
        $this->assertSame('serveur', $e->fresh()->poste); // « il fait quoi » gardé

        $t->call('supprimerEmploye', $e->id);
        $this->assertModelMissing($e);
        $this->assertModelMissing($compte);
    }

    public function test_un_employe_peut_ne_pas_avoir_de_compte_puis_en_recevoir_un(): void
    {
        $t = Livewire::actingAs($this->gerant)->test(Page::class)
            ->call('nouvelEmploye')->set('nom', 'Salma')->set('poste', 'femme_menage')->set('avec_compte', false)
            ->call('enregistrerEmploye')->assertHasNoErrors()->assertSee('Sans compte');
        $e = Serveur::where('nom', 'Salma')->sole();
        $this->assertNull($e->id_utilisateur);
        $this->assertSame(1, Utilisateur::count()); // seulement le gérant

        // Plus tard : on lui crée son compte depuis sa fiche
        $t->call('modifierEmploye', $e->id)->assertSet('avec_compte', false)->set('avec_compte', true)
            ->call('enregistrerEmploye')->assertHasErrors('mot_de_passe')
            ->set('mot_de_passe', 'secret12')->call('enregistrerEmploye')->assertHasNoErrors();
        $this->assertSame('salma@queenpark.tn', Utilisateur::find($e->fresh()->id_utilisateur)->email);

        // Un directeur : son compte se crée dans « Comptes & accès », pas ici
        Livewire::actingAs($this->gerant)->test(Page::class)
            ->call('nouvelEmploye')->set('type_employe', 'personnel')->set('salaire', '2000')->set('nom', 'Hedi')->set('poste', 'directeur')
            ->assertSee('créez son compte dans')->call('enregistrerEmploye')->assertHasNoErrors();
        $this->assertNull(Serveur::where('nom', 'Hedi')->value('id_utilisateur'));
    }

    public function test_un_compte_du_personnel_est_relie_a_une_personne(): void
    {
        $hedi = Serveur::create(['nom' => 'Hedi Trabelsi', 'type_employe' => 'personnel', 'poste' => 'directeur']);
        $t = Livewire::actingAs($this->gerant)->test(Page::class)->call('choisirVue', 'acces');

        // Nouveau compte : relié à une fiche sans compte choisie dans la liste (le nom se remplit)
        $t->call('nouveauCompte')->assertSet('personne', 'nouvelle')->assertSee('Hedi Trabelsi · Directeur (sans compte)')
            ->set('role', 'directeur')->set('personne', (string) $hedi->id)->assertSet('nom', 'Hedi Trabelsi')
            ->set('email', 'hedi@x.tn')->set('mot_de_passe', 'secret12')->call('enregistrerCompte')->assertHasNoErrors();
        $compte = Utilisateur::where('email', 'hedi@x.tn')->sole();
        $this->assertSame($compte->id, $hedi->fresh()->id_utilisateur);

        // Sans choix : une nouvelle fiche est créée avec le bon poste
        $t->call('nouveauCompte')->set('role', 'admin')->set('nom', 'Amel')->set('email', 'amel@x.tn')->set('mot_de_passe', 'secret12')->call('enregistrerCompte')->assertHasNoErrors();
        $amel = Serveur::where('nom', 'Amel')->sole();
        $this->assertSame(['admin', 'personnel'], [$amel->poste, $amel->type_employe]);
        $this->assertSame(Utilisateur::where('email', 'amel@x.tn')->value('id'), $amel->id_utilisateur);

        // Un partenaire n'a pas de fiche
        $t->call('nouveauCompte')->set('role', 'troupe')->set('nom', 'Troupe X')->set('email', 'troupe@x.tn')->set('mot_de_passe', 'secret12')->call('enregistrerCompte')->assertHasNoErrors();
        $this->assertFalse(Serveur::where('nom', 'Troupe X')->exists());

        // Ancien compte sans fiche : signalé, puis relié en le modifiant
        $t->call('choisirOnglet', 'admin')->assertSee('Sans fiche')->assertSee('relié à aucune personne');
        $libre = Serveur::create(['nom' => 'Sonia B.', 'type_employe' => 'personnel', 'poste' => 'admin']);
        $t->call('modifierCompte', $this->gerant->id)->assertSet('personne', '')->set('personne', (string) $libre->id)->call('enregistrerCompte')->assertHasNoErrors();
        $this->assertSame($this->gerant->id, $libre->fresh()->id_utilisateur);
        $t->assertDontSee('Sans fiche');

        // Une fiche déjà reliée ne peut pas être reprise
        $t->call('nouveauCompte')->set('nom', 'Intrus')->set('email', 'intrus@x.tn')->set('mot_de_passe', 'secret12')->set('personne', (string) $hedi->id)
            ->call('enregistrerCompte')->assertHasErrors('personne');

        // Supprimer le compte garde la personne
        $t->call('supprimerCompte', $compte->id)->assertSee('reste dans le personnel');
        $this->assertNull($hedi->fresh()->id_utilisateur);
    }

    public function test_le_super_admin_change_l_email_du_compte_depuis_la_fiche(): void
    {
        $compte = Utilisateur::factory()->serveur()->create(['nom' => 'Ali', 'email' => 'ali@queenpark.tn']);
        $e = Serveur::create(['nom' => 'Ali', 'type_employe' => 'personnel', 'id_utilisateur' => $compte->id, 'poste' => 'serveur']);
        Utilisateur::factory()->create(['email' => 'pris@x.tn']);

        // Le gérant (admin) ne voit pas le champ et ne peut pas le changer
        Livewire::actingAs($this->gerant)->test(Page::class)->call('modifierEmploye', $e->id)->assertDontSee('f-email-compte')
            ->set('email', 'pirate@x.tn')->call('enregistrerEmploye')->assertHasNoErrors();
        $this->assertSame('ali@queenpark.tn', $compte->fresh()->email);

        $t = Livewire::actingAs(Utilisateur::factory()->superAdmin()->create())->test(Page::class)
            ->call('modifierEmploye', $e->id)->assertSet('email', 'ali@queenpark.tn')->assertSee('f-email-compte')
            ->set('email', 'PRIS@x.tn')->call('enregistrerEmploye')->assertHasErrors('email')
            ->set('email', 'pas-un-email')->call('enregistrerEmploye')->assertHasErrors('email')
            ->set('email', 'ali.bensalah@queenpark.tn')->call('enregistrerEmploye')->assertHasNoErrors()->assertSee('Nouvel e-mail de connexion');
        $this->assertSame('ali.bensalah@queenpark.tn', $compte->fresh()->email);
    }

    public function test_relier_une_personne_a_un_compte_existant(): void
    {
        $koussay = Utilisateur::factory()->create(['nom' => 'Koussay', 'email' => 'koussay@queenpark.tn', 'role' => 'admin']);
        $doublon = Serveur::create(['nom' => 'Koussay (auto)', 'type_employe' => 'personnel', 'poste' => 'admin', 'id_utilisateur' => $koussay->id]);
        $fiche = Serveur::create(['nom' => 'Koussay Maiza', 'type_employe' => 'personnel', 'poste' => 'admin', 'salaire' => 1500]);
        $chef = Utilisateur::factory()->superAdmin()->create(['email' => 'chef@x.tn']);

        // Le gérant ne relie pas un compte super admin
        Livewire::actingAs($this->gerant)->test(Page::class)->call('modifierEmploye', $fiche->id)
            ->assertSee('koussay@queenpark.tn')->assertDontSee('chef@x.tn')
            ->set('compte_existant', (string) $chef->id)->call('enregistrerEmploye')->assertHasErrors('compte_existant');
        $this->assertNull($fiche->fresh()->id_utilisateur);

        Livewire::actingAs($this->gerant)->test(Page::class)->call('modifierEmploye', $fiche->id)
            ->set('compte_existant', (string) $koussay->id)->assertSee('restera dans le personnel, sans compte')
            ->call('enregistrerEmploye')->assertHasNoErrors()->assertSee('Relié au compte koussay@queenpark.tn');
        $this->assertSame($koussay->id, $fiche->fresh()->id_utilisateur);
        $this->assertNull($doublon->fresh()->id_utilisateur);

        // Nouvel employé relié tout de suite à un compte existant (sans mot de passe)
        $sans = Utilisateur::factory()->create(['nom' => 'Rim', 'email' => 'rim@x.tn', 'role' => 'directeur']);
        Livewire::actingAs($this->gerant)->test(Page::class)->call('nouvelEmploye')
            ->set('nom', 'Rim Ben Ali')->set('poste', 'serveur')->set('compte_existant', (string) $sans->id)
            ->call('enregistrerEmploye')->assertHasNoErrors();
        $this->assertSame($sans->id, Serveur::where('nom', 'Rim Ben Ali')->value('id_utilisateur'));
        $this->assertSame(4, Utilisateur::count()); // gérant, Koussay, chef, Rim : aucun compte créé en plus
    }

    public function test_le_super_admin_delie_tout_sans_rien_supprimer(): void
    {
        $compte = Utilisateur::factory()->serveur()->create(['nom' => 'Ali']);
        $e = Serveur::create(['nom' => 'Ali', 'type_employe' => 'serveur', 'id_utilisateur' => $compte->id, 'poste' => 'serveur']);

        Livewire::actingAs($this->gerant)->test(Page::class)->call('choisirVue', 'acces')
            ->assertDontSee('Délier toutes les personnes')->call('delierTout')->assertForbidden();
        $this->assertSame($compte->id, $e->fresh()->id_utilisateur);

        Livewire::actingAs(Utilisateur::factory()->superAdmin()->create())->test(Page::class)->call('choisirVue', 'acces')
            ->assertSee('Délier toutes les personnes')->call('delierTout')->assertSee('1 lien enlevé');
        $this->assertNull($e->fresh()->id_utilisateur);
        $this->assertModelExists($compte);
        $this->assertSame($e->id, $compte->fresh()->fichePersonnel()?->id); // son écran retrouve sa fiche par le nom
    }

    public function test_onglets_tout_le_personnel_et_tous_les_comptes(): void
    {
        Serveur::create(['nom' => 'Walid', 'type_employe' => 'serveur', 'poste' => 'serveur']);
        Serveur::create(['nom' => 'Hatem', 'type_employe' => 'personnel', 'poste' => 'securite', 'salaire' => 900]);
        Utilisateur::factory()->superAdmin()->create(['nom' => 'Hatem Chef']);
        Utilisateur::factory()->create(['nom' => 'Mouna', 'role' => 'directeur']);

        // Par défaut : tout le personnel, payés par jour et par mois
        Livewire::actingAs($this->gerant)->test(Page::class)->assertSet('onglet', 'tous')
            ->assertSee('Tout le personnel')->assertSee('Walid')->assertSee('Hatem')
            ->call('choisirOnglet', 'serveurs')->assertSee('Walid')->assertDontSee('Hatem');

        // Comptes : tous les types par défaut ; une recherche cherche partout
        $t = Livewire::actingAs($this->gerant)->test(Page::class, ['vue' => 'acces'])->assertSet('onglet', 'tous')
            ->assertSee('Tous les comptes')->assertSee('Hatem Chef')->assertSee('Mouna')
            ->call('choisirOnglet', 'super_admin')->assertDontSee('Mouna')
            ->set('recherche', 'mouna')->assertSet('onglet', 'tous')->assertSee('Mouna')->assertDontSee('Hatem Chef');
    }

    public function test_informations_rh_de_la_fiche(): void
    {
        $e = Serveur::create(['nom' => 'Nizar', 'type_employe' => 'serveur', 'poste' => 'serveur']);

        $t = Livewire::actingAs($this->gerant)->test(Page::class)->assertSee('Fiche RH à compléter')
            ->call('modifierEmploye', $e->id)->assertSet('rh.telephone', '')
            ->set('rh.telephone', '12')->set('rh.cin', '12-34')->set('rh.rib', '123')->set('rh.date_naissance', now()->subYears(5)->toDateString())
            ->set('rh.contrat', 'cdd')->set('rh.date_embauche', '2026-06-01')->set('rh.date_fin_contrat', '2026-01-01')
            ->call('enregistrerEmploye')->assertHasErrors(['rh.telephone', 'rh.cin', 'rh.rib', 'rh.date_naissance', 'rh.date_fin_contrat'])
            ->set('rh.telephone', '22 123 456')->set('rh.cin', '09876543')->set('rh.rib', '08 006 0123456789012 34')
            ->set('rh.date_naissance', '1995-04-12')->set('rh.date_fin_contrat', now()->addDays(10)->toDateString())
            ->set('rh.cnss', '1234567-89')->set('rh.urgence_nom', 'Sa mère')->set('rh.urgence_telephone', '+216 55 000 111')
            ->call('enregistrerEmploye')->assertHasNoErrors()
            ->assertSee('22123456')->assertSee('depuis 06/2026')->assertSee('Contrat se termine le')->assertDontSee('Fiche RH à compléter');

        $e->refresh();
        $this->assertSame(['22123456', '09876543', '08006012345678901234', '+21655000111', '1995-04-12', 'cdd'],
            [$e->telephone, $e->cin, $e->rib, $e->urgence_telephone, $e->date_naissance->toDateString(), $e->contrat]);

        // Recherche par téléphone ou CIN ; une modification sans toucher aux infos RH les garde
        $t->set('recherche', '0987654')->assertSee('Nizar')->set('recherche', '')
            ->call('modifierEmploye', $e->id)->assertSet('rh.cin', '09876543')->set('nom', 'Nizar B.')->call('enregistrerEmploye')->assertHasNoErrors();
        $this->assertSame('09876543', $e->fresh()->cin);
    }

    public function test_managers_et_leurs_equipes(): void
    {
        $dg = Serveur::create(['nom' => 'Hatem', 'type_employe' => 'personnel', 'poste' => 'dg']);
        $chef = Serveur::create(['nom' => 'Rym', 'type_employe' => 'personnel', 'poste' => 'admin']);
        $e = Serveur::create(['nom' => 'Nizar', 'type_employe' => 'serveur', 'poste' => 'serveur']);

        // Types de compte PDG, DG et Manager
        Livewire::actingAs($this->gerant)->test(Page::class)->call('choisirVue', 'acces')->call('nouveauCompte')
            ->set('role', 'manager')->assertSet('pages', ['dashboard', 'salle', 'pre_reservation', 'service', 'satisfaction'])
            ->set('role', 'pdg')->assertSee('PDG')->set('role', 'dg')->assertSee('DG (directeur général)');

        // N'importe quelle fiche peut être manager (ici une personne de l'administration, puis le DG)
        $t = Livewire::actingAs($this->gerant)->test(Page::class)
            ->call('modifierEmploye', $e->id)->set('id_manager', (string) $chef->id)->call('enregistrerEmploye')->assertHasNoErrors()
            ->call('modifierEmploye', $chef->id)->set('id_manager', (string) $dg->id)->call('enregistrerEmploye')->assertHasNoErrors()
            ->assertSee('Manager : Rym')->assertSee('Manager : Hatem')->assertSee('Équipe : 1 personne');
        $this->assertSame($chef->id, (int) $e->fresh()->id_manager);

        // Pas son propre manager, pas de boucle (le DG sous les ordres de quelqu'un de son équipe)
        $t->call('modifierEmploye', $dg->id)->set('id_manager', (string) $dg->id)->call('enregistrerEmploye')->assertHasErrors('id_manager')
            ->set('id_manager', (string) $e->id)->call('enregistrerEmploye')->assertHasErrors('id_manager')
            ->call('fermer')->set('recherche', 'rym')->assertSee('Nizar');
    }

    public function test_departements(): void
    {
        $e = Serveur::create(['nom' => 'Nizar', 'type_employe' => 'serveur', 'poste' => 'serveur']);
        Serveur::create(['nom' => 'Amel', 'type_employe' => 'personnel', 'poste' => 'admin']);

        $t = Livewire::actingAs($this->gerant)->test(Page::class)->call('gererDepartements')
            ->set('nouveau_departement', '  Salle  ')->call('ajouterDepartement')->assertHasNoErrors()
            ->set('nouveau_departement', 'salle')->call('ajouterDepartement')->assertHasErrors('nouveau_departement')
            ->set('nouveau_departement', 'Cuisine')->call('ajouterDepartement')->assertHasNoErrors();
        $salle = Departement::where('nom', 'Salle')->sole();
        $cuisine = Departement::where('nom', 'Cuisine')->sole();
        $t->set("noms_departements.{$salle->id}", 'Cuisine')->call('renommerDepartement', $salle->id)->assertHasErrors("noms_departements.{$salle->id}")
            ->set("noms_departements.{$salle->id}", 'Service en salle')->call('renommerDepartement', $salle->id)->assertHasNoErrors()->call('fermer');
        $this->assertSame('Service en salle', $salle->fresh()->nom);

        // Dans la fiche, puis filtre par département
        $t->call('modifierEmploye', $e->id)->set('id_departement', (string) $salle->id)->call('enregistrerEmploye')->assertHasNoErrors()
            ->set('departement', (string) $salle->id)->assertSee('Nizar')->assertDontSee('Amel')
            ->set('departement', 'sans')->assertSee('Amel')->assertDontSee('Nizar')->set('departement', '');
        $this->assertSame($salle->id, (int) $e->fresh()->id_departement);

        // Supprimer un département : la personne reste, sans département
        $t->call('gererDepartements')->call('supprimerDepartement', $salle->id);
        $this->assertNotNull($e->fresh());
        $this->assertNull($e->fresh()->id_departement);
        $this->assertModelExists($cuisine);
    }

    public function test_creer_un_compte_avec_ses_pages(): void
    {
        $t = Livewire::actingAs($this->gerant)->test(Page::class, [])->call('choisirVue', 'acces')
            ->call('nouveauCompte')->assertSet('role', 'admin')->assertSet('pages', ['dashboard', 'salle'])
            ->set('role', 'limousine')->assertSet('pages', ['limousine', 'caisse_limousine'])
            ->set('role', 'admin')->set('pages', ['salle', 'revenu', 'inconnue'])
            ->set('nom', 'Karim')->set('email', 'SONIA@x.tn')->set('mot_de_passe', 'secret12')
            ->call('enregistrerCompte')->assertHasErrors('pages.2');
        Utilisateur::factory()->create(['email' => 'pris@x.tn']);
        $t->set('pages', ['salle', 'revenu'])->set('email', 'PRIS@x.tn')->call('enregistrerCompte')->assertHasErrors('email')
            ->set('email', 'karim@x.tn')->call('enregistrerCompte')->assertHasNoErrors()->assertSee('Le compte « Karim » est créé.');

        $k = Utilisateur::where('email', 'karim@x.tn')->sole();
        $this->assertSame(['admin', 'salle,revenu'], [$k->role, $k->autorisations]);

        // Compte serveur : propre écran, relié au personnel
        $t->call('nouveauCompte')->set('role', 'serveur')->set('nom', 'Nadia')->set('email', 'nadia@x.tn')->set('mot_de_passe', 'secret12')
            ->call('enregistrerCompte')->assertHasNoErrors();
        $n = Utilisateur::where('email', 'nadia@x.tn')->sole();
        $this->assertSame('', (string) $n->autorisations);
        $this->assertTrue(Serveur::where('id_utilisateur', $n->id)->exists());
    }

    public function test_regles_de_protection_et_renommage(): void
    {
        $direction = Utilisateur::factory()->superAdmin()->create();
        $karim = Utilisateur::factory()->create(['nom' => 'Karim', 'role' => 'admin']);
        $r = Reservation::factory()->create(['ajoute_par' => 'Karim']);
        DB::table('paiements')->insert(['id_reservation' => $r->id, 'montant' => 100, 'recu_par' => 'Karim', 'type_service' => 'Salle']);

        Livewire::actingAs($this->gerant)->test(Page::class)->call('choisirVue', 'acces')->call('modifierCompte', $direction->id)->assertForbidden();
        $t = Livewire::actingAs($this->gerant)->test(Page::class)->call('choisirVue', 'acces');
        $t->call('supprimerCompte', $direction->id)->assertSee('Ce compte ne peut pas être supprimé.');

        // Soi-même : pas de changement de type, « Comptes & accès » reste, pas de suppression
        $t->call('modifierCompte', $this->gerant->id)->set('role', 'troupe')->set('pages', ['dashboard'])->call('enregistrerCompte')->assertHasNoErrors();
        $this->assertSame(['admin', 'dashboard,utilisateur'], [$this->gerant->fresh()->role, $this->gerant->fresh()->autorisations]);
        $t->call('supprimerCompte', $this->gerant->id);
        $this->assertModelExists($this->gerant);

        // Renommer : contrats et paiements suivent
        $t->call('modifierCompte', $karim->id)->set('nom', 'Karim Zid')->call('enregistrerCompte')->assertHasNoErrors();
        $this->assertSame('Karim Zid', $r->fresh()->ajoute_par);
        $this->assertSame('Karim Zid', DB::table('paiements')->value('recu_par'));
        $this->assertTrue(MotDePasse::verifier('secret-123', $karim->fresh()->mot_de_passe)); // mot de passe vide : gardé

        $t->call('supprimerCompte', $karim->id);
        $this->assertModelMissing($karim);
    }
}
