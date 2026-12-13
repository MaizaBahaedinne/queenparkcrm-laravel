<?php

namespace Tests\Feature;

use App\Models\Prospect;
use App\Models\Utilisateur;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_en_groupes_selon_les_droits(): void
    {
        $admin = Utilisateur::factory()->superAdmin()->create();
        $groupes = array_column(Modules::menu($admin), 'label');
        $this->assertSame([null, 'Réservation', 'CRM', 'Finance', 'Statistique', 'Communication', 'Ressources humaines', 'Administration'], $groupes);
        $this->actingAs($admin)->get(route('salles'))->assertOk()
            ->assertSee('Pré-réservations (devis)')->assertSee(route('crm.prospects'), false)
            ->assertSee(route('equipe', ['vue' => 'acces']), false)->assertSee(route('sms'), false);

        // Un compte « salle + revenus » : seulement Réservation et Finance, sans Administration
        $u = Utilisateur::factory()->avecPermissions(['salle', 'revenu'])->create(['role' => 'admin']);
        $menu = Modules::menu($u);
        $this->assertSame(['Réservation', 'Finance'], array_column($menu, 'label'));
        $this->assertSame(['disponibilite', 'salles'], array_keys($menu[0]['modules']));

        // « Comptes & accès » : la permission ET un compte de l'administration
        $troupe = Utilisateur::factory()->avecPermissions(['utilisateur'])->create(['role' => 'troupe']);
        $this->assertFalse(Modules::accessible($troupe, 'comptes'));
        $this->assertTrue(Modules::accessible($u->forceFill(['permissions' => 'utilisateur']), 'comptes'));
    }

    public function test_l_accueil_ouvre_la_premiere_page_du_compte(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['crm', 'pre_reservation'])->create();
        $this->assertSame('prospects', Modules::premier($u));
        $this->actingAs($u)->get(route('accueil'))->assertRedirect(route('crm.prospects'));
    }

    public function test_le_lien_actif_suit_les_pages_filles(): void
    {
        $admin = Utilisateur::factory()->superAdmin()->create();
        $p = Prospect::create(['nom' => 'Trabelsi', 'telephone' => '22123456', 'statut' => 'nouveau']);
        $actif = fn (string $html) => preg_match_all('#<a href="([^"]+)"[^>]*aria-current="page"#', $html, $m) ? $m[1] : [];

        $this->assertSame([route('crm.prospects')], $actif($this->actingAs($admin)->get(route('crm.prospects.fiche', $p))->getContent()));
        $this->assertSame([route('whatsapp.connexion')], $actif($this->actingAs($admin)->get(route('whatsapp.connexion'))->getContent()));
        $this->assertSame([route('equipe', ['vue' => 'acces'])], $actif($this->actingAs($admin)->get(route('equipe', ['vue' => 'acces']))->getContent()));
    }
}
