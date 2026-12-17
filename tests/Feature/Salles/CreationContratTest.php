<?php

namespace Tests\Feature\Salles;

use App\Livewire\Salles\NouveauContrat;
use App\Models\Client;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class CreationContratTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $accueil;

    private Salle $salle;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accueil = Utilisateur::factory()->avecPermissions(['salle'])->create(['nom' => 'Haythem Ben Ali', 'email' => 'haythem@queenpark.test']);
        $this->salle = Salle::factory()->create(['nom' => 'Soltana']);
        $this->date = today()->addMonths(2)->toDateString();
    }

    private function formulaire(string $type = 'contrat'): Testable
    {
        return Livewire::actingAs($this->accueil)
            ->withQueryParams(['type' => $type, 'date' => $this->date])
            ->test(NouveauContrat::class)
            ->set('heure_debut', '19:00')
            ->set('heure_fin', '23:30')
            ->call('chercher')
            ->call('choisirSalle', $this->salle->id)
            ->set('type_evenement', 'Mariage')
            ->set('nombre_invites', 250)
            ->set('noms_maries', 'Sarra & Youssef')
            ->set('options', ['Cuisine'])
            ->set('nom_client', 'Trabelsi')
            ->set('telephones.1.numero', '22 123 456')
            ->set('telephones.1.nom', 'Le marié')
            ->set('prix_total', '9000');
    }

    private function contratComplet(): Testable
    {
        return $this->formulaire()
            ->set('cin', '08123456')
            ->set('date_delivrance', '2015-03-01')
            ->set('prenom_client', 'Youssef')
            ->set('adresse', 'Rue de la Liberté')
            ->set('wilaya', 'Sousse')
            ->set('source_client', 'Passager')
            ->set('avance', '2000');
    }

    public function test_les_formules_de_la_grille_remplissent_l_horaire_et_le_prix(): void
    {
        $saison = DB::table('tarif_saisons')->insertGetId(['nom' => 'Haute saison', 'couleur' => 'rouge']);
        DB::table('tarif_periodes')->insert(['id_saison' => $saison, 'date_debut' => $this->date, 'date_fin' => $this->date]);
        $soiree = (int) DB::table('tarif_formules')->where('nom', 'Soirée')->value('id');
        $ligne = DB::table('tarif_lignes')->insertGetId(['id_saison' => $saison, 'id_formule' => $soiree, 'prix' => 7000, 'options' => json_encode(['Cuisine' => 500])]);
        DB::table('tarif_ligne_salle')->insert(['id_ligne' => $ligne, 'id_salle' => $this->salle->id]);
        $autre = Salle::factory()->create(['nom' => 'Laylina']);

        $t = Livewire::actingAs($this->accueil)->withQueryParams(['type' => 'contrat', 'date' => $this->date])->test(NouveauContrat::class)
            ->assertSee('Réception')->assertSee('Soirée')
            ->call('choisirFormule', $soiree)
            ->assertSet('heure_debut', '21:00')->assertSet('heure_fin', '23:59')
            ->assertHasNoErrors();
        $html = $t->html();
        $this->assertStringContainsString('Haute saison', $html);
        $this->assertMatchesRegularExpression('/Soltana.*7[\s\x{202F}\x{A0}.,]?000.*Cuisine : \+/su', $html);
        $this->assertMatchesRegularExpression('/Laylina.*Pas de prix dans la grille/su', $html);

        $t->call('choisirSalle', $this->salle->id)->assertSet('etape', 2)->assertSet('prix_total', '7000');
        $t->call('changerHoraire')->set('prix_total', '6500')->call('choisirFormule', $soiree)->call('choisirSalle', $this->salle->id)
            ->assertSet('prix_total', '6500'); // un prix déjà saisi n'est pas remplacé
        $this->assertNotNull($autre);
    }

    public function test_un_contrat_est_cree_avec_son_avance_et_le_client_dans_le_carnet(): void
    {
        $this->contratComplet()->set('whatsapp_numero', '22 123 456')->call('enregistrer')->assertHasNoErrors();

        $r = Reservation::sole();
        $this->assertSame('salle', $r->type_service);
        $this->assertSame('contrat', $r->type_contrat);
        $this->assertSame($this->salle->id, $r->service_id);
        $this->assertSame('19:00:00', $r->heure_debut);
        $this->assertSame('22 123 456 (Le marié)', $r->telephone);
        $this->assertSame('+21622123456', $r->whatsapp);
        $this->assertSame('Sousse', $r->wilaya); // QA R07
        $this->assertSame('Haythem', $r->ajoute_par);
        $this->assertSame('Cuisine', $r->options_choisies);
        $this->assertEquals(7000, (float) $r->reste);
        $this->assertSame(1, $r->numero);

        $p = Paiement::sole();
        $this->assertEquals(2000, (float) $p->montant);
        $this->assertSame('Haythem Ben Ali', $p->recu_par);
        $this->assertSame('08123456', Client::sole()->cin);
    }

    public function test_une_pre_reservation_n_a_ni_avance_ni_paiement(): void
    {
        $this->formulaire('pre_contrat')
            ->set('date_limite', today()->addWeek()->toDateString())
            ->call('enregistrer')
            ->assertHasNoErrors();

        $r = Reservation::sole();
        $this->assertSame('pre_contrat', $r->type_contrat);
        $this->assertEquals(0, (float) $r->avance);
        $this->assertEquals(9000, (float) $r->reste);
        $this->assertSame(0, Paiement::count());
        $this->assertSame(0, Client::count());
    }

    public function test_la_date_limite_doit_etre_avant_la_fete(): void
    {
        $this->formulaire('pre_contrat')
            ->set('date_limite', today()->addMonths(3)->toDateString())
            ->call('enregistrer')
            ->assertHasErrors('date_limite');

        $this->assertSame(0, Reservation::count());
    }

    public function test_l_avance_ne_depasse_pas_le_prix(): void
    {
        $this->contratComplet()->set('avance', '9500')->call('enregistrer')->assertHasErrors('avance');
        $this->assertSame(0, Reservation::count());
    }

    public function test_une_salle_occupee_n_est_pas_proposee(): void
    {
        Reservation::factory()->le($this->date)->create(['service_id' => $this->salle->id, 'heure_debut' => '20:00:00', 'heure_fin' => '23:00:00']);

        Livewire::actingAs($this->accueil)
            ->withQueryParams(['date' => $this->date])
            ->test(NouveauContrat::class)
            ->set('heure_debut', '19:00')->set('heure_fin', '21:00')
            ->call('chercher')
            ->assertSee("Aucune salle n'est libre", false)
            ->call('choisirSalle', $this->salle->id)
            ->assertStatus(422);
    }

    public function test_une_salle_prise_entre_temps_est_refusee_a_l_enregistrement(): void
    {
        // QA R03 : la salle était libre à l'étape 1, quelqu'un la réserve pendant que le formulaire est rempli.
        $formulaire = $this->contratComplet();
        $autre = Reservation::factory()->le($this->date)->create(['service_id' => $this->salle->id, 'heure_debut' => '18:00:00', 'heure_fin' => '20:00:00', 'ajoute_par' => 'Autre']);

        $formulaire->call('enregistrer')->assertHasErrors('salle')->assertSet('etape', 1);

        $this->assertSame([$autre->id], Reservation::pluck('id')->all());
    }

    public function test_le_meme_formulaire_envoye_deux_fois_ne_cree_qu_un_contrat(): void
    {
        $formulaire = $this->contratComplet();
        $formulaire->call('enregistrer')->assertHasNoErrors();
        $premier = Reservation::sole();

        $formulaire->call('enregistrer')->assertHasNoErrors()->assertRedirect(route('contrats.fiche', $premier));

        $this->assertSame(1, Reservation::count());
        $this->assertSame(1, Paiement::count());
    }

    public function test_une_annulation_libere_la_salle(): void
    {
        Reservation::factory()->le($this->date)->annulee()->create(['service_id' => $this->salle->id]);

        $this->contratComplet()->call('enregistrer')->assertHasNoErrors();
        $this->assertSame(2, Reservation::count());
    }

    public function test_l_horaire_doit_etre_coherent(): void
    {
        Livewire::actingAs($this->accueil)
            ->test(NouveauContrat::class)
            ->set('date_reservation', today()->subDay()->toDateString())
            ->set('heure_debut', '20:00')->set('heure_fin', '19:00')
            ->call('chercher')
            ->assertHasErrors(['date_reservation', 'heure_fin']);
    }

    public function test_le_numero_whatsapp_invalide_est_refuse(): void
    {
        $this->contratComplet()->set('whatsapp_numero', '123')->call('enregistrer')->assertHasErrors('whatsapp_numero');
        $this->assertSame(0, Reservation::count());
    }

    public function test_un_compte_partenaire_ne_cree_pas_de_contrat(): void
    {
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create();
        $this->actingAs($troupe)->get('/salles/nouveau')->assertForbidden();
    }

    public function test_la_cin_remplit_le_formulaire_et_la_recherche_est_notee(): void
    {
        Reservation::factory()->create(['cin' => '09876543', 'nom_client' => 'Gharbi', 'prenom_client' => 'Amel', 'wilaya' => 'Nabeul', 'telephone' => '98 765 432 (La mariée)']);

        Livewire::actingAs($this->accueil)->test(NouveauContrat::class)
            ->set('cin', '09876543')
            ->assertSet('nom_client', '')
            ->assertSet('clientTrouve.nom_client', 'Gharbi')
            ->assertSee('Client déjà connu')
            ->assertSee('confirmerClient')
            ->assertSee('98 765 432 (La mariée)')
            ->call('confirmerClient')
            ->assertSet('clientTrouve', null)
            ->assertSet('messageCin', 'Client déjà connu : ses informations ont été remplies.')
            ->assertSet('nom_client', 'Gharbi')
            ->assertSet('prenom_client', 'Amel')
            ->assertSet('wilaya', 'Nabeul')
            ->assertSet('telephones.1.numero', '98 765 432')
            ->assertSet('telephones.1.nom', 'La mariée');

        $this->assertDatabaseHas('cin_recherches', ['id_utilisateur' => $this->accueil->id, 'cin' => '09876543', 'trouve' => 1]);
    }

    public function test_si_ce_n_est_pas_le_client_rien_n_est_rempli(): void
    {
        Reservation::factory()->create(['cin' => '09876543', 'nom_client' => 'Gharbi', 'prenom_client' => 'Amel']);

        $composant = Livewire::actingAs($this->accueil)->test(NouveauContrat::class)
            ->set('cin', '09876543')
            ->assertSet('clientTrouve.prenom_client', 'Amel')
            ->call('refuserClient')
            ->assertSet('clientTrouve', null)
            ->assertSet('nom_client', '')
            ->assertSet('messageCin', null)
            ->assertDontSee('Client déjà connu');

        // La même CIN n'est pas cherchée une deuxième fois (sortie du champ après la saisie).
        $composant->set('cin', '09876543')->assertSet('clientTrouve', null);
        $this->assertSame(1, DB::table('cin_recherches')->count());
    }

    public function test_une_cin_inconnue_n_ouvre_pas_de_fenetre(): void
    {
        Livewire::actingAs($this->accueil)->test(NouveauContrat::class)
            ->set('cin', '12345678')
            ->assertSet('clientTrouve', null)
            ->assertDontSee('Client déjà connu');
    }

    public function test_la_recherche_par_cin_est_limitee(): void
    {
        config(['queenpark.cin.max_recherches' => 2]);
        $composant = Livewire::actingAs($this->accueil)->test(NouveauContrat::class);
        $composant->set('cin', '11111111')->set('cin', '22222222')->assertHasNoErrors();
        $composant->set('cin', '33333333')->assertHasErrors('cin');
    }
}
