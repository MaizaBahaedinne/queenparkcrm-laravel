<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_ouvre_tout(): void
    {
        $admin = Utilisateur::factory()->superAdmin()->create();

        $this->actingAs($admin)->get('/tableau-de-bord')->assertOk();
        $this->actingAs($admin)->get('/whatsapp')->assertOk();
        $this->actingAs($admin)->get('/module/whatsapp')->assertRedirect('/whatsapp');
        $this->actingAs($admin)->get('/module/comptabilite')->assertRedirect('/salaires');
        $this->assertTrue($admin->peutVoir('whatsapp'));
    }

    public function test_sans_la_permission_le_module_repond_403(): void
    {
        $u = Utilisateur::factory()->avecPermissions('salle')->create();

        $this->actingAs($u)->get('/tableau-de-bord')->assertForbidden();
        $this->actingAs($u)->get('/module/revenus')->assertForbidden();
        $this->actingAs($u)->get('/salles')->assertOk();
        $this->actingAs($u)->get('/module/salles')->assertRedirect('/salles');
    }

    public function test_un_module_inconnu_repond_404(): void
    {
        $this->actingAs(Utilisateur::factory()->superAdmin()->create())->get('/module/nexiste-pas')->assertNotFound();
    }

    public function test_l_ancien_format_json_des_permissions_est_lu(): void
    {
        $u = Utilisateur::factory()->create(['autorisations' => '["dashboard", "revenu"]', 'permissions' => 'Salle']);

        $this->assertTrue($u->peutVoir('dashboard'));
        $this->assertTrue($u->peutVoir('revenu'));
        $this->assertTrue($u->peutVoir('salle'));
        $this->assertFalse($u->peutVoir('artiste'));
    }

    public function test_caisse_limousine_n_ouvre_pas_limousine_et_n_est_pas_partenaire(): void
    {
        // QA R02 : avant, la recherche d'un mot dans le texte prenait ce compte pour un partenaire limousine.
        $u = Utilisateur::factory()->avecPermissions('caisse_limousine')->create();

        $this->assertFalse($u->peutVoir('limousine'));
        $this->assertFalse($u->estPartenaire());
        $this->actingAs($u)->get(route('accueil'))->assertRedirect(route('limousine.caisse'));
    }

    public function test_un_compte_partenaire_va_vers_son_planning(): void
    {
        $u = Utilisateur::factory()->avecPermissions('troupe')->create();

        $this->assertTrue($u->estPartenaire());
        $this->actingAs($u)->get(route('accueil'))->assertRedirect(route('partenaire.espace', 'troupe'));
        $this->actingAs($u)->get(route('troupe'))->assertOk();
    }

    public function test_un_serveur_va_vers_son_espace_et_n_ouvre_pas_les_modules(): void
    {
        $s = Utilisateur::factory()->serveur()->create(['autorisations' => null, 'permissions' => 'all']);

        $this->assertSame([], $s->listePermissions()); // l'ancienne colonne permissions est ignorée pour un serveur
        $this->actingAs($s)->get(route('accueil'))->assertRedirect(route('serveur.accueil'));
        $this->actingAs($s)->get('/module/salles')->assertForbidden();
        $this->actingAs($s)->get('/module/espace_partenaire')->assertForbidden();

        // Les pages cochées s'ajoutent à son écran
        $s->update(['autorisations' => 'salle,dashboard']);
        $this->assertSame(['salle', 'dashboard'], $s->fresh()->listePermissions());
        $this->actingAs($s->fresh())->get(route('accueil'))->assertRedirect(route('serveur.accueil'));
    }

    public function test_un_compte_sans_permission_voit_aucun_acces(): void
    {
        $u = Utilisateur::factory()->create(['role' => 'securite', 'autorisations' => null]);

        $this->actingAs($u)->get(route('accueil'))->assertRedirect(route('aucun-acces'));
        $this->actingAs($u)->get('/aucun-acces')->assertOk()->assertSee('Aucune page autorisée');
    }

    public function test_le_menu_ne_montre_que_les_modules_autorises(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['dashboard', 'salle'])->create();

        $this->actingAs($u)->get('/tableau-de-bord')
            ->assertOk()
            ->assertSee('Salles')
            ->assertDontSee('Salaires')
            ->assertDontSee('Équipe &amp; accès', false);
    }

    public function test_un_retrait_de_permission_s_applique_tout_de_suite(): void
    {
        $u = Utilisateur::factory()->avecPermissions('dashboard')->create();
        $this->actingAs($u)->get('/tableau-de-bord')->assertOk();

        $u->update(['autorisations' => 'salle']);

        $this->actingAs($u->fresh())->get('/tableau-de-bord')->assertForbidden();
    }
}
