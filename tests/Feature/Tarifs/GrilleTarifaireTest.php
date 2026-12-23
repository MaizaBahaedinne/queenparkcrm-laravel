<?php

namespace Tests\Feature\Tarifs;

use App\Livewire\Disponibilite\Page;
use App\Livewire\Salles\NouveauContrat;
use App\Livewire\Tarifs\Grille;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Salles\PlanningSoiree;
use App\Services\Tarifs\GrilleTarifaire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** 💰 Grille tarifaire : saisons et périodes, formules, prix par salle et options ; prix proposé au contrat. */
class GrilleTarifaireTest extends TestCase
{
    use RefreshDatabase;

    private Salle $farhet;

    private Salle $ellila;

    private Utilisateur $gerant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->farhet = Salle::factory()->create(['nom' => 'Farhet el Amor']);
        $this->ellila = Salle::factory()->create(['nom' => 'Ellila Ersi']);
        $this->gerant = Utilisateur::factory()->avecPermissions(['grille_tarifaire'])->create();
    }

    private function formule(string $nom): int
    {
        return (int) DB::table('tarif_formules')->where('nom', $nom)->value('id');
    }

    /** Haute saison du 01/07 au 31/08/2027 : Soirée 7000 (+ Cuisine 500) et Réception 1500 pour Farhet el Amor et Ellila Ersi. */
    private function hauteSaison(): int
    {
        $t = Livewire::actingAs($this->gerant)->test(Grille::class)->call('choisirOnglet', 'saisons')
            ->set('nouvelleSaison', ['nom' => 'Haute saison', 'couleur' => 'rouge'])->call('ajouterSaison')->assertHasNoErrors();
        $id = (int) DB::table('tarif_saisons')->where('nom', 'Haute saison')->value('id');
        $t->set('nouvellePeriode', ['saison' => (string) $id, 'debut' => '2027-08-31', 'fin' => '2027-07-01'])->call('ajouterPeriode')->assertHasErrors('nouvellePeriode.fin')
            ->set('nouvellePeriode', ['saison' => (string) $id, 'debut' => '2027-07-01', 'fin' => '2027-08-31'])->call('ajouterPeriode')->assertHasNoErrors()
            ->call('choisirOnglet', 'prix')->set('saisonPrix', $id)
            ->call('ouvrirLigne')->set('ligne.formule', (string) $this->formule('Soirée'))->set('ligne.salles', [(string) $this->farhet->id, (string) $this->ellila->id])
            ->set('ligne.prix', '7000')->set('ligne.options.0', '500')->call('enregistrerLigne')->assertHasNoErrors()
            ->call('ouvrirLigne')->set('ligne.formule', (string) $this->formule('Réception'))->set('ligne.salles', [(string) $this->farhet->id, (string) $this->ellila->id])
            ->set('ligne.prix', '1500')->call('enregistrerLigne')->assertHasNoErrors()
            // une salle n'a qu'un prix par formule dans une saison
            ->call('ouvrirLigne')->set('ligne.formule', (string) $this->formule('Soirée'))->set('ligne.salles', [(string) $this->ellila->id])
            ->set('ligne.prix', '6000')->call('enregistrerLigne')->assertHasErrors('ligne.salles');

        return $id;
    }

    public function test_formules_par_heure_de_depart_et_prix_sur_la_page_disponibilite(): void
    {
        DB::table('tarif_formules')->insert(['nom' => 'Déjeuner', 'heure_debut' => '12:00', 'heure_fin' => '15:00', 'ordre' => 99]);
        $this->assertSame(['Déjeuner', 'Réception', 'Soirée'], app(GrilleTarifaire::class)->formules()->pluck('nom')->all());
        Livewire::actingAs($this->gerant)->test(Grille::class)->call('choisirOnglet', 'formules')
            ->assertSeeHtmlInOrder(array_map(fn ($n) => 'wire:key="f-'.$this->formule($n).'"', ['Déjeuner', 'Réception', 'Soirée']));

        $this->hauteSaison();
        $accueil = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($accueil)->get(route('disponibilite', ['service' => 'salle', 'date' => '2027-07-15', 'debut' => '21:00', 'fin' => '23:59']))->assertOk()
            ->assertSee('Haute saison')->assertSeeInOrder(['Farhet el Amor', '7', 'Cuisine +'])->assertDontSee('Pas de prix dans la grille');
        // Hors saison : aucun prix affiché
        $this->actingAs($accueil)->get(route('disponibilite', ['service' => 'salle', 'date' => '2027-10-15', 'debut' => '21:00', 'fin' => '23:59']))->assertOk()
            ->assertDontSee('Haute saison')->assertDontSee('Cuisine +');
    }

    public function test_planning_d_une_formule_diner_debut_milieu_fin(): void
    {
        $soiree = $this->formule('Soirée'); // 21:00 → 23:59
        $t = Livewire::actingAs($this->gerant)->test(Grille::class)->call('choisirOnglet', 'formules')
            ->assertSee('Définir le planning')
            ->call('ouvrirEtapes', $soiree)->assertSee('Planning de la formule « Soirée »')
            // proposition : 4 étapes qui se partagent l'horaire
            ->assertSet('etapes', [
                ['nom' => 'Dîner', 'debut' => '21:00', 'fin' => '21:55'],
                ['nom' => 'Début de soirée', 'debut' => '21:55', 'fin' => '22:40'],
                ['nom' => 'Milieu de soirée', 'debut' => '22:40', 'fin' => '23:25'],
                ['nom' => 'Fin de soirée', 'debut' => '23:25', 'fin' => '23:59'],
            ])
            // hors de l'horaire de la formule, ou deux étapes en même temps : refusé
            ->set('etapes.0.debut', '20:00')->call('enregistrerEtapes')->assertHasErrors('etapes.0.fin')
            ->set('etapes.0.debut', '21:00')->set('etapes.1.debut', '21:30')->call('enregistrerEtapes')->assertHasErrors('etapes.1.debut')
            ->set('etapes.1.debut', '21:55')->call('retirerEtape', 3)->call('ajouterEtape')
            ->assertSet('etapes.3', ['nom' => '', 'debut' => '23:25', 'fin' => '23:55'])
            ->set('etapes.3.nom', 'Gâteau')->call('enregistrerEtapes')->assertHasNoErrors()
            ->assertSet('etapesPour', null)->assertSee('Modifier le planning');

        $this->assertSame(['Dîner', 'Début de soirée', 'Milieu de soirée', 'Gâteau'],
            DB::table('tarif_formule_etapes')->where('id_formule', $soiree)->orderBy('ordre')->pluck('nom')->all());

        // repris dans le planning d'une soirée vendue avec cette formule (même horaire, puis horaire plus long)
        $c = Reservation::factory()->create(['heure_debut' => '21:00:00', 'heure_fin' => '23:59:00']);
        $salle = app(PlanningSoiree::class)->pour($c)['lignes'][0];
        $this->assertSame(['Dîner', 'Début de soirée', 'Milieu de soirée', 'Gâteau'], array_column($salle['blocs'], 'titre'));
        $this->assertSame(21 * 60, $salle['blocs'][0]['debut']);

        $c->update(['heure_debut' => '20:00:00', 'heure_fin' => '01:00:00']);
        $blocs = app(PlanningSoiree::class)->pour($c->fresh())['lignes'][0]['blocs'];
        $this->assertSame([20 * 60, 25 * 60 - 5], [$blocs[0]['debut'], $blocs[3]['fin']]); // étiré sur 20:00 → 01:00

        // seul le gérant de la grille modifie le planning
        $vendeur = Utilisateur::factory()->avecPermissions(['salle'])->create();
        Livewire::actingAs($vendeur)->test(Grille::class)->call('ouvrirEtapes', $soiree)->assertForbidden();
    }

    public function test_choisir_une_formule_sur_la_page_disponibilite(): void
    {
        $accueil = Utilisateur::factory()->avecPermissions(['salle', 'limousine'])->create();
        Livewire::actingAs($accueil)->test(Page::class, ['service' => 'salle'])
            ->assertSeeInOrder(['Réception', 'Soirée'])
            ->call('choisirFormule', $this->formule('Réception'))->assertSet('debut', '16:00')->assertSet('fin', '19:00')
            // heures libres ensuite
            ->set('fin', '20:30')->assertSet('debut', '16:00')
            ->call('choisirService', 'limousine')->assertDontSee('Réception');
    }

    public function test_acces(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions(['crm'])->create())->get(route('tarifs.grille'))->assertForbidden();
        // L'équipe des salles consulte, sans modifier
        $salle = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($salle)->get(route('tarifs.grille'))->assertOk()->assertSee('Date de l');
        Livewire::actingAs($salle)->test(Grille::class)->call('choisirOnglet', 'prix')->assertForbidden();
        Livewire::actingAs($salle)->test(Grille::class)->call('supprimerSaison', 1)->assertForbidden();
    }

    public function test_prix_selon_la_saison_la_formule_et_les_options(): void
    {
        $this->hauteSaison();
        $g = app(GrilleTarifaire::class);

        $this->assertSame('Réception', $g->formulePour('16:00', '19:00')->nom);
        $this->assertSame('Soirée', $g->formulePour('20:30', '23:59')->nom);
        $this->assertNull($g->formulePour('08:00', '10:00'));

        $p = $g->prix($this->farhet->id, '2027-07-15', $this->formule('Soirée'), ['Cuisine', 'Hommes / Femmes séparés']);
        $this->assertSame(['Haute saison', 7000.0, ['Cuisine' => 500.0], ['Hommes / Femmes séparés'], 7500.0],
            [$p['saison']->nom, $p['prix'], $p['options'], $p['sans_prix'], $p['total']]);
        $this->assertSame(1500.0, $g->prix($this->ellila->id, '2027-08-31', $this->formule('Réception'))['total']);
        $this->assertNull($g->prix($this->farhet->id, '2027-09-01', $this->formule('Soirée'))); // hors saison

        // Une période plus courte à l'intérieur l'emporte
        $fetes = DB::table('tarif_saisons')->insertGetId(['nom' => 'Aïd', 'couleur' => 'vert']);
        DB::table('tarif_periodes')->insert(['id_saison' => $fetes, 'date_debut' => '2027-07-10', 'date_fin' => '2027-07-12']);
        $this->assertSame('Aïd', $g->saison('2027-07-11')->nom);
        $this->assertSame('Haute saison', $g->saison('2027-07-13')->nom);

        // La page de consultation montre les prix de la date
        Livewire::actingAs($this->gerant)->test(Grille::class)->set('date', '2027-07-20')
            ->assertSee('Haute saison')->assertSee('7 000,000')->assertSee('Cuisine')->assertSee('1 500,000');
    }

    public function test_calendrier_annuel_et_choix_d_une_periode_en_deux_clics(): void
    {
        $haute = $this->hauteSaison();
        $aid = DB::table('tarif_saisons')->insertGetId(['nom' => 'Après l\'Aïd', 'couleur' => 'vert']);
        DB::table('tarif_periodes')->insert(['id_saison' => $aid, 'date_debut' => '2027-07-10', 'date_fin' => '2027-07-12']);

        $cal = app(GrilleTarifaire::class)->calendrier(2027);
        $this->assertSame(62 + 0, count($cal)); // juillet + août, l'Aïd est à l'intérieur
        $this->assertSame(["Après l'Aïd", 'Haute saison', 'Haute saison'], [$cal['2027-07-11']->nom, $cal['2027-07-13']->nom, $cal['2027-08-31']->nom]);
        $this->assertArrayNotHasKey('2027-09-01', $cal);
        $this->assertSame([], app(GrilleTarifaire::class)->calendrier(2026));

        Livewire::actingAs($this->gerant)->test(Grille::class)->call('choisirOnglet', 'saisons')->set('annee', 2027)
            ->assertSee('juillet')->assertSee('Haute saison')
            ->call('choisirJour', '2027-12-20')->call('choisirJour', '2027-12-31')
            ->assertSet('nouvellePeriode.debut', '2027-12-20')->assertSet('nouvellePeriode.fin', '2027-12-31')
            ->call('choisirJour', '2027-12-01')->assertSet('nouvellePeriode.debut', '2027-12-01')->assertSet('nouvellePeriode.fin', '')
            ->call('changerAnnee', 1)->assertSet('annee', 2028);
        $this->assertNotNull($haute);
    }

    public function test_copier_les_periodes_sur_l_annee_suivante_et_les_prix(): void
    {
        $haute = $this->hauteSaison();
        $t = Livewire::actingAs($this->gerant)->test(Grille::class)->call('choisirOnglet', 'saisons')->call('copierAnnee', 2027)->call('copierAnnee', 2027);
        $this->assertSame(2, DB::table('tarif_periodes')->where('id_saison', $haute)->count());
        $this->assertTrue(DB::table('tarif_periodes')->where('date_debut', '2028-07-01')->where('date_fin', '2028-08-31')->exists());

        $t->set('nouvelleSaison', ['nom' => 'Basse saison', 'couleur' => 'bleu'])->call('ajouterSaison');
        $basse = (int) DB::table('tarif_saisons')->where('nom', 'Basse saison')->value('id');
        $t->call('choisirOnglet', 'prix')->set('saisonPrix', $basse)->set('copierDepuis', (string) $haute)->call('copierPrix');
        $this->assertSame(2, DB::table('tarif_lignes')->where('id_saison', $basse)->count());
        $this->assertSame(4, DB::table('tarif_ligne_salle')->join('tarif_lignes', 'tarif_lignes.id', '=', 'tarif_ligne_salle.id_ligne')->where('id_saison', $basse)->count());
    }

    public function test_prix_propose_au_nouveau_contrat(): void
    {
        $this->hauteSaison();
        $accueil = Utilisateur::factory()->avecPermissions(['salle'])->create();
        Livewire::actingAs($accueil)->withQueryParams(['type' => 'contrat', 'date' => '2027-07-15'])->test(NouveauContrat::class)
            ->set('heure_debut', '21:00')->set('heure_fin', '23:59')->call('chercher')->call('choisirSalle', $this->farhet->id)
            ->assertSee('Prix de la grille : 7 000,000')
            ->set('options', ['Cuisine'])->assertSee('Prix de la grille : 7 500,000')
            ->call('appliquerPrixConseille')->assertSet('prix_total', '7500');
    }
}
