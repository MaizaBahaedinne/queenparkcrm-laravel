<?php

namespace Tests\Feature\Salles;

use App\Livewire\Salles\FicheContrat;
use App\Models\HistoriqueModification;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FicheContratTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $accueil;

    private Reservation $contrat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accueil = Utilisateur::factory()->avecPermissions(['salle'])->create(['nom' => 'Accueil']);
        $this->contrat = Reservation::factory()->le(today()->addMonth()->toDateString())->create([
            'prix_total' => 9000, 'avance' => 2000, 'reste' => 7000, 'noms_maries' => 'Amira & Karim', 'ajoute_par' => 'Haythem',
        ]);
        Paiement::create(['id_reservation' => $this->contrat->id, 'montant' => 2000, 'recu_par' => 'Haythem', 'date_paiement' => now()->subWeek()]);
    }

    public function test_la_fiche_s_affiche(): void
    {
        $this->actingAs($this->accueil)->get(route('contrats.fiche', $this->contrat))
            ->assertOk()
            ->assertSee('Amira &amp; Karim', false)
            ->assertSee('7 000,000 TND');
    }

    public function test_l_ecran_d_accueil_reprend_les_maries_la_salle_et_la_date(): void
    {
        $salle = Salle::create(['nom' => 'Salle Soltana']);
        $this->contrat->update(['service_id' => $salle->id, 'noms_maries' => 'amira & karim ben ali']);

        $this->actingAs($this->accueil)->get(route('contrats.fiche', $this->contrat))
            ->assertOk()->assertSee("Écran d'accueil", false)->assertSee('affiche-maries.js', false);

        $affiche = Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $this->contrat])->instance()->affiche();
        $date = today()->addMonth();
        $this->assertSame('سلطانة', $affiche['salle']);
        $this->assertSame(['Amira', 'Karim Ben Ali'], $affiche['noms']);
        $this->assertSame([$date->format('d'), $date->format('Y')], [$affiche['jour'], $affiche['annee']]);
        $this->assertSame('Salle_Soltana_'.$date->format('d_m_Y').'.png', $affiche['fichier']);
        // type d'événement, heure, contacts et site (QR code) ; pas de photo de salle sur le site : fond violet seul
        $this->assertNotSame('', $affiche['type']);
        $this->assertSame(config('queenpark.societe.telephones'), $affiche['telephones']);
        $this->assertSame('queenparktunisie', $affiche['reseau']);
        $this->assertSame(route('vitrine.accueil', ['langue' => 'fr']), $affiche['lienSite']);
        $this->assertNull($affiche['photo']);
    }

    public function test_acces_selon_les_permissions(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions('revenu')->create())->get(route('contrats.fiche', $this->contrat))->assertOk();
        $this->actingAs(Utilisateur::factory()->avecPermissions('troupe')->create())->get(route('contrats.fiche', $this->contrat))->assertForbidden();
        $limousine = Reservation::factory()->service('limousine')->create();
        $this->actingAs($this->accueil)->get(route('contrats.fiche', $limousine))->assertNotFound();
    }

    public function test_encaisser_un_paiement(): void
    {
        Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $this->contrat])
            ->set('montant', '1500')->call('encaisser')->assertHasNoErrors();

        $this->contrat->refresh();
        $this->assertEquals(3500, (float) $this->contrat->avance);
        $this->assertEquals(5500, (float) $this->contrat->reste);
        $this->assertSame(2, Paiement::count());
        $this->assertSame('Accueil', Paiement::latest('id')->first()->recu_par);
        $this->assertStringContainsString('+1 500,000 TND', HistoriqueModification::sole()->action);
    }

    public function test_un_paiement_plus_grand_que_le_reste_est_refuse(): void
    {
        Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $this->contrat])
            ->set('montant', '7000.001')->call('encaisser')->assertHasErrors('montant');

        $this->assertSame(1, Paiement::count());
    }

    public function test_le_meme_paiement_envoye_deux_fois_n_est_compte_qu_une_fois(): void
    {
        // QA R04
        $fiche = Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $this->contrat]);
        $fiche->set('montant', '500')->call('encaisser')->assertHasNoErrors();
        $fiche->set('montant', '500')->call('encaisser')->assertHasErrors('montant');

        $this->assertSame(2, Paiement::count());
        $this->assertEquals(2500, (float) $this->contrat->fresh()->avance);
    }

    public function test_une_ancienne_avance_absente_des_paiements_est_d_abord_enregistree(): void
    {
        $ancien = Reservation::factory()->create(['prix_total' => 5000, 'avance' => 1000, 'reste' => 4000, 'ajoute_par' => 'Création']);

        Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $ancien])
            ->set('montant', '500')->call('encaisser')->assertHasNoErrors();

        $this->assertEqualsCanonicalizing([1000.0, 500.0], Paiement::where('id_reservation', $ancien->id)->pluck('montant')->map(fn ($m) => (float) $m)->all());
        $this->assertEquals(3500, (float) $ancien->fresh()->reste);
    }

    public function test_une_pre_reservation_ne_recoit_pas_de_paiement(): void
    {
        $pre = Reservation::factory()->preContrat()->create();

        Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $pre])
            ->set('montant', '100')->call('encaisser')->assertForbidden();
    }

    public function test_modifier_l_evenement_change_le_prix_et_les_services_lies(): void
    {
        $limo = Reservation::factory()->service('limousine', $this->contrat)->le($this->contrat->date_reservation->toDateString())->create();
        $nouvelleDate = today()->addMonths(2)->toDateString();

        Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $this->contrat])
            ->call('modifierEvenement')
            ->set('evenement.date_reservation', $nouvelleDate)
            ->set('evenement.noms_maries', 'Amira & Karim B.')
            ->set('evenement.prix_total', '10000')
            ->call('enregistrerEvenement')
            ->assertHasNoErrors()
            ->assertSet('edition', null);

        $this->contrat->refresh();
        $this->assertSame($nouvelleDate, $this->contrat->date_reservation->toDateString());
        $this->assertEquals(8000, (float) $this->contrat->reste);
        $this->assertSame($nouvelleDate, $limo->fresh()->date_reservation->toDateString());
        $this->assertSame('Amira & Karim B.', $limo->fresh()->noms_maries);

        $h = HistoriqueModification::sole();
        $this->assertStringContainsString('Prix : 9 000,000 TND', $h->details_ancien);
        $this->assertStringContainsString('Prix : 10 000,000 TND', $h->details_nouveau);
    }

    public function test_deplacer_le_contrat_sur_une_salle_occupee_est_refuse(): void
    {
        // QA R03 : avant, la page de modification ne vérifiait pas la disponibilité.
        $autreSalle = Salle::factory()->create(['nom' => 'Farhet el Amor']);
        Reservation::factory()->le($this->contrat->date_reservation->toDateString())->create(['service_id' => $autreSalle->id]);

        Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $this->contrat])
            ->call('modifierEvenement')
            ->set('evenement.service_id', $autreSalle->id)
            ->call('enregistrerEvenement')
            ->assertHasErrors('evenement.service_id');

        $this->assertSame($this->contrat->service_id, $this->contrat->fresh()->service_id);
    }

    public function test_garder_son_propre_creneau_n_est_pas_un_conflit(): void
    {
        Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $this->contrat])
            ->call('modifierEvenement')
            ->set('evenement.nombre_invites', 300)
            ->call('enregistrerEvenement')
            ->assertHasNoErrors();

        $this->assertSame(300, $this->contrat->fresh()->nombre_invites);
    }

    public function test_le_prix_ne_descend_pas_sous_le_montant_encaisse(): void
    {
        Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $this->contrat])
            ->call('modifierEvenement')
            ->set('evenement.prix_total', '1500')
            ->call('enregistrerEvenement')
            ->assertHasErrors('evenement.prix_total');

        $this->assertEquals(9000, (float) $this->contrat->fresh()->prix_total);
    }

    public function test_modifier_le_client(): void
    {
        Livewire::actingAs($this->accueil)->test(FicheContrat::class, ['reservation' => $this->contrat])
            ->call('modifierClient')
            ->set('client.wilaya', 'Monastir')
            ->set('telephones.2.numero', '55 000 111')
            ->set('telephones.2.nom', 'La mère')
            ->set('whatsapp_pays', 'FR')
            ->set('whatsapp_numero', '06 12 34 56 78')
            ->call('enregistrerClient')
            ->assertHasNoErrors();

        $c = $this->contrat->fresh();
        $this->assertSame('Monastir', $c->wilaya);
        $this->assertSame('55 000 111 (La mère)', $c->telephone2);
        $this->assertSame('+33612345678', $c->whatsapp);
        $this->assertSame('Coordonnées du client modifiées.', HistoriqueModification::sole()->action);
    }

    public function test_un_compte_revenu_encaisse_mais_ne_modifie_pas(): void
    {
        $caisse = Utilisateur::factory()->avecPermissions('revenu')->create();
        $fiche = Livewire::actingAs($caisse)->test(FicheContrat::class, ['reservation' => $this->contrat]);
        $fiche->set('montant', '100')->call('encaisser')->assertHasNoErrors();
        $fiche->call('modifierClient')->assertForbidden();
    }

    public function test_l_historique_ancien_en_html_est_lisible(): void
    {
        HistoriqueModification::create(['id_reservation' => $this->contrat->id, 'modifie_par' => 'Ancien', 'action' => 'Modif',
            'details_ancien' => '<b>Date:</b> 01/01/2027<br><b>Mariés:</b> A &amp; B', 'date_modification' => now()]);

        $this->actingAs($this->accueil)->get(route('contrats.fiche', $this->contrat))
            ->assertSee("Date: 01/01/2027\nMariés: A &amp; B", false)
            ->assertDontSee('<b>Date', false);
    }
}
