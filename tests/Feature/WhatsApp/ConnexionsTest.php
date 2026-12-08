<?php

namespace Tests\Feature\WhatsApp;

use App\Livewire\Sms\Connexion as ConnexionSms;
use App\Livewire\Sms\Page as PageSms;
use App\Livewire\WhatsApp\Connexion as ConnexionWhatsApp;
use App\Models\Utilisateur;
use App\Services\WhatsApp\CloudApi;
use App\Services\WhatsApp\Parametres;
use App\Services\WhatsApp\Reglages;
use App\Services\WhatsApp\Sms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ConnexionsTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('reglages');
        Reglages::oublier();
        Http::preventStrayRequests();
        Parametres::ecrire('notif_debut', now()->format('Y-m-d H:i:s'));
        $this->admin = Utilisateur::factory()->avecPermissions('whatsapp')->create(['nom' => 'Sonia']);
    }

    public function test_acces(): void
    {
        $photographe = Utilisateur::factory()->avecPermissions('whatsapp')->create(['role' => 'photographe']);
        $this->actingAs($photographe)->get(route('sms'))->assertOk()->assertSee('Pas connecté')->assertDontSee('Connexion SMS');
        $this->actingAs($photographe)->get(route('sms.connexion'))->assertForbidden();
        $this->actingAs($photographe)->get(route('whatsapp.connexion'))->assertForbidden();
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('sms'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('whatsapp'))->assertSee('Connexion WhatsApp');
        $this->actingAs($this->admin)->get(route('sms.connexion'))->assertOk();
        $this->actingAs($this->admin)->get(route('whatsapp.connexion'))->assertOk()->assertSee('Pas connecté');
    }

    public function test_connexion_sms_test_et_allumage(): void
    {
        Http::fake(['sms.test/*' => Http::response('OK')]);
        $t = Livewire::actingAs($this->admin)->test(ConnexionSms::class)
            ->set('url', 'https://sms.test/send?key={cle}&text={message}')->set('cle', 'SECRET42')
            ->call('enregistrer')->assertHasErrors('url') // {to} manquant
            ->set('url', 'https://sms.test/send?key={cle}&to={to}&from={from}&text={message}')->set('expediteur', 'Queen Park Events')
            ->call('enregistrer')->assertHasErrors('expediteur')
            ->set('expediteur', 'Queen Park')->call('enregistrer')->assertHasNoErrors()->assertSet('cle', '')
            ->assertSee('Déjà enregistré');
        $this->assertSame('SECRET42', Sms::reglages()['cle']);

        $t->set('telTest', '123')->call('tester')->assertHasErrors('telTest')
            ->set('telTest', '22 123 456')->call('tester')->assertSee('SMS de test envoyé à +21622123456');
        Http::assertSent(fn (Request $q) => str_contains($q->url(), 'to=21622123456'));

        $t->set('categories.fete', true)->call('enregistrerDestinataires')->call('basculer')->assertSee('Messages téléphone allumés');
        $this->assertNotNull(Sms::config());
        $this->assertTrue(Sms::reglages()['categories']['fete']);

        // Changer d'adresse éteint le canal ; le code reste
        $t->set('url', 'https://sms2.test/send?key={cle}&to={to}&text={message}')->call('enregistrer')->assertHasNoErrors();
        $this->assertNull(Sms::config());
        $this->assertSame('SECRET42', Sms::reglages()['cle']);
    }

    public function test_tunisiesms_reglages_tout_prets_et_codes_de_reponse(): void
    {
        $ok = '<?xml version="1.0" encoding="UTF-8" ?><response><status><status_code>200</status_code><status_msg>ok</status_msg><message_id>77</message_id></status></response>';
        $refus = '<?xml version="1.0" encoding="UTF-8" ?><response><status><status_code>442</status_code><status_msg>sender</status_msg></status></response>';
        Http::fake(['app.tunisiesms.tn/*' => Http::sequence()->push($ok)->push($refus)]);

        $t = Livewire::actingAs($this->admin)->test(ConnexionSms::class)
            ->call('tunisieSms')->assertSet('url', Sms::TUNISIESMS['url'])->assertSet('methode', 'GET')
            ->set('cle', 'Ab/c+d=')->set('expediteur', 'Queen park')->call('enregistrer')->assertHasNoErrors();

        $t->set('telTest', '22 123 456')->call('tester')->assertSee('SMS de test envoyé à +21622123456');
        Http::assertSent(fn (Request $q) => str_starts_with($q->url(), 'https://app.tunisiesms.tn/Api/Api.aspx?fct=sms&key=Ab%2Fc%2Bd%3D&mobile=21622123456&sms=Queen%20Park')
            && str_ends_with($q->url(), '&sender=Queen%20park'));

        // HTTP 200 mais code 442 : c'est un refus, expliqué en clair
        $t->call('tester')->assertSee("Refusé par le fournisseur (code 442) : nom d'expéditeur non autorisé");
    }

    public function test_page_sms_envoi_a_la_main_et_par_lot(): void
    {
        Http::fake(['sms.test/*' => Http::response('OK')]);
        Sms::enregistrer(['url' => 'https://sms.test/send?key={cle}&to={to}&text={message}', 'cle' => 'K', 'actif' => false]); // éteint : à la main
        $id = fn ($cle) => DB::table('sms_messages')->insertGetId(['cle' => $cle, 'type' => 'rappel_reste', 'source' => 'client:1', 'destinataire' => 'Sami',
            'telephone' => '21622123456', 'message' => 'Il reste 6 000,000 TND à régler.', 'statut' => 'en_attente']);
        $a = $id('a');
        $id('b');
        $id('c');

        $t = Livewire::actingAs($this->admin)->test(PageSms::class)
            ->assertSee('Il reste 6 000,000 TND à régler.')->assertSee('1 SMS')->assertSee('Éteint')->assertDontSee('Envoyer tout')
            ->call('envoyer', $a)->assertSee('SMS envoyé.')
            ->call('envoyer', $a)->assertSee('déjà envoyé')
            ->call('envoyerLot')->assertReturned(['envoyes' => 0, 'restants' => 0, 'erreur' => 'Le canal SMS est éteint.']);
        Sms::enregistrer(['actif' => true] + Sms::reglages());
        $t->call('envoyerLot')->assertReturned(['envoyes' => 2, 'restants' => 0, 'erreur' => ''])
            ->call('choisirOnglet', 'historique')->assertSee('Envoyé par Sonia');
        $this->assertSame(3, DB::table('sms_messages')->where('statut', 'envoye')->count());
    }

    public function test_connexion_whatsapp_textes_et_allumage(): void
    {
        $nbTextes = DB::table('whatsapp_modeles')->whereNotIn('code', CloudApi::SANS_MODELE)->count();
        Http::fake([
            'graph.facebook.com/v23.0/111?*' => Http::response(['verified_name' => 'Queen Park', 'display_phone_number' => '+216 70 000 000']),
            'graph.facebook.com/v23.0/222/message_templates?*' => Http::response(['data' => [['name' => 'x', 'status' => 'APPROVED']]]),
            'graph.facebook.com/v23.0/222/message_templates' => Http::response(['id' => '1', 'status' => 'PENDING']),
            'graph.facebook.com/v23.0/111/messages' => Http::response(['messages' => [['id' => 'wamid']]]),
        ]);

        $t = Livewire::actingAs($this->admin)->test(ConnexionWhatsApp::class)
            ->set('phoneNumberId', 'abc')->set('wabaId', '222')->call('enregistrer')->assertHasErrors('phoneNumberId')
            ->set('phoneNumberId', '111')->call('enregistrer')->assertHasErrors('token')
            ->set('token', ' EAAB TOKEN ')->call('enregistrer')->assertHasNoErrors()
            ->assertSee('Connecté')->assertSee('+216 70 000 000')->assertSee("0 / $nbTextes");
        $this->assertSame('EAABTOKEN', CloudApi::reglages()['token']);

        $t->call('basculer');
        $this->assertFalse(CloudApi::reglages()['actif']); // aucun texte approuvé : on ne peut pas allumer

        $t->call('soumettre', 'tous')->assertSee("$nbTextes textes envoyés à Meta");
        Http::assertSent(fn (Request $q) => $q->method() === 'POST' && str_ends_with($q->url(), '/message_templates')
            && $q['category'] === 'MARKETING' && str_starts_with($q['name'], 'qp_fete_'));
        $this->assertSame('PENDING', json_decode(Parametres::lire('tpl_contrat_nouveau'), true)['statut']);

        $t->set('telTest', '22 123 456')->call('tester')->assertSee('Message de test envoyé à +21622123456');

        // Meta approuve contrat_nouveau : on peut allumer
        $tpl = json_decode(Parametres::lire('tpl_contrat_nouveau'), true);
        Parametres::ecrire('tpl_contrat_nouveau', json_encode(['statut' => 'APPROVED'] + $tpl));
        $t->call('basculer')->assertSee('Envoi automatique allumé');
        $this->assertNotNull(CloudApi::config());
        $this->actingAs($this->admin)->get(route('whatsapp'))->assertSee('Envoi automatique allumé');
    }
}
