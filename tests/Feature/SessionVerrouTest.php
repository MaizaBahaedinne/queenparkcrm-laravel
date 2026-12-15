<?php

namespace Tests\Feature;

use App\Http\Middleware\VerrouSession;
use App\Livewire\Personnel\Connexion;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SessionVerrouTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_connexion_se_souvient_toujours(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create(['email' => 'sonia@queenpark.tn']);
        Livewire::test(Connexion::class)->set('email', 'sonia@queenpark.tn')->set('mot_de_passe', 'secret-123')->call('connecter')->assertRedirect();

        $this->assertAuthenticatedAs($u);
        $this->assertNotNull($u->fresh()->remember_token);
        $this->assertNotNull(session(VerrouSession::CONNECTE_A));
    }

    public function test_verrou_bloque_tout_puis_mot_de_passe(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create(['nom' => 'Sonia']);
        $this->actingAs($u)->get(route('salles'))->assertOk()->assertSee('Session verrouillée'); // écran présent mais caché

        $this->postJson(route('session.verrouiller'))->assertOk()->assertJson(['reste' => 60]);
        // page : seulement l'écran de verrouillage, sans le contenu
        $this->get(route('salles'))->assertStatus(423)->assertSee('Déverrouiller')->assertDontSee('Menu du compte');
        // actions refusées
        $this->postJson(route('session.verrouiller'))->assertOk(); // déjà verrouillé : le délai ne repart pas
        $this->post(app('livewire')->getUpdateUri(), [], ['X-Livewire' => '1'])->assertStatus(423);

        $this->postJson(route('session.deverrouiller'), ['mot_de_passe' => 'faux'])->assertStatus(422)->assertJsonFragment(['message' => 'Mot de passe incorrect (4 essai(s) restant(s)).']);
        $this->postJson(route('session.deverrouiller'), ['mot_de_passe' => 'secret-123'])->assertOk();
        $this->get(route('salles'))->assertOk()->assertSee('Menu du compte');
    }

    public function test_sans_mot_de_passe_dans_la_minute_deconnexion(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($u)->postJson(route('session.verrouiller'))->assertOk();

        $this->travel(30)->seconds();
        $this->get(route('salles'))->assertStatus(423);
        $this->travel(40)->seconds();
        $this->get(route('salles'))->assertRedirect(route('connexion'));
        $this->assertGuest('web');
    }

    public function test_trop_d_essais_deconnexion(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($u)->postJson(route('session.verrouiller'));
        for ($i = 1; $i < 5; $i++) {
            $this->postJson(route('session.deverrouiller'), ['mot_de_passe' => 'faux'])->assertStatus(422);
        }
        $this->postJson(route('session.deverrouiller'), ['mot_de_passe' => 'faux'])->assertStatus(401);
        $this->assertGuest('web');
    }
}
