<?php

namespace Tests\Feature\Salles;

use App\Livewire\Salles\Planning;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlanningTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $accueil;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accueil = Utilisateur::factory()->avecPermissions(['salle'])->create();
    }

    private function evenements(string $debut, string $fin): array
    {
        return $this->actingAs($this->accueil)
            ->getJson(route('salles.evenements', ['start' => $debut, 'end' => $fin]))
            ->assertOk()->json();
    }

    public function test_les_evenements_du_mois_avec_les_couleurs_des_salles(): void
    {
        $soltana = Salle::factory()->create(['nom' => 'Soltana']);
        $jour = today()->addMonths(2)->startOfMonth()->addDays(10);
        Reservation::factory()->le($jour->toDateString())->create(['service_id' => $soltana->id, 'noms_maries' => 'A & B', 'heure_debut' => '21:00:00', 'reste' => 0, 'avance' => 9000, 'prix_total' => 9000]);
        Reservation::factory()->le($jour->toDateString())->annulee()->create();
        Reservation::factory()->le($jour->copy()->addMonths(2)->toDateString())->create(); // hors période
        Reservation::factory()->preContrat()->le($jour->toDateString())->create(['service_id' => $soltana->id, 'heure_debut' => '12:00:00', 'heure_fin' => '16:00:00']);

        $ev = $this->evenements($jour->copy()->startOfMonth()->toDateString(), $jour->copy()->endOfMonth()->addDay()->toDateString());

        $this->assertCount(2, $ev);
        $contrat = collect($ev)->firstWhere('extendedProps.type_contrat', 'contrat');
        $this->assertSame('S · 21h A & B', $contrat['title']);
        $this->assertSame('#dcfce7', $contrat['backgroundColor']);
        $pre = collect($ev)->firstWhere('extendedProps.type_contrat', 'pre_contrat');
        $this->assertStringStartsWith('⏳ ', $pre['title']);
        $this->assertSame('#1e293b', $pre['backgroundColor']);
    }

    public function test_un_contrat_pas_solde_a_moins_de_30_jours_clignote(): void
    {
        Reservation::factory()->le(today()->addDays(10)->toDateString())->create(['prix_total' => 5000, 'avance' => 1000, 'reste' => 4000]);
        Reservation::factory()->le(today()->addDays(12)->toDateString())->create(['prix_total' => 5000, 'avance' => 5000, 'reste' => 0]);

        $ev = $this->evenements(today()->toDateString(), today()->addDays(40)->toDateString());
        $impayes = collect($ev)->where('extendedProps.impaye', true);

        $this->assertCount(1, $impayes);
        $this->assertSame(['evt-impaye'], $impayes->first()['classNames']);
        $this->assertStringContainsString('reste 4 000,000 TND (J-10)', $impayes->first()['extendedProps']['description']);
    }

    public function test_une_periode_trop_longue_est_refusee(): void
    {
        $this->actingAs($this->accueil)->getJson(route('salles.evenements', ['start' => '2027-01-01', 'end' => '2027-12-31']))->assertStatus(422);
    }

    public function test_le_planning_s_affiche_et_la_liste_filtre_par_date(): void
    {
        $jour = today()->addDays(5)->toDateString();
        Reservation::factory()->le($jour)->create(['noms_maries' => 'Le Bon Couple']);
        Reservation::factory()->le(today()->addDays(6)->toDateString())->create(['noms_maries' => 'Autre Couple']);

        $this->actingAs($this->accueil)->get('/salles')->assertOk()->assertSee('Planning des salles');

        Livewire::actingAs($this->accueil)->test(Planning::class)
            ->set('vue', 'liste')
            ->assertSee('Le Bon Couple')->assertSee('Autre Couple')
            ->set('filtreDate', $jour)
            ->assertSee('Le Bon Couple')->assertDontSee('Autre Couple');
    }

    public function test_ouvrir_par_numero(): void
    {
        Reservation::factory()->create();
        $deux = Reservation::factory()->create();

        Livewire::actingAs($this->accueil)->test(Planning::class)
            ->set('numero', '2')->call('ouvrirNumero')
            ->assertRedirect(route('contrats.fiche', $deux));

        Livewire::actingAs($this->accueil)->test(Planning::class)
            ->set('numero', '99')->call('ouvrirNumero')
            ->assertHasErrors('numero');
    }

    public function test_cliquer_un_jour_passe_est_refuse(): void
    {
        Livewire::actingAs($this->accueil)->test(Planning::class)
            ->call('choisirDate', today()->subDay()->toDateString())
            ->assertStatus(422);

        Livewire::actingAs($this->accueil)->test(Planning::class)
            ->call('choisirDate', today()->addDay()->toDateString())
            ->assertSee('Nouvelle réservation');
    }

    public function test_sans_permission_salle(): void
    {
        $u = Utilisateur::factory()->avecPermissions('dashboard')->create();
        $this->actingAs($u)->get('/salles')->assertForbidden();
        $this->actingAs($u)->getJson(route('salles.evenements', ['start' => '2027-01-01', 'end' => '2027-02-01']))->assertForbidden();
    }
}
