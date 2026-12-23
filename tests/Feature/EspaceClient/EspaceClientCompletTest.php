<?php

namespace Tests\Feature\EspaceClient;

use App\Livewire\Client\Accueil;
use App\Livewire\Client\CourseLimousine;
use App\Livewire\Client\Limousine;
use App\Livewire\Client\Messagerie;
use App\Livewire\Client\Soiree;
use App\Models\EspaceClient;
use App\Models\FichierMessage;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Satisfaction;
use App\Services\Limousine\Course;
use App\Services\WhatsApp\Notifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\EspaceClientTests;
use Tests\TestCase;

class EspaceClientCompletTest extends TestCase
{
    use EspaceClientTests;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('messages_clients');
        Storage::fake('satisfaction');
    }

    private function jpeg(): string
    {
        $img = imagecreatetruecolor(40, 30);
        ob_start();
        imagejpeg($img);

        return (string) ob_get_clean();
    }

    /** Envoie une photo en deux morceaux ; retourne le jeton. */
    private function televerser(EspaceClient $compte, string $contenu, string $nom = 'photo.jpg'): string
    {
        $d = $this->actingAs($compte, 'client')->postJson(route('client.televerser'), ['action' => 'debut', 'nom' => $nom, 'taille' => strlen($contenu)])
            ->assertJson(['ok' => true])->json();
        $moitie = intdiv(strlen($contenu), 2);
        $this->postJson(route('client.televerser'), ['action' => 'morceau', 'jeton' => $d['jeton'], 'debut' => 0,
            'morceau' => UploadedFile::fake()->createWithContent('blob', substr($contenu, 0, $moitie))])->assertJson(['ok' => true, 'recu' => $moitie]);
        // morceau rejoué (connexion coupée) : le serveur répond où reprendre
        $this->postJson(route('client.televerser'), ['action' => 'morceau', 'jeton' => $d['jeton'], 'debut' => 0,
            'morceau' => UploadedFile::fake()->createWithContent('blob', substr($contenu, 0, $moitie))])->assertJson(['ok' => true, 'recu' => $moitie]);
        $this->postJson(route('client.televerser'), ['action' => 'morceau', 'jeton' => $d['jeton'], 'debut' => $moitie,
            'morceau' => UploadedFile::fake()->createWithContent('blob', substr($contenu, $moitie))])->assertJson(['ok' => true, 'recu' => strlen($contenu)]);

        $this->postJson(route('client.televerser'), ['action' => 'fin', 'jeton' => $d['jeton']])->assertJson(['ok' => true, 'type' => 'photo']);

        return $d['jeton'];
    }

    public function test_accueil_complet(): void
    {
        $c = Reservation::factory()->le(today()->addDays(40)->toDateString())->create(['prix_total' => 9000, 'avance' => 3000, 'reste' => 6000, 'options_choisies' => 'Décoration florale, Type: x']);
        $limo = Reservation::factory()->service('limousine', $c)->le(today()->addDays(40)->toDateString())->create(['prix_total' => 500, 'avance' => 500, 'reste' => 0,
            'options_choisies' => json_encode(['voiture' => 'Chrysler', 'destinations' => ['Maison'], 'arrivee' => ''])]);
        MessageClient::create(['id_reservation' => $c->id, 'message' => 'Bienvenue chez nous', 'auteur' => 'admin', 'lu' => true, 'date_message' => now()]);

        $compte = $this->compte($c);
        // Chaque contrat à part sur l'accueil, même le service lié au contrat de salle
        $this->actingAs($compte, 'client')->get(route('client.accueil'))->assertOk()
            ->assertSee('Compte à rebours avant le début')->assertSee('Votre prochain événement')->assertSee('Planning des événements')->assertSee(route('client.contrat', $c->id))->assertSee(route('client.contrat', $limo->id))
            ->assertSee('Lié au contrat Salle N°')->assertSee('1 nouveau(x)');
        // Le contrat de salle : ses détails et ses propres paiements ; le service lié n'y est qu'en lien
        $this->get(route('client.contrat', $c->id))->assertOk()
            ->assertSee('Décoration florale')->assertDontSee('Type: x')
            ->assertSee('9 000,000 TND')->assertSee('6 000,000 TND')->assertDontSee('9 500,000 TND')
            ->assertSee('avant le '.today()->addDays(10)->format('d/m/Y'))
            ->assertSee('Services liés')->assertSee(route('client.contrat', $limo->id))
            ->assertSee('Temps restant avant la fête')
            ->assertSee('wa.me/21654419959')
            ->assertDontSee('Votre soirée : équipe');
        // Le service lié a sa propre page : détails, itinéraire, localisation
        $this->get(route('client.contrat', $limo->id))->assertOk()
            ->assertSee('Contrat séparé, lié à votre contrat de salle')->assertSee('Chrysler')->assertSee('Étape 1')
            ->assertSee('Envoyer ma localisation au chauffeur')->assertSee('500,000 TND')->assertDontSee('Décoration florale');
        $this->get(route('client.messagerie'))->assertOk()->assertSee('Bienvenue chez nous');
        $this->assertNotNull(MessageClient::first()->date_vu_client);
    }

    public function test_ecrire_avec_photo_et_limite_du_jour(): void
    {
        $c = Reservation::factory()->create();
        $compte = $this->compte($c);
        $jeton = $this->televerser($compte, $this->jpeg());

        Livewire::actingAs($compte, 'client')->test(Messagerie::class)
            ->call('ecrire', '  ', [])->assertReturned(fn ($r) => $r['ok'] === false)
            ->call('ecrire', 'Voici la déco souhaitée', [$jeton])->assertReturned(['ok' => true])
            ->assertSee('Voici la déco souhaitée');

        $m = MessageClient::where('auteur', 'client')->sole();
        $f = FichierMessage::sole();
        $this->assertSame([$m->id, 'lie'], [(int) $f->id_message, $f->statut]);
        $this->assertNotNull($f->apercu);
        $this->get(route('client.fichier', $f))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('client.fichier', $f).'?apercu=1')->assertOk();

        for ($i = 1; $i < 10; $i++) {
            MessageClient::create(['id_reservation' => $c->id, 'message' => "m$i", 'auteur' => 'client', 'lu' => false, 'date_message' => now()]);
        }
        Livewire::actingAs($compte, 'client')->test(Messagerie::class)
            ->call('ecrire', 'Encore un', [])->assertReturned(fn ($r) => str_contains($r['erreur'], 'limite'));
    }

    public function test_fichiers_isoles_entre_contrats_et_faux_fichiers_refuses(): void
    {
        $a = $this->compte(Reservation::factory()->create());
        $b = $this->compte(Reservation::factory()->create());
        $jeton = $this->televerser($a, $this->jpeg());

        // B ne peut ni finir l'envoi de A, ni l'attacher, ni le voir
        $this->actingAs($b, 'client')->postJson(route('client.televerser'), ['action' => 'fin', 'jeton' => $jeton])->assertJson(['ok' => false, 'erreur' => 'Envoi introuvable.']);
        Livewire::actingAs($b, 'client')->test(Messagerie::class)->call('ecrire', '', [$jeton])->assertReturned(fn ($r) => $r['ok'] === false);
        Livewire::actingAs($a, 'client')->test(Messagerie::class)->call('ecrire', 'ok', [$jeton]);
        $this->actingAs($b, 'client')->get(route('client.fichier', FichierMessage::sole()))->assertNotFound();

        // un « .jpg » qui n'est pas une image, un format refusé
        $d = $this->actingAs($a, 'client')->postJson(route('client.televerser'), ['action' => 'debut', 'nom' => 'x.jpg', 'taille' => 11])->json();
        $this->postJson(route('client.televerser'), ['action' => 'morceau', 'jeton' => $d['jeton'], 'debut' => 0, 'morceau' => UploadedFile::fake()->createWithContent('b', '<?php x();?')]);
        $this->postJson(route('client.televerser'), ['action' => 'fin', 'jeton' => $d['jeton']])->assertJson(['ok' => false]);
        $this->postJson(route('client.televerser'), ['action' => 'debut', 'nom' => 'virus.exe', 'taille' => 10])->assertJson(['ok' => false]);
        $this->assertSame(1, FichierMessage::count());
    }

    public function test_soiree_ouverte_le_jour_j_avec_avis_et_decharge(): void
    {
        $futur = Reservation::factory()->le(today()->addDays(5)->toDateString())->create();
        $this->actingAs($this->compte($futur), 'client')->get(route('client.soiree'))->assertNotFound();

        $c = Reservation::factory()->le(today()->subDay()->toDateString())->create(['noms_maries' => 'Sami & Rim']);
        $compte = $this->compte($c);
        $s = DB::table('serveurs')->insertGetId(['nom' => 'karim']);
        DB::table('reservation_serveurs')->insert(['id_reservation' => $c->id, 'id_serveur' => $s]);
        DB::table('reservation_entrees')->insert(['id_reservation' => $c->id, 'quantite' => '2', 'nature' => 'Pièce montée', 'moment' => 'Fin']);
        Storage::disk('satisfaction')->put('ecran.jpg', $this->jpeg());
        Satisfaction::create(['id_reservation' => $c->id, 'note_salle' => 5, 'note_service' => 4, 'nom_receptionnaire' => 'Rim', 'photo_client' => 'uploads/satisfaction/ecran.jpg', 'date_ajout' => now()]);

        $this->actingAs($compte, 'client')->get(route('client.accueil'))->assertSee('Votre soirée du');
        $this->get(route('client.soiree'))->assertOk()->assertSee('karim')->assertSee('Pièce montée')->assertSee('Envoyer mon avis');
        $this->get(route('client.soiree.decharge'))->assertOk()->assertSee('Rim');
        $this->get(route('client.soiree.photo'))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        Livewire::actingAs($compte, 'client')->test(Soiree::class)
            ->call('donnerAvis')->assertHasErrors('noteSalle')
            ->set('noteSalle', 5)->set('noteService', 3)->set('reclamation', 'La musique était trop forte')
            ->call('donnerAvis')->assertHasNoErrors()->assertSee('Merci, votre avis est enregistré.');
        $this->assertDatabaseHas('clients_avis', ['id_reservation' => $c->id, 'note_service' => 3]);
        $this->assertSame("⚠️ RÉCLAMATION\nLa musique était trop forte", MessageClient::where('id_reservation', $c->id)->sole()->message);

        // Même réclamation renvoyée : pas de second message
        Livewire::actingAs($compte, 'client')->test(Soiree::class)->assertSet('noteService', 3)->set('noteService', 4)->call('donnerAvis');
        $this->assertSame(1, MessageClient::where('id_reservation', $c->id)->count());

        // Sur la page du contrat : entrées avec consommé / retour, et l'évaluation à chaud
        DB::table('reservation_entrees')->where('id_reservation', $c->id)->update(['quantite_consommee' => '1', 'quantite_restante' => '1']);
        $this->actingAs($compte, 'client')->get(route('client.contrat', $c->id))->assertOk()
            ->assertSee('Entrées &amp; retours', false)->assertSee('Pièce montée')->assertSee('Consommé')->assertSee('Retour')
            ->assertSee('Évaluation à chaud')->assertSee('Remplie par')->assertSee('Rim');

        // Aussi dans « Documents » et sur la page du contrat, avec sa photo
        $this->actingAs($compte, 'client')->get(route('client.documents'))->assertSee('Évaluation &amp; Décharge de Responsabilité', false)
            ->assertSee(route('client.document', [$c->id, 'decharge']));
        $this->get(route('client.contrat', $c->id))->assertSee(route('client.document', [$c->id, 'decharge']));
        $this->get(route('client.document', [$c->id, 'decharge']))->assertOk()->assertSee('Rim')->assertSee(route('client.document.photo', $c->id));
        $this->get(route('client.document.photo', $c->id))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        // Un autre couple ne voit pas cette décharge
        $autre = $this->compte(Reservation::factory()->le(today()->toDateString())->create());
        $this->actingAs($autre, 'client')->get(route('client.soiree.decharge'))->assertNotFound();
        $this->get(route('client.document', [$c->id, 'decharge']))->assertNotFound();
        $this->get(route('client.document.photo', $c->id))->assertNotFound();
    }

    public function test_avis_refuse_avant_la_fin_de_la_soiree(): void
    {
        $this->travelTo(today()->setTime(20, 0));
        $c = Reservation::factory()->le(today()->toDateString())->create(['heure_debut' => '19:00:00', 'heure_fin' => '01:00:00']);

        Livewire::actingAs($this->compte($c), 'client')->test(Soiree::class)
            ->assertSee('Après la fin de la soirée')
            ->set('noteSalle', 5)->set('noteService', 5)->call('donnerAvis')->assertHasErrors('general');
        $this->assertDatabaseCount('clients_avis', 0);
    }

    public function test_localisation_de_la_limousine(): void
    {
        $c = Reservation::factory()->create();
        $limo = Reservation::factory()->service('limousine', $c)->le(today()->addDays(3)->toDateString())->create([
            'options_choisies' => json_encode(['voiture' => 'Chrysler', 'destinations' => ['Maison de la mariée'], 'arrivee' => ''], JSON_UNESCAPED_UNICODE)]);
        $wa = DB::table('whatsapp_messages')->insertGetId(['cle' => 'x', 'type' => 'presta_rappel', 'id_reservation' => $limo->id, 'source' => 'limousine:1',
            'message' => "Trajet\n".app(Notifications::class)->trajet(json_decode($limo->options_choisies, true))."\n\nFin", 'statut' => 'en_attente']);
        $compte = $this->compte($c);

        $this->actingAs($compte, 'client')->get(route('client.limousine', $limo->id))->assertOk()->assertSee('Maison de la mariée')->assertSee('Point 2');

        Livewire::actingAs($compte, 'client')->test(Limousine::class, ['limousine' => $limo->id])
            ->call('placer', 0, 48.85, 2.35)->assertReturned(['ok' => false])->assertSee('en Tunisie')
            ->call('placer', 5, 36.8, 10.18)->assertReturned(['ok' => false])
            ->call('placer', 0, 36.80001, 10.18002)->assertReturned(['ok' => true])->assertSee('Localisation du point 1 enregistrée')
            ->call('placer', 1, 36.7, 10.2)->assertReturned(['ok' => true]);

        $opt = json_decode($limo->fresh()->options_choisies, true);
        $this->assertSame(['Maison de la mariée|36.80001,10.18002', 'Localisation du client|36.7,10.2'], $opt['destinations']);
        $this->assertStringContainsString('https://www.google.com/maps?q=36.80001,10.18002', DB::table('whatsapp_messages')->where('id', $wa)->value('message'));
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => $c->id, 'modifie_par' => 'Client (espace client)']);

        // limousine d'un autre contrat, ou passée : introuvable
        $autre = Reservation::factory()->service('limousine')->le(today()->addDays(3)->toDateString())->create();
        $this->actingAs($compte, 'client')->get(route('client.limousine', $autre->id))->assertNotFound();
        $limo->update(['date_reservation' => today()->subDay()->toDateString()]);
        $this->get(route('client.limousine', $limo->id))->assertNotFound();
    }

    public function test_accueil_avec_le_planning_de_la_soiree_et_les_evenements_a_venir_ou_passes(): void
    {
        $c = Reservation::factory()->le(today()->addDays(20)->toDateString())->create(['noms_maries' => 'Sami & Rim', 'heure_debut' => '20:00:00', 'heure_fin' => '23:30:00']);
        $ancien = Reservation::factory()->le(today()->subYear()->toDateString())->create(['telephone' => $c->telephone, 'noms_maries' => 'Fiançailles Sami & Rim']);
        $compte = $this->compte($c);

        Livewire::actingAs($compte, 'client')->test(Accueil::class)
            ->assertSee('Planning de la soirée')->assertSee('20:00 → 23:30')
            ->assertSee('Planning des événements')->assertSee(route('client.contrat', $c->id))->assertDontSee(route('client.contrat', $ancien->id))
            ->call('choisirVue', 'passe')->assertSee(route('client.contrat', $ancien->id))->assertDontSee(route('client.contrat', $c->id));
    }

    public function test_la_limousine_en_direct_sur_l_accueil_des_que_la_course_commence(): void
    {
        $c = Reservation::factory()->le(today()->toDateString())->create(['heure_debut' => '20:00:00', 'heure_fin' => '23:30:00']);
        $limo = Reservation::factory()->service('limousine', $c)->le(today()->toDateString())->create(['heure_debut' => '17:00:00', 'heure_fin' => '17:00:00',
            'options_choisies' => json_encode(['voiture' => 'Chrysler', 'destinations' => ['Maison de la mariée|36.86,10.16', 'Coiffeur|36.88,10.32'], 'arrivee' => 'Queen Park'])]);
        $autre = Reservation::factory()->service('limousine')->le(today()->toDateString())->create(['telephone' => '98765432']);
        $compte = $this->compte($c);

        // le composant est sur l'accueil le jour de la fête, mais rien ne s'affiche avant le départ
        $this->actingAs($compte, 'client')->get(route('client.accueil'))->assertOk()->assertSee('Votre limousine · en direct')->assertSee('suiviCourseClient(', false);
        $vue = Livewire::actingAs($compte, 'client')->test(CourseLimousine::class, ['limoId' => $limo->id]);
        $this->assertSame('bientot', $vue->instance()->etat(app(Course::class))['statut']);

        // le chauffeur appelle, démarre, puis arrive au point 1 et repart
        $course = app(Course::class);
        $course->confirmerPoint($limo);
        $course->demarrer($limo);
        $course->positionChauffeur($limo, 36.80, 10.20);
        $d = $vue->instance()->etat($course);
        $this->assertSame('en_route', $d['statut']);
        $this->assertSame('Maison de la mariée', $d['point']);
        $this->assertSame(['lat' => 36.8, 'lng' => 10.2, 'cap' => null], $d['chauffeur']);
        $this->assertSame(['en_cours', 'a_venir', 'a_venir'], array_column($d['points'], 'statut'));
        $this->assertNotNull($d['points'][0]['eta']);

        $course->arrive($limo);
        $this->assertSame('arrive', $vue->instance()->etat($course)['statut']);
        $course->repartir($limo);
        $d = $vue->instance()->etat($course);
        $this->assertSame(['fait', 'en_cours', 'a_venir'], array_column($d['points'], 'statut'));
        $this->assertSame(33, $d['progression']);

        // la limousine d'un autre client n'est pas visible
        Livewire::actingAs($compte, 'client')->test(CourseLimousine::class, ['limoId' => $autre->id])->assertNotFound();
    }

    public function test_le_hero_montre_la_salle_reservee_ou_le_service(): void
    {
        $c = Reservation::factory()->le(today()->addDays(30)->toDateString())->create();
        $limo = Reservation::factory()->service('limousine', $c)->le(today()->addDays(30)->toDateString())->create(['options_choisies' => json_encode(['voiture' => 'X', 'destinations' => ['Maison'], 'arrivee' => ''])]);
        $troupe = Reservation::factory()->service('troupe', $c)->le(today()->addDays(30)->toDateString())->create();
        DB::table('vitrine_photos')->insert(['id_salle' => $c->service_id, 'fichier' => 'salle-reservee.jpg', 'ordre' => 1]);
        DB::table('vitrine_photos')->insert(['id_salle' => null, 'fichier' => 'galerie.jpg', 'ordre' => 1]);
        DB::table('vitrine_medias')->insert(['cible' => 'limousine', 'type' => 'photo', 'fichier' => 'limousine-blanche.jpg', 'ordre' => 1]);
        $compte = $this->compte($c);

        $this->actingAs($compte, 'client')->get(route('client.contrat', $c->id))->assertOk()->assertSee('uploads/vitrine/salle-reservee.jpg');
        $this->get(route('client.contrat', $limo->id))->assertOk()->assertSee('uploads/vitrine/limousine-blanche.jpg')->assertDontSee('salle-reservee.jpg');
        // la troupe sans photo sur le site : la photo de la salle du contrat lié
        $this->get(route('client.contrat', $troupe->id))->assertOk()->assertSee('uploads/vitrine/salle-reservee.jpg');
        // la fête (« Votre fête ») sur l'accueil : la salle
        $this->get(route('client.accueil'))->assertOk()->assertSee('uploads/vitrine/salle-reservee.jpg');
    }
}
