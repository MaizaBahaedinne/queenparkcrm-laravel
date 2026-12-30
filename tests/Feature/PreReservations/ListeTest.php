<?php

namespace Tests\Feature\PreReservations;

use App\Livewire\PreReservations\Liste;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Salles\Disponibilite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ListeTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $accueil;

    private Salle $salle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accueil = Utilisateur::factory()->avecPermissions(['pre_reservation'])->create();
        $this->salle = Salle::factory()->create(['nom' => 'Farhet el Amor']);
    }

    private function pre(array $attributs = [], ?string $dateLimite = null): Reservation
    {
        return Reservation::factory()->preContrat($dateLimite)->create($attributs + ['service_id' => $this->salle->id]);
    }

    public function test_la_page_s_ouvre_depuis_le_menu(): void
    {
        $this->actingAs($this->accueil)->get('/pre-reservations')->assertOk()->assertSee('Pré-réservations');
        $this->actingAs($this->accueil)->get('/module/pre_reservations')->assertRedirect('/pre-reservations');
    }

    public function test_reservee_a_la_permission_pre_reservation(): void
    {
        $salle = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($salle)->get('/pre-reservations')->assertForbidden();
    }

    public function test_les_chiffres_et_les_filtres_par_etat(): void
    {
        $enCours = $this->pre(['nom_client' => 'EnCours']);
        $expiree = $this->pre(['nom_client' => 'Expiree'], today()->subDays(2)->toDateString());
        $annulee = $this->pre(['nom_client' => 'Annulee', 'statut' => 'annule', 'annule_par' => 'Haythem']);
        Reservation::factory()->create(['nom_client' => 'ContratNormal', 'service_id' => $this->salle->id]);

        $page = Livewire::actingAs($this->accueil)->test(Liste::class);

        // À l'ouverture, la pré-réservation expirée est passée en « annule » (comme l'ancien index.php).
        $this->assertTrue($expiree->fresh()->estAnnulee());
        $this->assertSame('depasse', $expiree->fresh()->etatPreReservation());

        $page->assertSet('etat', 'en_cours')
            ->assertSee('EnCours')->assertDontSee('Expiree')->assertDontSee('Annulee')->assertDontSee('ContratNormal');
        $this->assertSame(['tout' => 3, 'en_cours' => 1, 'depasse' => 1, 'annule_manuel' => 1], $page->instance()->chiffres);

        $page->call('filtrer', 'depasse')->assertSee('Expiree')->assertDontSee('EnCours');
        $page->call('filtrer', 'annule_manuel')->assertSee('Annulee')->assertDontSee('Expiree');
        $page->call('filtrer', 'tout')->assertSee('EnCours')->assertSee('Expiree')->assertSee('Annulee')->assertDontSee('ContratNormal');
    }

    public function test_recherche_par_client_salle_ou_date(): void
    {
        $this->pre(['nom_client' => 'Trabelsi', 'date_reservation' => '2027-06-12']);
        $this->pre(['nom_client' => 'Mejri', 'date_reservation' => '2027-07-03']);

        $page = Livewire::actingAs($this->accueil)->test(Liste::class);
        $page->set('recherche', 'trab')->assertSee('Trabelsi')->assertDontSee('Mejri');
        $page->set('recherche', '03/07/2027')->assertSee('Mejri')->assertDontSee('Trabelsi');
        $page->set('recherche', 'Farhet')->assertSee('Mejri')->assertSee('Trabelsi');
        $page->set('recherche', '%')->assertSee('Aucun résultat');
    }

    public function test_filtre_par_annee(): void
    {
        $this->pre(['nom_client' => 'Annee2027', 'date_reservation' => '2027-05-01']);
        $this->pre(['nom_client' => 'Annee2028', 'date_reservation' => '2028-05-01'], '2027-12-01');

        $page = Livewire::actingAs($this->accueil)->test(Liste::class)->set('annee', '2028');
        $page->assertSee('Annee2028')->assertDontSee('Annee2027');
        $this->assertSame(1, $page->instance()->chiffres['tout']);
    }

    public function test_par_defaut_l_annee_en_cours_et_les_suivantes(): void
    {
        $this->pre(['nom_client' => 'Ancienne', 'date_reservation' => now()->subYear()->format('Y').'-05-01'], now()->subYear()->format('Y').'-04-01');
        $this->pre(['nom_client' => 'Prochaine', 'date_reservation' => now()->addYear()->format('Y').'-05-01'], now()->addYear()->format('Y').'-04-01');

        $page = Livewire::actingAs($this->accueil)->test(Liste::class)->call('filtrer', 'tout')
            ->assertSet('annee', 'a_venir')->assertSee('Prochaine')->assertDontSee('Ancienne')->assertSee(now()->year.' et +');
        $page->set('annee', 'toutes')->assertSee('Prochaine')->assertSee('Ancienne');
    }

    public function test_une_pre_reservation_expiree_libere_la_salle_tout_de_suite(): void
    {
        $date = today()->addMonth()->toDateString();
        $this->pre(['date_reservation' => $date], today()->subDay()->toDateString());

        // Même avant le passage de la tâche d'expiration, la salle est proposée comme libre.
        $this->assertNull(app(Disponibilite::class)->conflit($this->salle->id, $date, '19:00', '23:00'));
        $this->assertTrue(app(Disponibilite::class)->sallesLibres($date, '19:00', '23:00')->contains('id', $this->salle->id));
    }

    public function test_la_commande_d_expiration(): void
    {
        $vieille = $this->pre([], today()->subDay()->toDateString());
        $valable = $this->pre([], today()->toDateString());

        $this->artisan('queenpark:expirer-pre-reservations')->expectsOutputToContain('1 pré-réservation(s) expirée(s)')->assertSuccessful();
        $this->assertTrue($vieille->fresh()->estAnnulee());
        $this->assertFalse($valable->fresh()->estAnnulee());
    }
}
