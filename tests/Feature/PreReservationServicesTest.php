<?php

namespace Tests\Feature;

use App\Http\Controllers\PreReservations\FicheController;
use App\Livewire\Disponibilite\Page;
use App\Livewire\Limousine\Nouvelle;
use App\Livewire\ServicesLies\Fiche;
use App\Livewire\ServicesLies\Nouveau;
use App\Models\Artiste;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Pré-réservation de chaque service depuis la page Disponibilité, fiche à imprimer, confirmation. */
class PreReservationServicesTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $accueil;

    private string $jour;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accueil = Utilisateur::factory()->avecPermissions(['salle', 'limousine', 'troupe', 'prestation', 'photographe'])->create(['nom' => 'Sonia']);
        $this->jour = today()->addMonth()->toDateString();
        Artiste::create(['nom_artiste' => 'Hamza DJ', 'prix' => 800, 'couleur' => '#f59e0b']);
    }

    private function preArtiste(array $attributs = []): Reservation
    {
        return Reservation::factory()->service('prestation')->le($this->jour)->preContrat(today()->addWeek()->toDateString())->create([
            'heure_debut' => '21:00', 'heure_fin' => '23:00', 'avance' => 0, 'prix_total' => 800, 'nom_client' => 'Ghariani', 'prenom_client' => null,
            'options_choisies' => json_encode(['artiste' => 'Hamza DJ', 'lieu_evenement' => 'Salle Yasmine']),
        ] + $attributs);
    }

    public function test_la_page_disponibilite_propose_la_pre_reservation_de_chaque_service(): void
    {
        $page = Livewire::actingAs($this->accueil)->withQueryParams(['service' => 'prestation', 'date' => $this->jour, 'debut' => '21:00', 'fin' => '23:00'])
            ->test(Page::class);
        $lien = $page->instance()->lienCreer('pre_contrat');
        $this->assertStringContainsString('/prestation/nouveau?', $lien);
        $this->assertStringContainsString('type=pre_contrat', $lien);
        $this->assertStringContainsString('retour=dispo', $lien);
        $this->assertStringContainsString('type=contrat', $page->instance()->lienCreer('contrat'));
        $page->assertSee('Pré-réserver')->assertSee('Réserver (contrat)');
    }

    public function test_pre_reserver_un_artiste_sans_avance_puis_revenir_a_la_disponibilite(): void
    {
        $t = Livewire::withQueryParams(['date' => $this->jour, 'debut' => '21:00', 'fin' => '23:00', 'type' => 'pre_contrat', 'retour' => 'dispo'])
            ->actingAs($this->accueil)->test(Nouveau::class, ['type' => 'prestation'])
            ->assertSet('heure_debut', '21:00')
            ->assertSee('Pré-réservation')
            ->set('nom_client', 'Ghariani')->set('telephones.1.numero', '22123456')->set('lieu_evenement', 'Salle Yasmine')
            ->set('artiste', 'Hamza DJ')->set('prix_total', '800')->set('avance', '300');

        // Sans date limite : refusé ; noms des mariés et prénom ne sont pas demandés
        $t->call('enregistrer')->assertHasErrors('date_limite')->assertHasNoErrors(['noms_maries', 'prenom_client']);

        $limite = today()->addWeek()->toDateString();
        $t->set('date_limite', $limite)->call('enregistrer')->assertHasNoErrors();
        $r = Reservation::deType('prestation')->sole();
        $this->assertSame(['pre_contrat', $limite, 0.0], [$r->type_contrat, $r->date_limite->toDateString(), (float) $r->avance]);
        $t->assertRedirect(route('disponibilite', ['service' => 'prestation', 'date' => $this->jour, 'ok' => $r->id]));

        // Retour sur la page : confirmation et fiche à imprimer ; ce créneau est maintenant pré-réservé
        Livewire::actingAs($this->accueil)->withQueryParams(['service' => 'prestation', 'date' => $this->jour, 'ok' => (string) $r->id])
            ->test(Page::class)
            ->assertSee('enregistr')
            ->assertSee(route('pre-reservations.fiche', $r))
            ->assertSee('Imprimer la fiche');
    }

    public function test_la_confirmation_ne_montre_que_une_pre_reservation_du_service(): void
    {
        $pre = $this->preArtiste();
        $ferme = Reservation::factory()->service('prestation')->le($this->jour)->create();
        $voir = fn (string $service, int $id) => Livewire::actingAs($this->accueil)
            ->withQueryParams(['service' => $service, 'date' => $this->jour, 'ok' => (string) $id])->test(Page::class);

        $voir('prestation', $pre->id)->assertSee('Imprimer la fiche');
        $voir('troupe', $pre->id)->assertDontSee('Imprimer la fiche');
        $voir('prestation', $ferme->id)->assertDontSee('Imprimer la fiche');

        // Sans le droit « prestation » : pas de fiche
        $this->assertFalse(FicheController::peutVoir(Utilisateur::factory()->avecPermissions(['troupe'])->create(), $pre));
    }

    public function test_pre_reserver_la_limousine(): void
    {
        Http::fake();
        $limite = today()->addDays(5)->toDateString();
        Livewire::withQueryParams(['date' => $this->jour, 'debut' => '18:00', 'type' => 'pre_contrat', 'retour' => 'dispo'])
            ->actingAs($this->accueil)->test(Nouvelle::class)
            ->assertSee('Pré-réservation limousine')
            ->set('nom_client', 'Ghariani')->set('telephones.1.numero', '22123456')
            ->set('etapes.0.type', 'maison_mariee')->set('etapes.0.adresse', 'Rue des Jasmins')
            ->set('etapes.0.gouvernorat', 'Ariana')->set('etapes.0.ville', 'Ennasr')->set('etapes.0.coords', '36.8,10.18')
            ->set('arrivee_lieu.type', 'hotel')->set('arrivee_lieu.adresse', 'Hôtel Laico')
            ->set('arrivee_lieu.gouvernorat', 'Tunis')->set('arrivee_lieu.ville', 'Les Berges du Lac')
            ->set('prix_total', '600')->set('date_limite', $limite)
            ->call('enregistrer')->assertHasNoErrors();

        $l = Reservation::deType('limousine')->sole();
        $this->assertSame(['pre_contrat', $limite, '18:00'], [$l->type_contrat, $l->date_limite->toDateString(), substr((string) $l->heure_debut, 0, 5)]);
        $this->assertSame(0.0, (float) $l->avance);
    }

    public function test_un_service_d_un_contrat_de_salle_n_est_jamais_une_pre_reservation(): void
    {
        $contrat = Reservation::factory()->le($this->jour)->create();
        Livewire::withQueryParams(['contrat' => $contrat->id, 'type' => 'pre_contrat'])
            ->actingAs($this->accueil)->test(Nouveau::class, ['type' => 'prestation'])
            ->assertSet('typeContrat', 'contrat')
            ->assertDontSee('Date limite de paiement');
    }

    public function test_fiche_a_imprimer(): void
    {
        $pre = $this->preArtiste(['telephone' => '22123456 (La mère)']);
        $this->actingAs($this->accueil)->get(route('pre-reservations.fiche', $pre))
            ->assertOk()
            ->assertSee('PRÉ-RÉSERVATION')
            ->assertSee('Hamza DJ')
            ->assertSee('22123456')
            ->assertSee('La mère')
            ->assertSee('Entrée à 21h00')
            ->assertSee('size: 74mm 105mm', false)->assertDontSee('signature')
            ->assertSee(today()->addWeek()->format('d/m/Y'));

        // Une réservation ferme n'a pas de fiche de pré-réservation ; un autre service : interdit
        $ferme = Reservation::factory()->service('prestation')->le($this->jour)->create();
        $this->actingAs($this->accueil)->get(route('pre-reservations.fiche', $ferme))->assertNotFound();
        $limo = Utilisateur::factory()->avecPermissions(['limousine'])->create();
        $this->actingAs($limo)->get(route('pre-reservations.fiche', $pre))->assertForbidden();
    }

    public function test_confirmer_la_pre_reservation_depuis_la_fiche(): void
    {
        $pre = $this->preArtiste();
        Livewire::actingAs($this->accueil)->test(Fiche::class, ['reservation' => $pre])
            ->assertSee('Confirmer la réservation')
            ->call('confirmerPre')
            ->assertDontSee('Confirmer la réservation');

        $pre->refresh();
        $this->assertSame(['contrat', null], [$pre->type_contrat, $pre->date_limite]);
    }

    public function test_le_planning_marque_les_pre_reservations_et_retire_les_expirees(): void
    {
        $this->preArtiste();
        $this->preArtiste(['date_limite' => today()->subDay()->toDateString(), 'heure_debut' => '23:00']);
        $evts = $this->actingAs($this->accueil)->getJson(route('prestation.evenements', [
            'start' => today()->toDateString(), 'end' => today()->addDays(60)->toDateString(),
        ]))->assertOk()->json();

        $this->assertCount(1, $evts);
        $this->assertStringStartsWith('⏳ ', $evts[0]['title']);
        $this->assertSame(['evt-pre'], $evts[0]['classNames']);
    }
}
