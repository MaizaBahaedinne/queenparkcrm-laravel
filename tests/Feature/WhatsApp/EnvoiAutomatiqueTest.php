<?php

namespace Tests\Feature\WhatsApp;

use App\Models\Reservation;
use App\Services\WhatsApp\CloudApi;
use App\Services\WhatsApp\Fetes;
use App\Services\WhatsApp\Notifications;
use App\Services\WhatsApp\Parametres;
use App\Services\WhatsApp\Reglages;
use App\Services\WhatsApp\Sms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** SMS et API WhatsApp Cloud : aucun envoi réel, les réponses du fournisseur et de Meta sont simulées. */
class EnvoiAutomatiqueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('reglages');
        Reglages::oublier();
        Http::preventStrayRequests();
        Parametres::ecrire('notif_debut', '2000-01-01 00:00:00');
        Parametres::ecrire('notif_paiement_min_id', '0');
        DB::table('whatsapp_admins')->delete();
    }

    private function allumerSms(array $plus = []): void
    {
        Sms::enregistrer($plus + ['url' => 'https://sms.test/send?key={cle}&to={to}&from={from}&text={message}', 'methode' => 'GET', 'corps' => '', 'entete' => '',
            'cle' => 'SECRET42', 'expediteur' => 'Queen Park', 'format_tel' => 'international', 'succes' => 'OK', 'sans_emoji' => true, 'actif' => true,
            'categories' => ['client' => true, 'prestataire' => true, 'admin' => false, 'fete' => false]]);
    }

    private function allumerApi(): array
    {
        $c = ['token' => 'TOKEN', 'phone_number_id' => '111', 'waba_id' => '222', 'actif' => true];
        CloudApi::enregistrer($c);

        return $c;
    }

    private function approuver(string $code, ?string $texte = null): void
    {
        $texte ??= DB::table('whatsapp_modeles')->where('code', $code)->value('texte');
        Parametres::ecrire("tpl_$code", json_encode(['nom' => "qp_$code", 'waba' => '222', 'texte' => CloudApi::normaliser($texte), 'statut' => 'APPROVED', 'raison' => '']));
    }

    public function test_les_reglages_sont_chiffres(): void
    {
        $this->allumerSms();
        $this->assertStringNotContainsString('SECRET42', Storage::disk('reglages')->get('sms.json'));
        Reglages::oublier();
        $this->assertSame('SECRET42', Sms::reglages()['cle']);
    }

    public function test_copie_en_sms_puis_envoi_par_le_fournisseur(): void
    {
        Http::fake(['sms.test/*' => Http::response('OK id=9 SECRET42')]);
        $this->allumerSms();
        DB::table('whatsapp_admins')->insert(['nom' => 'Haythem', 'telephone' => '21698000111', 'services' => 'salle', 'evenements' => 'contrat', 'actif' => 1]);
        $r = Reservation::factory()->create(['telephone' => '22123456', 'date_reservation' => today()->addMonth()->toDateString()]);

        app(Notifications::class)->synchroniser();

        $this->assertSame(0, DB::table('sms_messages')->where('source', 'like', 'admin:%')->count()); // administration : pas cochée
        $s = DB::table('sms_messages')->where('cle', "contrat:{$r->id}")->sole();
        $this->assertSame(['envoye', 'API'], [$s->statut, $s->envoye_par]);
        $this->assertStringNotContainsString('📅', $s->message); // sans émojis
        $this->assertStringContainsString("Code d'accès : ••••••", $s->message); // masqué une fois envoyé
        Http::assertSent(fn (Request $q) => str_contains($q->url(), 'key=SECRET42') && str_contains($q->url(), 'to=21622123456') && str_contains($q->url(), 'from=Queen%20Park'));

        $this->assertSame('Bonjour Sami', Sms::texte('*Bonjour* 👋 Sami'));
        $this->assertSame(1, Sms::parts(str_repeat('a', 160)));
        $this->assertSame(2, Sms::parts(str_repeat('a', 161)));
        $this->assertSame(1, Sms::parts(str_repeat('ب', 70)));
        $this->assertSame('22123456', Sms::numero('21622123456', 'local'));
    }

    public function test_le_sms_a_son_propre_texte_court(): void
    {
        Http::fake(['sms.test/*' => Http::response('OK')]);
        $this->allumerSms();
        DB::table('whatsapp_modeles')->where('code', 'paiement_recu')->update(['texte_sms' => 'Queen Park : paiement de {montant} TND recu, reste {reste} TND.']);
        DB::table('whatsapp_modeles')->where('code', 'contrat_nouveau')->update(['texte_sms' => null]);
        $r = Reservation::factory()->create(['telephone' => '22123456', 'prix_total' => 9000, 'avance' => 2000, 'date_reservation' => today()->addMonths(3)->toDateString(), 'date_creation' => now()->subDays(10)]);
        DB::table('paiements')->insert(['id_reservation' => $r->id, 'montant' => 1000, 'type_service' => 'Salle', 'date_paiement' => now()]);

        app(Notifications::class)->synchroniser();

        // Texte SMS à part : court, variables remplies ; le WhatsApp garde son texte
        $sms = DB::table('sms_messages')->where('type', 'paiement_recu')->sole();
        $this->assertSame('Queen Park : paiement de 1 000,000 TND recu, reste 7 000,000 TND.', $sms->message);
        $this->assertStringContainsString('Nous confirmons la réception', DB::table('whatsapp_messages')->where('type', 'paiement_recu')->value('message'));
        // Pas de texte SMS : le texte WhatsApp sans émojis
        $contrat = DB::table('sms_messages')->where('cle', "contrat:{$r->id}")->sole();
        $this->assertStringContainsString('Merci pour votre confiance', $contrat->message);
        $this->assertStringNotContainsString('📅', $contrat->message);
    }

    public function test_compte_des_sms_selon_l_alphabet_gsm(): void
    {
        $this->assertTrue(Sms::gsm('Réglé à 100 € : merci !'));
        $this->assertFalse(Sms::gsm('Votre fête')); // ê : hors alphabet GSM
        $this->assertSame(1, Sms::parts(str_repeat('a', 70)));
        $this->assertSame(2, Sms::parts(str_repeat('a', 70).'ê'));
        $this->assertSame(2, Sms::parts(str_repeat('a', 159).'€')); // € compte double
        $this->assertSame(3, Sms::parts(str_repeat('a', 307)));
    }

    public function test_sms_refuses_trois_fois_de_suite_on_arrete(): void
    {
        Http::fake(['sms.test/*' => Http::response('clé SECRET42 refusée', 401)]);
        $this->allumerSms();
        foreach (range(1, 4) as $i) {
            DB::table('sms_messages')->insert(['cle' => "t$i", 'type' => 'rappel_reste', 'source' => 'client:1', 'telephone' => '2162212345'.$i, 'message' => 'Bonjour', 'statut' => 'en_attente']);
        }

        $b = app(Sms::class)->envoyerEnAttente();
        $this->assertSame([0, 4], [$b['envoyes'], $b['restants']]);
        $this->assertStringContainsString('HTTP 401', $b['erreur']);
        $this->assertStringNotContainsString('SECRET42', $b['erreur']); // la clé n'apparaît jamais
        Http::assertSentCount(3);
        $this->assertSame(0, DB::table('sms_messages')->where('cle', 't4')->value('tentatives')); // le 4e n'est pas tenté
    }

    public function test_envoi_automatique_par_l_api_whatsapp(): void
    {
        Http::fake([
            'graph.facebook.com/v23.0/111/messages' => Http::sequence()
                ->push(['messages' => [['id' => 'wamid.1']]])
                ->push(['error' => ['code' => 190, 'message' => 'Token expiré']], 401),
        ]);
        $this->allumerApi();
        $this->approuver('rappel_reste');
        $texte = DB::table('whatsapp_modeles')->where('code', 'rappel_reste')->value('texte');
        $vars = ['client' => 'Sami Ben Ali', 'date' => '01/01/2027', 'jours' => '20', 'reste' => '6 000,000'];
        $message = strtr($texte, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => $v])->all());
        $id = fn ($cle, $msg) => DB::table('whatsapp_messages')->insertGetId(['cle' => $cle, 'type' => 'rappel_reste', 'source' => 'client:1', 'telephone' => '21622123456', 'message' => $msg, 'statut' => 'en_attente']);
        $a = $id('a', $message);
        $ancien = $id('b', 'Un texte écrit avant le changement');
        $c = $id('c', $message);
        $d = $id('d', $message);

        $b = app(CloudApi::class)->envoyerEnAttente();

        $this->assertSame(['envoye', 'API'], [DB::table('whatsapp_messages')->find($a)->statut, DB::table('whatsapp_messages')->find($a)->envoye_par]);
        $this->assertStringContainsString('ancien texte', DB::table('whatsapp_messages')->find($ancien)->erreur);
        $this->assertSame('en_attente', DB::table('whatsapp_messages')->find($d)->statut); // arrêt : le compte est en cause
        $this->assertSame('Token expiré (code 190)', $b['erreur']);
        $this->assertSame(1, $b['envoyes']);
        Http::assertSent(fn (Request $q) => $q->hasHeader('Authorization', 'Bearer TOKEN') && $q['template']['name'] === 'qp_rappel_reste'
            && array_column($q['template']['components'][0]['parameters'], 'text') === array_values($vars));
    }

    public function test_corps_et_valeurs_des_modeles(): void
    {
        [$corps, $vars] = CloudApi::corps('{client}, votre date : {date}');
        $this->assertSame("Queen Park :\n{{1}}, votre date : {{2}}\nQueen Park", $corps);
        $this->assertSame(['client', 'date'], $vars);
        $this->assertSame(['Sami', '-', 'ligne 1 · ligne 2'], CloudApi::valeurs('A {x} B {y} C {z}', "A Sami B  C ligne 1\nligne 2"));
        $this->assertNull(CloudApi::valeurs('Bonjour {client}', 'Salut Sami'));
    }

    public function test_fete_lunaire_attend_le_bouton_en_mode_api(): void
    {
        Http::fake();
        Reservation::factory()->create(['telephone' => '22123456', 'date_reservation' => today()->addYear()->toDateString()]);
        $date = Fetes::date('fete_ramadan');
        $this->travelTo(Carbon::parse($date.' 09:00'));

        $this->allumerApi();
        app(Fetes::class)->synchroniser();
        $this->assertSame(0, DB::table('whatsapp_messages')->where('type', 'fete_ramadan')->count());

        CloudApi::enregistrer(['actif' => false] + CloudApi::reglages());
        app(Fetes::class)->synchroniser();
        $this->assertSame(1, DB::table('whatsapp_messages')->where('type', 'fete_ramadan')->count());
    }
}
