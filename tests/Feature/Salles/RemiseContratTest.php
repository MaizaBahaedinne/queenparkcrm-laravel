<?php

namespace Tests\Feature\Salles;

use App\Livewire\Salles\EcranClient;
use App\Livewire\Salles\RemiseContrat;
use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\EspaceClient;
use App\Models\HistoriqueModification;
use App\Models\MessageClient;
use App\Models\RemiseContrat as Remise;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RemiseContratTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $u;

    private Reservation $r;

    protected function setUp(): void
    {
        parent::setUp();
        $this->u = Utilisateur::factory()->avecPermissions(['salle'])->create(['nom' => 'Sonia']);
        $salle = Salle::factory()->create(['nom' => 'Farhet el Amor']);
        $this->r = Reservation::factory()->le('2027-06-12')->create([
            'service_id' => $salle->id, 'noms_maries' => 'Sami & Rim', 'telephone' => '22123456', 'options_choisies' => 'Cuisine',
            'prix_total' => 9000, 'avance' => 2500, 'reste' => 6500, 'heure_debut' => '19:00:00', 'heure_fin' => '23:30:00',
        ]);
    }

    public function test_la_checklist_reprend_le_contrat_l_espace_client_et_les_services_reserves(): void
    {
        Reservation::factory()->le('2027-06-12')->create(['type_service' => 'troupe', 'id_contrat_salle' => $this->r->id, 'prix_total' => 2500, 'reste' => 2000]);

        $this->actingAs($this->u)->get(route('contrats.remise', $this->r))->assertOk()
            ->assertSee('Le contrat en détail')->assertSee('Farhet el Amor')->assertSee('9 000,000 DT')->assertSee('13/05/2027')
            ->assertSee('Cuisine pour le dîner')->assertSee('Annulation et report')
            ->assertSee('Le client est connecté à son espace')->assertSee('En attente de la connexion du client')
            ->assertSee(EspaceClient::pourTelephone('22123456')->codeLisible())
            ->assertSee('La préparation de la fête')->assertSee('Les invitations en ligne')
            ->assertSee('Troupe musicale')->assertSee('Proposer les services non réservés')->assertSee('Limousine, Artiste, Photographe');

        $this->actingAs($this->u)->get(route('contrats.fiche', $this->r))->assertSee(route('contrats.remise', $this->r));
    }

    public function test_cocher_un_point_le_garde_et_fait_avancer_l_ecran_client(): void
    {
        $page = Livewire::actingAs($this->u)->test(RemiseContrat::class, ['reservation' => $this->r])
            ->call('montrer', 'contrat-evenement')
            ->call('basculer', 'contrat-evenement');

        $remise = Remise::where('id_reservation', $this->r->id)->sole();
        $this->assertTrue($remise->estCoche('contrat-evenement'));
        $this->assertSame('Sonia', $remise->points['contrat-evenement']['par']);

        // l'écran client est passé au point suivant
        Livewire::actingAs($this->u)->test(EcranClient::class, ['reservation' => $this->r])
            ->assertSee('Votre paiement')->assertSee('Reste à payer : 6 500,000 DT')
            // la partie du contrat correspondante est montrée sur le contrat du client
            ->assertSee('Sur votre contrat')->assertSee('src="'.route('contrats.location', $this->r).'"', false)->assertSee("extraitContrat('contrat-prix')", false);
        $contrat = $this->actingAs($this->u)->get(route('contrats.location', $this->r))->getContent();
        foreach (\App\Services\Salles\RemiseContrat::EXTRAITS as $cle) {
            $this->assertMatchesRegularExpression('/data-remise="[^"]*\b'.$cle.'\b/', $contrat, "Partie du contrat non repérée : {$cle}");
        }

        $page->call('basculer', 'contrat-evenement');
        $this->assertFalse($remise->fresh()->estCoche('contrat-evenement'));
        $page->call('basculer', 'point-inconnu')->assertStatus(404);
    }

    public function test_la_connexion_du_client_se_coche_toute_seule_et_l_ecran_montre_le_qr(): void
    {
        Livewire::actingAs($this->u)->test(RemiseContrat::class, ['reservation' => $this->r])->call('montrer', 'connexion-compte');
        $compte = EspaceClient::pourTelephone('22123456');

        Livewire::actingAs($this->u)->test(EcranClient::class, ['reservation' => $this->r])
            ->assertSee('data-qr="'.e($compte->lienDirect()).'"', false)->assertSee($compte->codeLisible());

        $compte->enregistrerConnexion();
        Livewire::actingAs($this->u)->test(RemiseContrat::class, ['reservation' => $this->r])->assertSee('Connecté · 22 123 456');
        Livewire::actingAs($this->u)->test(EcranClient::class, ['reservation' => $this->r])->assertSee('Vous êtes connecté')->assertDontSee('data-qr', false);
    }

    public function test_l_ecran_client_accueille_le_couple_puis_terminer_note_l_historique(): void
    {
        $this->actingAs($this->u)->get(route('contrats.ecran', $this->r))->assertOk()->assertSee('Bienvenue')->assertSee('Sami &amp; Rim', false);

        Livewire::actingAs($this->u)->test(RemiseContrat::class, ['reservation' => $this->r])
            ->call('basculer', 'contrat-prix')
            ->call('terminer')->assertRedirect(route('contrats.fiche', $this->r));

        $this->assertNotNull(Remise::where('id_reservation', $this->r->id)->value('terminee_le'));
        $h = HistoriqueModification::where('id_reservation', $this->r->id)->where('action', 'like', 'Remise du contrat au client faite%')->sole();
        $this->assertStringContainsString('Points non cochés', (string) $h->details_nouveau);
        $this->assertStringNotContainsString('Le prix, l\'avance', (string) $h->details_nouveau);
    }

    public function test_reservee_au_personnel_des_salles(): void
    {
        $autre = Utilisateur::factory()->avecPermissions(['limousine'])->create();
        $this->actingAs($autre)->get(route('contrats.remise', $this->r))->assertForbidden();
        $this->actingAs($autre)->get(route('contrats.ecran', $this->r))->assertForbidden();
        auth()->logout();
        $this->get(route('contrats.ecran', $this->r))->assertRedirect();

        $pre = Reservation::factory()->le('2027-07-01')->create(['type_contrat' => 'pre_contrat']);
        $this->actingAs($this->u)->get(route('contrats.remise', $pre))->assertNotFound();
    }

    public function test_l_ecran_client_montre_l_espace_du_client_en_demo_sans_rien_modifier(): void
    {
        $msg = MessageClient::create(['id_reservation' => $this->r->id, 'message' => 'Bienvenue chez Queen Park', 'auteur' => 'admin', 'lu' => false, 'date_message' => now()]);
        $page = route('client.messagerie', ['demo' => 1]);

        // avant que l'écran client montre la messagerie : pas de démo
        $this->actingAs($this->u, 'web')->get($page)->assertRedirect(route('client.connexion'));

        Livewire::actingAs($this->u)->test(RemiseContrat::class, ['reservation' => $this->r])->call('montrer', 'espace-messagerie');
        Livewire::actingAs($this->u)->test(EcranClient::class, ['reservation' => $this->r])->assertSee('demoTelephone', false)->assertSee('messagerie?demo=1', false);

        $this->actingAs($this->u, 'web')->get($page)->assertOk()->assertSee('Bienvenue chez Queen Park');
        $this->assertNull($msg->fresh()->date_vu_client, 'En démo, le message ne devient pas « vu » par le client.');
        $this->assertFalse(session()->has(auth('client')->getName()), 'La démo ne connecte pas le client.');

        // ouverture normale de l'espace client par l'employé, ou hors du cadre : pas de démo
        auth('client')->forgetUser();
        $this->actingAs($this->u, 'web')->get(route('client.messagerie'))->assertRedirect(route('client.connexion'));
        auth('client')->forgetUser();
        $this->actingAs($this->u, 'web')->withHeader('Sec-Fetch-Dest', 'document')->get($page)->assertRedirect(route('client.connexion'));
        // un autre employé sans accès aux salles : pas de démo
        auth('client')->forgetUser();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['limousine'])->create(), 'web')->withHeader('Sec-Fetch-Dest', 'iframe')->get($page)->assertRedirect(route('client.connexion'));
        // après 3 h, la démo se ferme
        auth('client')->forgetUser();
        $this->travel(181)->minutes();
        $this->actingAs($this->u, 'web')->withHeader('Sec-Fetch-Dest', 'iframe')->get($page)->assertRedirect(route('client.connexion'));
    }

    public function test_l_ecran_montre_la_troupe_ses_chanteurs_et_les_services_a_proposer_en_images(): void
    {
        Chanteur::create(['nom_chanteur' => 'Adel Tlili', 'prix' => 0, 'photo' => 'chanteur_2_485f12173f.jpg']);
        Artiste::create(['nom_artiste' => 'Saif Echem', 'type' => 'chanteur', 'prix' => 0, 'photo' => 'artiste_8_4b8797827b.jpg']);
        $troupe = Reservation::factory()->le('2027-06-12')->create(['type_service' => 'troupe', 'id_contrat_salle' => $this->r->id,
            'options_choisies' => json_encode(['nom_troupe' => 'Troupe Lahmedi', 'musiciens' => 6, 'chanteurs' => ['adel tlili', 'amira said']])]);

        Livewire::actingAs($this->u)->test(RemiseContrat::class, ['reservation' => $this->r])->call('montrer', "service-{$troupe->id}");
        Livewire::actingAs($this->u)->test(EcranClient::class, ['reservation' => $this->r])
            ->assertSee('Adel Tlili')->assertSee('uploads/artistes/chanteur_2_485f12173f.jpg', false)
            ->assertSee('Amira Said')->assertSee('AS'); // sans photo : ses initiales

        Livewire::actingAs($this->u)->test(RemiseContrat::class, ['reservation' => $this->r])->call('montrer', 'services-proposer');
        Livewire::actingAs($this->u)->test(EcranClient::class, ['reservation' => $this->r])
            ->assertSee('Complétez votre soirée')->assertSee('Limousine')->assertSee('Photographe')->assertDontSee('Troupe musicale')
            ->assertSee('uploads/artistes/artiste_8_4b8797827b', false)->assertSee('Saif Echem');
    }
}
