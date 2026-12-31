<?php

namespace Tests\Feature\WhatsApp;

use App\Livewire\Sms\MessageGroupe;
use App\Livewire\Sms\Page;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\WhatsApp\Sms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** 📣 SMS groupé aux clients des contrats de salle d'années choisies. */
class MessageGroupeTest extends TestCase
{
    use RefreshDatabase;

    public function test_choisir_les_annees_ecrire_en_arabe_et_envoyer(): void
    {
        $this->travelTo('2026-12-31 10:00');
        Http::fake();
        $salle = Salle::factory()->create(['nom' => 'Ambassadeur']);
        $c = fn (array $a) => Reservation::factory()->create($a + ['service_id' => $salle->id]);
        $c(['telephone' => '22 123 456', 'noms_maries' => 'Sarra & Amine', 'date_reservation' => '2027-06-19']);
        $c(['telephone' => '22123456', 'noms_maries' => 'Sarra & Amine', 'date_reservation' => '2028-01-10']); // même numéro : un seul SMS
        $c(['telephone' => '55111222', 'noms_maries' => 'Rim & Sami', 'date_reservation' => '2028-08-01']);
        $c(['telephone' => '98000111', 'date_reservation' => '2027-03-01', 'statut' => 'annule']);   // annulé
        $c(['telephone' => '97000111', 'date_reservation' => '2029-05-01']);                          // autre année
        $c(['telephone' => '', 'date_reservation' => '2027-09-09']);                                  // sans numéro
        $c(['telephone' => '96000111', 'date_reservation' => '2027-04-04', 'type_contrat' => 'pre_contrat', 'date_limite' => '2027-01-15']);

        $u = Utilisateur::factory()->avecPermissions('whatsapp')->create(['nom' => 'Sonia']);
        $this->actingAs($u)->get(route('sms', ['onglet' => 'groupe']))->assertOk()->assertSee('Message groupé')->assertSee('À qui ?');

        $msg = 'مبروك {maries} ، حفلتكم يوم {date} في قاعة {salle} 🎉';
        $t = Livewire::actingAs($u)->test(MessageGroupe::class)
            ->assertSee('2027')->assertSee('2028')
            ->set('annees', ['2027', '2028'])
            ->assertSee('2</b> clients recevront', false)->assertSee('1 sans numéro valide')
            ->set('message', $msg)
            ->assertSee('مبروك Sarra &amp; Amine ، حفلتكم يوم 19/06/2027 في قاعة Ambassadeur', false) // le contrat le plus proche
            ->assertSee('70 caractères au lieu de 160')
            ->set('avecPre', true)->assertSee('3</b> clients recevront', false)
            ->set('avecPre', false);
        $this->assertSame(0, DB::table('sms_messages')->count()); // rien avant « Envoyer »

        $t->call('envoyer')->assertRedirect(route('sms', ['onglet' => 'attente']));
        $sms = DB::table('sms_messages')->where('type', 'diffusion')->orderBy('id')->get();
        $this->assertSame(['21622123456', null, '21655111222'], $sms->pluck('telephone')->all());
        $this->assertSame(['en_attente', 'numero_invalide', 'en_attente'], $sms->pluck('statut')->all());
        $this->assertStringContainsString('حفلتكم يوم 01/08/2028', $sms[2]->message);
        $this->assertStringNotContainsString('🎉', $sms[0]->message); // sans émoji (SMS moins cher)
        $this->assertSame(['Contrats de salle 2027, 2028', 3, 'Sonia'], [DB::table('sms_diffusions')->value('cible'), (int) DB::table('sms_diffusions')->value('destinataires'), DB::table('sms_diffusions')->value('cree_par')]);
        Http::assertNothingSent(); // canal éteint : rien n'est parti tout seul

        Livewire::actingAs($u)->test(Page::class)->assertSee('Message groupé')->assertSee('Rim &amp; Sami', false);
        Livewire::actingAs($u)->test(MessageGroupe::class)->assertSee('Envois précédents')->assertSee('2 en attente')->assertSee('1 sans numéro');
    }

    public function test_reserve_a_la_permission_et_message_obligatoire(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('sms', ['onglet' => 'groupe']))->assertForbidden();
        Livewire::actingAs(Utilisateur::factory()->avecPermissions('whatsapp')->create())->test(MessageGroupe::class)
            ->call('envoyer')->assertHasErrors(['message', 'annees']);
        $this->assertSame(0, DB::table('sms_diffusions')->count());
    }
}
