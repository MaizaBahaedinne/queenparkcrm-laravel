<?php

namespace Tests\Feature;

use App\Livewire\Serveur\Soiree;
use App\Models\Reservation;
use App\Models\Utilisateur;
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
            'options_choisies' => json_encode(['voiture' => 'Rolls', 'a_retour' => true, 'lieu_retour' => 'Hôtel', 'heure_transfert' => '01:30'])]);
        Reservation::factory()->service('photographe', $c)->le(today()->toDateString())->annulee()->create();

        return $c;
    }

    public function test_le_planning_rassemble_tous_les_services_de_la_soiree(): void
    {
        $p = app(PlanningSoiree::class)->pour($this->soiree());

        $this->assertSame(['salle', 'limousine', 'troupe', 'prestation'], array_column($p['lignes'], 'service')); // photographe annulé : absent
        $this->assertSame(19 * 60, $p['debut']);
        $this->assertSame(27 * 60, $p['fin']); // retour des mariés 01:30 + 45 min → 03:00 (nuit de la soirée)

        $lignes = collect($p['lignes'])->keyBy('service');
        $this->assertSame([20 * 60, 26 * 60], [$lignes['salle']['blocs'][0]['debut'], $lignes['salle']['blocs'][0]['fin']]);
        $this->assertSame(['Entrée', 'Wael', 'Clôture'], array_column($lignes['troupe']['blocs'], 'titre'));
        $this->assertSame('8 musiciens · Wael', $lignes['troupe']['detail']);
        $this->assertSame(['Dj Nour', true, 22 * 60 + 30 + 45], [$lignes['prestation']['blocs'][0]['titre'], $lignes['prestation']['blocs'][0]['approx'], $lignes['prestation']['blocs'][0]['fin']]);
        $this->assertSame(['Cortège', 'Retour des mariés'], array_column($lignes['limousine']['blocs'], 'titre'));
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
            ->assertSee('Planning de la soirée')->assertSee('Retour des mariés')->assertSee('Dj Nour')->assertSee('19:00 → 02:15', false);
    }

    public function test_les_entrees_du_couple_sont_placees_a_leur_moment(): void
    {
        $c = $this->soiree(); // 20:00 → 02:00, formule sans étapes : dîner compté sur les premiers 40 %
        $e = fn ($q, $n, $m) => ['id_reservation' => $c->id, 'quantite' => $q, 'nature' => $n, 'moment' => $m];
        DB::table('reservation_entrees')->insert([
            $e('40', 'Jus', 'Accueil'), $e('2', 'Gâteaux', 'Dessert'), $e('30', 'Bouteilles d\'eau', 'Plat'), $e('10', 'Coca', 'Plat'),
            $e('5', 'Boîtes de chocolat', 'Fin de soirée'), $e('3', 'Plateaux de fruits', ''),
        ]);

        $p = app(PlanningSoiree::class)->pour($c);
        $entrees = collect($p['lignes'])->firstWhere('service', 'entrees');
        $this->assertSame([
            ['20:00', '40 Jus'], ['21:00', "30 Bouteilles d'eau · 10 Coca"], ['22:05', '2 Gâteaux'], ['01:30', '5 Boîtes de chocolat'],
        ], array_map(fn ($b) => [PlanningSoiree::heure($b['debut']), $b['titre']], $entrees['blocs']));
        $this->assertSame(['3 Plateaux de fruits'], $entrees['sans_heure']);

        // le moment qui porte le nom d'une étape de la formule se place sur cette étape
        $soiree = (int) DB::table('tarif_formules')->where('nom', 'Soirée')->value('id');
        DB::table('tarif_formule_etapes')->insert(['id_formule' => $soiree, 'ordre' => 1, 'nom' => 'Fin de soirée', 'heure_debut' => '23:00', 'heure_fin' => '23:59']);
        $blocs = collect(app(PlanningSoiree::class)->pour($c)['lignes'])->firstWhere('service', 'entrees')['blocs'];
        $this->assertSame('00:00', PlanningSoiree::heure(collect($blocs)->firstWhere('titre', '5 Boîtes de chocolat')['debut']));

        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($admin)->get(route('contrats.fiche', $c))->assertOk()
            ->assertSee('Entrées du couple')->assertSee('2 Gâteaux')->assertSee('Entrées du couple sans moment précis')->assertSee('3 Plateaux de fruits');
    }

    public function test_sans_horaires(): void
    {
        $c = Reservation::factory()->le(today()->toDateString())->create(['heure_debut' => '00:00:00', 'heure_fin' => '00:00:00']);
        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();

        $this->actingAs($admin)->get(route('contrats.fiche', $c))->assertOk()->assertSee("Pas encore d'horaires pour cette soirée.", false);
    }
}
