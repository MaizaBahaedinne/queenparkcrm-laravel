<?php

namespace Tests\Feature\Notifications;

use App\Livewire\Barre\Notifications;
use App\Livewire\Barre\PreparerTelephone;
use App\Livewire\Notifications\Liste;
use App\Livewire\Notifications\Reglages;
use App\Models\Salle;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Activite\Push;
use App\Services\EspaceClient\EspaceClientService;
use App\Services\JourJ\JourJService;
use App\Services\Paiements\PaiementService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Minishlink\WebPush\VAPID;
use Tests\TestCase;

class ActiviteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['queenpark.push.publique' => null, 'queenpark.push.privee' => null]); // pas d'envoi push pendant les tests
    }

    /** @return list<int> */
    private function recoivent(string $type): array
    {
        return DB::table('notifications_activite')->where('type', $type)->orderBy('id_utilisateur')->pluck('id_utilisateur')->map(fn ($v) => (int) $v)->all();
    }

    public function test_paiement_notifie_la_branche_et_ceux_qui_voient_tout(): void
    {
        $chef = Utilisateur::factory()->avecPermissions(['salle', 'revenu'])->create(['nom' => 'Chef']);
        $grandChef = Utilisateur::factory()->avecPermissions(['salle'])->create(['nom' => 'Grand chef']);
        $agent = Utilisateur::factory()->avecPermissions(['salle', 'revenu'])->create(['nom' => 'Agent']);
        $autre = Utilisateur::factory()->avecPermissions(['salle', 'revenu'])->create(['nom' => 'Autre']);
        $pdg = Utilisateur::factory()->avecPermissions(['salle', 'revenu', 'messages'])->create(['role' => 'pdg']);
        $limo = Utilisateur::factory()->avecPermissions(['limousine'])->create();
        $serveur = Utilisateur::factory()->serveur()->create();

        $fGrand = Serveur::create(['nom' => 'Grand chef', 'type_employe' => 'personnel', 'id_utilisateur' => $grandChef->id]);
        $fChef = Serveur::create(['nom' => 'Chef', 'type_employe' => 'personnel', 'id_utilisateur' => $chef->id, 'id_manager' => $fGrand->id]);
        Serveur::create(['nom' => 'Agent', 'type_employe' => 'personnel', 'id_utilisateur' => $agent->id, 'id_manager' => $fChef->id]);

        $r = Reservation::factory()->create(['prix_total' => 9000, 'avance' => 0, 'reste' => 9000, 'nom_client' => 'Ben Ali', 'prenom_client' => 'Sami']);
        app(PaiementService::class)->enregistrer($r, 1000, $agent);

        // toute la branche au-dessus de l'agent, et le PDG ; ni l'agent lui-même, ni un collègue hors branche, ni les pages sans rapport
        $this->assertSame([$chef->id, $grandChef->id, $pdg->id], $this->recoivent('paiement'));
        $n = DB::table('notifications_activite')->where('id_utilisateur', $chef->id)->first();
        // titre court, sans le nom du client (salle) ; l'acteur est enregistré à part pour son avatar
        $this->assertStringStartsWith('Paiement de 1 000', $n->titre);
        $this->assertStringNotContainsString('Ben Ali', $n->titre.$n->texte);
        $this->assertSame('Agent', $n->auteur);
        $this->assertSame($agent->id, (int) $n->id_auteur);
        $this->assertSame(route('contrats.fiche', $r, false), $n->lien);
        $this->assertNotContains($limo->id, $this->recoivent('paiement'));
        $this->assertNotContains($serveur->id, $this->recoivent('paiement'));

        // Réglages : « Autre » veut tout voir, le chef ne veut plus les paiements
        Livewire::actingAs($autre)->test(Reglages::class)->call('changer', 'paiement', 'portee', 'tous')->assertOk();
        Livewire::actingAs($chef)->test(Reglages::class)->call('changer', 'paiement', 'actif', false)->assertOk();
        DB::table('notifications_activite')->delete();
        app(PaiementService::class)->enregistrer($r, 500, $agent);
        $this->assertSame([$grandChef->id, $autre->id, $pdg->id], $this->recoivent('paiement'));

        // Un type hors de ses pages ne se règle pas
        $t = Livewire::actingAs($limo)->test(Reglages::class)->assertDontSee('Paiement encaissé');
        try {
            $t->call('changer', 'paiement', 'actif', true);
        } catch (\Throwable) {
        }
        $this->assertSame(0, DB::table('notifications_reglages')->where('id_utilisateur', $limo->id)->count());
    }

    public function test_action_refusee_rien_n_est_envoye(): void
    {
        $chef = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $agent = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $f = Serveur::create(['nom' => 'Chef', 'type_employe' => 'personnel', 'id_utilisateur' => $chef->id]);
        Serveur::create(['nom' => 'Agent', 'type_employe' => 'personnel', 'id_utilisateur' => $agent->id, 'id_manager' => $f->id]);
        $r = Reservation::factory()->create(['prix_total' => 1000, 'avance' => 0, 'reste' => 1000]);

        try {
            app(PaiementService::class)->enregistrer($r, 5000, $agent); // dépasse le reste
        } catch (\Throwable) {
        }
        $this->assertSame(0, DB::table('notifications_activite')->count());
    }

    public function test_message_client_pour_tous_ceux_qui_ont_la_page(): void
    {
        $a = Utilisateur::factory()->avecPermissions(['messages'])->create();
        $b = Utilisateur::factory()->avecPermissions(['messages', 'salle'])->create();
        $sans = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $r = Reservation::factory()->create(['nom_client' => 'Trabelsi', 'prenom_client' => 'Ines']);

        app(EspaceClientService::class)->ecrire($r->id, 'Bonjour, une question', []);

        $this->assertSame([$a->id, $b->id], $this->recoivent('message_client'));
        $n = DB::table('notifications_activite')->where('id_utilisateur', $a->id)->first();
        $this->assertSame('Bonjour, une question', $n->texte);
        $this->assertSame(route('messages.discussion', $r, false), $n->lien);
        $this->assertSame(1, MessageClient::where('id_reservation', $r->id)->count());
        $this->assertNotContains($sans->id, $this->recoivent('message_client'));
    }

    public function test_affectation_previent_seulement_les_nouveaux_affectes(): void
    {
        $chef = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $s1 = Utilisateur::factory()->serveur()->create();
        $s2 = Utilisateur::factory()->serveur()->create();
        $f1 = Serveur::create(['nom' => 'S1', 'type_employe' => 'serveur', 'poste' => 'serveur', 'id_utilisateur' => $s1->id]);
        $f2 = Serveur::create(['nom' => 'S2', 'type_employe' => 'serveur', 'poste' => 'serveur', 'id_utilisateur' => $s2->id]);
        $sansCompte = Serveur::create(['nom' => 'S3', 'type_employe' => 'serveur', 'poste' => 'serveur']);
        $r = Reservation::factory()->create();
        $jourJ = app(JourJService::class);

        $jourJ->affecter($r, [$f1->id, $sansCompte->id], $chef);
        $this->assertSame([$s1->id], $this->recoivent('affectation'));

        $jourJ->affecter($r, [$f1->id, $f2->id], $chef);
        $this->assertSame([$s1->id, $s2->id], $this->recoivent('affectation')); // S1 n'est pas prévenu une 2e fois
        $this->assertSame(route('serveur.soiree', $r, false), DB::table('notifications_activite')->where('id_utilisateur', $s2->id)->value('lien'));

        // Le serveur voit la cloche dans son espace, avec seulement les événements personnels dans ses réglages
        $this->actingAs($s2)->get(route('serveur.accueil'))->assertOk()->assertSee('aria-label="Notifications', false);
        $this->assertSame(['affectation'], array_keys(Activite::typesPour($s2)));
        $this->actingAs($s2)->get(route('notifications.reglages'))->assertOk()->assertSee('Je suis affecté(e) à une fête');
    }

    public function test_cloche_lire_et_tout_marquer_lu(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $r = Reservation::factory()->create();
        $id = DB::table('notifications_activite')->insertGetId(['id_utilisateur' => $u->id, 'type' => 'paiement', 'titre' => 'Paiement de 500 DT', 'texte' => 'par Sonia',
            'lien' => route('contrats.fiche', $r, false), 'id_reservation' => $r->id, 'cree_le' => now()]);
        DB::table('notifications_activite')->insert(['id_utilisateur' => $u->id, 'type' => 'annulation', 'titre' => 'Contrat annulé', 'cree_le' => now()]);
        $autre = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $idAutre = DB::table('notifications_activite')->insertGetId(['id_utilisateur' => $autre->id, 'type' => 'paiement', 'titre' => 'Pas pour moi', 'cree_le' => now()]);

        $t = Livewire::actingAs($u)->test(Notifications::class)
            ->assertSee('Paiement de 500 DT')->assertSee('Contrat annulé')->assertDontSee('Pas pour moi')->assertSet('nonLues', 2);
        $t->call('ouvrir', $id)->assertRedirect(route('contrats.fiche', $r, false));
        $this->assertNotNull(DB::table('notifications_activite')->where('id', $id)->value('lu_le'));

        $t->call('ouvrir', $idAutre); // la notification d'un autre : rien
        $this->assertNull(DB::table('notifications_activite')->where('id', $idAutre)->value('lu_le'));

        $t->call('toutLu')->assertSet('nonLues', 0);
        $this->assertSame(0, DB::table('notifications_activite')->where('id_utilisateur', $u->id)->whereNull('lu_le')->count());
    }

    public function test_affichage_symbole_avatar_et_reperes_sans_client_pour_la_salle(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $sonia = Utilisateur::factory()->create(['nom' => 'Sonia Agent']);
        $salle = Salle::factory()->create(['nom' => 'Ambassadeur']);
        $r = Reservation::factory()->create(['service_id' => $salle->id, 'date_reservation' => '2027-06-12', 'prix_total' => 9000, 'avance' => 2000, 'reste' => 7000,
            'nom_client' => 'Trabelsi', 'prenom_client' => 'Ines']);
        // ancienne notification : nom du client dans le titre, acteur dans le texte
        DB::table('notifications_activite')->insert(['id_utilisateur' => $u->id, 'type' => 'paiement', 'titre' => 'Paiement de 500 DT · Salle N° 4 du 12/06/2027 · Ines Trabelsi',
            'texte' => 'Reste : 7 000 · par Sonia Agent', 'auteur' => 'Sonia Agent', 'id_auteur' => $sonia->id, 'id_reservation' => $r->id, 'lien' => '/x', 'cree_le' => now()]);

        Livewire::actingAs($u)->test(Notifications::class)
            ->assertSee('Paiement de 500 DT')->assertDontSee('Trabelsi')->assertSee('Ambassadeur')->assertSee('12/06/2027')
            ->assertSee('9 000')->assertSee('Reste 7 000')->assertSee('Sonia Agent')->assertSee('bi-cash-stack', false)
            ->assertSee('Voir toutes les notifications');

        $this->actingAs($u)->get(route('notifications'))->assertOk()->assertSee('Notifications')->assertSee("Aujourd'hui")->assertDontSee('Trabelsi');
        Livewire::actingAs($u)->test(Liste::class)->set('groupe', 'Réservations')->assertSee('Aucune notification.')
            ->set('groupe', 'Paiements')->assertSee('Paiement de 500 DT')->call('toutLu')->assertSee('Tout est lu.');
    }

    public function test_reglages_et_telephones(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $abonnement = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => 'BCLE', 'auth' => 'AUTH']];

        $t = Livewire::actingAs($u)->test(Reglages::class)
            ->assertSee('Nouveau contrat de salle')->assertDontSee("Message d'un client")
            ->call('abonner', $abonnement, 'Android · Chrome')
            ->call('abonner', $abonnement, 'Android · Chrome') // deux fois : une seule ligne
            ->call('abonner', ['endpoint' => 'http://pas-https', 'keys' => ['p256dh' => 'x', 'auth' => 'y']]);
        $this->assertSame(1, DB::table('push_abonnements')->where('id_utilisateur', $u->id)->count());

        $t->call('tout', 'push', false);
        $this->assertSame(0, DB::table('notifications_reglages')->where('id_utilisateur', $u->id)->where('push', true)->count());
        $this->assertGreaterThan(0, DB::table('notifications_reglages')->where('id_utilisateur', $u->id)->count());
        $this->assertFalse(Activite::reglage($u, 'contrat_nouveau', DB::table('notifications_reglages')->where(['id_utilisateur' => $u->id, 'type' => 'contrat_nouveau'])->first())['push']);

        // PDG : voit tout par défaut ; les autres, leur équipe
        $pdg = Utilisateur::factory()->avecPermissions(['salle', 'revenu', 'messages'])->create(['role' => 'pdg']);
        $this->assertSame('tous', Activite::reglage($pdg, 'paiement')['portee']);
        $this->assertSame('equipe', Activite::reglage($u, 'paiement')['portee']);

        $t->call('oublier', DB::table('push_abonnements')->value('id'));
        $this->assertSame(0, DB::table('push_abonnements')->count());
    }

    public function test_preparer_le_telephone(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($u)->get(route('salles'))->assertOk()->assertSee('Préparer votre téléphone')->assertSee('Autoriser la caméra')->assertSee('Autoriser la localisation');

        $serveur = Utilisateur::factory()->serveur()->create();
        $this->actingAs($serveur)->get(route('serveur.accueil'))->assertOk()->assertSee('Préparer votre téléphone');

        Livewire::actingAs($u)->test(PreparerTelephone::class)
            ->call('abonner', ['endpoint' => 'https://web.push.apple.com/xyz', 'keys' => ['p256dh' => 'BCLE', 'auth' => 'AUTH']], 'iPhone / iPad · Safari', true);
        $this->assertSame('iPhone / iPad · Safari', DB::table('push_abonnements')->where('id_utilisateur', $u->id)->value('appareil'));
    }

    public function test_envoi_push_reel_avec_reseau_simule(): void
    {
        $cles = VAPID::createVapidKeys();
        config(['queenpark.push.publique' => $cles['publicKey'], 'queenpark.push.privee' => $cles['privateKey'], 'queenpark.push.sujet' => 'http://127.0.0.1:8000']);
        $reseau = new MockHandler([new Response(201), new Response(410, [], 'expired')]);
        $this->app->instance(Push::CLIENT_HTTP, new Client(['handler' => HandlerStack::create($reseau)]));

        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();
        // vraies clés de navigateur (format P-256), points d'envoi fictifs
        $cle = ['p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM', 'auth' => 'tBHItJI5svbpez7KI4CCXg'];
        Push::abonner($u->id, ['endpoint' => 'https://fcm.googleapis.com/fcm/send/a', 'keys' => $cle], 'Android');
        Push::abonner($u->id, ['endpoint' => 'https://web.push.apple.com/b', 'keys' => $cle], 'iPhone');

        Livewire::actingAs($u)->test(Reglages::class)->call('tester')
            ->assertSee("Notification d'essai envoyée à 1 appareil(s).")->assertSee('HTTP 410');
        $this->assertSame(['Android'], DB::table('push_abonnements')->pluck('appareil')->all()); // l'abonnement expiré est oublié
        $this->assertSame('https://queenpark.tn', Push::sujet()); // Apple refuse http
        $this->assertSame(0, $reseau->count());
    }
}
