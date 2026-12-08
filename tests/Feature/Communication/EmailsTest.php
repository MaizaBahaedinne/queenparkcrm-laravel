<?php

namespace Tests\Feature\Communication;

use App\Livewire\Crm\Prospects;
use App\Livewire\Emails\Connexion;
use App\Livewire\Emails\Page;
use App\Livewire\Salles\FicheContrat;
use App\Mail\MessageLibre;
use App\Models\Prospect;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Email\Emails;
use App\Services\WhatsApp\Reglages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** ✉️ E-mails écrits à la main : réglages OVH, envoi à un client / un prospect, historique. */
class EmailsTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('reglages');
        Reglages::oublier();
        Mail::fake();
        $this->admin = Utilisateur::factory()->avecPermissions(['email', 'crm', 'salle'])->create(['role' => 'admin', 'nom' => 'Sonia']);
    }

    private function boiteReglee(): void
    {
        Emails::enregistrer(['hote' => 'ssl0.ovh.net', 'port' => 465, 'adresse' => 'contact@queenpark.tn', 'mot_de_passe' => 'secret', 'nom' => 'Queen Park', 'signature' => "L'équipe Queen Park"]);
    }

    public function test_acces(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->get(route('emails'))->assertForbidden();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['email'])->create(['role' => 'serveur']))->get(route('emails.connexion'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('emails'))->assertOk()->assertSee('Pas connecté');
        $this->actingAs($this->admin)->get(route('emails.connexion'))->assertOk();
    }

    public function test_connexion_ovh_mot_de_passe_chiffre_et_test(): void
    {
        $t = Livewire::actingAs($this->admin)->test(Connexion::class)
            ->set('hote', '')->call('ovh')->assertSet('hote', 'ssl0.ovh.net')->assertSet('port', '465')
            ->set('adresse', 'Contact@QueenPark.tn')->call('enregistrer')->assertHasErrors('motDePasse')
            ->set('motDePasse', 'MotDePasse!42')->call('enregistrer')->assertHasNoErrors()->assertSet('motDePasse', '');

        $this->assertSame('contact@queenpark.tn', Emails::reglages()['adresse']);
        $this->assertSame('MotDePasse!42', Emails::reglages()['mot_de_passe']);
        $this->assertStringNotContainsString('MotDePasse', Storage::disk('reglages')->get('email.json')); // chiffré

        // Mot de passe laissé vide : on garde l'ancien
        $t->set('nom', 'Queen Park Events')->call('enregistrer')->assertHasNoErrors();
        $this->assertSame('MotDePasse!42', Emails::reglages()['mot_de_passe']);

        $t->set('adresseTest', 'moi@exemple.tn')->call('tester')->assertSee('E-mail de test envoyé à moi@exemple.tn');
        Mail::assertSent(MessageLibre::class, fn (MessageLibre $m) => $m->hasTo('moi@exemple.tn') && $m->hasFrom('contact@queenpark.tn', 'Queen Park Events'));
    }

    public function test_ecrire_au_client_d_un_contrat(): void
    {
        $c = Reservation::factory()->create(['nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'email' => 'sami@exemple.tn']);

        // Boîte pas réglée : rien ne part
        Livewire::actingAs($this->admin)->test(Page::class, ['idContrat' => $c->id])
            ->set('sujet', 'Votre contrat')->set('message', 'Bonjour')->call('envoyer')->assertSee('Réglez d');
        Mail::assertNothingSent();

        $this->boiteReglee();
        $this->actingAs($this->admin)->get(route('contrats.fiche', $c))->assertSee('sami@exemple.tn')->assertSee(route('emails', ['contrat' => $c->id]), false);

        Livewire::withQueryParams(['contrat' => $c->id])->actingAs($this->admin)->test(Page::class)
            ->assertSet('destinataire', 'sami@exemple.tn')->assertSee('Client du contrat')
            ->set('sujet', '')->call('envoyer')->assertHasErrors('sujet')
            ->set('sujet', 'Votre contrat Queen Park')->set('message', "Bonjour,\nVoici les informations.")->call('envoyer')
            ->assertSee('E-mail envoyé à sami@exemple.tn')->assertSet('sujet', '')
            ->assertSee('Votre contrat Queen Park'); // dans l'historique

        Mail::assertSent(MessageLibre::class, fn (MessageLibre $m) => $m->hasTo('sami@exemple.tn') && $m->hasSubject('Votre contrat Queen Park')
            && str_contains($m->render(), 'Voici les informations.') && str_contains($m->render(), 'quipe Queen Park'));
        $this->assertDatabaseHas('emails_envoyes', ['destinataire' => 'sami@exemple.tn', 'id_reservation' => $c->id, 'statut' => 'envoye', 'envoye_par' => 'Sonia']);
    }

    public function test_ecrire_a_un_prospect_et_le_retrouver_par_la_recherche(): void
    {
        $this->boiteReglee();
        $p = Prospect::create(['nom' => 'Trabelsi', 'prenom' => 'Ines', 'telephone' => '22 123 456', 'statut' => 'nouveau', 'email' => 'ines@exemple.tn']);
        Prospect::create(['nom' => 'Trabelsi', 'prenom' => 'Sans mail', 'telephone' => '22 000 000', 'statut' => 'nouveau']);

        Livewire::actingAs($this->admin)->test(Page::class)
            ->set('recherche', 'trabel')->assertSee('ines@exemple.tn')->assertDontSee('Sans mail')
            ->call('choisirProspect', $p->id)->assertSet('destinataire', 'ines@exemple.tn')->assertSet('nom', 'Ines Trabelsi')
            ->set('sujet', 'Votre devis')->set('message', 'Bonjour Ines')->call('envoyer')->assertHasNoErrors();

        Mail::assertSent(MessageLibre::class, fn (MessageLibre $m) => $m->hasTo('ines@exemple.tn'));
        $this->assertSame('contacte', $p->fresh()->statut);
        $this->assertDatabaseHas('prospects_echanges', ['id_prospect' => $p->id, 'type' => 'email', 'texte' => 'E-mail envoyé : « Votre devis ».']);

        // Écrire à une autre adresse, sans lien
        Livewire::actingAs($this->admin)->test(Page::class, ['idProspect' => $p->id])->call('retirer')->assertSet('destinataire', '')
            ->set('destinataire', 'pas-une-adresse')->set('sujet', 'X')->set('message', 'Y')->call('envoyer')->assertHasErrors('destinataire');
    }

    public function test_adresse_e_mail_du_prospect_et_du_contrat(): void
    {
        Livewire::actingAs($this->admin)->test(Prospects::class)->call('nouveau')
            ->set('f.nom', 'Gharbi')->set('f.telephone', '98 765 432')->set('f.email', 'pas-bon')->call('enregistrer')->assertHasErrors('f.email')
            ->set('f.email', 'Amel@Exemple.TN')->call('enregistrer')->assertHasNoErrors();
        $this->assertSame('amel@exemple.tn', Prospect::where('nom', 'Gharbi')->value('email'));

        $c = Reservation::factory()->create();
        Livewire::actingAs($this->admin)->test(FicheContrat::class, ['reservation' => $c])
            ->call('modifierClient')->set('client.email', 'Client@Exemple.tn')->call('enregistrerClient')->assertHasNoErrors();
        $this->assertSame('client@exemple.tn', $c->fresh()->email);
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => $c->id]);
    }

    public function test_erreurs_du_serveur_en_clair(): void
    {
        $this->assertStringContainsString('mot de passe faux', Emails::expliquer('Expected response code "235" but got code "535", with message "535 5.7.1 Authentication failed".'));
        $this->assertStringContainsString('injoignable', Emails::expliquer('Connection could not be established with host "ssl://ssl0.ovh.net:465"'));
    }
}
