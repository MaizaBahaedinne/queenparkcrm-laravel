<?php

namespace Tests\Feature;

use App\Livewire\Client\Connexion;
use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\EspaceClientTests;
use Tests\TestCase;

/** Connexion à l'espace client : numéro de téléphone + code d'accès à 6 chiffres (tiré au hasard, lu par l'équipe). */
class EspaceClientTest extends TestCase
{
    use EspaceClientTests;
    use RefreshDatabase;

    public function test_un_visiteur_est_renvoye_vers_la_connexion_client(): void
    {
        $this->get('/espace-client')->assertRedirect('/espace-client/connexion');
        $this->get('/espace-client/connexion')->assertOk()->assertSee('+216');
        $this->get('/espace-client/mot-de-passe')->assertNotFound();
    }

    public function test_un_numero_sans_contrat_est_refuse(): void
    {
        Reservation::factory()->create(['telephone' => '22111222']);

        Livewire::test(Connexion::class)
            ->set('telephone', '123')->call('continuer')->assertHasErrors('telephone')
            ->set('telephone', '55 999 888')->call('continuer')->assertHasErrors('telephone')->assertSet('etape', 'telephone');
        $this->assertSame(['22111222'], EspaceClient::pluck('telephone')->all());
    }

    public function test_le_code_est_cree_avec_le_contrat_et_pour_les_anciens_clients(): void
    {
        // Nouveau contrat : un code par numéro, tout de suite
        $c = Reservation::factory()->create(['telephone' => '22 123 456 (Le marié)', 'telephone2' => '98765432', 'whatsapp' => '21622123456']);
        $this->assertEqualsCanonicalizing(['22123456', '98765432'], EspaceClient::pluck('telephone')->all());
        $code = EspaceClient::firstWhere('telephone', '22123456')->code_acces;

        // Un numéro ajouté plus tard reçoit son code ; les codes existants ne changent pas
        $c->update(['telephone3' => '55 444 333']);
        $this->assertNotNull(EspaceClient::firstWhere('telephone', '55444333'));
        $this->assertSame($code, EspaceClient::firstWhere('telephone', '22123456')->code_acces);

        // Anciens contrats (écrits directement en base) : la commande crée les codes qui manquent
        DB::table('reservations')->insert(DB::table('reservations')->where('id', $c->id)->first() ? array_merge((array) DB::table('reservations')->where('id', $c->id)->first(),
            ['id' => null, 'telephone' => '50111222', 'telephone2' => null, 'telephone3' => null, 'whatsapp' => null]) : []);
        $this->artisan('queenpark:codes-espace-client')->expectsOutput("1 code(s) d'accès créé(s).")->assertSuccessful();
        $this->assertMatchesRegularExpression('/^\d{6}$/', EspaceClient::firstWhere('telephone', '50111222')->code_acces);
        $this->artisan('queenpark:codes-espace-client')->expectsOutput("0 code(s) d'accès créé(s).");
    }

    public function test_la_page_de_connexion_n_a_pas_de_barre_en_haut(): void
    {
        $this->get('/espace-client/connexion')->assertOk()->assertDontSee('<header', false)->assertDontSee('Déconnexion');
    }

    public function test_connexion_avec_le_code_d_acces(): void
    {
        Reservation::factory()->create(['telephone' => '22 123 456 (Le marié)']);

        $t = Livewire::test(Connexion::class)
            ->set('telephone', '+216 22 123 456')->call('continuer')
            ->assertHasNoErrors()->assertSet('etape', 'code')->assertSet('numero', '22123456');

        // Le compte et son code existent dès que le numéro est reconnu ; le code est gardé chiffré
        $compte = EspaceClient::sole();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $compte->code_acces);
        $this->assertStringNotContainsString($compte->code_acces, (string) DB::table('clients_espaces')->value('code_acces'));

        $faux = $compte->code_acces === '000000' ? '111111' : '000000';
        $t->set('code', $faux)->call('connecter')->assertHasErrors('code');
        $this->assertGuest('client');
        $t->set('code', substr($compte->code_acces, 0, 3).' '.substr($compte->code_acces, 3))->call('connecter')->assertRedirect(route('client.accueil'));
        $this->assertAuthenticatedAs($compte, 'client');
        $this->assertNotNull($compte->fresh()->derniere_connexion);
    }

    public function test_chaque_numero_a_son_propre_code_et_blocage_apres_cinq_essais(): void
    {
        Reservation::factory()->create(['telephone' => '22123456', 'telephone2' => '98765432']);
        $a = $this->compte('22123456');
        $b = $this->compte('98765432');
        $faux = fn (EspaceClient $c) => $c->code_acces === '000000' ? '111111' : '000000';

        // Le code d'un autre numéro ne marche pas (sauf hasard identique)
        if ($a->code_acces !== $b->code_acces) {
            Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer')
                ->set('code', $b->code_acces)->call('connecter')->assertHasErrors('code');
        }

        $t = Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer');
        for ($i = 0; $i < 5; $i++) {
            $t->set('code', $faux($a))->call('connecter');
        }
        $t->set('code', $a->code_acces)->call('connecter')->assertHasErrors('code')->assertSee('Trop de tentatives');
        $this->assertGuest('client');

        $this->travel(16)->minutes();
        Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer')
            ->set('code', $a->code_acces)->call('connecter')->assertRedirect(route('client.accueil'));
    }

    public function test_tous_les_numeros_du_contrat_peuvent_se_connecter(): void
    {
        $c = Reservation::factory()->create(['telephone' => '22111111', 'telephone2' => '(Mère) 98 222 222', 'telephone3' => '0021650333333', 'whatsapp' => '21655444444']);

        foreach (['22111111', '98222222', '50333333', '55444444'] as $tel) {
            Livewire::test(Connexion::class)->set('telephone', $tel)->call('continuer')->assertHasNoErrors()->assertSet('etape', 'code');
            $this->assertSame([$c->id], $this->compte($tel)->contrats()->pluck('id')->all());
        }
        $this->assertDatabaseCount('clients_espaces', 4);
    }

    public function test_un_espace_ferme_par_l_equipe_ne_s_ouvre_plus(): void
    {
        $c = Reservation::factory()->create(['telephone' => '22123456']);
        $this->actingAs($this->compte($c), 'client')->get('/espace-client')->assertOk();

        $c->forceFill(['espace_client_ferme' => true])->save();
        app(ContratsClient::class)->oublier();
        $this->get('/espace-client')->assertRedirect('/espace-client/connexion');
        Auth::forgetGuards();
        Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer')->assertHasErrors('telephone');
    }

    public function test_le_client_voit_tous_ses_contrats_mais_pas_ceux_des_autres(): void
    {
        $salle = Reservation::factory()->create(['telephone' => '22123456', 'noms_maries' => 'Sami & Rim', 'date_reservation' => today()->addMonths(2)->toDateString()]);
        $troupe = Reservation::factory()->service('troupe')->create(['whatsapp' => '216 22 123 456', 'telephone' => '99000000', 'date_reservation' => today()->addMonths(2)->toDateString()]);
        Reservation::factory()->create(['telephone' => '22999999', 'noms_maries' => 'Autre Couple']);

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
