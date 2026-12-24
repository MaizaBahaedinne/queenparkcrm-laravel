<?php

namespace Tests\Feature\Limousine;

use App\Livewire\Apporteur\Accueil as AccueilApporteur;
use App\Livewire\Apporteur\Connexion as ConnexionApporteur;
use App\Livewire\Apporteur\CourseLimousine as CourseApporteur;
use App\Livewire\Apporteur\NouvelleDemande;
use App\Livewire\Limousine\Fiche;
use App\Livewire\Limousine\Nouvelle;
use App\Livewire\Limousine\PartenaireFiche;
use App\Livewire\Limousine\Partenaires;
use App\Livewire\Limousine\Planning;
use App\Models\DemandeLimousine;
use App\Models\PartenaireApporteur;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Limousine\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Limousine à la dernière minute (réservation express) et partenaires apporteurs (hôtels, agences…)
 * qui réservent pour leurs clients, par l'équipe ou depuis leur espace.
 */
class ExpressEtPartenairesTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = Utilisateur::factory()->avecPermissions(['limousine', 'salle', 'annulation'])->create(['nom' => 'Sonia']);
        $this->date = today()->addDays(3)->toDateString();
    }

    private function trajet(Testable $t): Testable
    {
        return $t->set('etapes.0.type', 'hotel')->set('etapes.0.adresse', 'Hôtel Laico')
            ->set('etapes.0.gouvernorat', 'Tunis')->set('etapes.0.ville', 'Les Berges du Lac')->set('etapes.0.coords', '36.83,10.23')
            ->set('arrivee_lieu.type', 'salle')->set('arrivee_lieu.adresse', 'Aéroport Tunis-Carthage')
            ->set('arrivee_lieu.gouvernorat', 'Tunis')->set('arrivee_lieu.ville', 'Carthage');
    }

    private function express(array $query = []): Testable
    {
        $t = Livewire::withQueryParams(['express' => 1] + $query)->actingAs($this->gerant)->test(Nouvelle::class)
            ->set('date_reservation', $this->date)->set('heure_debut', '18:00')
            ->set('nom_client', 'Trabelsi')->set('prenom_client', 'Sami')->set('telephones.1.numero', '22 333 444')
            ->set('prix_total', '450')->set('avance', '0');

        return $this->trajet($t);
    }

    private function apporteur(array $attributs = []): PartenaireApporteur
    {
        return PartenaireApporteur::create($attributs + ['nom' => 'Hôtel Les Jasmins', 'type' => 'hotel', 'telephone' => '71222333'])->refresh();
    }

    public function test_reservation_express_sans_contrat_puis_completee(): void
    {
        $chauffeur = Utilisateur::factory()->avecPermissions(['limousine'])->create();
        $this->express()->call('enregistrer')->assertHasNoErrors()->assertRedirect();

        $l = Reservation::deType('limousine')->sole();
        $this->assertTrue($l->estExpress());
        $this->assertSame(['Sami', 'Trabelsi', null], [$l->prenom_client, $l->nom_client, $l->cin]);
        $this->assertSame('18:00:00', $l->heure_debut);
        // le chauffeur est prévenu tout de suite
        $this->assertTrue(DB::table('notifications_activite')->where('id_utilisateur', $chauffeur->id)->where('titre', 'like', '%express%')->exists());

        // pas de contrat tant qu'elle est express
        $this->actingAs($this->gerant)->get(route('limousine.contrat', $l))->assertForbidden();
        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $l])
            ->assertSee('Réservation express · à compléter')->assertSee('Contrat disponible après avoir complété la réservation')
            ->assertDontSee('Contrat de location de la limousine')
            // la compléter : CIN obligatoire
            ->call('completerReservation')->assertSet('edition', 'client')->assertSet('completion', true)
            ->call('enregistrerCompletion')->assertHasErrors(['client.cin'])
            ->set('client.cin', '09876543')
            ->call('enregistrerCompletion')->assertHasNoErrors()->assertSet('edition', null)
            ->assertSee('Contrat de location de la limousine');

        $l->refresh();
        $this->assertFalse($l->estExpress());
        $this->assertSame('09876543', $l->cin);
        $this->actingAs($this->gerant)->get(route('limousine.contrat', $l))->assertOk();

        // dans le planning : la liste « à compléter » est vide
        Livewire::actingAs($this->gerant)->test(Planning::class)->assertDontSee('Réservations express à compléter');
    }

    public function test_la_reservation_express_reste_dans_la_liste_a_completer(): void
    {
        $this->express()->call('enregistrer')->assertHasNoErrors();
        Livewire::actingAs($this->gerant)->test(Planning::class)
            ->assertSee('Réservations express à compléter')->assertSee('Sami Trabelsi');
        $json = $this->actingAs($this->gerant)->getJson(route('limousine.evenements', ['start' => today()->toDateString(), 'end' => today()->addMonth()->toDateString()]))->json();
        $this->assertStringStartsWith('⚡ 18h', $json[0]['title']);
        $this->assertStringContainsString('(Sami Trabelsi)', $json[0]['title']);
    }

    public function test_l_express_respecte_le_creneau_de_la_voiture(): void
    {
        $this->express()->call('enregistrer')->assertHasNoErrors();
        $this->express()->set('heure_debut', '19:00')->call('enregistrer')->assertHasErrors(['heure_debut']);
        $this->assertSame(1, Reservation::deType('limousine')->count());
    }

    public function test_avec_un_contrat_de_salle_c_est_une_reservation_normale(): void
    {
        $c = Reservation::factory()->le($this->date)->create();
        Livewire::withQueryParams(['contrat' => $c->id, 'express' => 1])->actingAs($this->gerant)->test(Nouvelle::class)
            ->assertSet('express', false)->assertDontSee('Express (dernière minute)');
    }

    public function test_commandee_par_un_partenaire_et_payee_par_lui(): void
    {
        $p = $this->apporteur();
        $this->express()->set('id_apporteur', (string) $p->id)->set('paye_par', 'partenaire')
            ->call('enregistrer')->assertHasNoErrors();
        $l = Reservation::deType('limousine')->sole();
        $this->assertSame([$p->id, 'partenaire'], [(int) $l->id_apporteur, $l->paye_par]);

        Livewire::actingAs($this->gerant)->test(Fiche::class, ['reservation' => $l])->assertSee('via Hôtel Les Jasmins')
            ->call('modifierPartenaire')->set('paye_par', 'passager')->call('enregistrerPartenaire')->assertHasNoErrors();
        $this->assertSame('passager', $l->refresh()->paye_par);

        Livewire::actingAs($this->gerant)->test(PartenaireFiche::class, ['apporteur' => $p])
            ->assertSee('Sami Trabelsi')->assertSee('Reste')->assertSee($p->codeLisible());
        Livewire::actingAs($this->gerant)->test(Partenaires::class)->assertSee('Hôtel Les Jasmins')->assertSee('1 course(s)');
    }

    public function test_l_equipe_ajoute_un_partenaire_avec_son_code(): void
    {
        Livewire::actingAs($this->gerant)->test(Partenaires::class)
            ->call('ouvrirFormulaire')->set('formulaire.nom', 'Agence Voyages Sud')->set('formulaire.type', 'agence')
            ->set('formulaire.telephone', '+216 98 111 222')
            ->call('enregistrerFormulaire')->assertHasNoErrors()->assertRedirect();
        $p = PartenaireApporteur::sole();
        $this->assertSame('98111222', $p->telephone);
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $p->code_acces);

        // même numéro : refusé
        Livewire::actingAs($this->gerant)->test(Partenaires::class)
            ->call('ouvrirFormulaire')->set('formulaire.nom', 'Autre')->set('formulaire.telephone', '98111222')
            ->call('enregistrerFormulaire')->assertHasErrors(['formulaire.telephone']);

        // nouveau code : l'ancien lien direct ne marche plus
        $ancienLien = $p->lienDirect();
        Livewire::actingAs($this->gerant)->test(PartenaireFiche::class, ['apporteur' => $p])->call('nouveauCode');
        $this->get($ancienLien)->assertRedirect(route('apporteur.connexion'));
        $this->assertGuest('apporteur');
        $this->get($p->refresh()->lienDirect())->assertRedirect(route('apporteur.accueil'));
        $this->assertAuthenticatedAs($p, 'apporteur');
    }

    public function test_le_chauffeur_ne_gere_pas_les_partenaires(): void
    {
        $chauffeur = Utilisateur::factory()->avecPermissions(['limousine'])->create();
        $this->actingAs($chauffeur)->get(route('limousine.partenaires'))->assertForbidden();
        Livewire::actingAs($chauffeur)->test(Planning::class)->assertDontSee('Express')->assertDontSee('Partenaires');
    }

    public function test_connexion_a_l_espace_partenaire(): void
    {
        $p = $this->apporteur();
        $this->get(route('apporteur.accueil'))->assertRedirect(route('apporteur.connexion'));

        Livewire::test(ConnexionApporteur::class)->set('telephone', '71 222 333')->set('code', '000000')
            ->call('connecter')->assertHasErrors(['code']);
        $this->assertSame(1, $p->refresh()->tentatives);
        Livewire::test(ConnexionApporteur::class)->set('telephone', '55 000 000')->set('code', '123456')
            ->call('connecter')->assertHasErrors(['telephone']);
        Livewire::test(ConnexionApporteur::class)->set('telephone', '71 222 333')->set('code', (string) $p->code_acces)
            ->call('connecter')->assertHasNoErrors()->assertRedirect(route('apporteur.accueil'));
        $this->assertAuthenticatedAs($p, 'apporteur');

        // inactif : plus d'accès
        $p->update(['actif' => false]);
        Livewire::test(ConnexionApporteur::class)->set('telephone', '71222333')->set('code', (string) $p->code_acces)
            ->call('connecter')->assertHasErrors(['telephone']);
    }

    public function test_demande_du_partenaire_acceptee_par_l_equipe(): void
    {
        $p = $this->apporteur();
        $t = Livewire::actingAs($p, 'apporteur')->test(NouvelleDemande::class)
            ->set('date_course', $this->date)->set('heure_debut', '18:00')
            ->set('passager_nom', 'Sami Ben Ali')->set('passager_telephone', '22333444')->set('remarque', 'Vol TU 745');
        $this->trajet($t)->call('envoyer')->assertHasNoErrors()->assertRedirect(route('apporteur.accueil'));

        $d = DemandeLimousine::sole();
        $this->assertSame(['en_attente', 'Sami Ben Ali', '22333444'], [$d->statut, $d->passager_nom, $d->passager_telephone]);
        // l'équipe est prévenue ; la voiture n'est pas encore bloquée
        $this->assertTrue(DB::table('notifications_activite')->where('id_utilisateur', $this->gerant->id)->where('type', 'demande_limousine')->exists());
        $this->assertSame(0, Reservation::deType('limousine')->count());
        Livewire::actingAs($p, 'apporteur')->test(AccueilApporteur::class)->assertSee('En attente de réponse');

        Livewire::actingAs($this->gerant)->test(Planning::class)
            ->assertSee('Demandes des partenaires')->assertSee('Sami Ben Ali')->assertSee('Vol TU 745')
            ->call('ouvrirAcceptation', $d->id)->assertSee('Accepter la demande')
            ->set('prix_total', '500')->set('avance', '100')->set('paye_par', 'partenaire')
            ->call('accepter')->assertHasNoErrors()->assertRedirect();

        $l = Reservation::deType('limousine')->sole();
        $this->assertTrue($l->estExpress());
        $this->assertSame([$p->id, 'partenaire', 'Sami', 'Ben Ali', '22333444'], [(int) $l->id_apporteur, $l->paye_par, $l->prenom_client, $l->nom_client, $l->telephone]);
        $this->assertSame('400.000', (string) $l->reste);
        $this->assertSame(['acceptee', $l->id], [$d->refresh()->statut, (int) $d->id_reservation]);

        // le partenaire voit la réservation, le prix et le reste à payer
        Livewire::actingAs($p, 'apporteur')->test(AccueilApporteur::class)
            ->assertSee('Sami Ben Ali')->assertSee('Confirmée')->assertSee('500,000')->assertSee('Reste 400,000')->assertDontSee('En attente de réponse');

        // une demande ne se traite qu'une fois
        Livewire::actingAs($this->gerant)->test(Planning::class)->call('ouvrirAcceptation', $d->id)->assertNotFound();
    }

    public function test_demande_refusee_avec_un_motif_ou_en_conflit(): void
    {
        $p = $this->apporteur();
        $this->express()->call('enregistrer')->assertHasNoErrors(); // la voiture est prise à 18h
        $d = DemandeLimousine::create([
            'id_apporteur' => $p->id, 'passager_nom' => 'Rim', 'passager_telephone' => '22111222', 'date_course' => $this->date,
            'heure' => '19:00:00', 'trajet' => json_encode(['voiture' => 'X', 'destinations' => ['Hôtel'], 'arrivee' => 'Aéroport']),
        ]);

        Livewire::actingAs($this->gerant)->test(Planning::class)->call('ouvrirAcceptation', $d->id)
            ->assertSee('La voiture est déjà réservée à 18h00')
            ->set('prix_total', '300')->call('accepter')->assertHasErrors(['prix_total']);
        $this->assertSame('en_attente', $d->refresh()->statut);

        Livewire::actingAs($this->gerant)->test(Planning::class)->call('ouvrirRefus', $d->id)
            ->call('refuser')->assertHasErrors(['motif_refus'])
            ->set('motif_refus', 'Voiture prise, possible à 21h')->call('refuser')->assertHasNoErrors();
        $this->assertSame('refusee', $d->refresh()->statut);
        Livewire::actingAs($p, 'apporteur')->test(AccueilApporteur::class)->assertSee('Refusée')->assertSee('Voiture prise, possible à 21h');
    }

    public function test_le_partenaire_annule_sa_demande_et_ne_voit_que_ses_reservations(): void
    {
        $p = $this->apporteur();
        $autre = $this->apporteur(['nom' => 'Agence Sud', 'telephone' => '98111222']);
        $d = DemandeLimousine::create([
            'id_apporteur' => $p->id, 'passager_nom' => 'Rim', 'passager_telephone' => '22111222', 'date_course' => $this->date,
            'heure' => '19:00:00', 'trajet' => json_encode(['voiture' => 'X', 'destinations' => ['Hôtel'], 'arrivee' => 'Aéroport']),
        ]);
        Livewire::actingAs($autre, 'apporteur')->test(AccueilApporteur::class)->assertDontSee('Rim')->call('annulerDemande', $d->id)->assertNotFound();
        Livewire::actingAs($p, 'apporteur')->test(AccueilApporteur::class)->call('annulerDemande', $d->id)->assertDontSee('En attente de réponse');
        $this->assertSame('annulee', $d->refresh()->statut);
    }

    public function test_le_partenaire_voit_la_voiture_en_direct(): void
    {
        $p = $this->apporteur();
        $autre = $this->apporteur(['nom' => 'Agence Sud', 'telephone' => '98111222']);
        $limo = Reservation::factory()->service('limousine')->le(today()->toDateString())->create([
            'heure_debut' => '17:00:00', 'heure_fin' => '17:00:00', 'id_apporteur' => $p->id, 'paye_par' => 'passager',
            'prenom_client' => 'Sami', 'nom_client' => 'Trabelsi',
            'options_choisies' => json_encode(['voiture' => 'Chrysler', 'destinations' => ['Hôtel Laico|36.83,10.23'], 'arrivee' => 'Aéroport']),
        ]);

        $this->actingAs($p, 'apporteur')->get(route('apporteur.accueil'))->assertOk()
            ->assertSee('Limousine de Sami Trabelsi · en direct')->assertSee('suiviCourseClient(', false);
        $vue = Livewire::actingAs($p, 'apporteur')->test(CourseApporteur::class, ['limoId' => $limo->id]);
        $course = app(Course::class);
        $this->assertSame('bientot', $vue->instance()->etat($course)['statut']);
        $course->confirmerPoint($limo);
        $course->demarrer($limo);
        $course->positionChauffeur($limo, 36.80, 10.20);
        $this->assertSame('en_route', $vue->instance()->etat($course)['statut']);

        // pas la course d'un autre partenaire
        Livewire::actingAs($autre, 'apporteur')->test(CourseApporteur::class, ['limoId' => $limo->id])->assertNotFound();
    }
}
