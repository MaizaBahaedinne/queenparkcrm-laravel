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

    public function test_pages_legales_demandees_par_meta(): void
    {
        $this->get(route('vitrine.confidentialite', ['langue' => 'fr']))->assertOk()
            ->assertSee('Politique de confidentialité')->assertSee('assistant automatique')->assertSee('2004-63');
        $this->get(route('vitrine.conditions', ['langue' => 'fr']))->assertOk()->assertSee('Conditions d');
        $this->get(route('vitrine.suppression', ['langue' => 'ar']))->assertOk()->assertSee('Suppression de vos données');
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertSee(route('vitrine.confidentialite', ['langue' => 'fr']));
    }
}
