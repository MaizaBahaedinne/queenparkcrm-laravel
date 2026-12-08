<?php

namespace Tests\Feature;

use App\Livewire\Client\Connexion;
use App\Livewire\Client\MotDePasse;
use App\Models\CompteClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class EspaceClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_est_renvoye_vers_la_connexion_client(): void
    {
        $this->get('/espace-client')->assertRedirect('/espace-client/connexion');
    }

    public function test_connexion_avec_mot_de_passe_provisoire_oblige_a_le_changer(): void
    {
        $compte = CompteClient::factory()->provisoire()->create(['identifiant' => 'sarra']);

        Livewire::test(Connexion::class)
            ->set('identifiant', 'sarra')
            ->set('mot_de_passe', 'provisoire-1')
            ->call('connecter')
            ->assertRedirect(route('client.mot-de-passe'));

        $this->assertAuthenticatedAs($compte, 'client');
        $this->actingAs($compte, 'client')->get('/espace-client')->assertRedirect('/espace-client/mot-de-passe');
    }

    public function test_changer_le_mot_de_passe_masque_le_provisoire_dans_les_messages(): void
    {
        $compte = CompteClient::factory()->provisoire()->create();
        DB::table('whatsapp_messages')->insert([
            'cle' => 'acces-'.$compte->id, 'type' => 'espace_client', 'id_reservation' => $compte->id_reservation,
            'message' => "Identifiant : x\nMot de passe : provisoire-1\nMerci", 'statut' => 'envoye',
        ]);

        Livewire::actingAs($compte, 'client')->test(MotDePasse::class)
            ->set('actuel', 'provisoire-1')
            ->set('nouveau', 'nouveau-secret')
            ->set('nouveau_confirmation', 'nouveau-secret')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertRedirect(route('client.accueil'));

        $compte->refresh();
        $this->assertFalse($compte->doit_changer);
        $this->assertTrue(Hash::check('nouveau-secret', $compte->mot_de_passe));
        $message = DB::table('whatsapp_messages')->value('message');
        $this->assertStringContainsString('Mot de passe : ••••••••', $message);
        $this->assertStringNotContainsString('provisoire-1', $message);
    }

    public function test_les_regles_du_nouveau_mot_de_passe(): void
    {
        $compte = CompteClient::factory()->provisoire()->create();

        Livewire::actingAs($compte, 'client')->test(MotDePasse::class)
            ->set('actuel', 'faux')->set('nouveau', 'court')->set('nouveau_confirmation', 'court')
            ->call('enregistrer')
            ->assertHasErrors(['nouveau' => 'min']);

        Livewire::actingAs($compte, 'client')->test(MotDePasse::class)
            ->set('actuel', 'faux')->set('nouveau', 'assez-long-1')->set('nouveau_confirmation', 'assez-long-1')
            ->call('enregistrer')
            ->assertHasErrors('actuel');
    }

    public function test_cinq_essais_rates_bloquent_le_compte_15_minutes(): void
    {
        $compte = CompteClient::factory()->create(['identifiant' => 'bloque']);

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Connexion::class)->set('identifiant', 'bloque')->set('mot_de_passe', 'faux')->call('connecter');
        }

        $this->assertTrue($compte->fresh()->estBloque());

        Livewire::test(Connexion::class)
            ->set('identifiant', 'bloque')->set('mot_de_passe', 'provisoire-1')
            ->call('connecter')
            ->assertHasErrors('identifiant')
            ->assertSee('Trop de tentatives');

        $this->assertGuest('client');
    }

    public function test_un_compte_desactive_ne_peut_pas_se_connecter(): void
    {
        CompteClient::factory()->create(['identifiant' => 'inactif', 'actif' => false]);

        Livewire::test(Connexion::class)
            ->set('identifiant', 'inactif')->set('mot_de_passe', 'provisoire-1')
            ->call('connecter')
            ->assertHasErrors('identifiant');
    }

    public function test_le_client_voit_son_propre_contrat_et_ses_services(): void
    {
        $contrat = Reservation::factory()->create(['noms_maries' => 'Sarra & Youssef', 'prix_total' => 9000, 'avance' => 3000, 'reste' => 6000]);
        Reservation::factory()->service('limousine', $contrat)->create(['prix_total' => 500, 'avance' => 500, 'reste' => 0]);
        Reservation::factory()->create(['noms_maries' => 'Autre Couple']);
        $compte = CompteClient::factory()->create(['id_reservation' => $contrat->id]);

        $this->actingAs($compte, 'client')->get('/espace-client')
            ->assertOk()
            ->assertSee('Sarra &amp; Youssef', false)
            ->assertSee('9 000,000 TND')
            ->assertSee('6 000,000 TND')
            ->assertSee('Limousine')
            ->assertDontSee('Autre Couple');
    }

    public function test_un_client_connecte_n_ouvre_pas_l_espace_du_personnel(): void
    {
        $this->actingAs(CompteClient::factory()->create(), 'client')
            ->get('/tableau-de-bord')
            ->assertRedirect('/connexion');
    }

    public function test_le_personnel_connecte_n_ouvre_pas_l_espace_client(): void
    {
        $this->actingAs(Utilisateur::factory()->superAdmin()->create(), 'web')
            ->get('/espace-client')
            ->assertRedirect('/espace-client/connexion');
    }
}
