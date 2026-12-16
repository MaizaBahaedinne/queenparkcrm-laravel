<?php

namespace Tests\Feature\Communication;

use App\Livewire\Communication\Modeles;
use App\Livewire\Emails\Page as PageEmails;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\WhatsApp\Parametres;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** 📝 Modèles de messages : un onglet par canal (WhatsApp, SMS, E-mail). */
class ModelesMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_acces_selon_les_permissions(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->get(route('modeles'))->assertForbidden();

        // WhatsApp seulement : onglets WhatsApp et SMS, pas E-mail
        $wa = Utilisateur::factory()->avecPermissions(['whatsapp'])->create();
        $this->actingAs($wa)->get(route('modeles'))->assertOk()->assertSee('Nouveau contrat')->assertSee('Vœux des fêtes');
        Livewire::actingAs($wa)->test(Modeles::class)->call('choisirOnglet', 'sms')->assertSee('160 caractères')->call('choisirOnglet', 'email')->assertForbidden();

        // E-mail seulement : arrive sur l'onglet E-mail
        $mail = Utilisateur::factory()->avecPermissions(['email'])->create();
        Livewire::actingAs($mail)->test(Modeles::class)->assertSet('onglet', 'email')->assertSee('Confirmation de réservation')
            ->call('choisirOnglet', 'whatsapp')->assertForbidden();
    }

    public function test_textes_whatsapp_et_sms_separes(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['whatsapp'])->create();
        Livewire::actingAs($u)->test(Modeles::class)
            ->set('whatsapp.contrat_nouveau.texte', 'Bonjour {client}, merci !')->set('whatsapp.fete_mouled.actif', false)
            ->set('urlEspaceClient', 'pas une adresse')->call('enregistrerWhatsapp')->assertHasErrors('urlEspaceClient')
            ->set('urlEspaceClient', 'https://www.queenpark.tn/espace-client')->call('enregistrerWhatsapp')->assertHasNoErrors()
            ->call('choisirOnglet', 'sms')->assertSet('sms.paiement_recu', DB::table('whatsapp_modeles')->where('code', 'paiement_recu')->value('texte_sms'))
            ->set('sms.contrat_nouveau', '  Merci {client} !  ')->set('sms.paiement_recu', '')->call('enregistrerSms')->assertHasNoErrors();

        $m = fn ($code) => DB::table('whatsapp_modeles')->where('code', $code)->first();
        $this->assertSame(['Bonjour {client}, merci !', 'Merci {client} !'], [$m('contrat_nouveau')->texte, $m('contrat_nouveau')->texte_sms]);
        $this->assertNull($m('paiement_recu')->texte_sms); // vide : le SMS reprend le texte WhatsApp
        $this->assertFalse((bool) $m('fete_mouled')->actif);
        $this->assertSame('https://www.queenpark.tn/espace-client/', Parametres::lire('url_espace_client'));
    }

    public function test_modeles_email_et_choix_dans_ecrire_un_email(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['email'])->create();
        $t = Livewire::actingAs($u)->test(Modeles::class)
            ->call('ajouterEmail')->assertHasErrors(['nouvelEmail.titre', 'nouvelEmail.sujet', 'nouvelEmail.message'])
            ->set('nouvelEmail', ['titre' => 'Après visite', 'sujet' => 'Merci pour votre visite, {client}', 'message' => "Bonjour {client},\nReste : {reste} TND pour le {date} en salle {salle}."])
            ->call('ajouterEmail')->assertHasNoErrors();
        $id = DB::table('email_modeles')->where('titre', 'Après visite')->value('id');
        $t->set("emails.$id.titre", 'Après la visite')->call('enregistrerEmails')->assertHasNoErrors();
        $this->assertSame('Après la visite', DB::table('email_modeles')->find($id)->titre);

        // Dans « Écrire un e-mail » : le modèle est rempli avec le contrat choisi
        $r = Reservation::factory()->create(['nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'email' => 'sami@exemple.tn', 'prix_total' => 9000, 'avance' => 2000,
            'date_reservation' => '2027-06-12']);
        Livewire::actingAs($u)->test(PageEmails::class, ['idContrat' => $r->id])->assertSee('Après la visite')
            ->set('modeleEmail', (string) $id)
            ->assertSet('sujet', 'Merci pour votre visite, Sami Ben Ali')
            ->assertSet('message', "Bonjour Sami Ben Ali,\nReste : 7 000,000 TND pour le 12/06/2027 en salle ".$r->salle->nom.'.');

        $t->call('supprimerEmail', $id);
        $this->assertNull(DB::table('email_modeles')->find($id));
    }
}
