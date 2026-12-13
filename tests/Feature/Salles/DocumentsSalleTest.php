<?php

namespace Tests\Feature\Salles;

use App\Exceptions\RegleMetier;
use App\Livewire\Salles\FicheContrat;
use App\Models\Facture;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Factures\FactureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentsSalleTest extends TestCase
{
    use RefreshDatabase;

    private function contrat(): Reservation
    {
        return Reservation::factory()->le('2027-06-12')->create([
            'numero' => 2466, 'nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'noms_maries' => 'Sami & Rim', 'type_evenement' => 'Mariage',
            'options_choisies' => 'Cuisine', 'prix_total' => 9000, 'avance' => 2500, 'reste' => 6500, 'ajoute_par' => 'karim@queenpark.tn',
            'date_creation' => '2026-12-01 10:00:00',
        ]);
    }

    public function test_le_recu_reprend_l_avance_et_les_paiements_de_la_salle(): void
    {
        $r = $this->contrat();
        Paiement::create(['id_reservation' => $r->id, 'type_service' => 'Salle', 'montant' => 500, 'recu_par' => 'sonia@queenpark.tn', 'date_paiement' => '2026-12-05 11:00:00']);
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();

        $this->actingAs($u)->get(route('contrats.document', [$r, 'recu']))->assertOk()
            ->assertSee('Reçu de paiement')->assertSee('RCP-02466-')->assertSee('Sami Ben Ali')
            ->assertSeeInOrder(['Karim', '+2 000,000', 'Sonia', '+500,000', '2 500,000', '6 500,000'])
            ->assertSee('Paiement en cours');
    }

    public function test_devis_et_facture_comptent_les_services_actifs_avec_la_tva(): void
    {
        $r = $this->contrat();
        $photo = Reservation::factory()->service('photographe', $r)->create(['prix_total' => 1200, 'avance' => 200, 'reste' => 1000]);
        Reservation::factory()->service('photographe', $r)->annulee()->create(['prix_total' => 777]);
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create(['nom' => 'Sonia']);

        // Prix TTC, TVA 19 % : HT et TVA par ligne et au total
        $this->actingAs($u)->get(route('contrats.document', [$r, 'devis']))->assertOk()
            ->assertSee('DEV-2027-2466')->assertSee('Location de la salle')->assertSee('Options incluses : Cuisine')
            ->assertSee('10 200,000 TND')->assertDontSee('777,000')->assertSee('Valable 15 jours')
            ->assertSee('TVA 19 %')->assertSeeInOrder(['7 563,025', '1 436,975', '9 000,000', '1 008,403', '191,597', '1 200,000'])
            ->assertSeeInOrder(['Total HT', '8 571,429 TND', 'TVA 19 %', '1 628,571 TND', 'Total TTC', '10 200,000 TND']);

        // Facture sur demande : rien tant qu'elle n'est pas établie
        $this->actingAs($u)->get(route('contrats.document', [$r, 'facture']))->assertNotFound();
        $this->travelTo('2027-03-02 10:00:00');
        $f1 = app(FactureService::class)->etablir($r, $u);
        $this->assertSame(['FAC-2027-0001', 'Sonia'], [$f1->reference(), $f1->emise_par]);
        $this->assertSame($f1->id, app(FactureService::class)->etablir($r, $u)->id); // une seule par contrat

        // Montants figés : un changement de prix après l'émission ne modifie pas la facture
        $photo->update(['prix_total' => 1500]);
        $this->actingAs($u)->get(route('contrats.document', [$r, 'facture']))->assertOk()
            ->assertSee('FAC-2027-0001')->assertSee('Émise le 02/03/2027')->assertSee('CTR-2027-2466')
            ->assertSee('10 200,000 TND')->assertSee('2 700,000 TND')->assertSee('7 500,000 TND')
            ->assertSee('dont 1 628,571 TND de TVA au taux de 19 %', false);

        // Numéro suivant de l'année pour le contrat suivant
        $autre = Reservation::factory()->le('2027-07-01')->create(['prix_total' => 5000]);
        $this->assertSame('FAC-2027-0002', app(FactureService::class)->etablir($autre, $u)->reference());
    }

    public function test_etablir_la_facture_depuis_la_fiche(): void
    {
        $r = $this->contrat();
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();
        Livewire::actingAs($u)->test(FicheContrat::class, ['reservation' => $r])
            ->assertSee('Sur demande du client')->assertSee('tablir la facture')
            ->assertDontSee(route('contrats.document', [$r, 'facture']), false)
            ->call('etablirFacture')
            ->assertDispatched('ouvrir-document')
            ->assertSee(route('contrats.document', [$r, 'facture']), false)->assertDontSee('Sur demande du client');
        $this->assertSame(1, Facture::count());

        // Pré-réservation ou contrat annulé : pas de facture
        $pre = Reservation::factory()->preContrat()->create();
        $this->expectException(RegleMetier::class);
        app(FactureService::class)->etablir($pre, $u);
    }

    public function test_droits_et_cas_interdits(): void
    {
        $r = $this->contrat();
        $this->actingAs(Utilisateur::factory()->serveur()->create())->get(route('contrats.document', [$r, 'recu']))->assertForbidden();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['limousine'])->create())->get(route('contrats.document', [$r, 'devis']))->assertForbidden();

        $salle = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($salle)->get('/contrats/'.$r->id.'/bon-de-commande')->assertNotFound();
        $pre = Reservation::factory()->preContrat()->create();
        $this->actingAs($salle)->get(route('contrats.document', [$pre, 'devis']))->assertOk();
        $this->actingAs($salle)->get(route('contrats.document', [$pre, 'facture']))->assertNotFound();
        $limo = Reservation::factory()->service('limousine', $r)->create();
        $this->actingAs($salle)->get(route('contrats.document', [$limo, 'recu']))->assertNotFound();
    }

    public function test_la_fiche_affiche_la_carte_documents(): void
    {
        $r = $this->contrat();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->get(route('contrats.fiche', $r))->assertOk()
            ->assertSee('Documents')->assertSee('Sur demande du client')
            ->assertSee(route('contrats.document', [$r, 'devis']), false)->assertSee('Connu via');
    }
}
