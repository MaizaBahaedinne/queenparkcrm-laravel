<?php

namespace Tests\Feature\Annulations;

use App\Livewire\Salles\FicheContrat;
use App\Models\HistoriqueModification;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Annulations\AnnulationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class AnnulationTest extends TestCase
{
    use RefreshDatabase;

    private const MOTIF = 'Problème financier — مشكل مادي';

    private Utilisateur $gerant;

    private Reservation $contrat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = Utilisateur::factory()->avecPermissions(['salle', 'annulation'])->create(['nom' => 'Sonia Gérante']);
        $salle = Salle::factory()->create(['nom' => 'Soltana']);
        $this->contrat = Reservation::factory()->create([
            'service_id' => $salle->id, 'nom_client' => 'Trabelsi', 'prenom_client' => 'Youssef', 'cin' => '08123456',
            'adresse' => 'Rue de la Liberté', 'wilaya' => 'Sousse', 'telephone' => '22 123 456 (Le marié)',
            'noms_maries' => 'Sarra & Youssef', 'prix_total' => 9000, 'avance' => 2000, 'reste' => 7000,
        ]);
    }

    private function fiche(?Utilisateur $qui = null): Testable
    {
        return Livewire::actingAs($qui ?? $this->gerant)->test(FicheContrat::class, ['reservation' => $this->contrat]);
    }

    private function service(string $type, array $attributs = []): Reservation
    {
        return Reservation::factory()->service($type, $this->contrat)->create($attributs + [
            'date_reservation' => $this->contrat->date_reservation, 'nom_client' => null, 'prenom_client' => null, 'cin' => null,
            'telephone' => null, 'noms_maries' => null, 'prix_total' => 800, 'avance' => 200, 'reste' => 600,
        ]);
    }

    public function test_annuler_le_contrat_puis_ouvrir_la_feuille_a_signer(): void
    {
        $this->fiche()->call('ouvrirAnnulation')
            ->set('motif_choix', self::MOTIF)->set('motif_details', 'chômage')
            ->call('annulerContrat')
            ->assertHasNoErrors()
            ->assertRedirect(route('annulations.feuille', ['reservation' => $this->contrat->id, 'imprimer' => 1]));

        $c = $this->contrat->fresh();
        $this->assertTrue($c->estAnnulee());
        $this->assertSame(self::MOTIF.' : chômage', $c->motif_annulation);
        $this->assertSame('Sonia Gérante', $c->annule_par);
        $this->assertSame(AnnulationService::ACTION_ANNULATION.self::MOTIF.' : chômage', HistoriqueModification::sole()->action);
    }

    public function test_services_coches_annules_et_decoches_gardes_comme_contrats_separes(): void
    {
        $limousine = $this->service('limousine', ['options_choisies' => '{"voiture":"Mercedes Classe S"}']);
        $troupe = $this->service('troupe');

        $this->fiche()->call('ouvrirAnnulation')
            ->assertSet('services_annules', [$limousine->id, $troupe->id]) // tout est coché au départ
            ->set('services_annules', [$limousine->id])
            ->set('motif_choix', 'autre')->set('motif_details', 'Le couple part à l\'étranger')
            ->call('annulerContrat')->assertHasNoErrors();

        $this->assertTrue($limousine->fresh()->estAnnulee());
        $this->assertSame("Le couple part à l'étranger", $limousine->fresh()->motif_annulation);

        $gardee = $troupe->fresh();
        $this->assertFalse($gardee->estAnnulee());
        $this->assertNull($gardee->id_contrat_salle);
        $this->assertSame('Trabelsi', $gardee->nom_client);
        $this->assertSame('08123456', $gardee->cin);
        $this->assertSame('Sarra & Youssef', $gardee->noms_maries);

        $service = app(AnnulationService::class);
        $this->assertSame([$troupe->id], $service->servicesGardes($this->contrat->fresh())->pluck('id')->all());
        $this->assertSame([$limousine->id], $service->servicesAnnulesAvec($this->contrat->fresh())->pluck('id')->all());
        $this->assertTrue(HistoriqueModification::where('id_reservation', $this->contrat->id)->where('action', "Service maintenu #{$troupe->id} (troupe) : détaché de la salle annulée")->exists());
    }

    public function test_le_motif_est_obligatoire(): void
    {
        $this->fiche()->call('ouvrirAnnulation')->call('annulerContrat')->assertHasErrors('motif_choix');
        $this->fiche()->call('ouvrirAnnulation')->set('motif_choix', 'autre')->call('annulerContrat')->assertHasErrors('motif_details');
        $this->fiche()->call('ouvrirAnnulation')->set('motif_choix', 'Motif inventé')->call('annulerContrat')->assertHasErrors('motif_choix');
        $this->assertFalse($this->contrat->fresh()->estAnnulee());
    }

    public function test_un_double_envoi_ne_change_rien(): void
    {
        $service = app(AnnulationService::class);
        $service->annulerContrat($this->contrat, $this->gerant, self::MOTIF, []);
        $autre = Utilisateur::factory()->avecPermissions(['annulation'])->create(['nom' => 'Autre']);
        $service->annulerContrat($this->contrat, $autre, 'Autre motif', []);

        $this->assertSame('Sonia Gérante', $this->contrat->fresh()->annule_par);
        $this->assertSame(1, HistoriqueModification::count());
    }

    public function test_sans_la_permission_annulation_pas_de_bouton(): void
    {
        $salle = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->fiche($salle)->assertDontSee('Annuler le contrat')->call('ouvrirAnnulation')->assertForbidden();
    }

    public function test_une_pre_reservation_ne_s_annule_pas_ici(): void
    {
        $this->contrat->forceFill(['type_contrat' => 'pre_contrat', 'date_limite' => today()->addDays(3)])->save();
        $this->fiche()->assertDontSee('Annuler le contrat')->call('ouvrirAnnulation')->assertForbidden();
    }

    public function test_annuler_un_service_seul(): void
    {
        $troupe = $this->service('troupe');

        $this->fiche()->call('ouvrirAnnulationService', $troupe->id)
            ->assertSee("Choix d'une autre troupe") // motifs propres à la troupe
            ->set('motif_choix', "Choix d'une autre troupe — اختيار فرقة أخرى")
            ->call('annulerService')
            ->assertRedirect(route('annulations.feuille', ['reservation' => $troupe->id, 'imprimer' => 1]));

        $this->assertTrue($troupe->fresh()->estAnnulee());
        $this->assertFalse($this->contrat->fresh()->estAnnulee());
        $this->assertTrue(HistoriqueModification::where('id_reservation', $this->contrat->id)->where('action', 'like', 'Annulation du service : Troupe%')->exists());
    }

    public function test_la_feuille_d_annulation(): void
    {
        $limousine = $this->service('limousine', ['options_choisies' => '{"voiture":"Mercedes Classe S"}']);
        $troupe = $this->service('troupe');
        app(AnnulationService::class)->annulerContrat($this->contrat, $this->gerant, self::MOTIF, [$limousine->id]);

        $this->actingAs($this->gerant)->get(route('annulations.feuille', $this->contrat))
            ->assertOk()
            ->assertSee('ANN-'.now()->format('Y').'-')
            ->assertSee('Trabelsi Youssef')
            ->assertSee('Salle Soltana')
            ->assertSee('Limousine · Mercedes Classe S')
            ->assertSee('2 200,000 TND') // versé : salle 2000 + limousine 200
            ->assertSee('ne sont pas annulés')
            ->assertSee('Troupe')
            ->assertSee('ARRHES NON REMBOURSABLES');

        // La feuille d'un service annulé avec sa salle renvoie à celle de la salle.
        $this->actingAs($this->gerant)->get(route('annulations.feuille', $limousine))->assertRedirect(route('annulations.feuille', $this->contrat));
    }

    public function test_pas_de_feuille_pour_un_contrat_actif_ni_sans_permission(): void
    {
        $this->actingAs($this->gerant)->get(route('annulations.feuille', $this->contrat))->assertNotFound();

        $salle = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($salle)->get(route('annulations.feuille', $this->contrat))->assertForbidden();
    }
}
