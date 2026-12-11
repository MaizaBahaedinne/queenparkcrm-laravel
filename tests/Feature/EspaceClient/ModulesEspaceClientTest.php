<?php

namespace Tests\Feature\EspaceClient;

use App\Livewire\Client\Avis;
use App\Livewire\Client\Preparation;
use App\Livewire\Client\Sav;
use App\Livewire\Salles\JourJ;
use App\Livewire\Sav\Page as SavEquipe;
use App\Models\EspaceClient;
use App\Models\MessageClient;
use App\Models\PreparationMariage;
use App\Models\Reservation;
use App\Models\SavDemande;
use App\Models\Utilisateur;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\EspaceClientTests;
use Tests\TestCase;

/** Modules de l'espace client : plusieurs contrats, documents, préparation, service après-vente, avis ; fenêtre de l'équipe. */
class ModulesEspaceClientTest extends TestCase
{
    use EspaceClientTests;
    use RefreshDatabase;

    private function salle(array $attributs = []): Reservation
    {
        return Reservation::factory()->le(today()->addMonths(2)->toDateString())->create($attributs + ['telephone' => '22123456']);
    }

    public function test_choisir_un_contrat_parmi_les_siens(): void
    {
        $a = $this->salle(['noms_maries' => 'Premier']);
        $b = $this->salle(['noms_maries' => 'Second', 'date_reservation' => today()->addMonths(5)->toDateString()]);
        $autre = Reservation::factory()->create(['telephone' => '22999999']);
        $compte = $this->compte($a);

        $this->actingAs($compte, 'client')->get(route('client.contrat', $b->id))->assertOk()->assertSee('Second');
        $this->assertSame($b->id, $compte->fresh()->id_reservation);
        $this->get(route('client.contrat', $autre->id))->assertNotFound();
        Livewire::actingAs($compte, 'client')->test(Preparation::class)->call('choisirContrat', $autre->id)->assertNotFound();
    }

    public function test_documents_du_client_et_isolement(): void
    {
        $c = $this->salle(['prix_total' => 9000, 'avance' => 3000, 'reste' => 6000]);
        $autre = Reservation::factory()->create(['telephone' => '22999999']);
        $compte = $this->compte($c);

        $this->actingAs($compte, 'client')->get(route('client.documents'))->assertOk()->assertSee(route('client.document', [$c->id, 'recu']));
        $this->get(route('client.document', [$c->id, 'recu']))->assertOk()->assertSee('Retour à mon espace')->assertDontSee(route('salles'));
        $this->get(route('client.document', [$c->id, 'inconnu']))->assertNotFound();

        // Rangés par type de service puis par contrat : le service lié a son propre bloc et ses documents
        $limo = Reservation::factory()->service('limousine', $c)->le(today()->addMonths(2)->toDateString())->create(['prix_total' => 500, 'avance' => 200, 'reste' => 300]);
        app(ContratsClient::class)->oublier();
        $this->get(route('client.documents'))->assertOk()
            ->assertSeeInOrder(['id="type-salle"', route('client.document', [$c->id, 'recu']), 'id="type-limousine"', route('client.document', [$limo->id, 'contrat'])], false)
            ->assertSee('lié au contrat')->assertSee('Reste à payer, tous contrats')->assertSee('6 300,000 TND');
        $this->get(route('client.document', [$autre->id, 'recu']))->assertNotFound();
    }

    public function test_preparer_son_mariage(): void
    {
        $c = $this->salle(['nombre_invites' => 300]);
        $compte = $this->compte($c);

        Livewire::actingAs($compte, 'client')->test(Preparation::class)
            ->assertSet('fiche.invites_confirmes', '300')
            ->set('fiche.arrivee_maries', '25:99')->call('enregistrer')->assertHasErrors('fiche.arrivee_maries')
            ->set('fiche.arrivee_maries', '20:30')->set('fiche.musique_entree', 'Habibi')->set('checklist', ['tenues', 'gateau', 'pirate'])
            ->call('enregistrer')->assertHasErrors('checklist.2')
            ->set('checklist', ['tenues', 'gateau'])->call('enregistrer')->assertHasNoErrors()->assertSee('Enregistré');

        $p = PreparationMariage::sole();
        $this->assertSame(['20:30', 'Habibi', ['tenues', 'gateau']], [$p->donnees['arrivee_maries'], $p->donnees['musique_entree'], $p->donnees['checklist']]);
        $this->assertSame(20, $p->avancement());
        $this->assertSame(1, MessageClient::where('id_reservation', $c->id)->where('message', 'like', '📋%')->count());

        // Deuxième enregistrement le même jour : pas de second message
        Livewire::actingAs($compte, 'client')->test(Preparation::class)->set('fiche.gateau', '23:00')->call('enregistrer');
        $this->assertSame(1, MessageClient::where('id_reservation', $c->id)->count());

        // L'équipe la voit sur la fiche
        $equipe = Utilisateur::factory()->superAdmin()->create();
        $this->actingAs($equipe, 'web')->get(route('contrats.fiche', $c))->assertSee('Préparation du mariage')->assertSee('Habibi');

        // Après la fête : lecture seule
        $c->update(['date_reservation' => today()->toDateString()]);
        app(ContratsClient::class)->oublier();
        Livewire::actingAs($compte, 'client')->test(Preparation::class)->assertSee('plus modifiable')->call('enregistrer')->assertForbidden();
    }

    public function test_service_apres_vente_entre_le_client_et_l_equipe(): void
    {
        $c = $this->salle();
        $compte = $this->compte($c);
        $autre = Reservation::factory()->create(['telephone' => '22999999']);

        $t = Livewire::actingAs($compte, 'client')->test(Sav::class)->call('commencer')->assertSet('idContrat', $c->id)
            ->call('envoyer')->assertHasErrors('categorie')
            ->set('idContrat', $autre->id)->set('categorie', 'objet_oublie')->set('sujet', 'Veste oubliée')->set('message', 'Une veste noire, table 4.')
            ->call('envoyer')->assertNotFound();
        $t = Livewire::actingAs($compte, 'client')->test(Sav::class)->call('commencer')
            ->set('categorie', 'objet_oublie')->set('sujet', 'Veste oubliée')->set('message', 'Une veste noire, table 4.')
            ->call('envoyer')->assertHasNoErrors()->assertSee('Une veste noire, table 4.');
        $d = SavDemande::sole();
        $this->assertSame(['ouverte', false, '22123456'], [$d->statut, $d->lu_equipe, $d->telephone]);

        // L'équipe répond : la demande passe « en cours »
        $equipe = Utilisateur::factory()->avecPermissions(['messages'])->create(['nom' => 'Haythem']);
        $this->actingAs($equipe, 'web')->get(route('sav'))->assertOk()->assertSee('Veste oubliée');
        Livewire::actingAs($equipe)->test(SavEquipe::class)->call('ouvrir', $d->id)
            ->set('reponse', 'Nous l\'avons, passez la chercher.')->call('repondre')->assertHasNoErrors();
        $d->refresh();
        $this->assertSame(['en_cours', true, false], [$d->statut, $d->lu_equipe, $d->lu_client]);

        // Le client voit la réponse, puis l'équipe la résout ; une relance la rouvre
        $this->actingAs($compte, 'client')->get(route('client.accueil'))->assertSee('Réponse reçue');
        Livewire::actingAs($compte, 'client')->test(Sav::class)->assertSee('Nouvelle réponse')->call('ouvrir', $d->id)->assertSee('passez la chercher');
        $this->assertTrue($d->fresh()->lu_client);
        Livewire::actingAs($equipe)->test(SavEquipe::class)->call('ouvrir', $d->id)->call('changerStatut', 'resolue');
        $this->assertNotNull($d->fresh()->ferme_a);
        Livewire::actingAs($compte, 'client')->test(Sav::class)->call('ouvrir', $d->id)->set('reponse', 'Merci !')->call('repondre');
        $this->assertSame('ouverte', $d->fresh()->statut);

        // Un autre client ne voit pas la demande ; sans droit « messages » l'équipe non plus
        Livewire::actingAs($this->compte($autre), 'client')->test(Sav::class)->assertDontSee('Veste oubliée')->call('ouvrir', $d->id)->assertNotFound();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['limousine'])->create(), 'web')->get(route('sav'))->assertForbidden();
    }

    public function test_avis_sur_les_fetes_passees(): void
    {
        $passee = $this->salle(['date_reservation' => today()->subDays(3)->toDateString()]);
        $this->salle(['date_reservation' => today()->addMonths(3)->toDateString()]);
        $compte = $this->compte($passee);

        Livewire::actingAs($compte, 'client')->test(Avis::class)->assertSet('edite', $passee->id)
            ->call('donnerAvis')->assertHasErrors('noteSalle')
            ->set('noteSalle', 5)->set('noteService', 4)->call('donnerAvis')->assertHasNoErrors()->assertSee('Merci');
        $this->assertDatabaseHas('clients_avis', ['id_reservation' => $passee->id, 'note_salle' => 5, 'note_service' => 4]);
    }

    public function test_fenetre_espace_client_de_l_equipe(): void
    {
        $c = $this->salle(['telephone2' => '98 765 432', 'whatsapp' => '21622123456']);
        $this->compte('22123456');
        $equipe = Utilisateur::factory()->superAdmin()->create();

        $t = Livewire::actingAs($equipe)->test(JourJ::class, ['contratId' => $c->id])->call('ouvrir', 'compte')
            ->assertSee('22 123 456')->assertSee('98 765 432')->assertSee('Téléphone, WhatsApp');
        // Chaque numéro a son compte et l'équipe voit son code
        $this->assertDatabaseCount('clients_espaces', 2);
        $a = EspaceClient::firstWhere('telephone', '22123456');
        $t->assertSee($a->code_acces)->assertSee(EspaceClient::firstWhere('telephone', '98765432')->code_acces);

        // Invitation WhatsApp avec le numéro et son code
        $t->call('donnerAcces')->assertSet('acces.tel', fn ($x) => str_contains((string) $x, '22123456'))
            ->assertSet('acces.web', fn ($u) => str_contains(rawurldecode((string) $u), "Code d'accès : ".$a->code_acces));

        // Nouveau code : l'ancien ne marche plus
        $ancien = $a->code_acces;
        do {
            $t->call('nouveauCode', '22123456');
        } while (EspaceClient::firstWhere('telephone', '22123456')->code_acces === $ancien);
        $this->assertFalse(EspaceClient::firstWhere('telephone', '22123456')->verifierCode($ancien));
        $t->call('nouveauCode', '55000000')->assertNotFound();

        Livewire::actingAs($equipe)->test(JourJ::class, ['contratId' => $c->id])->call('activerCompte', false);
        $this->assertTrue($c->fresh()->espace_client_ferme);
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => $c->id, 'action' => 'Espace client fermé pour ce contrat.']);
    }
}
