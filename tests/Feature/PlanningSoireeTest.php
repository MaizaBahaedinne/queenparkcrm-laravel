<?php

namespace Tests\Feature;

use App\Livewire\Salles\Distribution;
use App\Livewire\Serveur\Soiree;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\JourJ\JourJService;
use App\Services\Salles\PlanningSoiree;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PlanningSoireeTest extends TestCase
{
    use RefreshDatabase;

    private function soiree(): Reservation
    {
        $c = Reservation::factory()->le(today()->toDateString())->create(['noms_maries' => 'Sami & Rim', 'heure_debut' => '20:00:00', 'heure_fin' => '02:00:00']);
        $troupe = Reservation::factory()->service('troupe', $c)->le(today()->toDateString())->create(['heure_debut' => '20:30:00', 'heure_fin' => '00:00:00',
            'options_choisies' => json_encode(['musiciens' => 8, 'chanteurs' => ['Wael']])]);
        DB::table('programmes_scene')->insert([
            ['id_reservation' => $troupe->id, 'ordre' => 1, 'type' => 'entree', 'nom' => null, 'heure_debut' => '20:30:00', 'duree' => 45],
            ['id_reservation' => $troupe->id, 'ordre' => 2, 'type' => 'chanteur', 'nom' => 'Wael', 'heure_debut' => '21:15:00', 'duree' => 45],
            ['id_reservation' => $troupe->id, 'ordre' => 3, 'type' => 'cloture', 'nom' => null, 'heure_debut' => '23:45:00', 'duree' => 15],
        ]);
        Reservation::factory()->service('prestation', $c)->le(today()->toDateString())->create(['heure_debut' => '22:30:00', 'heure_fin' => '00:00:00',
            'options_choisies' => json_encode(['artiste' => 'Dj Nour'])]);
        Reservation::factory()->service('limousine', $c)->le(today()->toDateString())->create(['heure_debut' => '19:00:00', 'heure_fin' => '19:45:00',
            'options_choisies' => json_encode(['voiture' => 'Rolls', 'a_retour' => true, 'lieu_retour' => 'Hôtel', 'heure_transfert' => '01:30', 'itineraire' => ['aller_minutes' => 50, 'retour_minutes' => 40]])]);
        Reservation::factory()->service('photographe', $c)->le(today()->toDateString())->annulee()->create();

        return $c;
    }

    public function test_le_planning_rassemble_tous_les_services_de_la_soiree(): void
    {
        $p = app(PlanningSoiree::class)->pour($this->soiree());

        $this->assertSame(['salle', 'limousine', 'troupe', 'prestation'], array_column($p['lignes'], 'service')); // photographe annulé : absent
        $this->assertSame(19 * 60, $p['debut']);
        $this->assertSame(27 * 60, $p['fin']); // retour des mariés 01:30 + 40 min estimées → arrondi à 03:00 (nuit de la soirée)

        $lignes = collect($p['lignes'])->keyBy('service');
        $this->assertSame(['Dîner', 'Début de soirée', 'Milieu de soirée', 'Fin de soirée'], array_column($lignes['salle']['blocs'], 'titre')); // phases par défaut
        $this->assertSame([20 * 60, 26 * 60], [$lignes['salle']['blocs'][0]['debut'], $lignes['salle']['blocs'][3]['fin']]);
        $this->assertSame(['Entrée', 'Wael', 'Clôture'], array_column($lignes['troupe']['blocs'], 'titre'));
        $this->assertSame('8 musiciens · Wael', $lignes['troupe']['detail']);
        $this->assertSame(['Dj Nour', true, 22 * 60 + 30 + 45], [$lignes['prestation']['blocs'][0]['titre'], $lignes['prestation']['blocs'][0]['approx'], $lignes['prestation']['blocs'][0]['fin']]);
        $this->assertSame(['Cortège', 'Retour des mariés'], array_column($lignes['limousine']['blocs'], 'titre'));
        // fin estimée d'après l'itinéraire : 19:00 + 50 min, 01:30 + 40 min
        $this->assertSame([['19:00', '19:50', true], ['01:30', '02:10', true]], array_map(fn ($b) => [PlanningSoiree::heure($b['debut']), PlanningSoiree::heure($b['fin']), $b['estime'] ?? false], $lignes['limousine']['blocs']));
        $this->assertSame('01:30', PlanningSoiree::heure($lignes['limousine']['blocs'][1]['debut']));
    }

    public function test_le_planning_est_sur_la_fiche_contrat_et_dans_l_espace_salle(): void
    {
        $c = $this->soiree();
        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($admin)->get(route('contrats.fiche', $c))->assertOk()
            ->assertSeeInOrder(['Historique des modifications', 'Planning de la soirée', 'Cortège', 'Entrée', 'Wael', 'Dj Nour', 'Retour des mariés']);

        $u = Utilisateur::factory()->serveur()->create(['nom' => 'moez']);
        DB::table('serveurs')->insert(['nom' => 'moez', 'type_employe' => 'serveur', 'type_acces' => 'permanent', 'id_utilisateur' => $u->id]);
        Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $c])
            ->assertSee('Planning de la soirée')->assertSee('Retour des mariés')->assertSee('Dj Nour')->assertSee('19:00 → 02:10', false)->assertSee('Cortège · fin ≈ 19:50');
    }

    public function test_la_distribution_des_entrees_par_phase_avec_etapes_en_parallele(): void
    {
        $c = $this->soiree(); // 20:00 → 02:00, formule sans étapes : 4 phases par défaut
        $e = fn ($q, $n, $m = '') => DB::table('reservation_entrees')->insertGetId(['id_reservation' => $c->id, 'quantite' => $q, 'nature' => $n, 'moment' => $m]);
        [$jus, $gateaux, $eau, $chocolat, $fruits] = [$e('40', 'Jus'), $e('2', 'Gâteaux', 'Dîner'), $e('30', "Bouteilles d'eau"), $e('5', 'Boîtes de chocolat'), $e('3', 'Plateaux de fruits')];

        $this->assertSame([['Dîner', '20:00', '21:50'], ['Début de soirée', '21:50', '23:20'], ['Milieu de soirée', '23:20', '00:50'], ['Fin de soirée', '00:50', '02:00']],
            array_map(fn ($p) => [$p['nom'], PlanningSoiree::heure($p['debut']), PlanningSoiree::heure($p['fin'])], app(PlanningSoiree::class)->phases($c)));

        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();
        Livewire::actingAs($admin)->test(Distribution::class, ['contratId' => $c->id])
            ->assertSee('0 / 5 entrées prévues')
            // proposition : l'entrée dont le moment porte le nom d'une phase y est déjà
            ->call('ouvrir')->assertSet('plan.0', [[['entree' => (string) $gateaux, 'quantite' => '']]])
            // dîner : 1) les jus, 2) l'eau et 1 gâteau en même temps ; fin de soirée : le chocolat
            ->call('ajouterEtape', 0)->assertSet('plan.0.1', [['entree' => (string) $jus, 'quantite' => '']])
            ->call('deplacer', 0, 1, -1)->assertSet('plan.0.0.0.entree', (string) $jus)
            ->call('ajouterParallele', 0, 1)->assertSet('plan.0.1.1.entree', (string) $eau)
            ->call('deplacer', 0, 1, 1) // rien en dessous : sans effet
            ->set('plan.0.1.0.quantite', '1')
            ->call('ajouterEtape', 3)->set('plan.3.0.0.entree', (string) $chocolat)
            ->call('ajouterEtape', 2)->call('retirer', 2, 0, 0)->assertSet('plan.2', [])
            ->call('enregistrer')->assertHasNoErrors()->assertSet('ouvert', false)
            ->assertSee('Distribution des entrées enregistrée.')->assertSee('4 / 5 entrées prévues')->assertDispatched('distribution-modifiee');

        $entrees = collect(app(PlanningSoiree::class)->pour($c)['lignes'])->firstWhere('service', 'entrees');
        $this->assertSame([
            ['20:00', '20:55', '40 Jus', 0], ['20:55', '21:50', '1 Gâteaux', 0], ['20:55', '21:50', "30 Bouteilles d'eau", 1], ['00:50', '02:00', '5 Boîtes de chocolat', 0],
        ], array_map(fn ($b) => [PlanningSoiree::heure($b['debut']), PlanningSoiree::heure($b['fin']), $b['titre'], $b['piste']], $entrees['blocs']));
        $this->assertSame(2, $entrees['pistes']);
        $this->assertSame(['3 Plateaux de fruits'], $entrees['sans_heure']);

        $this->actingAs($admin)->get(route('contrats.fiche', $c))->assertOk()
            ->assertSee('1 Gâteaux')->assertSee('distribution, dîner')->assertSee('Entrées pas encore prévues dans la distribution')->assertSee('3 Plateaux de fruits');

        // une entrée retirée de la liste sort de la distribution
        app(JourJService::class)->enregistrerEntrees($c, DB::table('reservation_entrees')->where('id', '!=', $jus)->get()->map(fn ($x) => (array) $x)->all(), $admin);
        $this->assertSame(0, DB::table('reservation_distributions')->where('id_entree', $jus)->count());
        $this->assertSame(3, DB::table('reservation_distributions')->where('id_reservation', $c->id)->count());
        unset($fruits);
    }

    public function test_le_chef_des_serveurs_organise_la_distribution_pas_les_autres(): void
    {
        $c = $this->soiree();
        DB::table('reservation_entrees')->insert(['id_reservation' => $c->id, 'quantite' => '40', 'nature' => 'Jus']);
        $compte = function (string $nom, string $acces) use ($c) {
            $u = Utilisateur::factory()->serveur()->create(['nom' => $nom]);
            $id = DB::table('serveurs')->insertGetId(['nom' => $nom, 'type_employe' => 'serveur', 'poste' => 'serveur', 'type_acces' => $acces, 'id_utilisateur' => $u->id]);
            DB::table('reservation_serveurs')->insert(['id_reservation' => $c->id, 'id_serveur' => $id]);

            return $u;
        };
        $chef = $compte('moez', 'permanent');
        $karim = $compte('karim', 'affecte');

        Livewire::actingAs($chef)->test(Soiree::class, ['reservation' => $c])->assertSee('Organiser la distribution');
        Livewire::actingAs($chef)->test(Distribution::class, ['contratId' => $c->id])->call('ouvrir')->assertSet('ouvert', true);
        Livewire::actingAs($karim)->test(Soiree::class, ['reservation' => $c])->assertSee('Distribution des entrées du couple')->assertDontSee('Organiser la distribution');
        Livewire::actingAs($karim)->test(Distribution::class, ['contratId' => $c->id])->call('ouvrir')->assertForbidden();
        $troupe = Utilisateur::factory()->avecPermissions(['troupe'])->create();
        Livewire::actingAs($troupe)->test(Distribution::class, ['contratId' => $c->id])->call('ouvrir')->assertForbidden();
    }

    public function test_sans_horaires(): void
    {
        $c = Reservation::factory()->le(today()->toDateString())->create(['heure_debut' => '00:00:00', 'heure_fin' => '00:00:00']);
        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();

        $this->actingAs($admin)->get(route('contrats.fiche', $c))->assertOk()->assertSee("Pas encore d'horaires pour cette soirée.", false);
    }
}
