<?php

namespace Tests\Feature\Limousine;

use App\Livewire\Limousine\Fiche;
use App\Livewire\Limousine\Nouvelle;
use App\Livewire\Limousine\Planning;
use App\Models\HistoriqueModification;
use App\Models\LieuSauvegarde;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class LimousineTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = Utilisateur::factory()->avecPermissions(['limousine', 'salle', 'annulation'])->create(['nom' => 'Sonia']);
        $this->date = today()->addMonth()->toDateString();
    }

    private function nouvelle(array $query = []): Testable
    {
        return Livewire::withQueryParams($query)->actingAs($this->gerant)->test(Nouvelle::class);
    }

    /** Formulaire d'une limousine externe, rempli. */
    private function remplir(Testable $t, string $heure = '15:00'): Testable
    {
        return $t->set('date_reservation', $this->date)
            ->set('heure_debut', $heure)
            ->set('noms_maries', 'Amine & Ines')
            ->set('nom_client', 'Ghariani')->set('prenom_client', 'Amine')
            ->set('telephones.1.numero', '22123456')->set('telephones.1.nom', 'Le marié')
            ->set('etapes.0.nom', 'Maison de la mariée')->set('etapes.0.coords', '36.8,10.18')
            ->set('arrivee', 'Hôtel Laico')
            ->set('prix_total', '600')->set('avance', '200');
    }

    private function limousine(array $attributs = [], ?Reservation $contrat = null): Reservation
    {
        return Reservation::factory()->service('limousine', $contrat)->create($attributs + [
            'date_reservation' => $this->date, 'heure_debut' => '15:00:00', 'heure_fin' => '15:00:00',
            'prix_total' => 600, 'avance' => 200, 'reste' => 400, 'ajoute_par' => 'Sonia',
            'options_choisies' => json_encode(['voiture' => 'Porsche Cayenne Limousine', 'destinations' => ['Ennasr|36.86,10.16'], 'arrivee' => 'Hôtel Laico', 'a_retour' => 0, 'lieu_retour' => '']),
        ]);
    }

    public function test_reserver_pour_un_client_externe(): void
    {
        $this->remplir($this->nouvelle())->set('a_retour', true)->set('retour.nom', 'Ennasr')
            ->call('enregistrer')->assertHasNoErrors();

        $l = Reservation::deType('limousine')->sole();
        $this->assertSame('15:00:00', $l->heure_debut);
        $this->assertSame('15:00:00', $l->heure_fin);
        $this->assertNull($l->id_contrat_salle);
        $this->assertSame('contrat', $l->type_contrat);
        $this->assertSame('Amine & Ines', $l->noms_maries);
        $this->assertSame('Sonia', $l->ajoute_par);
        $this->assertEquals(400, (float) $l->reste);
        $options = json_decode($l->options_choisies, true);
        $this->assertSame(['Maison de la mariée|36.8,10.18'], $options['destinations']);
        $this->assertSame('Hôtel Laico', $options['arrivee']);
        $this->assertSame(1, $options['a_retour']);
        $this->assertSame('Ennasr', $options['lieu_retour']);
        $this->assertEquals(200, (float) Paiement::where('id_reservation', $l->id)->where('type_service', 'Limousine')->sum('montant'));
    }

    public function test_deux_courses_le_meme_jour_doivent_etre_espacees_de_deux_heures(): void
    {
        $this->limousine(['heure_debut' => '15:00:00']);

        $this->remplir($this->nouvelle(), '16:30')->call('enregistrer')->assertHasErrors('heure_debut');
        $this->assertSame(1, Reservation::deType('limousine')->count());

        $this->remplir($this->nouvelle(), '17:00')->call('enregistrer')->assertHasNoErrors();
        $this->assertSame(2, Reservation::deType('limousine')->count());
    }

    public function test_une_course_annulee_ne_bloque_pas_le_creneau(): void
    {
        $this->limousine(['statut' => 'annule']);

        $this->remplir($this->nouvelle(), '15:30')->call('enregistrer')->assertHasNoErrors();
    }

    public function test_ajouter_la_limousine_depuis_un_contrat_de_salle(): void
    {
        $salle = Salle::factory()->create(['nom' => 'Soltana']);
        $contrat = Reservation::factory()->le($this->date)->create(['service_id' => $salle->id, 'nom_client' => 'Trabelsi', 'noms_maries' => 'Sarra & Youssef']);

        $this->nouvelle(['contrat' => $contrat->id])
            ->assertSet('date_reservation', $this->date)
            ->set('heure_debut', '18:00')
            ->set('etapes.0.nom', 'Coiffeur Lac 2')
            ->set('arrivee', 'Ailleurs') // ignoré : l'arrivée est la salle du contrat
            ->set('prix_total', '500')->set('avance', '0')
            ->call('enregistrer')
            ->assertHasNoErrors()
            ->assertRedirect(route('contrats.fiche', $contrat));

        $l = Reservation::deType('limousine')->sole();
        $this->assertSame($contrat->id, $l->id_contrat_salle);
        $this->assertSame('Trabelsi', $l->nom_client);
        $this->assertSame('Sarra & Youssef', $l->noms_maries);
        $this->assertSame('Soltana', json_decode($l->options_choisies, true)['arrivee']);
        $this->assertSame(0, Paiement::where('id_reservation', $l->id)->count());
        $this->assertTrue(HistoriqueModification::where('id_reservation', $contrat->id)->where('action', 'like', 'Limousine ajoutée%')->exists());

        // Deuxième fois : on arrive sur la limousine existante.
        $this->nouvelle(['contrat' => $contrat->id])->assertRedirect(route('limousine.fiche', $l));
    }

    public function test_modifier_l_heure_verifie_aussi_le_creneau(): void
    {
        $this->limousine(['heure_debut' => '12:00:00', 'noms_maries' => 'Autre couple']);
        $l = $this->limousine(['heure_debut' => '18:00:00']);

        $fiche = Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $l->fresh()])->call('modifierTrajet')
            ->assertSet('heure_debut', '18:00')
            ->assertSet('etapes.0.coords', '36.86,10.16');

        $fiche->set('heure_debut', '13:00')->call('enregistrerTrajet')->assertHasErrors('heure_debut');
        $this->assertSame('18:00:00', $l->fresh()->heure_debut);

        $fiche->set('heure_debut', '16:00')->set('etapes.0.nom', 'Ennasr 2')->call('enregistrerTrajet')->assertHasNoErrors();
        $this->assertSame('16:00:00', $l->fresh()->heure_debut);
        $h = HistoriqueModification::where('id_reservation', $l->id)->where('action', 'Limousine modifiée.')->sole();
        $this->assertStringContainsString('Départ : 18h00', (string) $h->details_ancien);
        $this->assertStringContainsString('Ennasr 2', (string) $h->details_nouveau);
    }

    public function test_le_prix_ne_descend_pas_sous_ce_qui_est_encaisse(): void
    {
        $l = $this->limousine();

        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $l->fresh()])->call('modifierTrajet')
            ->set('prix_total', '150')->call('enregistrerTrajet')->assertHasErrors('prix_total');

        $this->assertEquals(600, (float) $l->fresh()->prix_total);
    }

    public function test_encaisser_puis_imprimer_le_recu(): void
    {
        $l = $this->limousine(); // avance 200 jamais tracée dans paiements

        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $l->fresh()])
            ->set('montant', '150')->call('encaisser')->assertHasNoErrors();

        $this->assertEquals(250, (float) $l->fresh()->reste);
        $this->actingAs($this->gerant)->get(route('limousine.recu', $l))->assertOk()
            ->assertSeeInOrder(['+200,000', '+150,000', '250,000'])
            ->assertSee('RCP-');
        $this->actingAs($this->gerant)->get(route('limousine.contrat', $l))->assertOk()
            ->assertSee('Contrat de location de Limousine')->assertSee('Ennasr')->assertSee('ARTICLE 5');
    }

    public function test_annuler_la_limousine_ouvre_la_feuille(): void
    {
        $l = $this->limousine();

        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $l->fresh()])
            ->call('ouvrirAnnulation')->set('motif_choix', 'autre')->set('motif_details', 'Changement de programme')
            ->call('annuler')->assertHasNoErrors()
            ->assertRedirect(route('annulations.feuille', ['reservation' => $l->id, 'imprimer' => 1]));

        $this->assertTrue($l->fresh()->estAnnulee());
        $this->actingAs($this->gerant)->get(route('annulations.feuille', $l))->assertOk()
            ->assertSee(route('limousine.fiche', $l), false);
    }

    public function test_client_externe_modifiable_mais_pas_celui_d_un_contrat(): void
    {
        $l = $this->limousine(['nom_client' => 'Ancien', 'prenom_client' => 'Nom', 'telephone' => '22123456', 'noms_maries' => 'A & B']);
        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $l->fresh()])
            ->call('modifierClient')->set('client.nom_client', 'Nouveau')->call('enregistrerClient')->assertHasNoErrors();
        $this->assertSame('Nouveau', $l->fresh()->nom_client);

        $contrat = Reservation::factory()->le($this->date)->create();
        $lie = $this->limousine(['heure_debut' => '20:00:00'], $contrat);
        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $lie->fresh()])
            ->call('modifierClient')->assertForbidden();
    }

    public function test_lieu_choisi_sur_la_carte_est_enregistre_et_reproposé(): void
    {
        $t = $this->nouvelle()->call('placerSurCarte', 'etape.0', 'Coiffeur Lac', '36.832100,10.233400', true)
            ->assertSet('etapes.0.nom', 'Coiffeur Lac')
            ->assertSet('etapes.0.coords', '36.832100,10.233400');
        $this->assertSame(1, LieuSauvegarde::where('nom_lieu', 'Coiffeur Lac')->count());

        $t->call('ajouterEtape')->set('etapes.1.nom', 'coiffeur lac')->assertSet('etapes.1.coords', '36.8321,10.2334');
        $t->call('placerSurCarte', 'etape.0', 'Piège', 'pas,des,coords')->assertSet('etapes.0.nom', 'Coiffeur Lac');
    }

    public function test_partenaire_voit_le_planning_sans_ouvrir_les_fiches(): void
    {
        $chauffeur = Utilisateur::factory()->avecPermissions(['limousine'])->create();
        $l = $this->limousine(['avance' => 0, 'reste' => 600, 'date_reservation' => today()->addDays(5)->toDateString()]);

        Livewire::actingAs($chauffeur)->test(Planning::class)->assertOk()->assertDontSee('Nouvelle réservation');
        $this->actingAs($chauffeur)->get(route('limousine.fiche', $l))->assertForbidden();
        $this->actingAs($chauffeur)->get(route('limousine.contrat', $l))->assertForbidden();
        $this->actingAs($chauffeur)->get(route('limousine.nouvelle'))->assertForbidden();

        $json = $this->actingAs($chauffeur)->getJson(route('limousine.evenements', ['start' => today()->toDateString(), 'end' => today()->addMonth()->toDateString()]))
            ->assertOk()->json();
        $this->assertCount(1, $json);
        $this->assertStringStartsWith('15h Porsche Cayenne', $json[0]['title']);
        $this->assertFalse($json[0]['extendedProps']['impaye']);
        $this->assertStringNotContainsString('payé', $json[0]['extendedProps']['description']);

        // Le personnel voit l'alerte « pas encore payé ».
        $json = $this->actingAs($this->gerant)->getJson(route('limousine.evenements', ['start' => today()->toDateString(), 'end' => today()->addMonth()->toDateString()]))->json();
        $this->assertTrue($json[0]['extendedProps']['impaye']);
    }
}
