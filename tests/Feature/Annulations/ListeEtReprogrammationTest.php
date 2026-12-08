<?php

namespace Tests\Feature\Annulations;

use App\Livewire\Annulations\Liste;
use App\Livewire\Annulations\Reprogrammer;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Annulations\AnnulationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ListeEtReprogrammationTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    private Salle $salle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = Utilisateur::factory()->avecPermissions(['salle', 'annulation'])->create(['nom' => 'Sonia Gérante']);
        $this->salle = Salle::factory()->create(['nom' => 'Soltana']);
    }

    private function contratAnnule(array $attributs = []): Reservation
    {
        $c = Reservation::factory()->create($attributs + ['service_id' => $this->salle->id, 'prix_total' => 9000, 'avance' => 2000, 'reste' => 7000]);
        app(AnnulationService::class)->annulerContrat($c, $this->gerant, 'Problème financier — مشكل مادي', $c->services()->pluck('id')->all());

        return $c->fresh();
    }

    public function test_la_liste_s_ouvre_depuis_le_menu(): void
    {
        $this->actingAs($this->gerant)->get('/annulations')->assertOk();
        $this->actingAs($this->gerant)->get('/module/annulations')->assertRedirect('/annulations');

        $salleSeule = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($salleSeule)->get('/annulations')->assertForbidden();
    }

    public function test_filtres_recherche_et_pre_reservations_exclues(): void
    {
        $this->contratAnnule(['nom_client' => 'Trabelsi', 'date_reservation' => '2027-06-12']);
        $this->contratAnnule(['nom_client' => 'Mejri', 'date_reservation' => '2027-07-03']);
        Reservation::factory()->preContrat()->annulee()->create(['nom_client' => 'PreAnnulee', 'service_id' => $this->salle->id]);
        Reservation::factory()->service('limousine')->annulee()->create(['nom_client' => 'Ghariani', 'date_reservation' => '2027-08-01']);
        Reservation::factory()->create(['nom_client' => 'Actif', 'service_id' => $this->salle->id]);

        $page = Livewire::actingAs($this->gerant)->test(Liste::class);
        $page->assertSee('Trabelsi')->assertSee('Mejri')->assertSee('Ghariani')->assertDontSee('PreAnnulee')->assertDontSee('Actif');
        $this->assertSame(3, $page->instance()->chiffres['tous']);
        $this->assertSame(2, $page->instance()->chiffres['salle']);

        $page->call('filtrer', 'limousine')->assertSee('Ghariani')->assertDontSee('Trabelsi');
        $page->call('filtrer', 'tous')->set('recherche', '03-07-2027')->assertSee('Mejri')->assertDontSee('Trabelsi');
        $page->set('recherche', 'financier')->assertSee('Mejri')->assertSee('Trabelsi')->assertDontSee('Ghariani');
    }

    public function test_reprogrammer_reactive_le_contrat_et_ses_services_annules_avec(): void
    {
        $c = Reservation::factory()->create(['service_id' => $this->salle->id, 'prix_total' => 9000, 'avance' => 2000, 'reste' => 7000]);
        $avec = Reservation::factory()->service('limousine', $c)->create(['date_reservation' => $c->date_reservation]);
        $aPart = Reservation::factory()->service('troupe', $c)->create(['date_reservation' => $c->date_reservation]);
        $service = app(AnnulationService::class);
        $service->annulerService($aPart, $this->gerant, 'Erreur de réservation — خطأ في الحجز'); // annulée avant, à part
        $service->annulerContrat($c, $this->gerant, 'Changement de date — تغيير التاريخ', [$avec->id]);
        Paiement::create(['id_reservation' => $c->id, 'type_service' => 'Salle', 'montant' => 2500, 'recu_par' => 'Sonia', 'date_paiement' => now()]);

        $nouvelle = today()->addMonths(5)->toDateString();
        Livewire::actingAs($this->gerant)->test(Reprogrammer::class, ['reservation' => $c->fresh()])
            ->assertSee('Limousine')
            ->set('date_reservation', $nouvelle)
            ->set('heure_debut', '20:00')->set('heure_fin', '23:59')
            ->set('prix_total', '9500')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertRedirect(route('contrats.fiche', $c));

        $c = $c->fresh();
        $this->assertFalse($c->estAnnulee());
        $this->assertNull($c->motif_annulation);
        $this->assertSame($nouvelle, $c->date_reservation->toDateString());
        $this->assertEquals(2500, (float) $c->avance);  // encaissé réel (paiements)
        $this->assertEquals(7000, (float) $c->reste);   // 9500 - 2500
        $this->assertFalse($avec->fresh()->estAnnulee());
        $this->assertSame($nouvelle, $avec->fresh()->date_reservation->toDateString());
        $this->assertTrue($aPart->fresh()->estAnnulee()); // avant : réactivée elle aussi
    }

    public function test_reprogrammer_sur_une_salle_prise_ou_sous_l_encaisse_est_refuse(): void
    {
        $c = $this->contratAnnule();
        $date = today()->addMonths(4)->toDateString();
        Reservation::factory()->create(['service_id' => $this->salle->id, 'date_reservation' => $date, 'heure_debut' => '18:00:00', 'heure_fin' => '22:00:00']);

        $page = Livewire::actingAs($this->gerant)->test(Reprogrammer::class, ['reservation' => $c])
            ->set('date_reservation', $date)
            ->assertSee('Salle déjà prise sur cet horaire')
            ->call('enregistrer')->assertHasErrors('service_id');

        $page->set('date_reservation', today()->addMonths(6)->toDateString())->set('prix_total', '1500')
            ->call('enregistrer')->assertHasErrors('prix_total');

        $this->assertTrue($c->fresh()->estAnnulee());
    }

    public function test_un_contrat_actif_ne_se_reprogramme_pas(): void
    {
        $c = Reservation::factory()->create(['service_id' => $this->salle->id]);
        Livewire::actingAs($this->gerant)->test(Reprogrammer::class, ['reservation' => $c])->assertRedirect(route('contrats.fiche', $c));
    }

    public function test_la_fiche_d_un_contrat_annule_propose_feuille_et_reprogrammation(): void
    {
        $c = $this->contratAnnule();
        $this->actingAs($this->gerant)->get(route('contrats.fiche', $c))
            ->assertOk()
            ->assertSee(route('annulations.feuille', $c))
            ->assertSee(route('annulations.reprogrammer', $c));
    }
}
