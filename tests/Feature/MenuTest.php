<?php

namespace Tests\Feature;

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
        $this->assertSame([null, 'CRM', 'Réservation', 'Finance', 'Statistique', 'Communication', 'Ressources humaines', 'Administration'], $groupes);
        $this->actingAs($admin)->get(route('salles'))->assertOk()
            ->assertSee('Pré-réservations (devis)')->assertSee('Prospects')->assertSee('bientôt')
            ->assertSee(route('equipe', ['vue' => 'acces']), false)->assertSee(route('sms'), false);

        // Un compte « salle + revenus » : seulement Réservation et Finance, sans Administration
        $u = Utilisateur::factory()->avecPermissions(['salle', 'revenu'])->create(['role' => 'admin']);
        $menu = Modules::menu($u);
        $this->assertSame(['Réservation', 'Finance'], array_column($menu, 'label'));
        $this->assertSame(['salles'], array_keys($menu[0]['modules']));

        // « Comptes & accès » : la permission ET un compte de l'administration
        $troupe = Utilisateur::factory()->avecPermissions(['utilisateur'])->create(['role' => 'troupe']);
        $this->assertFalse(Modules::accessible($troupe, 'comptes'));
        $this->assertTrue(Modules::accessible($u->forceFill(['permissions' => 'utilisateur']), 'comptes'));
    }

    public function test_l_accueil_saute_les_pages_pas_encore_developpees(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['crm', 'pre_reservation'])->create();
        $this->assertSame('pre_reservations', Modules::premier($u));
        $this->actingAs($u)->get(route('accueil'))->assertRedirect(route('pre-reservations'));
    }
}
