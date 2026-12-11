<?php

namespace Tests\Feature\EspaceClient;

use App\Livewire\Client\Invitations;
use App\Models\Invitation;
use App\Models\PreparationMariage;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\EspaceClientTests;
use Tests\TestCase;

/** Carte d'invitation en ligne : créée depuis l'espace client, liée au contrat, partagée par un lien secret. */
class InvitationsTest extends TestCase
{
    use EspaceClientTests;
    use RefreshDatabase;

    private function contrat(array $attributs = []): Reservation
    {
        return Reservation::factory()->create($attributs + ['telephone' => '22123456', 'noms_maries' => 'Sarra & Amine',
            'date_reservation' => '2027-06-19', 'heure_debut' => '20:00:00', 'heure_fin' => '01:00:00', 'options_choisies' => 'Cuisine, Écran géant']);
    }

    public function test_la_carte_reprend_le_contrat_et_la_preparation(): void
    {
        $this->travelTo('2027-05-01 10:00');
        $c = $this->contrat();
        PreparationMariage::create(['id_reservation' => $c->id, 'donnees' => ['entree' => '21:00', 'gateau' => '23:15']]);

        $t = Livewire::actingAs($this->compte($c), 'client')->test(Invitations::class)
            ->assertSet('prenom_1', 'Sarra')->assertSet('prenom_2', 'Amine');
        $i = Invitation::sole();
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{32}$/', $i->jeton);
        $t->set('invite', 'Sami et famille')->assertSee(route('invitation', $i->jeton).'?invite=Sami%20et%20famille')
            ->assertSee('facebook.com/sharer')->assertSee('fb-messenger://share');

        $this->get(route('invitation', $i->jeton).'?invite=Sami%20et%20famille')->assertOk()
            ->assertSee('Sami et famille')->assertSee('Sarra')->assertSee('Amine')
            ->assertSee('Samedi')->assertSee('Juin 2027')->assertSee('السبت 19 جوان 2027')
            ->assertSee('À PARTIR DE 20h00')->assertSee('DÎNER À 21H30')
            ->assertSee('<time>21:00</time><i class="point"></i><div><b>Entrée des mariés</b>', false)
            ->assertSee('<time>23:15</time>', false)->assertSee('<time>01:00</time>', false)
            ->assertSee('max-width: 620px')->assertSee('og:title');
        $this->assertSame(1, $i->fresh()->vues);
    }

    public function test_sans_cuisine_pas_de_diner_et_prenoms_modifiables(): void
    {
        $c = $this->contrat(['options_choisies' => 'Écran géant', 'date_reservation' => today()->addMonth()->toDateString()]);
        Livewire::actingAs($this->compte($c), 'client')->test(Invitations::class)
            ->set('prenom_1', '')->call('enregistrer')->assertHasErrors('prenom_1')
            ->set('prenom_1', 'Sara')->set('prenom_2', 'Amin')->call('enregistrer')->assertHasNoErrors();

        $this->get(Invitation::sole()->lien())->assertOk()->assertSee('Sara')->assertDontSee('DÎNER À')->assertDontSee('<b>Dîner</b>', false);
    }

    public function test_nouveau_lien_hors_ligne_et_contrats_fermes(): void
    {
        $c = $this->contrat(['date_reservation' => today()->addMonth()->toDateString()]);
        $compte = $this->compte($c);
        $t = Livewire::actingAs($compte, 'client')->test(Invitations::class);
        $ancien = Invitation::sole()->lien();

        $t->call('nouveauLien');
        $this->get($ancien)->assertNotFound();
        $this->get(Invitation::sole()->lien())->assertOk();

        $t->call('activer', false);
        $this->get(Invitation::sole()->lien())->assertNotFound();
        $t->call('activer', true);

        $c->forceFill(['espace_client_ferme' => true])->save();
        $this->get(Invitation::sole()->lien())->assertNotFound();
        $c->forceFill(['espace_client_ferme' => false, 'date_reservation' => today()->subDays(8)->toDateString()])->save();
        $this->get(Invitation::sole()->lien())->assertNotFound();

        $this->get('/invitation/'.str_repeat('a', 32))->assertNotFound();
    }

    public function test_un_service_seul_n_a_pas_de_carte(): void
    {
        $troupe = Reservation::factory()->service('troupe')->create(['telephone' => '22123456']);
        Livewire::actingAs($this->compte($troupe), 'client')->test(Invitations::class)->assertSee('concerne un contrat de salle');
        $this->assertDatabaseCount('invitations', 0);
    }
}
