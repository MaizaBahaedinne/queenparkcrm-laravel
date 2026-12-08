<?php

namespace Tests\Feature\Statistiques;

use App\Livewire\Revenus\Liste;
use App\Livewire\Statistiques\Tableau;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Services\Statistiques\SalairesService;
use App\Services\Statistiques\StatistiquesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class RevenusStatistiquesTest extends TestCase
{
    use RefreshDatabase;

    private function payer(Reservation $r, float $montant, string $quand, string $par = 'haythem@queenpark.tn', string $type = 'Salle'): Paiement
    {
        return Paiement::create(['id_reservation' => $r->id, 'montant' => $montant, 'date_paiement' => $quand, 'recu_par' => $par, 'type_service' => $type]);
    }

    public function test_acces_selon_les_permissions(): void
    {
        $salle = Utilisateur::factory()->avecPermissions('salle')->create();
        $this->actingAs($salle)->get(route('revenus'))->assertForbidden();
        $this->actingAs($salle)->get(route('statistiques'))->assertForbidden();
        $u = Utilisateur::factory()->avecPermissions(['revenu', 'statistiques'])->create();
        $this->actingAs($u)->get(route('revenus'))->assertOk();
        $this->actingAs($u)->get(route('statistiques'))->assertOk()->assertSee('Masrouf serveurs');
        $this->actingAs($u)->get(route('statistiques', ['vue' => 'comptes']))->assertOk()->assertSee('Contrats par compte');
        $this->actingAs($u)->get(route('statistiques', ['vue' => 'prestataires']))->assertOk()->assertSee('Par chanteur (troupe)');
    }

    public function test_revenus_filtre_recherche_avance_et_total(): void
    {
        $soltana = Salle::factory()->create(['nom' => 'Soltana']);
        $c = Reservation::factory()->create(['service_id' => $soltana->id, 'nom_client' => 'Trabelsi', 'prenom_client' => 'Sarra']);
        $this->payer($c, 1000, '2026-03-01 10:00:00');
        $this->payer($c, 2500, '2026-05-10 15:30:00', 'sonia@queenpark.tn');
        $limo = Reservation::factory()->service('limousine')->create(['nom_client' => 'Ghariani']);
        $this->payer($limo, 300, '2026-04-02 09:00:00', 'haythem@queenpark.tn', 'Limousine');

        $u = Utilisateur::factory()->avecPermissions('revenu')->create();
        $t = Livewire::actingAs($u)->test(Liste::class)
            ->assertSeeInOrder(['10/05/2026', '02/04/2026', '01/03/2026'])
            ->assertSee('3 800,000')->assertSee(route('contrats.fiche', $c))->assertSee(route('limousine.fiche', $limo));

        $t->call('filtrer', 'limousine')->assertSee('Ghariani')->assertDontSee('Trabelsi')->assertSee('300,000');
        $t->call('filtrer', 'tous')->set('recherche', 'trabelsi avance')->assertSee('1 000,000')->assertDontSee('2 500,000');
        $t->set('recherche', 'Sonia')->assertSee('2 500,000')->assertSee('Partie')->assertDontSee('Ghariani');
        $t->set('recherche', '')->set('du', '2026-04-01')->set('au', '2026-04-30')->assertSee('Ghariani')->assertDontSee('Trabelsi');
        $t->set('recherche', 'personne')->assertSee('Aucun paiement ne correspond.');
    }

    public function test_statistiques_salles_masrouf_salaires_et_annulations(): void
    {
        $s = Salle::factory()->create();
        // soirée avec cuisine (450), soirée sans cuisine (325), journée (235) ; un annulé et un pré-contrat à part
        Reservation::factory()->le('2026-06-10')->create(['service_id' => $s->id, 'prix_total' => 10000, 'avance' => 4000, 'options_choisies' => '["Cuisine"]']);
        Reservation::factory()->le('2026-06-20')->create(['service_id' => $s->id, 'prix_total' => 8000, 'avance' => 8000, 'options_choisies' => '[]']);
        Reservation::factory()->le('2026-07-05')->create(['service_id' => $s->id, 'prix_total' => 5000, 'avance' => 1000, 'heure_debut' => '12:00:00', 'heure_fin' => '18:00:00', 'options_choisies' => '["Cuisine"]']);
        Reservation::factory()->annulee()->le('2026-07-15')->create(['service_id' => $s->id, 'prix_total' => 9000, 'avance' => 1500]);
        Reservation::factory()->preContrat()->le('2026-07-20')->create(['service_id' => $s->id, 'prix_total' => 7000, 'avance' => 500]);
        // ancien contrat sans options (NULL) : soirée sans cuisine
        Reservation::factory()->le('2025-06-10')->create(['service_id' => $s->id, 'prix_total' => 6000, 'avance' => 6000, 'options_choisies' => '[]']);
        DB::table('salaires_mois')->insert([['cycle' => '2026-06', 'id_employe' => 1, 'nom' => 'A', 'salaire' => 900], ['cycle' => '2026-07', 'id_employe' => 1, 'nom' => 'A', 'salaire' => 900]]);

        $d = app(StatistiquesService::class)->salles(2026, 0, [2025, 2026]);
        $t = $d['total'];
        $this->assertSame([3, 23000.0, 13000.0, 10000.0], [$t['nb'], $t['prix'], $t['paye'], $t['reste']]);
        $this->assertSame([1, 1, 1, 1010.0], [$t['nb_cuisine'], $t['nb_sans_cuisine'], $t['nb_journee'], $t['masrouf']]);
        $this->assertSame([1, 1500.0, 9000.0], [$t['nb_annul'], $t['annul_garde'], $t['annul_prix']]);
        $this->assertSame([1800.0, 23000 - 1010 - 1800.0], [$t['salaires'], $t['resultat']]);
        $this->assertSame([6, 7], $d['parMois']->pluck('m')->all());
        $this->assertSame(900.0, $d['parMois'][0]['salaires']);
        $this->assertSame([2026, 2025], $d['parAnnee']->pluck('a')->all());
        $this->assertSame(6000.0, $d['comparaison']['annees'][2025]['prix']);
        $this->assertSame(['▲ +283 %', true], StatistiquesService::evolution($d['comparaison']['annees'][2026]['prix'], $d['comparaison']['annees'][2025]['prix']));

        DB::table('reservations')->where('date_reservation', '2025-06-10')->update(['options_choisies' => null]);
        $ancien = app(StatistiquesService::class)->salles(2025, 0, [])['total'];
        $this->assertSame([1, 1, 325.0], [$ancien['nb'], $ancien['nb_sans_cuisine'], $ancien['masrouf']]);

        $juillet = app(StatistiquesService::class)->salles(2026, 7, []);
        $this->assertSame([1, 235.0, 1], [$juillet['total']['nb'], $juillet['total']['masrouf'], $juillet['total']['nb_annul']]);
    }

    public function test_statistiques_comptes_et_prestataires(): void
    {
        $sonia = Utilisateur::factory()->avecPermissions('salle')->create(['nom' => 'Sonia Ben Salah', 'email' => 'sonia@queenpark.tn', 'role' => 'admin']);
        Utilisateur::factory()->avecPermissions('salle')->create(['nom' => 'Karim Zid', 'email' => 'karim@queenpark.tn', 'role' => 'admin']);
        $s = Salle::factory()->create(['nom' => 'Soltana']);
        $a = Reservation::factory()->le('2026-06-10')->create(['service_id' => $s->id, 'ajoute_par' => 'Sonia', 'avance' => 3000]);
        $this->payer($a, 2000, '2026-01-05 10:00:00');
        $this->payer($a, 1000, '2026-02-05 10:00:00');
        Reservation::factory()->annulee()->le('2026-06-12')->create(['service_id' => $s->id, 'ajoute_par' => 'Admin', 'avance' => 800, 'motif_annulation' => 'Report']);
        Reservation::factory()->le('2026-06-15')->create(['service_id' => $s->id, 'ajoute_par' => 'Ancienne application', 'avance' => 500]);

        $c = app(StatistiquesService::class)->comptes(2026, 0);
        // les personnes d'abord, puis « non identifié » (Admin : 800 d'avance) et « non noté » (500)
        $this->assertSame(['Sonia Ben Salah', 'Karim Zid', StatistiquesService::NON_IDENTIFIE, StatistiquesService::SANS_AUTEUR], array_keys($c['comptes']));
        $this->assertSame(2000.0, $c['comptes'][$sonia->nom]['avance']); // 1er paiement, pas l'avance totale
        $this->assertSame(0, $c['comptes']['Karim Zid']['nb']);
        $this->assertSame([3, 1, 800.0], [$c['total']['nb'], $c['total']['annules'], $c['total']['avance_annules']]);
        $this->assertSame('Report', $c['annulations'][0]['motif']);

        $jour = today()->addDays(10)->toDateString();
        $hier = today()->subDays(3)->toDateString();
        Reservation::factory()->service('troupe')->le($jour)->create(['options_choisies' => json_encode(['nom_troupe' => 'Troupe Lahmedi', 'chanteurs' => ['Zahra', 'Adel']])]);
        Reservation::factory()->service('troupe')->le($hier)->create(['options_choisies' => json_encode(['nom_troupe' => 'Troupe Lahmedi', 'chanteurs' => ['zahra']])]);
        Reservation::factory()->service('prestation')->annulee()->le($jour)->create(['options_choisies' => json_encode(['artiste' => 'DJ'])]);
        $p = app(StatistiquesService::class)->prestataires(null, 0);
        $this->assertSame(['total' => 2, 'realises' => 1, 'a_venir' => 1, 'annules' => 0], $p['compteurs']['troupe']);
        $this->assertSame(1, $p['compteurs']['prestation']['annules']);
        $this->assertSame(['Zahra', 2, 1, 1], [$p['detail']['chanteurs'][0]['nom'], $p['detail']['chanteurs'][0]['total'], $p['detail']['chanteurs'][0]['realises'], $p['detail']['chanteurs'][0]['a_venir']]);
        $this->assertTrue($p['detail']['prestation']->isEmpty());

        $u = Utilisateur::factory()->avecPermissions('statistiques')->create();
        Livewire::actingAs($u)->withQueryParams(['vue' => 'prestataires', 'annee' => 'tout'])->test(Tableau::class)
            ->assertSee('Troupe Lahmedi')->assertSee('1 annulé — non compté')
            ->call('choisirVue', 'comptes')->set('annee', '2026')->assertSee('Sonia Ben Salah')->assertSee('Report');
    }

    public function test_salaires_du_cycle_en_cours(): void
    {
        $this->assertSame('2026-11', SalairesService::cycle(Carbon::parse('2026-12-05')));
        $this->assertSame('2026-12', SalairesService::cycle(Carbon::parse('2026-12-06')));

        $e = Serveur::create(['nom' => 'Mounir', 'type_employe' => 'personnel', 'salaire' => 1200]);
        Serveur::create(['nom' => 'Ali', 'type_employe' => 'serveur', 'salaire' => 50]);
        app(SalairesService::class)->synchroniser();
        $this->assertSame(1, DB::table('salaires_mois')->count());
        $e->update(['type_employe' => 'serveur']);
        app(SalairesService::class)->synchroniser();
        $this->assertSame(0, DB::table('salaires_mois')->count());
    }
}
