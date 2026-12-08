<?php

namespace Tests\Feature;

use App\Livewire\Personnel\TableauDeBord;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Personnel\StatistiquesTableauDeBord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class TableauDeBordTest extends TestCase
{
    use RefreshDatabase;

    public function test_cartes_du_haut_et_pre_reservations(): void
    {
        $an = (int) date('Y');
        $a = Reservation::factory()->le("$an-06-10")->create(['nom_client' => 'Ben Ali', 'prenom_client' => 'Sami']);
        Reservation::factory()->service('limousine', $a)->le("$an-06-10")->create(['nom_client' => 'Ben Ali', 'prenom_client' => 'Sami']); // service d'un contrat : pas une fête de plus
        Reservation::factory()->service('troupe')->le("$an-07-01")->create(['nom_client' => 'Trabelsi', 'prenom_client' => 'Ines']); // vendu seul
        Reservation::factory()->le(($an - 1).'-05-01')->create(['nom_client' => ' ben ali ', 'prenom_client' => 'SAMI', 'statut' => null]);
        Reservation::factory()->le("$an-08-01")->annulee()->create();
        Reservation::factory()->le("$an-09-01")->create(['statut' => 'Annulé']);
        Reservation::factory()->preContrat(today()->addDay()->toDateString())->le("$an-10-01")->create();
        Reservation::factory()->preContrat(today()->subDay()->toDateString())->le(($an - 1).'-11-01')->annulee()->create(); // compte dans les annulations de son année

        $s = app(StatistiquesTableauDeBord::class);
        $c = $s->cartes($an);
        $this->assertSame(4, $c['total']);       // 2 salles + troupe seule + pré-contrat, année précédente comprise
        $this->assertSame(3, $c['total_annee']);
        $this->assertSame(2, $c['annulations'][$an]);
        $this->assertSame(3, $c['annulations']['tout']);
        $this->assertSame(1, $c['annulations'][$an - 1]);
        $this->assertSame(3, $c['clients']['tout']); // Sami Ben Ali compté une fois
        $this->assertSame(1, $c['clients'][$an - 1]);
        $this->assertSame(['valides' => 1, 'expirees' => 1], $s->preReservations());
    }

    public function test_graphique_pics_salles_sources_et_wilayas(): void
    {
        $an = (int) date('Y');
        $salle = DB::table('salles')->insertGetId(['nom' => 'Soltana']);
        Reservation::factory()->le("$an-06-10")->create(['service_id' => $salle, 'reste' => 0, 'source_client' => 'Facebook', 'wilaya' => 'Sfax', 'date_creation' => "$an-02-01 10:00:00"]);
        Reservation::factory()->le("$an-06-20")->create(['service_id' => $salle, 'reste' => 500, 'source_client' => 'Facebook', 'wilaya' => 'Sfax', 'date_creation' => "$an-02-03 10:00:00"]);
        Reservation::factory()->le("$an-06-25")->create(['reste' => 500, 'source_client' => 'Instagram', 'wilaya' => 'Tunis', 'date_creation' => "$an-03-01 10:00:00"]);
        Reservation::factory()->le("$an-07-01")->annulee()->create(['source_client' => 'Facebook']);
        Reservation::factory()->preContrat()->le("$an-06-15")->create(['reste' => 900]); // pas dans le graphique

        $s = app(StatistiquesTableauDeBord::class);
        $this->assertSame(['paye' => 1, 'attente' => 2, 'annule' => 0], $s->evolutionMensuelle()[$an][6]);
        $this->assertSame(['paye' => 0, 'attente' => 0, 'annule' => 1], $s->evolutionMensuelle()[$an][7]);
        $this->assertSame([['mois' => 2, 'total' => 2], ['mois' => 3, 'total' => 1]], $s->picsDeVente()[$an]);
        $this->assertSame(['nom' => 'Soltana', 'total' => 2], $s->performanceSalles([$an])[$an][0]);
        $this->assertSame([['source' => 'Facebook', 'total' => 2], ['source' => 'Instagram', 'total' => 1]], $s->sources([$an])[$an]);
        $this->assertSame(['wilaya' => 'Sfax', 'total' => 2, 'pourcentage' => 66.7], $s->wilayas([$an])[$an][0]);

        $attente = $s->contratsDuGraphique('attente', (string) $an, 6);
        $this->assertCount(2, $attente);
        $this->assertSame([500.0, 'Soltana'], [$attente[0]['reste'], $attente[0]['salle']]);
        $this->assertCount(1, $s->contratsDuGraphique('annule', 'tout', 0));
    }

    public function test_la_page_planning_demandes_et_liste_du_graphique(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['dashboard', 'salle'])->create();
        $r = Reservation::factory()->le(today()->toDateString())->create(['noms_maries' => 'Amira & Karim', 'options_choisies' => 'Cuisine', 'reste' => 300]);
        Reservation::factory()->service('photographe', $r)->le(today()->toDateString())->create();
        Reservation::factory()->le(today()->addWeeks(6)->toDateString())->create(['noms_maries' => 'Plus & Tard']); // au-delà des 30 jours de la cloche
        MessageClient::create(['id_reservation' => $r->id, 'message' => 'Bougies sur les tables', 'auteur' => 'client', 'lu' => true, 'important' => true, 'date_message' => now()]);

        $this->actingAs($u)->get(route('tableau-de-bord'))->assertOk()
            ->assertSee('Amira &amp; Karim', false)->assertSee('🍳')->assertSee('title="Photographe"', false)
            ->assertDontSee('Plus &amp; Tard', false)
            ->assertSee("AUJOURD'HUI")->assertSee('Bougies sur les tables')
            ->assertSee('Évolution mensuelle des contrats');

        Livewire::actingAs($u)->test(TableauDeBord::class)
            ->set('datePlanning', today()->addWeeks(6)->toDateString())->assertSet('semaine', 6)->assertSee('Date recherchée')
            ->assertSee('Plus &amp; Tard', false)->assertDontSee('🍳')
            ->call('changerSemaine', 1)->assertSet('semaine', 7)->assertSet('datePlanning', '')->assertDontSee('Plus &amp; Tard', false)
            ->call('changerSemaine', 0)->assertSet('semaine', 0)->assertSee('🍳')
            ->call('ouvrirListe', 'attente', (string) today()->year, today()->month)
            ->assertSee('Contrats pas encore payés')->assertSee('Salle N° ')->assertSee('1 contrat(s)')
            ->call('fermerListe')->assertDontSee('1 contrat(s)')
            ->call('ouvrirListe', 'autre', 'tout', 0)->assertStatus(400);
    }

    public function test_acces_avec_la_permission_dashboard(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->get(route('tableau-de-bord'))->assertForbidden();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['dashboard'])->create())->get(route('tableau-de-bord'))->assertOk()
            ->assertDontSee("AUJOURD'HUI");
    }
}
