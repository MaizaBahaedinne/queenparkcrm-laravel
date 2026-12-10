<?php

namespace Tests\Feature\Salles;

use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_devis_et_facture_comptent_les_services_actifs(): void
    {
        $r = $this->contrat();
        Reservation::factory()->service('photographe', $r)->create(['prix_total' => 1200, 'avance' => 200, 'reste' => 1000]);
        Reservation::factory()->service('photographe', $r)->annulee()->create(['prix_total' => 777]);
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();

        $this->actingAs($u)->get(route('contrats.document', [$r, 'devis']))->assertOk()
            ->assertSee('DEV-2027-2466')->assertSee('Location de la salle')->assertSee('Options incluses : Cuisine')
            ->assertSee('10 200,000 TND')->assertDontSee('777,000')->assertSee('Valable 15 jours');

        $this->actingAs($u)->get(route('contrats.document', [$r, 'facture']))->assertOk()
            ->assertSee('FAC-2027-2466')->assertSee('CTR-2027-2466')
            ->assertSee('10 200,000 TND')->assertSee('2 700,000 TND')->assertSee('7 500,000 TND');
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
            ->assertSee('Documents')->assertSee(route('contrats.document', [$r, 'facture']), false)
            ->assertSee(route('contrats.document', [$r, 'devis']), false)->assertSee('Connu via');
    }
}
