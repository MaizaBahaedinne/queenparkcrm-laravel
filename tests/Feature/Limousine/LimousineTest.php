<?php

namespace Tests\Feature\Limousine;

use App\Livewire\Limousine\Fiche;
use App\Livewire\Limousine\Nouvelle;
use App\Livewire\Limousine\Planning;
use App\Models\EspaceClient;
use App\Models\HistoriqueModification;
use App\Models\LieuSauvegarde;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
            ->set('etapes.0.type', 'maison_mariee')->set('etapes.0.adresse', 'Rue des Jasmins')
            ->set('etapes.0.gouvernorat', 'Ariana')->set('etapes.0.ville', 'Ennasr')->set('etapes.0.coords', '36.8,10.18')
            ->set('arrivee_lieu.type', 'hotel')->set('arrivee_lieu.adresse', 'Hôtel Laico')
            ->set('arrivee_lieu.gouvernorat', 'Tunis')->set('arrivee_lieu.ville', 'Les Berges du Lac')
            ->set('prix_total', '600')->set('avance', '200');
    }

    private function limousine(array $attributs = [], ?Reservation $contrat = null): Reservation
    {
        return Reservation::factory()->service('limousine', $contrat)->create($attributs + [
            'date_reservation' => $this->date, 'heure_debut' => '15:00:00', 'heure_fin' => '15:00:00',
            'prix_total' => 600, 'avance' => 200, 'reste' => 400, 'ajoute_par' => 'Sonia',
            'options_choisies' => json_encode(['voiture' => 'Porsche Cayenne Limousine', 'destinations' => ['Ennasr|36.86,10.16'], 'arrivee' => 'Hôtel Laico', 'a_retour' => 0, 'lieu_retour' => '',
                'etapes_details' => [['type' => 'maison_mariee', 'adresse' => 'Ennasr', 'ville' => 'Ennasr', 'gouvernorat' => 'Ariana']],
                'arrivee_details' => ['type' => 'hotel', 'adresse' => 'Hôtel Laico', 'ville' => 'Les Berges du Lac', 'gouvernorat' => 'Tunis', 'coords' => '']]),
        ]);
    }

    public function test_reserver_pour_un_client_externe(): void
    {
        $this->remplir($this->nouvelle())->set('a_retour', true)
            ->call('enregistrer')->assertHasErrors(['heure_transfert', 'retour.adresse', 'retour.ville']);
        $this->remplir($this->nouvelle())->set('a_retour', true)->set('heure_transfert', '01:30')
            ->set('retour.type', 'maison_marie')->set('retour.adresse', 'Cité Olympique')
            ->set('retour.gouvernorat', 'Ariana')->set('retour.ville', 'Ennasr')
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
        $this->assertSame(['Maison de la mariée — Rue des Jasmins, Ennasr|36.8,10.18'], $options['destinations']);
        $this->assertSame([['type' => 'maison_mariee', 'adresse' => 'Rue des Jasmins', 'ville' => 'Ennasr', 'gouvernorat' => 'Ariana']], $options['etapes_details']);
        $this->assertSame("Hôtel / Maison d'hôte — Hôtel Laico, Les Berges du Lac", $options['arrivee']);
        $this->assertSame('Tunis', $options['arrivee_details']['gouvernorat']);
        $this->assertSame(1, $options['a_retour']);
        $this->assertSame('Maison du marié — Cité Olympique, Ennasr', $options['lieu_retour']);
        $this->assertSame('01:30', $options['heure_transfert']);
        $this->assertGreaterThan(0, $options['itineraire']['km']);
        $this->assertGreaterThan(30, $options['itineraire']['aller_minutes']); // un arrêt compte 30 min
        $this->assertNotNull($options['itineraire']['retour_km']);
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
            ->set('etapes.0.type', 'coiffeur')->set('etapes.0.adresse', 'Coiffeur Lac 2')
            ->set('etapes.0.gouvernorat', 'Tunis')->set('etapes.0.ville', 'Les Berges du Lac')
            ->set('arrivee_lieu.adresse', 'Ailleurs') // ignoré : l'arrivée est la salle du contrat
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
            ->assertSet('etapes.0.coords', '36.86,10.16')
            ->assertSet('etapes.0.adresse', 'Ennasr')->assertSet('etapes.0.gouvernorat', 'Ariana')
            ->assertSet('arrivee_lieu.ville', 'Les Berges du Lac');

        $fiche->set('heure_debut', '13:00')->call('enregistrerTrajet')->assertHasErrors('heure_debut');
        $this->assertSame('18:00:00', $l->fresh()->heure_debut);

        $fiche->set('heure_debut', '16:00')->set('etapes.0.adresse', 'Ennasr 2')->call('enregistrerTrajet')->assertHasNoErrors();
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
            ->assertSee('Contrat de location de Limousine')->assertSee('Ennasr')->assertSee('Article 5');
    }

    public function test_le_contrat_porte_le_qr_de_l_espace_client(): void
    {
        $l = $this->limousine(['telephone' => '22123456']);
        $compte = EspaceClient::pourTelephone('22123456');

        $this->actingAs($this->gerant)->get(route('limousine.contrat', $l))->assertOk()
            ->assertSee('Votre espace client')
            ->assertSee('data-qr="'.$compte->lienDirect().'"', false)
            ->assertSee($compte->codeLisible());

        // Espace client fermé : pas de QR.
        $l->update(['espace_client_ferme' => true]);
        $this->actingAs($this->gerant)->get(route('limousine.contrat', $l))->assertOk()->assertDontSee('data-qr', false);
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
            ->assertSet('etapes.0.adresse', 'Coiffeur Lac')
            ->assertSet('etapes.0.coords', '36.832100,10.233400');
        $this->assertSame(1, LieuSauvegarde::where('nom_lieu', 'Coiffeur Lac')->count());

        $t->call('ajouterEtape')->set('etapes.1.adresse', 'coiffeur lac')->assertSet('etapes.1.coords', '36.8321,10.2334');
        $t->call('placerSurCarte', 'etape.0', 'Piège', 'pas,des,coords')->assertSet('etapes.0.coords', '36.832100,10.233400');
        $t->call('placerSurCarte', 'etape.0', 'Paris', '48.856600,2.352200')->assertSet('etapes.0.coords', '36.832100,10.233400'); // hors de Tunisie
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

    public function test_la_ville_suit_le_gouvernorat_et_reste_en_tunisie(): void
    {
        $this->remplir($this->nouvelle())
            ->set('etapes.0.gouvernorat', 'Sousse')->assertSet('etapes.0.ville', '') // Ennasr n'est pas à Sousse
            ->set('etapes.0.ville', 'Ennasr')->call('enregistrer')->assertHasErrors('etapes.0.ville')
            ->set('etapes.0.gouvernorat', 'Paris')->call('enregistrer')->assertHasErrors('etapes.0.gouvernorat');
    }

    public function test_calcul_de_l_itineraire_depart_et_retour_a_queen_park(): void
    {
        config([
            'queenpark.limousine.itineraire.osrm_url' => 'https://osrm.test',
            'queenpark.limousine.itineraire.geocodage_url' => 'https://geo.test',
        ]);
        Http::fake([
            'geo.test/*' => Http::response([['lat' => '36.8780', 'lon' => '10.3247']]),
            // aller avec 2 étapes : 5 points (Queen Park, 2 étapes, arrivée, Queen Park) ; retour : 4 points
            'osrm.test/route/v1/driving/*' => fn ($r) => substr_count(explode('driving/', $r->url())[1], ';') === 4
                ? Http::response(['code' => 'Ok', 'routes' => [['distance' => 42300, 'duration' => 3000]]])
                : Http::response(['code' => 'Ok', 'routes' => [['distance' => 18000, 'duration' => 1500]]]),
        ]);

        $t = $this->remplir($this->nouvelle())
            ->call('ajouterEtape')->set('etapes.1.type', 'coiffeur')->set('etapes.1.adresse', 'Salon Rania')
            ->set('etapes.1.gouvernorat', 'Tunis')->set('etapes.1.ville', 'La Marsa')
            ->set('a_retour', true)->set('heure_transfert', '01:30')
            ->set('retour.type', 'hotel')->set('retour.adresse', 'Hôtel Mövenpick')->set('retour.gouvernorat', 'Tunis')->set('retour.ville', 'Les Berges du Lac');

        $calcul = $t->get('itineraire');
        $this->assertTrue($calcul['complet']);
        $this->assertSame(42.3, $calcul['aller']['km']);
        $this->assertSame(50 + 2 * 30, $calcul['aller']['total']); // 50 min de route + 2 arrêts de 30 min
        $this->assertSame('16:50', $calcul['aller']['fin']);
        $this->assertSame('15:00', $calcul['aller']['prise_en_charge']);
        $this->assertSame(['km' => 18.0, 'conduite' => 25, 'arrets' => 0, 'nb_arrets' => 0, 'total' => 25, 'cortege' => 25,
            'prise_en_charge' => '01:30', 'depart' => '01:30', 'arrivee' => '01:55', 'fin' => '01:55'], $calcul['retour']);
        $this->assertSame(60.3, $calcul['km']);
        $this->assertTrue($calcul['approx']); // La Marsa : centre de la ville (relevé OpenStreetMap)
        $t->assertSee('60,3 km')->assertSee('2 h 15 min')->assertDontSee('Salon Rania|');

        // Queen Park est le départ et la fin de l'aller ; le retour part aussi de Queen Park et y revient.
        $qp = '10.270139,36.705756';
        Http::assertSent(fn ($r) => str_contains($r->url(), "driving/$qp;10.18,36.8;10.327678,36.879088;10.2"));
        Http::assertSent(fn ($r) => str_starts_with(explode('driving/', $r->url())[1] ?? '', $qp) && str_contains($r->url(), ";$qp"));
        Http::assertNotSent(fn ($r) => str_contains(urldecode($r->url()), 'Salon Rania') || str_contains(urldecode($r->url()), 'Ghariani'));
    }

    public function test_sans_service_de_route_l_itineraire_est_estime(): void
    {
        $calcul = $this->remplir($this->nouvelle())->get('itineraire');

        $this->assertTrue($calcul['complet']);
        $this->assertTrue($calcul['estime']);
        $this->assertGreaterThan(5, $calcul['aller']['km']);
        $this->assertSame(1, $calcul['aller']['nb_arrets']);
    }

    public function test_une_ancienne_reservation_sans_ville_garde_son_nom_comme_adresse(): void
    {
        $l = $this->limousine(['options_choisies' => json_encode(['voiture' => 'X', 'destinations' => ['Coiffeur Lac|36.83,10.23'], 'arrivee' => 'Hôtel Laico'])]);

        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $l->fresh()])->call('modifierTrajet')
            ->assertSet('etapes.0.adresse', 'Coiffeur Lac')->assertSet('etapes.0.gouvernorat', '')
            ->assertSet('arrivee_lieu.adresse', 'Hôtel Laico')
            ->call('enregistrerTrajet')->assertHasErrors(['etapes.0.gouvernorat', 'etapes.0.ville', 'arrivee_lieu.ville']);
    }

    public function test_la_fiche_montre_l_itineraire_sur_une_carte_avec_les_heures_d_arrivee(): void
    {
        config(['queenpark.limousine.itineraire.osrm_url' => 'https://osrm.test']);
        $leg = fn (int $secondes, float $metres) => ['duration' => $secondes, 'distance' => $metres,
            'steps' => [['geometry' => ['coordinates' => [[10.2, 36.7], [10.21, 36.75]]]], ['geometry' => ['coordinates' => [[10.21, 36.75], [10.22, 36.8]]]]]];
        Http::fake([
            // aller : Queen Park → 2 étapes → arrivée (3 tronçons) ; retour : arrivée → lieu du retour
            'osrm.test/route/v1/driving/*' => fn ($r) => substr_count(explode('driving/', $r->url())[1], ';') === 3
                ? Http::response(['code' => 'Ok', 'routes' => [['distance' => 1, 'duration' => 1, 'legs' => [$leg(1200, 15400), $leg(900, 8000), $leg(600, 5200)]]]])
                : Http::response(['code' => 'Ok', 'routes' => [['distance' => 1, 'duration' => 1, 'legs' => [$leg(1500, 18000)]]]]),
        ]);
        $l = $this->limousine(['options_choisies' => json_encode(['voiture' => 'X', 'destinations' => ['Maison de la mariée|36.86,10.16', 'Coiffeur Rania|36.88,10.32'], 'arrivee' => 'Hôtel Laico',
            'arrivee_details' => ['type' => 'hotel', 'ville' => 'Les Berges du Lac', 'gouvernorat' => 'Tunis', 'coords' => '36.83,10.23'],
            'a_retour' => 1, 'lieu_retour' => 'Hôtel Mövenpick|36.84,10.24', 'heure_transfert' => '01:30'])]);

        $carte = Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $l])
            ->assertSee('Départ de Queen Park à')->assertSee('Prise en charge à')->assertSee('Arrivée ≈')->assertSee('20 min · 15,4 km')
            ->assertSee('Arrivée estimée à')->assertSeeHtml('carteItineraire(')
            ->instance()->carteItineraire;

        $this->assertTrue($carte['complet']);
        $this->assertFalse($carte['estime']);
        $heures = array_map(fn ($p) => [$p['type'], $p['arrivee'], $p['depart']], $carte['points']);
        $this->assertSame([['depart', null, '14:40'], ['etape', '15:00', '15:30'], ['etape', '15:45', '16:15'], ['arrivee', '16:25', null], ['retour', '01:55', null]], $heures);
        $this->assertSame('01:30', $carte['points'][3]['transfert']);
        $this->assertSame(['approche', 'aller', 'aller', 'retour'], array_column($carte['troncons'], 'groupe'));
        $this->assertSame([[36.7, 10.2], [36.75, 10.21], [36.8, 10.22]], $carte['troncons'][0]['trace']);
        $this->assertSame('25 min · 18,0 km', $carte['troncons'][3]['libelle']);
        // une couleur par tronçon : l'approche en gris, puis une couleur différente à chaque tronçon du cortège
        $couleurs = array_column($carte['troncons'], 'couleur');
        $this->assertSame('#9ca3af', $couleurs[0]);
        $this->assertCount(4, array_unique($couleurs));
    }

    public function test_sans_service_de_route_la_carte_trace_des_lignes_droites(): void
    {
        $carte = Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $this->limousine()])->instance()->carteItineraire;

        $this->assertTrue($carte['complet']);
        $this->assertTrue($carte['estime']);
        $this->assertCount(2, $carte['troncons'][0]['trace']);
        $this->assertSame('15:00', $carte['points'][1]['arrivee']); // prise en charge au point 1 à l'heure du contrat
        $this->assertLessThan('15:00', $carte['points'][0]['depart']);
    }

    public function test_l_heure_du_contrat_est_la_prise_en_charge_au_point_1(): void
    {
        config(['queenpark.limousine.itineraire.osrm_url' => 'https://osrm.test']);
        // Queen Park → point 1 : 20 min ; point 1 → arrivée : 30 min ; arrivée → Queen Park : 10 min
        Http::fake(['osrm.test/route/v1/driving/*' => Http::response(['code' => 'Ok', 'routes' => [['distance' => 40000, 'duration' => 3600,
            'legs' => [['duration' => 1200, 'distance' => 1], ['duration' => 1800, 'distance' => 1], ['duration' => 600, 'distance' => 1]]]]])]);

        $aller = $this->remplir($this->nouvelle(), '17:00')->assertSee('Prise en charge (point 1) à')->get('itineraire')['aller'];

        $this->assertEquals(['prise_en_charge' => '17:00', 'depart' => '16:40', 'arrivee' => '18:00', 'fin' => '18:10', 'cortege' => 60],
            array_intersect_key($aller, array_flip(['prise_en_charge', 'depart', 'arrivee', 'fin', 'cortege'])));
    }
}
