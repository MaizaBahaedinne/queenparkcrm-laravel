<?php

namespace Tests\Feature\Statistiques;

use App\Livewire\Client\Connexion;
use App\Livewire\Client\Invitations;
use App\Livewire\Salles\FicheContrat;
use App\Livewire\Statistiques\EspaceClient as PageUsage;
use App\Models\Invitation;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\EspaceClientTests;
use Tests\TestCase;

/** 📊 Journal de l'espace client et page « Usage de l'espace client ». */
class UsageEspaceClientTest extends TestCase
{
    use EspaceClientTests;
    use RefreshDatabase;

    private function journal(string $cle): \Illuminate\Support\Collection
    {
        return DB::table('espace_client_journal')->where('cle', $cle)->get();
    }

    public function test_le_journal_note_connexion_pages_documents_invitations_envoyees_et_ouvertes(): void
    {
        $c = Reservation::factory()->create(['telephone' => '22123456', 'noms_maries' => 'Sarra & Amine', 'date_reservation' => today()->addMonths(2)->toDateString()]);
        $compte = $this->compte($c);

        // connexion avec le code
        Livewire::test(Connexion::class)->set('telephone', '22123456')->call('continuer')->set('code', $compte->code_acces)->call('connecter');
        $this->assertSame('code', $this->journal('connexion')->sole()->detail);

        // pages (téléphone)
        $this->actingAs($compte, 'client')->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile')
            ->get(route('client.accueil'))->assertOk();
        $this->actingAs($compte, 'client')->get(route('client.invitations'))->assertOk();
        $this->assertSame(['accueil', 'invitations'], DB::table('espace_client_journal')->where('type', 'page')->orderBy('id')->pluck('cle')->all());
        $this->assertSame('mobile', $this->journal('accueil')->sole()->appareil);

        // invitations envoyées : WhatsApp (avec le nom de l'invité), lien copié
        Livewire::actingAs($compte, 'client')->test(Invitations::class)->set('invite', 'Sami')->call('envoyee', 'WhatsApp')
            ->set('invite', '')->call('envoyee', 'Copier');
        $this->assertSame('WhatsApp · personnalisée', $this->journal('invitation_partagee')->sole()->detail);
        $this->assertSame((int) $c->id, (int) $this->journal('invitation_partagee')->sole()->id_reservation);
        $this->assertSame('générale', $this->journal('invitation_lien')->sole()->detail);

        // un invité ouvre la carte (pas de compte)
        auth('client')->logout();
        $this->get(route('invitation', Invitation::sole()->jeton).'?invite=Sami')->assertOk();
        $vue = $this->journal('invitation_vue')->sole();
        $this->assertSame([null, (int) $c->id, 'personnalisée'], [$vue->id_espace, (int) $vue->id_reservation, $vue->detail]);
    }

    public function test_rien_n_est_note_pendant_la_demo_de_la_remise_du_contrat(): void
    {
        $compte = $this->compte(Reservation::factory()->create(['telephone' => '22123456']));
        app()->instance('qp.demo-espace-client', true);
        $this->actingAs($compte, 'client')->get(route('client.accueil'))->assertOk();
        $this->assertSame(0, DB::table('espace_client_journal')->count());
    }

    public function test_la_page_des_statistiques_et_la_fiche_du_contrat(): void
    {
        $c = Reservation::factory()->create(['telephone' => '22123456', 'date_reservation' => today()->addMonths(2)->toDateString()]);
        Reservation::factory()->create(['telephone' => '55111222', 'date_reservation' => today()->addMonth()->toDateString()]); // jamais venu
        $compte = $this->compte($c);
        $compte->enregistrerConnexion('lien');
        $this->actingAs($compte, 'client')->get(route('client.documents'))->assertOk();
        $this->actingAs($compte, 'client')->get(route('client.invitations'))->assertOk();
        Livewire::actingAs($compte, 'client')->test(Invitations::class)->call('envoyee', 'Facebook');
        auth('client')->logout();
        $this->get(route('invitation', Invitation::sole()->jeton))->assertOk();

        $dg = Utilisateur::factory()->avecPermissions(['statistiques', 'salle'])->create();
        $rep = $this->actingAs($dg, 'web')->get(route('statistiques.espace-client'));
        $this->assertSame(200, $rep->status(), (string) $rep->headers->get('Location'));
        $rep->assertSee("Usage de l'espace client");
        Livewire::actingAs($dg, 'web')->test(PageUsage::class)
            ->assertSee('50')->assertSee('1 clients sur 2')          // adoption : 1 client sur 2
            ->assertSee('Documents')->assertSee('Jamais ouverte')  // pages ouvertes / jamais ouvertes
            ->assertSee('Facebook')->assertSee('Ouvertes par les invités')
            ->assertSee('Lien ou QR code du contrat')
            ->set('periode', 'tout')->assertOk();

        Livewire::actingAs($dg, 'web')->test(FicheContrat::class, ['reservation' => $c])
            ->assertSee('Espace client')->assertSee('1 jour(s) de visite')->assertSee('1 invitation(s) envoyée(s) · ouverte(s) 1 fois');

        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create(), 'web')->get(route('statistiques.espace-client'))->assertForbidden();
    }
}
