<?php

namespace Tests\Feature;

use App\Livewire\Client\Connexion;
use App\Livewire\Client\MotDePasse;
use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Concerns\EspaceClientTests;
use Tests\TestCase;

/** Connexion à l'espace client par numéro de téléphone : première fois par code, puis mot de passe. */
class EspaceClientTest extends TestCase
{
    use EspaceClientTests;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->capturerCodes();
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion_client(): void
    {
        $this->get('/espace-client')->assertRedirect('/espace-client/connexion');
        $this->get('/espace-client/connexion')->assertOk()->assertSee('+216');
    }

    public function test_un_numero_sans_contrat_est_refuse(): void
    {
        Reservation::factory()->create(['telephone' => '22111222']);

        Livewire::test(Connexion::class)
            ->set('telephone', '123')->call('continuer')->assertHasErrors('telephone')
            ->set('telephone', '55 999 888')->call('continuer')->assertHasErrors('telephone')->assertSet('etape', 'telephone');
        $this->assertSame([], $this->codesEnvoyes->getArrayCopy());
    }

    public function test_premiere_connexion_par_code_puis_choix_du_mot_de_passe(): void
    {
        Reservation::factory()->create(['telephone' => '22 123 456 (Le marié)']);

        $t = Livewire::test(Connexion::class)
            ->set('telephone', '+216 22 123 456')->call('continuer')
            ->assertHasNoErrors()->assertSet('etape', 'code')->assertSet('numero', '22123456');
        $this->assertSame('22123456', $this->codesEnvoyes[0][0]);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $this->dernierCode());

        // On ne peut pas choisir de mot de passe sans le code
        $t->call('choisirMotDePasse')->assertForbidden();

        $t = Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer');
        $t->set('code', '000000')->call('verifierCode')->assertHasErrors('code')->assertSet('etape', 'code')
            ->set('code', $this->dernierCode())->call('verifierCode')->assertHasNoErrors()->assertSet('etape', 'nouveau')
            ->set('nouveau', 'court')->set('nouveau_confirmation', 'court')->call('choisirMotDePasse')->assertHasErrors('nouveau')
            ->set('nouveau', 'MonMariage2027')->set('nouveau_confirmation', 'MonMariage2027')->call('choisirMotDePasse')
            ->assertRedirect(route('client.accueil'));

        $compte = EspaceClient::sole();
        $this->assertSame('22123456', $compte->telephone);
        $this->assertTrue(Hash::check('MonMariage2027', $compte->mot_de_passe));
        $this->assertNotNull($compte->derniere_connexion);
        $this->assertAuthenticatedAs($compte, 'client');

        // Le code ne sert qu'une fois
        $this->assertDatabaseMissing('clients_codes', ['telephone' => '22123456', 'utilise_a' => null]);
    }

    public function test_connexion_par_mot_de_passe_et_blocage_apres_cinq_essais(): void
    {
        Reservation::factory()->create(['telephone' => '22123456']);
        $this->compte('22123456', 'BonMotDePasse');

        $t = Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer')->assertSet('etape', 'mot_de_passe');
        $this->assertSame([], $this->codesEnvoyes->getArrayCopy());
        for ($i = 0; $i < 5; $i++) {
            $t->set('mot_de_passe', 'faux')->call('connecter')->assertHasErrors('mot_de_passe');
        }
        $t->set('mot_de_passe', 'BonMotDePasse')->call('connecter')->assertHasErrors('mot_de_passe')->assertSee('Trop de tentatives');
        $this->assertGuest('client');

        $this->travel(16)->minutes();
        Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer')
            ->set('mot_de_passe', 'BonMotDePasse')->call('connecter')->assertRedirect(route('client.accueil'));
        $this->assertAuthenticated('client');
    }

    public function test_mot_de_passe_oublie_par_code(): void
    {
        Reservation::factory()->create(['telephone' => '22123456']);
        $this->compte('22123456', 'AncienMotDePasse');

        Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer')
            ->call('envoyerCode')->assertSet('etape', 'code')
            ->set('code', $this->dernierCode())->call('verifierCode')
            ->set('nouveau', 'NouveauSecret1')->set('nouveau_confirmation', 'NouveauSecret1')->call('choisirMotDePasse')
            ->assertRedirect(route('client.accueil'));
        $this->assertTrue(Hash::check('NouveauSecret1', EspaceClient::sole()->mot_de_passe));
    }

    public function test_trop_de_codes_demandes(): void
    {
        Reservation::factory()->create(['telephone' => '22123456']);
        for ($i = 0; $i < 3; $i++) {
            Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer')->assertSet('etape', 'code');
        }
        Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer')
            ->assertHasErrors('telephone')->assertSee('Trop de codes')->assertSet('etape', 'telephone');
    }

    public function test_tous_les_numeros_du_contrat_peuvent_se_connecter(): void
    {
        $c = Reservation::factory()->create(['telephone' => '22111111', 'telephone2' => '(Mère) 98 222 222', 'telephone3' => '0021650333333', 'whatsapp' => '21655444444']);

        foreach (['22111111', '98222222', '50333333', '55444444'] as $tel) {
            Livewire::test(Connexion::class)->set('telephone', $tel)->call('continuer')->assertHasNoErrors()->assertSet('etape', 'code');
            $this->assertSame([$c->id], $this->compte($tel)->contrats()->pluck('id')->all());
        }
    }

    public function test_un_espace_ferme_par_l_equipe_ne_s_ouvre_plus(): void
    {
        $c = Reservation::factory()->create(['telephone' => '22123456']);
        $compte = $this->compte($c);
        $this->actingAs($compte, 'client')->get('/espace-client')->assertOk();

        $c->forceFill(['espace_client_ferme' => true])->save();
        app(ContratsClient::class)->oublier();
        $this->get('/espace-client')->assertRedirect('/espace-client/connexion');
        Auth::forgetGuards();
        Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer')->assertHasErrors('telephone');
    }

    public function test_changer_son_mot_de_passe(): void
    {
        $c = Reservation::factory()->create(['telephone' => '22123456']);
        $compte = $this->compte($c, 'Ancien123');

        Livewire::actingAs($compte, 'client')->test(MotDePasse::class)
            ->set('actuel', 'faux')->set('nouveau', 'Nouveau123')->set('nouveau_confirmation', 'Nouveau123')->call('enregistrer')->assertHasErrors('actuel')
            ->set('actuel', 'Ancien123')->call('enregistrer')->assertRedirect(route('client.accueil'));
        $this->assertTrue(Hash::check('Nouveau123', $compte->fresh()->mot_de_passe));
    }

    public function test_le_client_voit_tous_ses_contrats_mais_pas_ceux_des_autres(): void
    {
        $salle = Reservation::factory()->create(['telephone' => '22123456', 'noms_maries' => 'Sami & Rim', 'date_reservation' => today()->addMonths(2)->toDateString()]);
        $troupe = Reservation::factory()->service('troupe')->create(['whatsapp' => '216 22 123 456', 'telephone' => '99000000', 'date_reservation' => today()->addMonths(2)->toDateString()]);
        Reservation::factory()->create(['telephone' => '22999999', 'noms_maries' => 'Autre Couple']);
        DB::table('reservations')->where('id', $troupe->id)->update(['id_contrat_salle' => null]);

        $this->actingAs($this->compte($salle), 'client')->get('/espace-client')->assertOk()
            ->assertSee('Sami &amp; Rim', false)->assertSee(route('client.contrat', $troupe->id))
            ->assertDontSee('Autre Couple');
    }

    public function test_un_client_connecte_n_ouvre_pas_l_espace_du_personnel(): void
    {
        $c = Reservation::factory()->create();
        $this->actingAs($this->compte($c), 'client')->get('/tableau-de-bord')->assertRedirect('/connexion');
    }

    public function test_le_personnel_connecte_n_ouvre_pas_l_espace_client(): void
    {
        $this->actingAs(Utilisateur::factory()->superAdmin()->create(), 'web')
            ->get('/espace-client')
            ->assertRedirect('/espace-client/connexion');
    }
}
