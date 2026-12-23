<?php

namespace Tests\Feature\Messages;

use App\Livewire\Messages\Discussion;
use App\Livewire\Messages\Liste;
use App\Livewire\Partenaire\Espace;
use App\Models\FichierMessage;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Messages\MessagesClientsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MessagesClientsTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $equipe;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('messages_clients');
        $this->equipe = Utilisateur::factory()->avecPermissions(['messages', 'salle'])->create(['nom' => 'Sonia']);
    }

    private function message(Reservation $r, array $attrs = []): MessageClient
    {
        return MessageClient::create($attrs + ['id_reservation' => $r->id, 'message' => 'Bonjour', 'auteur' => 'client', 'lu' => false, 'date_message' => now()]);
    }

    public function test_acces_et_liste_a_traiter(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('messages'))->assertForbidden();

        $a = Reservation::factory()->create(['noms_maries' => 'Sami & Rim']);
        $b = Reservation::factory()->create(['noms_maries' => 'Omar & Lina']);
        $c = Reservation::factory()->create(['noms_maries' => 'Ali & Nour']);
        $this->message($a, ['message' => 'Peut-on ajouter 20 invités ?']);
        $this->message($b, ['lu' => true]);
        $this->message($c, ['lu' => true, 'important' => true, 'message' => 'Bougies sur les tables']);

        $this->actingAs($this->equipe)->get(route('messages'))->assertOk()->assertSee('1 message non lu');
        Livewire::actingAs($this->equipe)->test(Liste::class)
            ->assertSee('Sami &amp; Rim', false)->assertSee('Ali &amp; Nour', false)->assertDontSee('Omar &amp; Lina', false)
            ->assertSee('Peut-on ajouter 20 invités ?')
            ->call('voir', true)->assertSee('Omar &amp; Lina', false)
            ->set('recherche', 'omar')->assertSee('Omar &amp; Lina', false)->assertDontSee('Sami &amp; Rim', false);
    }

    public function test_ouvrir_vu_par_puis_repondre(): void
    {
        $r = Reservation::factory()->create(['noms_maries' => 'Sami & Rim']);
        $m = $this->message($r, ['message' => 'Peut-on venir visiter samedi ?']);

        $t = Livewire::actingAs($this->equipe)->test(Discussion::class, ['reservation' => $r])
            ->assertSee('Peut-on venir visiter samedi ?')->assertSee('1 message du client à traiter');
        $this->assertSame('Sonia', $m->fresh()->vu_par);
        $this->assertFalse($m->fresh()->lu);

        $t->set('texte', '   ')->call('envoyer')->assertHasErrors('texte')
            ->set('texte', 'Oui, à 15h.')->call('envoyer')->assertHasNoErrors()->assertSee('Message envoyé')->assertSet('texte', '');
        $this->assertTrue($m->fresh()->lu);
        $rep = MessageClient::where('auteur', 'admin')->sole();
        $this->assertSame(['Oui, à 15h.', 'Sonia', $r->id], [$rep->message, $rep->auteur_nom, $rep->id_reservation]);

        // Un autre compte ouvre ensuite : le premier qui a vu est gardé
        Livewire::actingAs(Utilisateur::factory()->avecPermissions('messages')->create(['nom' => 'Karim']))->test(Discussion::class, ['reservation' => $r]);
        $this->assertSame('Sonia', $m->fresh()->vu_par);
    }

    public function test_demande_importante_et_c_est_bon(): void
    {
        $r = Reservation::factory()->create(['noms_maries' => 'Sami & Rim', 'date_reservation' => today()->toDateString()]);
        $m = $this->message($r, ['message' => 'Musique douce pendant le dîner']);

        $t = Livewire::actingAs($this->equipe)->test(Discussion::class, ['reservation' => $r])
            ->call('important', $m->id, true, 'Prévenir le DJ');
        $m->refresh();
        $this->assertSame([true, 'Prévenir le DJ', 'Sonia', true], [$m->important, $m->note_rappel, $m->important_par, $m->lu]);

        $t->set('mode', 'demande')->set('texte', 'Bougies sur les tables')->call('envoyer')->assertHasNoErrors();
        $demande = MessageClient::where('message', 'Bougies sur les tables')->sole();
        $this->assertSame(['client', 'Sonia', true], [$demande->auteur, $demande->auteur_nom, $demande->important]);

        // Les demandes du jour apparaissent dans la liste ; « C'est bon » les règle
        $liste = Livewire::actingAs($this->equipe)->test(Liste::class)->assertSee('Prévenir le DJ')->assertSee('Bougies sur les tables')
            ->call('regler', $m->id)->assertSee('fait par');
        $this->assertSame('Sonia', $m->fresh()->regle_par);
        $liste->call('regler', $m->id); // déjà fait : rien ne change
        $this->assertNotNull($m->fresh()->date_regle);

        // Un message de l'équipe ne peut pas être « important » ; retirer marche
        $ecrit = MessageClient::create(['id_reservation' => $r->id, 'message' => 'x', 'auteur' => 'admin', 'lu' => true, 'date_message' => now()]);
        $t->call('important', $ecrit->id, true, null)->assertSee('Seule une demande du client');
        $t->call('important', $demande->id, false, null);
        $this->assertFalse($demande->fresh()->important);

        // Un message d'un autre contrat n'est pas accessible depuis cette discussion
        $autre = $this->message(Reservation::factory()->create());
        $t->call('regler', $autre->id)->assertNotFound();
    }

    public function test_fichiers_du_client(): void
    {
        $r = Reservation::factory()->create();
        $m = $this->message($r, ['message' => '']);
        Storage::disk('messages_clients')->put('abc.jpg', UploadedFile::fake()->image('a.jpg', 30, 30)->getContent());
        Storage::disk('messages_clients')->put('apercu_abc.jpg', UploadedFile::fake()->image('b.jpg', 10, 10)->getContent());
        $f = FichierMessage::create(['id_reservation' => $r->id, 'id_message' => $m->id, 'jeton' => str_repeat('a', 32), 'nom_original' => 'Salle déco.jpg',
            'fichier' => 'abc.jpg', 'apercu' => 'apercu_abc.jpg', 'type' => 'photo', 'mime' => 'text/html', 'taille' => 2048, 'statut' => 'lie']);
        $enCours = FichierMessage::create(['id_reservation' => $r->id, 'jeton' => str_repeat('b', 32), 'nom_original' => 'x.jpg',
            'fichier' => 'abc.jpg', 'type' => 'photo', 'mime' => 'image/jpeg', 'statut' => 'en_cours']);

        Livewire::actingAs($this->equipe)->test(Discussion::class, ['reservation' => $r])->assertSee(route('messages.fichier', $f).'?apercu=1')->assertSee('2 Ko');

        $this->actingAs($this->equipe)->get(route('messages.fichier', $f))->assertOk()->assertHeader('Content-Type', 'application/octet-stream'); // mime douteux
        $this->actingAs($this->equipe)->get(route('messages.fichier', $f).'?apercu=1')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('attachment', $this->actingAs($this->equipe)->get(route('messages.fichier', $f).'?dl=1')->headers->get('Content-Disposition'));
        $this->actingAs($this->equipe)->get(route('messages.fichier', $enCours))->assertNotFound();
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('messages.fichier', $f))->assertForbidden();
    }

    public function test_bouton_discussion_sur_la_fiche_et_menu(): void
    {
        $r = Reservation::factory()->create();
        $this->message($r);
        $this->actingAs($this->equipe)->get(route('contrats.fiche', $r))->assertOk()
            ->assertSee(route('messages.discussion', $r->id))->assertSee('Discussion client')->assertSee('Messages non lus');

        $sansMessages = Utilisateur::factory()->avecPermissions('salle')->create();
        $this->actingAs($sansMessages)->get(route('contrats.fiche', $r))->assertOk()->assertDontSee('Discussion client');
    }

    public function test_demande_importante_pour_chaque_service(): void
    {
        $contrat = Reservation::factory()->le(today()->addDays(5)->toDateString())->create(['noms_maries' => 'Sami & Rim']);
        $troupe = Reservation::factory()->service('troupe', $contrat)->le(today()->addDays(5)->toDateString())->create(['noms_maries' => 'Sami & Rim']);
        Reservation::factory()->service('limousine', $contrat)->le(today()->addDays(5)->toDateString())->create(['noms_maries' => 'Sami & Rim']);
        $m = $this->message($contrat, ['message' => 'Chanson Lamouni pour l\'entrée']);

        // la discussion propose les services réservés sur ce contrat
        $t = Livewire::actingAs($this->equipe)->test(Discussion::class, ['reservation' => $contrat])
            ->assertSee('Salle (serveurs)')->assertSee('Troupe')->assertSee('Limousine')->assertDontSee('Photographe');
        $t->call('important', $m->id, true, 'Entrée des mariés', ['troupe', 'limousine', 'inconnu']);
        $this->assertSame(['troupe', 'limousine'], $m->fresh()->listeServices());

        // la troupe la voit sur sa réservation ; le photographe et la salle non
        Livewire::actingAs(Utilisateur::factory()->avecPermissions('troupe')->create())->test(Espace::class, ['service' => 'troupe'])
            ->assertSee('Demandes importantes du couple')->assertSee('Entrée des mariés');
        $this->assertSame([$troupe->id], app(MessagesClientsService::class)->pourService([$troupe], 'troupe')->keys()->all());
        $this->assertTrue(app(MessagesClientsService::class)->pourService([$troupe], 'photographe')->isEmpty());
        $this->assertTrue(app(MessagesClientsService::class)->demandesDuJour($contrat->date_reservation->toDateString(), 'salle')->isEmpty());

        // demande notée au bureau pour la salle seulement (par défaut) ; une ancienne demande sans service = salle
        $this->actingAs($this->equipe);
        $t->set('mode', 'demande')->set('texte', 'Bougies sur les tables')->call('envoyer')->assertHasNoErrors();
        $demande = MessageClient::where('message', 'Bougies sur les tables')->sole();
        $this->assertSame(['salle'], $demande->listeServices());
        $this->assertCount(1, app(MessagesClientsService::class)->demandesDuJour($contrat->date_reservation->toDateString(), 'salle'));
        $t->set('mode', 'demande')->set('texte', 'Pétales de roses')->set('servicesDemande', ['photographe', 'troupe'])->call('envoyer');
        $this->assertSame(['troupe', 'photographe'], MessageClient::where('message', 'Pétales de roses')->sole()->listeServices());
        $this->assertSame(['salle'], MessageClient::services(null));
    }
}
