<?php

namespace Tests\Feature\Meta;

use App\Http\Controllers\Meta\WebhookController;
use App\Livewire\Meta\Connexion;
use App\Livewire\Meta\Conversations;
use App\Models\MetaConversation;
use App\Models\MetaEvenement;
use App\Models\MetaMessage;
use App\Models\Prospect;
use App\Models\Utilisateur;
use App\Services\Meta\Assistant;
use App\Services\Meta\Graph;
use App\Services\Meta\Traitement;
use App\Services\Vitrine\SiteVitrine;
use App\Services\WhatsApp\Reglages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AssistantMetaTest extends TestCase
{
    use RefreshDatabase;

    /** Réponses de Claude jouées dans l'ordre, et les appels reçus */
    private array $reponses = [];

    private array $appels = [];

    /** Ce que Meta répond sur le propriétaire du jeton */
    private array $moi = ['id' => '111', 'name' => 'Queen Park'];

    /** Pages d'un jeton utilisateur (null : le jeton est celui de la page) */
    private ?array $comptes = null;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('reglages');
        Reglages::oublier();
        WebhookController::$attente = 0;
        Graph::enregistrer(['page_id' => '111', 'instagram_id' => '222', 'page_token' => 'jeton', 'app_secret' => 'secret',
            'verify_token' => 'verif', 'cle_ia' => 'cle', 'actif' => true]);
        Http::fake([
            'graph.facebook.com/*/111/messages' => Http::response(['recipient_id' => '900', 'message_id' => 'm_envoye_'.uniqid()]),
            'graph.facebook.com/*/comments' => Http::response(['id' => 'rep1']),
            'graph.facebook.com/*/replies' => Http::response(['id' => 'rep2']),
            'graph.facebook.com/*/me/accounts*' => fn () => $this->comptes === null
                ? Http::response(['error' => ['message' => 'Tried accessing nonexisting field (accounts)', 'code' => 100]], 400)
                : Http::response(['data' => $this->comptes]),
            'graph.facebook.com/*/me?*' => fn () => Http::response($this->moi),
            'graph.facebook.com/*/published_posts*' => fn () => Http::response(['data' => [
                ['id' => '111_1', 'created_time' => now()->subDays(5)->toIso8601String(), 'permalink_url' => 'https://facebook.com/p/1', 'comments' => ['data' => [
                    ['id' => '1_c1', 'message' => 'Bkadech salle ?', 'from' => ['id' => '555', 'name' => 'Amel'], 'created_time' => now()->subDays(4)->toIso8601String()],
                    ['id' => '1_c2', 'message' => 'Merci, on vous écrit en privé', 'from' => ['id' => '111', 'name' => 'Queen Park'], 'parent' => ['id' => '1_c1'], 'created_time' => now()->subDays(4)->toIso8601String()],
                    ['id' => '1_c3', 'message' => 'Magnifique 😍', 'from' => ['id' => '666', 'name' => 'Karim'], 'created_time' => now()->subDays(3)->toIso8601String()],
                ]]],
                ['id' => '111_0', 'created_time' => now()->subYear()->toIso8601String(), 'comments' => ['data' => [
                    ['id' => '0_c1', 'message' => 'Trop ancien', 'from' => ['id' => '9'], 'created_time' => now()->subYear()->toIso8601String()],
                ]]],
            ]]),
            'graph.facebook.com/*/222/media*' => fn () => Http::response(['data' => [
                ['id' => 'ig1', 'timestamp' => now()->subDays(6)->toIso8601String(), 'permalink' => 'https://instagram.com/p/1', 'comments' => ['data' => [
                    ['id' => 'igc1', 'text' => 'Dispo juillet ?', 'username' => 'rania', 'timestamp' => now()->subDays(6)->toIso8601String(),
                        'replies' => ['data' => [['text' => 'On vous répond en DM', 'username' => 'queenpark']]]],
                    ['id' => 'igc2', 'text' => 'Merci pour la soirée', 'username' => 'queenpark', 'timestamp' => now()->subDays(6)->toIso8601String()],
                ]]],
            ]]),
            'graph.facebook.com/*/222?fields=username*' => Http::response(['username' => 'queenpark']),
            'graph.facebook.com/*conversations*' => fn (Request $r) => $this->conversationsMeta($r),
            'graph.facebook.com/*' => Http::response(['first_name' => 'Amel', 'last_name' => 'Ben Ali']),
        ]);
        $test = $this;
        $this->app->instance(Assistant::class, new class(app(SiteVitrine::class), $test) extends Assistant
        {
            public function __construct(SiteVitrine $site, private $test)
            {
                parent::__construct($site);
            }

            protected function appeler(array $system, array $messages, array $outils = [], ?array $format = null): object
            {
                return $this->test->claude($system, $messages, $outils, $format);
            }
        });
    }

    public function claude(array $system, array $messages, array $outils, ?array $format): object
    {
        $this->appels[] = compact('system', 'messages', 'outils', 'format');

        return array_shift($this->reponses) ?? $this->texte('…');
    }

    private function texte(string $t): object
    {
        return (object) ['stopReason' => 'end_turn', 'content' => [(object) ['type' => 'text', 'text' => $t]]];
    }

    private function outil(string $nom, array $entree): object
    {
        return (object) ['stopReason' => 'tool_use', 'content' => [(object) ['type' => 'tool_use', 'id' => 'tu_'.$nom, 'name' => $nom, 'input' => $entree]]];
    }

    private function webhook(array $charge, ?string $signature = null)
    {
        $corps = json_encode($charge);

        return $this->call('POST', route('meta.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $signature ?? 'sha256='.hash_hmac('sha256', $corps, 'secret'),
        ], $corps);
    }

    private function message(string $mid, string $texte, string $de = '555', bool $echo = false): array
    {
        return ['object' => 'page', 'entry' => [['id' => '111', 'messaging' => [[
            'sender' => ['id' => $echo ? '111' : $de], 'recipient' => ['id' => $echo ? $de : '111'], 'timestamp' => 1,
            'message' => ['mid' => $mid, 'text' => $texte] + ($echo ? ['is_echo' => true] : []),
        ]]]]];
    }

    public function test_verification_de_l_abonnement_par_meta(): void
    {
        $this->get(route('meta.webhook.verifier', ['hub.mode' => 'subscribe', 'hub.verify_token' => 'verif', 'hub.challenge' => '4242']))
            ->assertOk()->assertSee('4242');
        $this->get(route('meta.webhook.verifier', ['hub.mode' => 'subscribe', 'hub.verify_token' => 'faux', 'hub.challenge' => '4242']))
            ->assertForbidden();
    }

    public function test_signature_obligatoire_et_pas_de_doublon(): void
    {
        $this->webhook($this->message('mid.1', 'Salam'), 'sha256=faux')->assertForbidden();
        $this->assertSame(0, MetaEvenement::count());

        Graph::enregistrer(['actif' => false] + Graph::reglages());
        $this->webhook($this->message('mid.1', 'Salam'))->assertOk();
        $this->webhook($this->message('mid.1', 'Salam'))->assertOk();
        $this->assertSame(1, MetaEvenement::count());
        // Assistant éteint : le message est gardé, personne ne répond
        $this->assertSame(['client'], MetaMessage::pluck('auteur')->all());
        $this->assertSame([], $this->appels);
    }

    public function test_l_ia_repond_enregistre_le_prospect_et_respecte_les_regles(): void
    {
        $this->reponses = [
            $this->outil('verifier_date', ['date' => today()->addMonths(3)->toDateString()]),
            $this->outil('enregistrer_demande', ['nom' => 'Amel Ben Ali', 'telephone' => '22 123 456', 'type_evenement' => 'Mariage',
                'date' => today()->addMonths(3)->toDateString(), 'invites' => 300, 'notes' => 'Veut la troupe et le photographe']),
            $this->texte('Merci Amel ! L\'équipe va vous appeler très vite 💜'),
        ];
        $this->webhook($this->message('mid.2', 'Aslema, نحب نعرف الدار فارغة نهار عرسي؟ 22 123 456'))->assertOk();

        $conv = MetaConversation::sole();
        $this->assertSame('Amel Ben Ali', $conv->nom);
        $this->assertSame(['client', 'ia'], $conv->messages->pluck('auteur')->all());
        $p = Prospect::sole();
        $this->assertSame(['Amel Ben Ali', '22 123 456', 'Facebook', 'Mariage', 300], [$p->nom, $p->telephone, $p->source, $p->type_evenement, $p->nombre_invites]);
        $this->assertSame($p->id, $conv->fresh()->id_prospect);
        $this->assertSame('traite', MetaEvenement::sole()->statut);

        // Les règles sont dans le prompt : pas de prix, ne jamais se dire humain ; la date du jour est donnée
        $system = $this->appels[0]['system'];
        $this->assertStringContainsString('Aucun prix', $system[0]['text']);
        $this->assertStringContainsString('Ne dis jamais que tu es une personne', $system[0]['text']);
        $this->assertStringContainsString(today()->toDateString(), $system[1]['text']);
        // Le résultat des outils est renvoyé à Claude
        $this->assertSame('tool_result', $this->appels[1]['messages'][2]['content'][0]['type']);

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/111/messages') && $r['recipient']['id'] === '555'
            && $r['message']['text'] === 'Merci Amel ! L\'équipe va vous appeler très vite 💜');
    }

    public function test_l_equipe_repond_depuis_meta_et_l_ia_se_tait(): void
    {
        $this->reponses = [$this->texte('Bonjour !')];
        $this->webhook($this->message('mid.3', 'Bonjour'))->assertOk();
        $this->webhook($this->message('mid.4', 'Je vous appelle demain, Sonia', echo: true))->assertOk();
        $conv = MetaConversation::sole();
        $this->assertSame(['client', 'ia', 'equipe'], $conv->messages->pluck('auteur')->all());
        $this->assertFalse($conv->iaPeutRepondre());

        $this->webhook($this->message('mid.5', 'D\'accord merci'))->assertOk();
        $this->assertCount(1, $this->appels); // pas de nouvelle réponse de l'IA

        // L'écho de la réponse de l'IA elle-même n'est pas pris pour l'équipe
        $idIa = MetaMessage::where('auteur', 'ia')->value('meta_id');
        $this->webhook($this->message(substr($idIa, 0), 'Bonjour !', echo: true))->assertOk();
        $this->assertSame(1, MetaMessage::where('auteur', 'equipe')->count());
    }

    public function test_passer_a_l_equipe(): void
    {
        $this->reponses = [
            $this->outil('passer_a_l_equipe', ['raison' => 'Le client négocie le prix']),
            $this->texte('Quelqu\'un de l\'équipe va vous répondre très vite.'),
        ];
        $this->webhook($this->message('mid.6', 'Ken tna9es 1000 dt nreservi tawa'))->assertOk();
        $conv = MetaConversation::sole();
        $this->assertFalse($conv->ia_active);
        $this->assertSame('Le client négocie le prix', $conv->raison_equipe);

        $this->webhook($this->message('mid.7', 'Allo ?'))->assertOk();
        $this->assertCount(2, $this->appels);
    }

    public function test_commentaire_reponse_publique_et_message_prive(): void
    {
        $this->reponses = [$this->texte(json_encode(['action' => 'repondre', 'public' => 'بعثنالك ميساج 💜', 'prive' => 'Aslema ! Chnowa date el 3ors ?']))];
        $this->webhook(['object' => 'page', 'entry' => [['id' => '111', 'changes' => [['field' => 'feed', 'value' => [
            'item' => 'comment', 'verb' => 'add', 'comment_id' => '10_20', 'post_id' => '10', 'parent_id' => '10',
            'from' => ['id' => '777', 'name' => 'Sami'], 'message' => 'Bkadech ?',
        ]]]]]])->assertOk();

        $e = MetaEvenement::sole();
        $this->assertSame('traite', $e->statut);
        $this->assertSame('json_schema', $this->appels[0]['format']['type']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/10_20/comments') && $r['message'] === 'بعثنالك ميساج 💜');
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/111/messages') && ($r['recipient']['comment_id'] ?? null) === '10_20');
        // La réponse privée ouvre la conversation, avec le commentaire pour contexte
        $this->assertSame(['client', 'ia'], MetaConversation::sole()->messages->pluck('auteur')->all());

        // Nos propres commentaires sont ignorés
        $this->webhook(['object' => 'page', 'entry' => [['id' => '111', 'changes' => [['field' => 'feed', 'value' => [
            'item' => 'comment', 'verb' => 'add', 'comment_id' => '10_21', 'post_id' => '10', 'parent_id' => '10',
            'from' => ['id' => '111', 'name' => 'Queen Park'], 'message' => 'Merci',
        ]]]]]])->assertOk();
        $this->assertSame(1, MetaEvenement::count());
    }

    public function test_pages_reservees(): void
    {
        $equipe = Utilisateur::factory()->avecPermissions(['whatsapp'])->create(['role' => 'commercial']);
        $this->actingAs($equipe)->get(route('meta.conversations'))->assertOk();
        $this->actingAs($equipe)->get(route('meta.connexion'))->assertForbidden();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['crm'])->create(['role' => 'commercial']))->get(route('meta.conversations'))->assertForbidden();

        $conv = MetaConversation::create(['canal' => 'instagram', 'id_client' => '42', 'nom' => 'Rania', 'derniere_activite' => now()]);
        Livewire::actingAs($equipe)->test(Conversations::class)->call('choisir', $conv->id)->assertSee('Rania')
            ->call('reprendre')->set('reponse', 'Bonjour Rania, je suis Sonia de Queen Park')->call('envoyer')->assertHasNoErrors();
        $this->assertSame(['equipe'], $conv->messages()->pluck('auteur')->all());
        $this->assertFalse($conv->fresh()->iaPeutRepondre());

        $admin = Utilisateur::factory()->create(['role' => 'admin']);
        Livewire::actingAs($admin)->test(Connexion::class)->assertSee(route('meta.webhook'))->assertSee('verif');
    }

    /** Réponses de Meta pour la liste des conversations (Messenger sur deux pages, Instagram refusé) */
    public function conversationsMeta(Request $r)
    {
        if (str_contains($r->url(), 'platform=instagram')) {
            return Http::response(['error' => ['message' => 'Permission manquante', 'code' => 10]], 403);
        }
        $msg = fn ($id, $de, $texte, $jours) => ['id' => $id, 'message' => $texte, 'from' => ['id' => $de], 'created_time' => now()->subDays($jours)->toIso8601String()];
        if (str_contains($r->url(), 'after=page2')) {
            return Http::response(['data' => [
                ['updated_time' => now()->subDays(20)->toIso8601String(), 'participants' => ['data' => [['id' => '666', 'name' => 'Karim'], ['id' => '111', 'name' => 'Queen Park']]],
                    'messages' => ['data' => [$msg('m_k1', '666', 'Salam, dispo le mois prochain ?', 20)]]],
                // Trop ancienne pour la période choisie : l'import s'arrête là
                ['updated_time' => now()->subMonths(5)->toIso8601String(), 'participants' => ['data' => [['id' => '888', 'name' => 'Vieux']]],
                    'messages' => ['data' => [$msg('m_v1', '888', 'Bonjour', 150)]]],
            ]]);
        }

        return Http::response(['data' => [
            ['updated_time' => now()->subDays(2)->toIso8601String(), 'participants' => ['data' => [['id' => '555', 'name' => 'Amel Ben Ali'], ['id' => '111', 'name' => 'Queen Park']]],
                'messages' => ['data' => [ // du plus récent au plus ancien, comme Meta
                    $msg('m_a3', '111', 'Avec plaisir, on vous appelle', 2),
                    ['id' => 'm_photo', 'from' => ['id' => '555'], 'created_time' => now()->subDays(3)->toIso8601String()],
                    $msg('m_a1', '555', 'Nhebb salle l 3ors 12 juin, 300 invités, 22 123 456', 3),
                ]]],
        ], 'paging' => ['next' => 'https://graph.facebook.com/v23.0/111/conversations?platform=messenger&after=page2']]);
    }

    public function test_import_des_anciennes_conversations_sans_repondre(): void
    {
        $admin = Utilisateur::factory()->create(['role' => 'admin']);
        // Un message déjà reçu par le webhook n'est pas recopié
        $amel = MetaConversation::create(['canal' => 'facebook', 'id_client' => '555', 'nom' => 'Amel Ben Ali', 'derniere_activite' => now()->subDays(2)]);
        MetaMessage::create(['id_conversation' => $amel->id, 'auteur' => 'equipe', 'texte' => 'Avec plaisir, on vous appelle', 'meta_id' => 'm_a3']);

        Livewire::actingAs($admin)->test(Connexion::class)->set('periode', 3)->call('importer')
            ->assertHasNoErrors()->assertSee('2 conversation(s) lue(s) dont 1 nouvelle(s), 2 message(s) ajouté(s), 3 commentaire(s) importé(s) dont 1 sans réponse')->assertSee('Instagram : Permission manquante');
        Livewire::actingAs($admin)->test(Connexion::class)->call('importer'); // relancé : rien en double

        $this->assertSame(['Amel Ben Ali', 'Karim'], MetaConversation::orderBy('id')->pluck('nom')->all());
        // Rangés par date : le message du client avant la réponse déjà présente
        $this->assertSame(['client', 'equipe'], $amel->messages()->pluck('auteur')->all());
        $this->assertSame(3, MetaMessage::count());
        Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
        $this->assertSame(2, MetaEvenement::where('type', 'analyse')->count());

        // Commentaires : ceux des clients (pas les nôtres ni les trop anciens), avec notre réponse quand elle existe
        $com = MetaEvenement::where('type', 'commentaire')->get()->keyBy('cle');
        $this->assertEqualsCanonicalizing(['commentaire:1_c1', 'commentaire:1_c3', 'commentaire:igc1'], $com->keys()->all());
        $this->assertSame(['importe'], $com->pluck('statut')->unique()->values()->all());
        $this->assertSame('Merci, on vous écrit en privé', $com['commentaire:1_c1']->donnees['reponse']['public']);
        $this->assertSame('On vous répond en DM', $com['commentaire:igc1']->donnees['reponse']['public']);
        $this->assertArrayNotHasKey('reponse', $com['commentaire:1_c3']->donnees);
        $this->assertTrue($com['commentaire:1_c1']->created_at->isSameDay(now()->subDays(4)));
        $admin2 = Utilisateur::factory()->avecPermissions(['whatsapp'])->create(['role' => 'commercial']);
        Livewire::actingAs($admin2)->test(Conversations::class)->set('vue', 'commentaires')
            ->assertSee('Ancien · sans réponse')->assertSee('Ancien · répondu')->assertSee('https://facebook.com/p/1');

        // L'IA relit : Amel a laissé son numéro → prospect ; Karim est intéressé sans numéro → à relancer
        $this->reponses = [
            $this->texte(json_encode(['interesse' => true, 'nom' => 'Amel Ben Ali', 'telephone' => '22 123 456', 'type_evenement' => 'Mariage',
                'date' => today()->addMonths(6)->toDateString(), 'invites' => 300, 'notes' => 'Mariage, 300 invités.'])),
            $this->texte(json_encode(['interesse' => true, 'nom' => '', 'telephone' => '', 'type_evenement' => '', 'date' => '', 'invites' => 0,
                'notes' => 'Demande une date le mois prochain.'])),
        ];
        app(Traitement::class)->traiter(MetaEvenement::pluck('id')->all());
        $this->assertStringContainsString('Nhebb salle', $this->appels[0]['messages'][0]['content']);
        $p = Prospect::sole();
        $this->assertSame(['Amel Ben Ali', '22 123 456', 'Facebook'], [$p->nom, $p->telephone, $p->source]);
        $this->assertSame($p->id, $amel->fresh()->id_prospect);
        $this->assertStringStartsWith('Intéressé, sans numéro', MetaConversation::where('nom', 'Karim')->value('raison_equipe'));
        Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
    }

    public function test_le_jeton_corrige_l_id_de_la_page(): void
    {
        $admin = Utilisateur::factory()->create(['role' => 'admin']);
        Graph::enregistrer(['page_id' => '999'] + Graph::reglages()); // ID d'un profil, pas de la page
        Livewire::actingAs($admin)->test(Connexion::class)->assertSet('pageId', '111')->assertSee('ID de la page corrigé automatiquement');
        $this->assertSame('111', Graph::reglages()['page_id']);

        // Jeton de profil collé : le jeton de la page est récupéré et enregistré à sa place
        $this->comptes = [['id' => '111', 'name' => 'Queen Park', 'access_token' => 'jeton_page', 'instagram_business_account' => ['id' => '222']]];
        Livewire::actingAs($admin)->test(Connexion::class)->assertSee('le jeton de la page « Queen Park » a été récupéré');
        $this->assertSame(['111', 'jeton_page', '222'], [Graph::reglages()['page_id'], Graph::reglages()['page_token'], Graph::reglages()['instagram_id']]);
    }

    public function test_pages_legales_demandees_par_meta(): void
    {
        $this->get(route('vitrine.confidentialite', ['langue' => 'fr']))->assertOk()
            ->assertSee('Politique de confidentialité')->assertSee('assistant automatique')->assertSee('2004-63');
        $this->get(route('vitrine.conditions', ['langue' => 'fr']))->assertOk()->assertSee('Conditions d');
        $this->get(route('vitrine.suppression', ['langue' => 'ar']))->assertOk()->assertSee('Suppression de vos données');
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertSee(route('vitrine.confidentialite', ['langue' => 'fr']));
    }
}
