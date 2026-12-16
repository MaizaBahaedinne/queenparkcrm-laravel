<?php

namespace Tests\Feature\WhatsApp;

use App\Livewire\WhatsApp\Page;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\WhatsApp\Notifications;
use App\Services\WhatsApp\Parametres;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsAppPageTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $equipe;

    protected function setUp(): void
    {
        parent::setUp();
        Parametres::ecrire('notif_debut', '2000-01-01 00:00:00');
        Parametres::ecrire('notif_paiement_min_id', '0');
        DB::table('whatsapp_admins')->delete();
        $this->equipe = Utilisateur::factory()->avecPermissions('whatsapp')->create(['nom' => 'Sonia']);
    }

    public function test_acces_et_envoi_d_un_message(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('whatsapp'))->assertForbidden();

        $r = Reservation::factory()->create(['noms_maries' => 'Sami & Rim', 'telephone' => '22123456', 'date_reservation' => today()->addMonth()->toDateString()]);
        $this->actingAs($this->equipe)->get(route('whatsapp'))->assertOk()->assertSee('Nouveau contrat')->assertSee('web.whatsapp.com/send?phone=21622123456', false);

        $m = DB::table('whatsapp_messages')->where('cle', "contrat:{$r->id}")->sole();
        $this->assertStringContainsString("Code d'accès : ", $m->message);

        Livewire::actingAs($this->equipe)->test(Page::class)
            ->call('marquerEnvoye', $m->id)
            ->call('choisirOnglet', 'historique')->assertSee('Sonia');
        $m = DB::table('whatsapp_messages')->find($m->id);
        $this->assertSame(['envoye', 'Sonia'], [$m->statut, $m->envoye_par]);
        $this->assertStringContainsString("Code d'accès : ••••••", $m->message); // masqué une fois envoyé

        Livewire::actingAs($this->equipe)->test(Page::class)->call('remettre', $m->id);
        $this->assertSame('en_attente', DB::table('whatsapp_messages')->find($m->id)->statut);
        Livewire::actingAs($this->equipe)->test(Page::class)->call('ignorer', $m->id);
        $this->assertSame('ignore', DB::table('whatsapp_messages')->find($m->id)->statut);
    }

    public function test_administration_et_numeros_des_prestataires(): void
    {
        Livewire::actingAs($this->equipe)->test(Page::class)->call('choisirOnglet', 'admins')
            ->set('nouvelAdmin', ['nom' => 'Haythem', 'telephone' => '123', 'services' => ['salle'], 'evenements' => ['contrat']])
            ->call('enregistrerAdmins')->assertHasErrors('nouvelAdmin.telephone')
            ->set('nouvelAdmin.telephone', '98 000 111')->set('nouvelAdmin.services', ['salle', 'pirate'])
            ->call('enregistrerAdmins')->assertHasNoErrors();
        $a = DB::table('whatsapp_admins')->sole();
        $this->assertSame(['21698000111', 'salle', 'contrat'], [$a->telephone, $a->services, $a->evenements]);

        // Un message prestataire sans numéro attend ; il repart quand le numéro est saisi
        $chanteur = DB::table('chanteurs')->insertGetId(['nom_chanteur' => 'Nour', 'telephone' => null]);
        Reservation::factory()->service('troupe')->create(['date_reservation' => today()->addMonth()->toDateString(),
            'options_choisies' => json_encode(['chanteurs' => ['nour']])]);
        app(Notifications::class)->synchroniser();
        $m = DB::table('whatsapp_messages')->where('source', "chanteur:$chanteur")->sole();
        $this->assertSame('numero_invalide', $m->statut);

        Livewire::actingAs($this->equipe)->test(Page::class)->call('choisirOnglet', 'contacts')
            ->set("telephones.chanteur.$chanteur", '55 111 222')->call('enregistrerContacts')->assertHasNoErrors();
        $m = DB::table('whatsapp_messages')->find($m->id);
        $this->assertSame(['en_attente', '21655111222'], [$m->statut, $m->telephone]);
    }

    public function test_textes_et_fetes(): void
    {
        $t = Livewire::actingAs($this->equipe)->test(Page::class)->call('choisirOnglet', 'modeles')
            ->assertSee('Texte SMS')
            ->set('modeles.contrat_nouveau.texte', 'Bonjour {client}, merci !')
            ->set('modeles.contrat_nouveau.sms', '  Merci {client} !  ')->set('modeles.paiement_recu.sms', '')
            ->set('urlEspaceClient', 'pas une adresse')->call('enregistrerModeles')->assertHasErrors('urlEspaceClient')
            ->set('urlEspaceClient', 'https://www.queenpark.tn/espace-client')->call('enregistrerModeles')->assertHasNoErrors();
        $this->assertSame('Bonjour {client}, merci !', DB::table('whatsapp_modeles')->where('code', 'contrat_nouveau')->value('texte'));
        $this->assertSame('https://www.queenpark.tn/espace-client/', Parametres::lire('url_espace_client'));
        // Texte SMS : enregistré sans espaces autour ; vide = le SMS reprend le texte WhatsApp
        $this->assertSame(['Merci {client} !', null], [DB::table('whatsapp_modeles')->where('code', 'contrat_nouveau')->value('texte_sms'),
            DB::table('whatsapp_modeles')->where('code', 'paiement_recu')->value('texte_sms')]);

        Reservation::factory()->create(['nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'telephone' => '22123456', 'date_reservation' => today()->addMonth()->toDateString()]);
        Livewire::actingAs($this->equipe)->test(Page::class)->call('choisirOnglet', 'fetes')
            ->call('preparerFete', 'fete_an_nouveau')->assertSee('1 message préparé')
            ->call('preparerFete', 'fete_an_nouveau')->assertSee('Aucun nouveau message');
        $this->assertSame('21622123456', DB::table('whatsapp_messages')->where('type', 'fete_an_nouveau')->value('telephone'));
    }
}
