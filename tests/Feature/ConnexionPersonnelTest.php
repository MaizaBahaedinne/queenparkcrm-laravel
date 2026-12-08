<?php

namespace Tests\Feature;

use App\Livewire\Personnel\Connexion;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ConnexionPersonnelTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_de_connexion_s_affiche(): void
    {
        $this->get('/connexion')->assertOk()->assertSee('Connexion');
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        $this->get('/tableau-de-bord')->assertRedirect('/connexion');
    }

    public function test_connexion_avec_le_bon_mot_de_passe(): void
    {
        $u = Utilisateur::factory()->create(['email' => 'accueil@queenpark.test']);

        Livewire::test(Connexion::class)
            ->set('email', 'accueil@queenpark.test')
            ->set('mot_de_passe', 'secret-123')
            ->call('connecter')
            ->assertHasNoErrors()
            ->assertRedirect(route('accueil'));

        $this->assertAuthenticatedAs($u, 'web');
    }

    public function test_mauvais_mot_de_passe_refuse(): void
    {
        Utilisateur::factory()->create(['email' => 'accueil@queenpark.test']);

        Livewire::test(Connexion::class)
            ->set('email', 'accueil@queenpark.test')
            ->set('mot_de_passe', 'faux')
            ->call('connecter')
            ->assertHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_un_ancien_mot_de_passe_en_clair_est_accepte_puis_hache(): void
    {
        $u = Utilisateur::factory()->create(['email' => 'ancien@queenpark.test', 'mot_de_passe' => 'motdepasse-clair']);

        Livewire::test(Connexion::class)
            ->set('email', 'ancien@queenpark.test')
            ->set('mot_de_passe', 'motdepasse-clair')
            ->call('connecter')
            ->assertHasNoErrors();

        $stocke = $u->fresh()->mot_de_passe;
        $this->assertNotSame('motdepasse-clair', $stocke);
        $this->assertTrue(Hash::check('motdepasse-clair', $stocke));
    }

    public function test_cinq_essais_rates_bloquent_la_connexion(): void
    {
        Utilisateur::factory()->create(['email' => 'cible@queenpark.test']);

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Connexion::class)->set('email', 'cible@queenpark.test')->set('mot_de_passe', 'faux')->call('connecter');
        }

        // Même le bon mot de passe est refusé pendant le blocage (QA R16).
        Livewire::test(Connexion::class)
            ->set('email', 'cible@queenpark.test')
            ->set('mot_de_passe', 'secret-123')
            ->call('connecter')
            ->assertHasErrors('email')
            ->assertSee('Trop de tentatives');

        $this->assertGuest('web');
    }

    public function test_deconnexion(): void
    {
        $this->actingAs(Utilisateur::factory()->create())
            ->post('/deconnexion')
            ->assertRedirect('/connexion');

        $this->assertGuest('web');
    }
}
