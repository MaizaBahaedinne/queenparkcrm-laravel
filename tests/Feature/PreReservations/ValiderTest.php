<?php

namespace Tests\Feature\PreReservations;

use App\Exceptions\RegleMetier;
use App\Livewire\PreReservations\Valider;
use App\Models\Client;
use App\Models\HistoriqueModification;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Salles\ContratSalleService;
use App\Services\Salles\PreReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ValiderTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $accueil;

    private Salle $salle;

    private Reservation $pre;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accueil = Utilisateur::factory()->avecPermissions(['pre_reservation'])->create(['nom' => 'Haythem Ben Ali', 'email' => 'haythem@queenpark.test']);
        $this->salle = Salle::factory()->create(['nom' => 'Soltana']);
        $this->pre = Reservation::factory()->preContrat(today()->addDays(5)->toDateString())->create([
            'service_id' => $this->salle->id,
            'date_reservation' => today()->addMonths(2)->toDateString(),
            'nom_client' => 'Trabelsi', 'prenom_client' => null, 'cin' => null,
            'telephone' => '22 123 456 (Le marié)',
            'noms_maries' => 'Sarra & Youssef', 'type_evenement' => 'Mariage', 'nombre_invites' => 250,
            'options_choisies' => 'Cuisine', 'prix_total' => 9000, 'avance' => 0, 'reste' => 9000,
        ]);
    }

    private function page(?Utilisateur $qui = null): Testable
    {
        return Livewire::actingAs($qui ?? $this->accueil)->test(Valider::class, ['reservation' => $this->pre]);
    }

    private function formulaireComplet(): Testable
    {
        return $this->page()
            ->set('cin', '08123456')
            ->set('date_delivrance', '2015-03-01')
            ->set('prenom_client', 'Youssef')
            ->set('adresse', 'Rue de la Liberté')
            ->set('wilaya', 'Sousse')
            ->set('avance', '2000');
    }

    public function test_le_formulaire_reprend_la_pre_reservation(): void
    {
        $this->page()
            ->assertSet('service_id', $this->salle->id)
            ->assertSet('heure_debut', '19:00')
            ->assertSet('noms_maries', 'Sarra & Youssef')
            ->assertSet('options', ['Cuisine'])
            ->assertSet('telephones.1', ['numero' => '22 123 456', 'nom' => 'Le marié'])
            ->assertSet('prix_total', '9000')
            ->assertSee('Valider en contrat officiel');
    }

    public function test_changer_la_date_d_une_pre_reservation(): void
    {
        $jour = today()->addDays(3)->toDateString();
        $autre = Reservation::factory()->create(['service_id' => $this->salle->id, 'date_reservation' => $jour, 'heure_debut' => '19:00:00', 'heure_fin' => '23:59:00']);

        // salle prise ce jour-là : refus, rien ne change
        $this->page()->call('ouvrirDate')->assertSet('fenetre', 'date')
            ->set('nouvelleDate', ['date' => $jour, 'debut' => '20:00', 'fin' => '23:00'])->assertSee('Salle déjà prise')
            ->call('enregistrerDate')->assertHasErrors('nouvelleDate.date');
        $this->assertNotSame($jour, $this->pre->fresh()->date_reservation->toDateString());

        // date passée, horaire à l'envers
        $this->page()->call('ouvrirDate')->set('nouvelleDate', ['date' => today()->subDay()->toDateString(), 'debut' => '20:00', 'fin' => '19:00'])
            ->call('enregistrerDate')->assertHasErrors(['nouvelleDate.date', 'nouvelleDate.fin']);

        // matin libre : enregistré, la date limite (dans 5 jours) est ramenée au jour de la fête, et c'est toujours une pré-réservation
        $this->page()->call('ouvrirDate')->set('nouvelleDate', ['date' => $jour, 'debut' => '10:00', 'fin' => '15:00'])->call('enregistrerDate')
            ->assertHasNoErrors()->assertSet('fenetre', null)->assertSet('date_reservation', $jour)->assertSet('heure_debut', '10:00');
        $p = $this->pre->fresh();
        $this->assertSame([$jour, '10:00', '15:00', $jour, 'pre_contrat'],
            [$p->date_reservation->toDateString(), substr($p->heure_debut, 0, 5), substr($p->heure_fin, 0, 5), $p->date_limite->toDateString(), $p->type_contrat]);
        $this->assertTrue(HistoriqueModification::where('id_reservation', $p->id)->where('action', 'like', 'Date de la pré-réservation%')->exists());
        $this->assertSame('valide', $autre->fresh()->statut);

        // un contrat validé ne passe plus par là
        $p->forceFill(['type_contrat' => 'contrat', 'date_limite' => null])->save();
        $this->expectException(RegleMetier::class);
        app(PreReservationService::class)->changerDate($p, $jour, '16:00', '18:00', $this->accueil);
    }

    public function test_la_validation_cree_le_contrat_avec_son_avance(): void
    {
        $this->formulaireComplet()->call('enregistrer')
            ->assertHasNoErrors()
            ->assertRedirect(route('contrats.fiche', $this->pre));

        $c = $this->pre->fresh();
        $this->assertSame('contrat', $c->type_contrat);
        $this->assertNull($c->date_limite);
        $this->assertSame('valide', $c->statut);
        $this->assertSame('08123456', $c->cin);
        $this->assertSame('Sousse', $c->wilaya);
        $this->assertEquals(2000, (float) $c->avance);
        $this->assertEquals(7000, (float) $c->reste);

        $paiement = Paiement::sole();
        $this->assertEquals(2000, (float) $paiement->montant);
        $this->assertSame('Haythem Ben Ali', $paiement->recu_par);
        $this->assertTrue(Client::where('cin', '08123456')->exists());
        $this->assertSame('Pré-réservation validée en contrat officiel.', HistoriqueModification::sole()->action);
    }

    public function test_un_double_envoi_n_enregistre_pas_l_avance_deux_fois(): void
    {
        $page = $this->formulaireComplet();
        $page->call('enregistrer');
        // Le second envoi part de la même page restée ouverte (double clic).
        app(ContratSalleService::class)->finaliserPreContrat(
            $this->pre, $this->donnees(), $this->accueil,
        );

        $this->assertSame(1, Paiement::count());
        $this->assertEquals(2000, (float) $this->pre->fresh()->avance);
    }

    public function test_on_ne_peut_pas_deplacer_sur_une_salle_deja_prise(): void
    {
        Reservation::factory()->create([
            'service_id' => $this->salle->id, 'date_reservation' => today()->addMonths(3)->toDateString(),
            'heure_debut' => '18:00:00', 'heure_fin' => '22:00:00',
        ]);

        $this->formulaireComplet()
            ->set('date_reservation', today()->addMonths(3)->toDateString())
            ->assertSee('Salle déjà prise sur cet horaire')
            ->call('enregistrer')
            ->assertHasErrors('service_id');

        $this->assertTrue($this->pre->fresh()->estPreContrat());
        $this->assertSame(0, Paiement::count());
    }

    public function test_l_avance_ne_peut_pas_depasser_le_prix(): void
    {
        $this->formulaireComplet()->set('avance', '9500')->call('enregistrer')->assertHasErrors('avance');
        $this->assertTrue($this->pre->fresh()->estPreContrat());
    }

    public function test_la_fiche_client_complete_est_obligatoire(): void
    {
        $this->page()->call('enregistrer')->assertHasErrors(['cin', 'prenom_client', 'adresse', 'wilaya', 'date_delivrance']);
    }

    public function test_changer_la_date_limite(): void
    {
        $nouvelle = today()->addDays(10)->toDateString();
        $this->page()->call('ouvrirDateLimite')->set('nouvelle_date_limite', $nouvelle)->call('enregistrerDateLimite')->assertHasNoErrors();

        $this->assertSame($nouvelle, $this->pre->fresh()->date_limite->toDateString());
        $this->assertSame('Date limite de la pré-réservation modifiée.', HistoriqueModification::sole()->action);
    }

    public function test_la_date_limite_reste_entre_aujourd_hui_et_la_fete(): void
    {
        $this->page()->call('ouvrirDateLimite')
            ->set('nouvelle_date_limite', today()->subDay()->toDateString())->call('enregistrerDateLimite')->assertHasErrors('nouvelle_date_limite')
            ->set('nouvelle_date_limite', today()->addMonths(4)->toDateString())->call('enregistrerDateLimite')->assertHasErrors('nouvelle_date_limite');
    }

    public function test_annuler_libere_la_salle_et_annule_les_services_lies(): void
    {
        $limousine = Reservation::factory()->service('limousine', $this->pre)->create();

        $this->page()->call('ouvrirAnnulation')->set('motif', 'Autre date choisie')->call('annuler')
            ->assertRedirect(route('pre-reservations'));

        $pre = $this->pre->fresh();
        $this->assertTrue($pre->estAnnulee());
        $this->assertSame('Haythem Ben Ali', $pre->annule_par);
        $this->assertSame('Autre date choisie', $pre->motif_annulation);
        $this->assertSame('annule_manuel', $pre->etatPreReservation());
        $this->assertTrue($limousine->fresh()->estAnnulee());
    }

    public function test_une_pre_reservation_cloturee_ne_peut_plus_etre_validee(): void
    {
        $this->pre->forceFill(['date_limite' => today()->subDay()->toDateString()])->save();

        $page = $this->page()->assertSee('Cette pré-réservation est clôturée');
        $this->assertTrue($this->pre->fresh()->estAnnulee()); // expirée à l'ouverture
        $page->call('enregistrer')->assertStatus(409);
    }

    public function test_un_contrat_deja_valide_renvoie_vers_sa_fiche(): void
    {
        $this->pre->forceFill(['type_contrat' => 'contrat', 'date_limite' => null])->save();

        $this->page()->assertRedirect(route('contrats.fiche', $this->pre));
    }

    public function test_les_droits(): void
    {
        $salle = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->page($salle)->assertOk();

        $revenu = Utilisateur::factory()->avecPermissions(['revenu'])->create();
        $this->actingAs($revenu)->get(route('pre-reservations.valider', $this->pre))->assertForbidden();

        $partenaire = Utilisateur::factory()->avecPermissions(['troupe'])->create();
        $this->actingAs($partenaire)->get(route('pre-reservations.valider', $this->pre))->assertForbidden();
    }

    /** @return array<string, mixed> */
    private function donnees(): array
    {
        return [
            'service_id' => $this->salle->id, 'date_reservation' => $this->pre->date_reservation->toDateString(),
            'heure_debut' => '19:00', 'heure_fin' => '23:30', 'type_evenement' => 'Mariage', 'nombre_invites' => 250,
            'noms_maries' => 'Sarra & Youssef', 'options' => ['Cuisine'], 'source_client' => null,
            'cin' => '08123456', 'date_delivrance' => '2015-03-01', 'nom_client' => 'Trabelsi', 'prenom_client' => 'Youssef',
            'adresse' => 'Rue de la Liberté', 'wilaya' => 'Sousse', 'telephone' => '22 123 456 (Le marié)',
            'prix_total' => 9000, 'avance' => 2000,
        ];
    }
}
