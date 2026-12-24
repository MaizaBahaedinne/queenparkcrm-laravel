<?php

namespace Tests\Feature\ServicesLies;

use App\Exceptions\RegleMetier;
use App\Livewire\Salles\FicheContrat;
use App\Livewire\ServicesLies\Fiche;
use App\Livewire\ServicesLies\Nouveau;
use App\Livewire\ServicesLies\Planning;
use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\HistoriqueModification;
use App\Models\PackPhoto;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\TarifMusiciens;
use App\Models\Utilisateur;
use App\Services\ServicesLies\ServiceLieService;
use App\Support\DetailsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ServicesLiesTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = Utilisateur::factory()->avecPermissions(['troupe', 'prestation', 'photographe', 'salle', 'annulation'])->create(['nom' => 'Sonia']);
        $this->date = today()->addMonth()->toDateString();
        TarifMusiciens::query()->delete();
        TarifMusiciens::create(['nombre' => 8, 'prix' => 2500]);
        Chanteur::create(['nom_chanteur' => 'Zahra Lahmedi', 'prix' => 300]);
        Chanteur::create(['nom_chanteur' => 'Adel Ben Ali', 'prix' => 400]);
        Artiste::create(['nom_artiste' => 'Hamza DJ', 'prix' => 800, 'couleur' => '#f59e0b']);
        PackPhoto::create(['nom_pack' => 'Pack Gold', 'prix' => 1500, 'couleur' => '#ca8a04']);
    }

    private function nouveau(string $type, array $query = []): Testable
    {
        return Livewire::withQueryParams($query)->actingAs($this->gerant)->test(Nouveau::class, ['type' => $type]);
    }

    private function client(Testable $t): Testable
    {
        return $t->set('date_reservation', $this->date)->set('noms_maries', 'Amine & Ines')
            ->set('nom_client', 'Ghariani')->set('prenom_client', 'Amine')
            ->set('telephones.1.numero', '22123456')->set('lieu_evenement', 'Salle Yasmine');
    }

    public function test_troupe_externe_avec_prix_des_tarifs_et_fin_apres_minuit(): void
    {
        $t = $this->client($this->nouveau('troupe'))
            ->set('heure_debut', '21:00')->set('heure_fin', '01:00')
            ->set('musiciens', '8')->set('chanteurs', ['Zahra Lahmedi', 'Adel Ben Ali']);
        $t->assertSet('prix_total', '3200'); // 2500 + 300 + 400, proposé tant que le prix est vide
        $t->set('avance', '1000')->call('enregistrer')->assertHasNoErrors();

        $s = Reservation::deType('troupe')->sole();
        $t->assertRedirect(route('services.fiche', $s));
        $this->assertSame(['21:00:00', '01:00:00'], [$s->heure_debut, $s->heure_fin]);
        $this->assertSame('contrat', $s->type_contrat);
        $o = json_decode($s->options_choisies, true);
        $this->assertSame('Troupe Lahmedi', $o['nom_troupe']);
        $this->assertSame('8', $o['musiciens']);
        $this->assertSame(['Zahra Lahmedi', 'Adel Ben Ali'], $o['chanteurs']);
        $this->assertSame('Salle Yasmine', $o['lieu_evenement']);
        $this->assertSame('Troupe Musicale', Paiement::where('id_reservation', $s->id)->sole()->type_service);
        $this->assertEquals(2200, (float) $s->reste);
    }

    public function test_troupe_fin_egale_au_debut_refusee(): void
    {
        $this->client($this->nouveau('troupe'))->set('heure_debut', '21:00')->set('heure_fin', '21:00')
            ->set('musiciens', '8')->set('prix_total', '2500')->call('enregistrer')->assertHasErrors('heure_fin');
    }

    public function test_artiste_et_photographe_depuis_un_contrat(): void
    {
        $salle = Salle::factory()->create(['nom' => 'Soltana']);
        $contrat = Reservation::factory()->le($this->date)->create(['service_id' => $salle->id, 'nom_client' => 'Trabelsi', 'noms_maries' => 'Sarra & Youssef']);

        $this->nouveau('prestation', ['contrat' => $contrat->id])
            ->set('heure_debut', '22:30')->set('artiste', 'Hamza DJ')
            ->assertSet('prix_total', '800')
            ->call('enregistrer')->assertHasNoErrors()->assertRedirect(route('contrats.fiche', $contrat));
        $this->nouveau('photographe', ['contrat' => $contrat->id])
            ->set('pack', 'Pack Gold')->set('avance', '500')
            ->call('enregistrer')->assertHasNoErrors();
        // Plusieurs artistes possibles sur un même contrat.
        $this->nouveau('prestation', ['contrat' => $contrat->id])
            ->set('heure_debut', '23:30')->set('artiste', 'Hamza DJ')->call('enregistrer')->assertHasNoErrors();

        $artistes = Reservation::deType('prestation')->where('id_contrat_salle', $contrat->id)->get();
        $this->assertCount(2, $artistes);
        $this->assertSame('22:30:00', $artistes[0]->heure_fin); // heure d'entrée seulement
        $this->assertSame('Sarra & Youssef', $artistes[0]->noms_maries);
        $photo = Reservation::deType('photographe')->sole();
        $this->assertSame(['00:00:00', '00:00:00'], [$photo->heure_debut, $photo->heure_fin]);
        $this->assertSame($this->date, $photo->date_reservation->toDateString());
        $this->assertSame('Pack Gold', json_decode($photo->options_choisies, true)['pack']);
        $this->assertTrue(HistoriqueModification::where('id_reservation', $contrat->id)->where('action', 'like', "Ajout d'un Pack Photographe (Pack Gold)%")->exists());
    }

    public function test_une_seule_troupe_par_contrat(): void
    {
        $contrat = Reservation::factory()->le($this->date)->create();
        $troupe = Reservation::factory()->service('troupe', $contrat)->le($this->date)->create();

        $this->nouveau('troupe', ['contrat' => $contrat->id])->assertRedirect(route('services.fiche', $troupe));
    }

    public function test_un_seul_photographe_et_une_seule_limousine_par_contrat(): void
    {
        $contrat = Reservation::factory()->le($this->date)->create();
        $photo = Reservation::factory()->service('photographe', $contrat)->le($this->date)->create();
        Reservation::factory()->service('limousine', $contrat)->le($this->date)->create();

        // Le formulaire renvoie vers le photographe existant ; le service refuse un second même sans passer par le formulaire.
        $this->nouveau('photographe', ['contrat' => $contrat->id])->assertRedirect(route('services.fiche', $photo));
        try {
            app(ServiceLieService::class)->creer('photographe', ['prix_total' => 500, 'avance' => 0, 'details' => DetailsService::depuis($photo)], $this->gerant, $contrat);
            $this->fail('Un second photographe a été accepté.');
        } catch (RegleMetier $e) {
            $this->assertSame('Ce contrat a déjà un photographe : modifiez-le plutôt.', $e->getMessage());
        }

        // La fiche du contrat ne propose plus ni photographe, ni limousine (ni troupe, ajoutée ensuite) ; les artistes restent possibles.
        Reservation::factory()->service('troupe', $contrat)->le($this->date)->create();
        $ajouts = Livewire::actingAs($this->gerant)->test(FicheContrat::class, ['reservation' => $contrat])->instance()->servicesAAjouter();
        $this->assertSame(['prestation'], array_keys($ajouts));

        // Photographe annulé : on peut en réserver un autre.
        $photo->update(['statut' => 'annule']);
        $this->assertArrayHasKey('photographe', Livewire::actingAs($this->gerant)->test(FicheContrat::class, ['reservation' => $contrat->fresh()])->instance()->servicesAAjouter());
    }

    public function test_les_noms_de_l_ancienne_base_retrouvent_la_liste_aux_majuscules_pres(): void
    {
        // l'ancienne application gardait les noms tels que tapés : « adel ben ali », « hamza dj », « pack gold »
        $troupe = Reservation::factory()->service('troupe')->le($this->date)->create([
            'heure_debut' => '21:00:00', 'heure_fin' => '23:00:00',
            'options_choisies' => json_encode(['nom_troupe' => 'Troupe', 'lieu_evenement' => 'Hôtel', 'musiciens' => '8', 'chanteurs' => ['adel ben ali', 'ZAHRA  LAHMEDI', 'Inconnu Chanteur']]),
        ]);
        $artiste = Reservation::factory()->service('prestation')->le($this->date)->create(['options_choisies' => json_encode(['artiste' => 'hamza dj'])]);
        $photo = Reservation::factory()->service('photographe')->le($this->date)->create(['options_choisies' => json_encode(['pack' => 'pack gold'])]);

        $this->assertSame(['Adel Ben Ali', 'Zahra Lahmedi', 'Inconnu Chanteur'], DetailsService::depuis($troupe)->chanteurs);
        $this->assertSame('Hamza DJ', DetailsService::depuis($artiste)->artiste);
        $this->assertSame('Pack Gold', DetailsService::depuis($photo)->pack);

        // la fiche coche les bons chanteurs et choisit le bon artiste : rien ne se perd en enregistrant
        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $troupe->fresh()])
            ->assertSee('Adel Ben Ali')
            ->call('modifierDetails')->assertSet('chanteurs', ['Adel Ben Ali', 'Zahra Lahmedi', 'Inconnu Chanteur'])
            ->call('enregistrerDetails')->assertHasNoErrors();
        $this->assertSame(['Adel Ben Ali', 'Zahra Lahmedi', 'Inconnu Chanteur'], json_decode($troupe->fresh()->options_choisies, true)['chanteurs']);
        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $artiste->fresh()])
            ->call('modifierDetails')->assertSet('artiste', 'Hamza DJ');

        // un chanteur renommé dans les tarifs est relu tout de suite
        Chanteur::where('nom_chanteur', 'Adel Ben Ali')->first()->update(['nom_chanteur' => 'Adel Ben Ali Jr']);
        $this->assertSame('Adel Ben Ali Jr', DetailsService::officiels('chanteurs')['adel ben ali jr']);
    }

    public function test_modifier_les_details_et_le_prix(): void
    {
        $s = Reservation::factory()->service('troupe')->le($this->date)->create([
            'heure_debut' => '21:00:00', 'heure_fin' => '23:00:00', 'prix_total' => 2500, 'avance' => 1000, 'reste' => 1500,
            'options_choisies' => json_encode(['nom_troupe' => 'Troupe Lahmedi', 'lieu_evenement' => 'Hôtel', 'musiciens' => '8', 'chanteurs' => []]),
        ]);

        $f = Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $s->fresh()])
            ->call('modifierDetails')->assertSet('musiciens', '8')->assertSet('heure_fin', '23:00');

        $f->set('prix_total', '900')->call('enregistrerDetails')->assertHasErrors('prix_total'); // sous l'encaissé

        $f->set('chanteurs', ['Zahra Lahmedi'])->set('heure_fin', '02:00')->set('prix_total', '2800')->call('enregistrerDetails')->assertHasNoErrors();
        $s->refresh();
        $this->assertSame('02:00:00', $s->heure_fin);
        $this->assertEquals(1800, (float) $s->reste);
        $h = HistoriqueModification::where('id_reservation', $s->id)->latest('id')->first();
        $this->assertStringContainsString('Zahra Lahmedi', (string) $h->details_nouveau);
    }

    public function test_encaisser_annuler_et_documents(): void
    {
        $s = Reservation::factory()->service('troupe')->le($this->date)->create([
            'prix_total' => 2500, 'avance' => 500, 'reste' => 2000,
            'options_choisies' => json_encode(['nom_troupe' => 'Troupe Lahmedi', 'musiciens' => '8', 'chanteurs' => ['Zahra Lahmedi']]),
        ]);
        $f = Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $s->fresh()]);
        $f->set('montant', '700')->call('encaisser')->assertHasNoErrors();
        $this->assertEquals(1300, (float) $s->fresh()->reste);

        $this->actingAs($this->gerant)->get(route('services.contrat', $s))->assertOk()
            ->assertSee('Contrat de prestation avec Troupe Lahmedi')->assertSee('8 musiciens')->assertSee('Zahra Lahmedi');
        $this->actingAs($this->gerant)->get(route('services.recu', $s))->assertOk()->assertSeeInOrder(['+500,000', '+700,000']);

        $photo = Reservation::factory()->service('photographe')->le($this->date)->create(['options_choisies' => json_encode(['pack' => 'Pack Gold'])]);
        $this->actingAs($this->gerant)->get(route('services.contrat', $photo))->assertOk()
            ->assertSee('Contrat de prestation photographique')->assertSee('Pack Gold')->assertSee('Signature du prestataire');
        $artiste = Reservation::factory()->service('prestation')->le($this->date)->create(['options_choisies' => json_encode(['artiste' => 'Adel Chanteur'])]);
        $this->actingAs($this->gerant)->get(route('services.contrat', $artiste))->assertOk()
            ->assertSee('Contrat de prestation artistique')->assertSee('Adel Chanteur');
        $this->actingAs($this->gerant)->get(route('services.contrat', $s))->assertSee('Signature du bailleur')->assertSee('Signature du locataire');

        $f->call('ouvrirAnnulation')->set('motif_choix', 'autre')->set('motif_details', 'Changement')->call('annuler')
            ->assertRedirect(route('annulations.feuille', ['reservation' => $s->id, 'imprimer' => 1]));
        $this->assertTrue($s->fresh()->estAnnulee());
        $this->actingAs($this->gerant)->get(route('annulations.feuille', $s))->assertOk()->assertSee(route('services.fiche', $s), false);
    }

    public function test_services_du_contrat_et_documents_en_fenetre(): void
    {
        $contrat = Reservation::factory()->le($this->date)->create();
        $s = Reservation::factory()->service('troupe', $contrat)->le($this->date)->create([
            'prix_total' => 2500, 'avance' => 500, 'reste' => 2000,
            'options_choisies' => json_encode(['nom_troupe' => 'Troupe Lahmedi', 'musiciens' => '8', 'chanteurs' => []]),
        ]);
        $autre = Reservation::factory()->service('troupe')->le($this->date)->create();

        // Les actions du tableau ouvrent la fiche du service dans une fenêtre, sans quitter le contrat ; documents en aperçu.
        $page = Livewire::actingAs($this->gerant)->test(FicheContrat::class, ['reservation' => $contrat])
            ->assertSeeHtml('wire:click="ouvrirService('.$s->id.')"')->assertSeeHtml("\$dispatch('ouvrir-document'")
            ->assertDontSeeHtml('wire:navigate class="qp-bouton-icone text-emerald-700"');
        $page->call('ouvrirService', $s->id)->assertSet('serviceOuvert', $s->id)->assertSeeLivewire(Fiche::class);
        $page->call('fermerService')->assertSet('serviceOuvert', null);
        $page->call('ouvrirService', $autre->id)->assertNotFound();

        // Dans la fenêtre : pas de lien retour, le contrat est prévenu, l'annulation montre la feuille en aperçu.
        $f = Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $s->fresh(), 'dansFenetre' => true])
            ->assertDontSeeHtml('bi-arrow-left');
        $f->set('montant', '300')->call('encaisser')->assertHasNoErrors()->assertDispatched('service-modifie');
        $f->call('ouvrirAnnulation')->set('motif_choix', 'autre')->set('motif_details', 'Changement')->call('annuler')
            ->assertNoRedirect()->assertDispatched('ouvrir-document', fn ($nom, $p) => $p['url'] === route('annulations.feuille', ['reservation' => $s->id]) && $p['imprimer'] === true);
        $this->assertTrue($s->fresh()->estAnnulee());
    }

    public function test_client_externe_modifiable(): void
    {
        $s = Reservation::factory()->service('prestation')->le($this->date)->create(['nom_client' => 'Ancien', 'prenom_client' => 'X', 'telephone' => '22123456', 'noms_maries' => 'A & B']);

        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $s->fresh()])
            ->call('modifierClient')->set('client.nom_client', 'Nouveau')->call('enregistrerClient')->assertHasNoErrors();
        $this->assertSame('Nouveau', $s->fresh()->nom_client);
    }

    public function test_cin_connue_dans_un_service_sans_salle_demande_confirmation(): void
    {
        Reservation::factory()->create(['cin' => '07654321', 'nom_client' => 'Mejri', 'prenom_client' => 'Hana', 'adresse' => 'Rue de Carthage']);

        $this->nouveau('troupe')
            ->set('cin', '07654321')
            ->assertSet('nom_client', '')
            ->assertSee('Client déjà connu')
            ->call('confirmerClient')
            ->assertSet('nom_client', 'Mejri')
            ->assertSet('prenom_client', 'Hana')
            ->assertSet('adresse', 'Rue de Carthage');
    }

    public function test_partenaire_voit_son_planning_sans_montants(): void
    {
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create();
        $s = Reservation::factory()->service('troupe')->create([
            'date_reservation' => today()->addDays(5)->toDateString(), 'heure_debut' => '21:00:00', 'prix_total' => 2500, 'avance' => 0, 'reste' => 2500,
            'options_choisies' => json_encode(['musiciens' => '7', 'chanteurs' => ['Zahra Lahmedi', 'Adel Ben Ali']]),
        ]);

        $this->actingAs($troupe)->get(route('accueil'))->assertRedirect(route('partenaire.espace', 'troupe'));
        Livewire::actingAs($troupe)->withQueryParams(['vue' => 'avenir'])->test(Planning::class, ['type' => 'troupe'])
            ->assertSee('7 musiciens')->assertDontSee('Reste')->assertDontSee('Nouvelle réservation');
        $this->actingAs($troupe)->get(route('services.fiche', $s))->assertForbidden();
        $this->actingAs($troupe)->get(route('prestation'))->assertForbidden();

        $json = $this->actingAs($troupe)->getJson(route('troupe.evenements', ['start' => today()->toDateString(), 'end' => today()->addMonth()->toDateString()]))->json();
        $this->assertSame('21h Zahra / Adel (7)', $json[0]['title']);
        $this->assertFalse($json[0]['extendedProps']['impaye']);
    }

    public function test_couleur_de_l_artiste_au_calendrier(): void
    {
        Reservation::factory()->service('prestation')->create([
            'date_reservation' => today()->addDays(3)->toDateString(), 'heure_debut' => '22:30:00', 'options_choisies' => json_encode(['artiste' => 'Hamza DJ']),
        ]);
        $json = $this->actingAs($this->gerant)->getJson(route('prestation.evenements', ['start' => today()->toDateString(), 'end' => today()->addMonth()->toDateString()]))->json();

        $this->assertSame('22h30 Hamza DJ', $json[0]['title']);
        $this->assertSame('#f59e0b', $json[0]['backgroundColor']);
        $this->assertTrue($json[0]['allDay']);
    }
}
