<?php

namespace Tests\Feature;

use App\Livewire\Personnel\TableauDeBord;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableauDeBordTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_chiffres_ignorent_les_annulations_et_separent_les_pre_contrats(): void
    {
        $aujourdhui = today()->toDateString();
        Reservation::factory()->le($aujourdhui)->create(['prix_total' => 5000, 'avance' => 2000, 'reste' => 3000]);
        Reservation::factory()->le(today()->addDays(10)->toDateString())->create(['prix_total' => 4000, 'avance' => 4000, 'reste' => 0, 'statut' => null]);
        Reservation::factory()->le($aujourdhui)->annulee()->create(['reste' => 9999]);
        Reservation::factory()->preContrat()->le(today()->addDays(20)->toDateString())->create(['reste' => 7777]);
        Reservation::factory()->preContrat(today()->subDay()->toDateString())->create(); // échéance passée
        $r = Reservation::factory()->le(today()->addDays(40)->toDateString())->create();
        Paiement::create(['id_reservation' => $r->id, 'montant' => 1500, 'date_paiement' => now()]);
        Paiement::create(['id_reservation' => $r->id, 'montant' => 800, 'date_paiement' => now()->subMonths(2)]);

        $chiffres = Livewire::actingAs(Utilisateur::factory()->superAdmin()->create())
            ->test(TableauDeBord::class)
            ->get('chiffres');

        $this->assertSame(1, $chiffres['evenements_aujourdhui']);
        $this->assertSame(2, $chiffres['salles_30_jours']); // statut NULL compte comme actif
        $this->assertSame(1, $chiffres['pre_contrats']);
        $this->assertEqualsWithDelta(1500.0, $chiffres['encaisse_mois'], 0.001);
        $this->assertEqualsWithDelta(3000.0 + (float) $r->reste, $chiffres['reste_a_encaisser'], 0.001);
    }

    public function test_la_page_affiche_les_prochains_evenements(): void
    {
        Reservation::factory()->le(today()->addDays(2)->toDateString())->create(['noms_maries' => 'Amira & Karim']);

        $this->actingAs(Utilisateur::factory()->avecPermissions('dashboard')->create())
            ->get('/tableau-de-bord')
            ->assertOk()
            ->assertSee('Amira &amp; Karim', false);
    }
}
