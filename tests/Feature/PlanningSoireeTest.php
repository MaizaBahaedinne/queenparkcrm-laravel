<?php

namespace Tests\Feature;

use App\Livewire\Salles\Distribution;
use App\Livewire\Serveur\Soiree;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\JourJ\JourJService;
use App\Services\Salles\PlanningSoiree;
use App\Services\Tarifs\GrilleTarifaire;
use App\Support\CorrecteurEntrees;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PlanningSoireeTest extends TestCase
{
    use RefreshDatabase;

    private function soiree(): Reservation
    {
        // la formule « Soirée » (21:00 → 23:59) avec ses 4 étapes : dîner, début, milieu, fin de soirée
        $soiree = (int) DB::table('tarif_formules')->where('nom', 'Soirée')->value('id');
        foreach (GrilleTarifaire::propositionEtapes('21:00', '23:59') as $i => $e) {
            DB::table('tarif_formule_etapes')->insert(['id_formule' => $soiree, 'ordre' => $i + 1, 'nom' => $e['nom'], 'heure_debut' => $e['debut'], 'heure_fin' => $e['fin']]);
        }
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

    public function test_entrees_et_distribution_dans_une_seule_fenetre(): void
    {
        $c = $this->soiree(); // 20:00 → 02:00, formule sans étapes : 4 phases par défaut
        $e = fn ($q, $n, $m) => DB::table('reservation_entrees')->insertGetId(['id_reservation' => $c->id, 'quantite' => $q, 'nature' => $n, 'moment' => $m]);
        $gateaux = $e('2', 'Gâteaux', 'Dîner (عشاء)'); // ancien moment des serveurs : reconnu
        $fruits = $e('3', 'Plateaux de fruits', 'Dessert');  // ne correspond à aucune phase

        $this->assertSame([['Dîner', '20:00', '21:50'], ['Début de soirée', '21:50', '23:20'], ['Milieu de soirée', '23:20', '00:50'], ['Fin de soirée', '00:50', '02:00']],
            array_map(fn ($p) => [$p['nom'], PlanningSoiree::heure($p['debut']), PlanningSoiree::heure($p['fin'])], app(PlanningSoiree::class)->phases($c)));

        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();
        Livewire::actingAs($admin)->test(Distribution::class, ['contratId' => $c->id])
            ->assertSee('2 entrées · 1 placée dans la soirée')->assertSee('1 sans moment')
            ->call('ouvrir')
            ->assertSet('plan.0', [[['id' => (string) $gateaux, 'quantite' => '2', 'nature' => 'Gâteaux']]])
            ->assertSet('aPlacer', [['id' => (string) $fruits, 'quantite' => '3', 'nature' => 'Plateaux de fruits', 'moment' => 'Dessert']])
            // dîner : 1) les jus (nouvelle entrée, servie en premier), 2) les gâteaux et l'eau en même temps
            ->call('ajouterEtape', 0)->set('plan.0.1.0.quantite', '40')->set('plan.0.1.0.nature', 'Jus')
            ->call('deplacer', 0, 1, -1)->assertSet('plan.0.0.0.nature', 'Jus')
            ->call('ajouterParallele', 0, 1)->set('plan.0.1.1.quantite', '30')->set('plan.0.1.1.nature', "Bouteilles d'eau")
            // fin de soirée : le chocolat, puis les fruits (placés au milieu puis changés de moment)
            ->call('ajouterEtape', 3)->set('plan.3.0.0.quantite', '5')
            ->call('enregistrer')->assertHasErrors('plan.3.0.0.nature')
            ->set('plan.3.0.0.nature', 'Boîtes de chocolat')
            ->call('placer', 0, 2)->assertSet('aPlacer', [])->assertSet('plan.2.0.0.nature', 'Plateaux de fruits')
            ->call('changerPhase', 2, 0, 0, 3)->assertSet('plan.2', [])->assertSet('plan.3.1.0.nature', 'Plateaux de fruits')
            ->call('enregistrer')->assertHasNoErrors()->assertSet('ouvert', false)
            ->assertSee('Entrées et distribution enregistrées.')->assertSee('5 entrées · 5 placées')->assertDispatched('distribution-modifiee');

        $moments = DB::table('reservation_entrees')->where('id_reservation', $c->id)->pluck('moment', 'nature')->all();
        $this->assertSame(['Gâteaux' => 'Dîner', 'Plateaux de fruits' => 'Fin de soirée', 'Jus' => 'Dîner', "Bouteilles d'eau" => 'Dîner', 'Boîtes de chocolat' => 'Fin de soirée'], $moments);

        $bloc = fn () => array_map(fn ($b) => [PlanningSoiree::heure($b['debut']), PlanningSoiree::heure($b['fin']), $b['titre'], $b['piste']],
            collect(app(PlanningSoiree::class)->pour($c)['lignes'])->firstWhere('service', 'entrees')['blocs']);
        $this->assertSame([
            ['20:00', '20:55', '40 Jus', 0], ['20:55', '21:50', '2 Gâteaux', 0], ['20:55', '21:50', "30 Bouteilles d'eau", 1],
            ['00:50', '01:25', '5 Boîtes de chocolat', 0], ['01:25', '02:00', '3 Plateaux de fruits', 0],
        ], $bloc());

        // un serveur ajoute une entrée avec son moment : elle est dans le planning, sans rien refaire
        app(JourJService::class)->ajouterEntrees($c, [['quantite' => '10', 'nature' => 'Coca', 'moment' => 'Milieu de soirée']], $admin);
        $this->assertContains(['23:20', '00:50', '10 Coca', 0], $bloc());

        // l'administration retire une entrée : elle disparaît aussi de la distribution
        Livewire::actingAs($admin)->test(Distribution::class, ['contratId' => $c->id])->call('ouvrir')->call('retirer', 0, 0, 0)->call('enregistrer')->assertHasNoErrors();
        $this->assertFalse(DB::table('reservation_entrees')->where('id_reservation', $c->id)->where('nature', 'Jus')->exists());
        $this->assertSame(5, DB::table('reservation_distributions')->where('id_reservation', $c->id)->count());

        $this->actingAs($admin)->get(route('contrats.fiche', $c))->assertOk()
            ->assertSee('Entrées du couple & distribution', false)->assertSee('distribution, dîner')->assertSee('10 Coca');
    }

    public function test_le_chef_des_serveurs_ajoute_et_place_les_entrees_sans_modifier_les_autres(): void
    {
        $c = $this->soiree();
        $jus = DB::table('reservation_entrees')->insertGetId(['id_reservation' => $c->id, 'quantite' => '40', 'nature' => 'Jus', 'moment' => 'Dîner']);
        $compte = function (string $nom, string $acces) use ($c) {
            $u = Utilisateur::factory()->serveur()->create(['nom' => $nom]);
            $id = DB::table('serveurs')->insertGetId(['nom' => $nom, 'type_employe' => 'serveur', 'poste' => 'serveur', 'type_acces' => $acces, 'id_utilisateur' => $u->id]);
            DB::table('reservation_serveurs')->insert(['id_reservation' => $c->id, 'id_serveur' => $id]);

            return $u;
        };
        $chef = $compte('moez', 'permanent');
        $karim = $compte('karim', 'affecte');

        Livewire::actingAs($chef)->test(Soiree::class, ['reservation' => $c])->assertSee('Entrées du couple & distribution', false);
        Livewire::actingAs($chef)->test(Distribution::class, ['contratId' => $c->id])->assertSeeHtml('wire:click="ouvrir"');
        Livewire::actingAs($chef)->test(Distribution::class, ['contratId' => $c->id])->call('ouvrir')
            ->set('plan.0.0.0.nature', 'Coca')     // entrée déjà notée : pas modifiable par le chef
            ->call('retirer', 0, 0, 0)->assertSet('plan.0.0.0.id', (string) $jus)
            ->call('changerPhase', 0, 0, 0, 1)      // mais il peut la déplacer
            ->call('ajouterEtape', 3)->set('plan.3.0.0.quantite', '5')->set('plan.3.0.0.nature', 'Chocolat')
            ->call('enregistrer')->assertHasNoErrors();
        $this->assertSame(['Jus' => 'Début de soirée', 'Chocolat' => 'Fin de soirée'],
            DB::table('reservation_entrees')->where('id_reservation', $c->id)->pluck('moment', 'nature')->all());

        Livewire::actingAs($karim)->test(Soiree::class, ['reservation' => $c])->assertSee('Entrées du couple & distribution', false);
        Livewire::actingAs($karim)->test(Distribution::class, ['contratId' => $c->id])->assertDontSeeHtml('wire:click="ouvrir"');
        Livewire::actingAs($karim)->test(Distribution::class, ['contratId' => $c->id])->call('ouvrir')->assertForbidden();
        $troupe = Utilisateur::factory()->avecPermissions(['troupe'])->create();
        Livewire::actingAs($troupe)->test(Distribution::class, ['contratId' => $c->id])->call('ouvrir')->assertForbidden();
    }

    public function test_chaque_contrat_prend_les_phases_de_sa_formule_sans_rien_inventer(): void
    {
        $phases = fn (string $d, string $f) => array_map(fn ($p) => [$p['nom'], PlanningSoiree::heure($p['debut']), PlanningSoiree::heure($p['fin'])],
            app(PlanningSoiree::class)->phases(Reservation::factory()->create(['heure_debut' => $d, 'heure_fin' => $f])));

        // formules sans étapes : une seule phase, au nom de la formule (pas de « dîner » inventé)
        $this->assertSame([['Soirée', '19:00', '23:30']], $phases('19:00:00', '23:30:00'));
        $this->assertSame([['Réception', '16:00', '19:00']], $phases('16:00:00', '19:00:00'));
        // aucun horaire de formule ne touche 10:00 → 14:00
        $this->assertSame([['Événement', '10:00', '14:00']], $phases('10:00:00', '14:00:00'));

        // la réception reçoit ses propres étapes ; la soirée n'en profite pas
        $reception = (int) DB::table('tarif_formules')->where('nom', 'Réception')->value('id');
        DB::table('tarif_formule_etapes')->insert([
            ['id_formule' => $reception, 'ordre' => 1, 'nom' => 'Accueil des invités', 'heure_debut' => '16:00', 'heure_fin' => '17:00'],
            ['id_formule' => $reception, 'ordre' => 2, 'nom' => 'Gâteau', 'heure_debut' => '17:00', 'heure_fin' => '19:00'],
        ]);
        $this->assertSame([['Accueil des invités', '16:00', '17:00'], ['Gâteau', '17:00', '19:00']], $phases('16:00:00', '19:00:00'));
        $this->assertSame([['Soirée', '19:00', '23:30']], $phases('19:00:00', '23:30:00'));

        $c = Reservation::factory()->create(['heure_debut' => '16:00:00', 'heure_fin' => '19:00:00']);
        $this->assertStringContainsString('formule Réception', app(PlanningSoiree::class)->pour($c)['lignes'][0]['detail']);
    }

    public function test_sans_horaires(): void
    {
        $c = Reservation::factory()->le(today()->toDateString())->create(['heure_debut' => '00:00:00', 'heure_fin' => '00:00:00']);
        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();

        $this->actingAs($admin)->get(route('contrats.fiche', $c))->assertOk()->assertSee("Pas encore d'horaires pour cette soirée.", false);
    }

    public function test_l_aiguille_du_temps_connait_la_date_de_la_soiree(): void
    {
        $c = $this->soiree();
        $this->assertSame(today()->toDateString(), app(PlanningSoiree::class)->pour($c)['date']);
        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($admin)->get(route('contrats.fiche', $c))->assertOk()->assertSee('part >= 0 && part <= 1', false);
    }

    public function test_le_correcteur_reconnait_les_entrees_mal_ecrites(): void
    {
        foreach (['gato' => 'Gâteau', 'GATEAUX' => 'Gâteau', '3asir' => 'Jus', 'عصير' => 'Jus', 'bouteil d o' => "Bouteilles d'eau",
            'gazouz' => 'Boissons gazeuses', 'chocola' => 'Chocolat', 'plato fruit' => 'Plateaux de fruits', 'baklewa' => 'Baklawa', 'pies montee' => 'Pièce montée'] as $faute => $juste) {
            $r = CorrecteurEntrees::corriger($faute);
            $this->assertSame([$juste, true], [$r['texte'], $r['corrige']], $faute);
        }
        $this->assertSame(['texte' => 'Jus', 'corrige' => false, 'suggestions' => []], CorrecteurEntrees::corriger('  jus '));
        $this->assertSame("Jus d'orange", CorrecteurEntrees::corriger('jus d orange')['texte']);
        // pas sûr : on propose sans toucher au texte
        $this->assertSame(['texte' => 'Plato de gato', 'corrige' => false, 'suggestions' => ['Plateau de gâteau']], CorrecteurEntrees::corriger('plato de gato'));
        // inconnu : seulement nettoyé
        $this->assertSame(['texte' => 'Cartons de lait', 'corrige' => false, 'suggestions' => []], CorrecteurEntrees::corriger('cartons   de lait'));
    }

    public function test_l_aide_d_ecriture_dans_la_distribution_et_chez_les_serveurs(): void
    {
        $c = $this->soiree();
        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();
        Livewire::actingAs($admin)->test(Distribution::class, ['contratId' => $c->id])->call('ouvrir')
            ->call('ajouterEtape', 0)->set('plan.0.0.0.nature', '40 3asir')->call('aiderNature', 'plan.0.0.0.nature')
            ->assertSet('plan.0.0.0.nature', 'Jus')->assertSet('plan.0.0.0.quantite', '40')
            ->assertSee('vous aviez écrit « 3asir »', false)
            ->call('annulerCorrection', 'plan.0.0.0.nature')->assertSet('plan.0.0.0.nature', '3asir')->assertSet('aides', [])
            ->set('plan.0.0.0.nature', 'plato de gato')->call('aiderNature', 'plan.0.0.0.nature')->assertSee('Vouliez-vous dire')
            ->call('choisirSuggestion', 'plan.0.0.0.nature', 'Plateau de gâteau')->assertSet('plan.0.0.0.nature', 'Plateau de gâteau')
            ->call('aiderNature', 'contratId')->assertSet('contratId', $c->id)   // seuls les champs « nature » sont touchés
            ->call('enregistrer')->assertHasNoErrors();
        $this->assertTrue(DB::table('reservation_entrees')->where('id_reservation', $c->id)->where('nature', 'Plateau de gâteau')->where('quantite', '40')->exists());

        $u = Utilisateur::factory()->serveur()->create(['nom' => 'moez']);
        $id = DB::table('serveurs')->insertGetId(['nom' => 'moez', 'type_employe' => 'serveur', 'poste' => 'serveur', 'type_acces' => 'permanent', 'id_utilisateur' => $u->id]);
        DB::table('reservation_serveurs')->insert(['id_reservation' => $c->id, 'id_serveur' => $id]);
        Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $c])->call('ouvrir', 'entrees')
            ->set('lignes.0.nature', 'gato')->call('aiderNature', 'lignes.0.nature')->assertSet('lignes.0.nature', 'Gâteau')
            ->assertSee('natures-entrees');
    }

    public function test_une_fin_egale_au_debut_n_est_pas_une_duree_de_24_h(): void
    {
        $c = Reservation::factory()->le(today()->toDateString())->create(['heure_debut' => '20:00:00', 'heure_fin' => '23:00:00']);
        Reservation::factory()->service('limousine', $c)->le(today()->toDateString())->create(['heure_debut' => '19:00:00', 'heure_fin' => '19:00:00',
            'options_choisies' => json_encode(['voiture' => 'X', 'destinations' => ['Maison'], 'arrivee' => ''])]);

        $p = app(PlanningSoiree::class)->pour($c);
        $this->assertSame([19 * 60, 23 * 60], [$p['debut'], $p['fin']]);
        $cortege = collect($p['lignes'])->firstWhere('service', 'limousine')['blocs'][0];
        $this->assertSame(19 * 60 + PlanningSoiree::DUREE_DEFAUT, $cortege['fin']);
    }
}
