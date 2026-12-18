<?php

namespace Tests\Feature\Salles;

use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\WhatsApp\AccesEspaceClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContratLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_contrat_de_location_s_imprime_avec_les_informations_du_contrat(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $r = Reservation::factory()->le('2027-06-12')->create([
            'numero' => 2466, 'cin' => '01234567', 'nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'noms_maries' => 'Sami & Rim',
            'type_evenement' => 'Mariage', 'options_choisies' => 'Cuisine,Écran géant', 'prix_total' => 9000, 'avance' => 2500, 'reste' => 6500,
            'heure_debut' => '19:00:00', 'heure_fin' => '23:30:00', 'nombre_invites' => 300, 'date_creation' => '2026-12-01 10:00:00',
        ]);

        $this->actingAs($u)->get(route('contrats.location', $r))->assertOk()
            ->assertSee('Réf. <b>QP01234567/2466/27</b>', false)->assertSee('Contrat N° 2466')
            ->assertSee('Ben Ali Sami')->assertSee('Sami &amp; Rim', false)->assertSee('Mariage')->assertSee('Samedi 12 juin 2027')
            ->assertSee('19:00 → 23:30')->assertSee('300 personnes')
            ->assertSee("7 serveurs + maître de salle")->assertSee('Écran géant')
            ->assertSee('9 000,000 DT')->assertSee('2 500,000 DT')->assertSee('6 500,000 DT')->assertSee('13/05/2027')
            ->assertSee('le <b>01/12/2026</b>', false)->assertDontSee('window.print(), 300', false)
            ->assertSee("Cuisine pour le dîner · disponible à partir de 9 h le jour de l'événement");

        // espace client : chaque numéro du contrat avec son code d'accès
        $r->update(['telephone' => '22 123 456']);
        $compte = EspaceClient::where('telephone', '22123456')->firstOrFail();
        $this->actingAs($u)->get(route('contrats.location', $r))->assertSee('Votre espace client')
            ->assertSee('Tél. '.$compte->telephoneLisible().' · code <b>'.$compte->codeLisible().'</b>', false);
        $this->actingAs($u)->get(route('contrats.location', $r))->assertSee('data-qr="'.e($compte->lienDirect()).'"', false);
        // verso : site et réseaux sociaux avec le logo de chaque plateforme
        $this->actingAs($u)->get(route('contrats.location', $r))->assertSee('Retrouvez-nous')->assertSee('bi-facebook', false)
            ->assertSee('@QueenParkTunisie')->assertSee('bi-instagram', false)->assertSee('bi-tiktok', false)->assertSee('+216 54 419 959');

        // le lien (ou QR code) connecte le client sans code ; après un nouveau code, l'ancien lien ne marche plus
        $lien = $compte->lienDirect();
        auth()->logout();
        $this->get($lien)->assertRedirect(route('client.accueil'));
        $this->assertTrue(auth('client')->check());
        auth('client')->logout();
        $compte->nouveauCode();
        $this->get($lien)->assertRedirect(route('client.connexion'))->assertSessionHas('acces_direct');
        $this->assertFalse(auth('client')->check());
        $this->assertFalse($compte->fresh()->estBloque());
        $this->get(route('client.acces', ['telephone' => '29999999', 'cle' => str_repeat('a', 32)]))->assertRedirect(route('client.connexion'));
        $this->assertStringContainsString($compte->fresh()->lienDirect(), AccesEspaceClient::bloc($compte->fresh()));

        $r->update(['espace_client_ferme' => true]);
        $this->actingAs($u)->get(route('contrats.location', $r))->assertDontSee('Votre espace client');

        // ?imprimer=1 ouvre l'impression ; sans cuisine : 6 serveurs + eau
        $this->actingAs($u)->get(route('contrats.location', ['reservation' => $r, 'imprimer' => 1]))->assertSee('window.print(), 300', false);
        $r->update(['options_choisies' => 'Écran géant']);
        $this->actingAs($u)->get(route('contrats.location', $r))->assertSee("6 serveurs + maître de salle + eau pour la soirée");
    }

    public function test_avance_minimale_et_droits(): void
    {
        $r = Reservation::factory()->create(['avance' => 500, 'prix_total' => 9000]);
        $salle = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($salle)->get(route('contrats.location', $r))->assertStatus(409)->assertSee("Le contrat est disponible à partir de 1 000 TND d'avance.", false);

        $r->update(['avance' => 1000]);
        $this->actingAs(Utilisateur::factory()->avecPermissions(['revenu'])->create())->get(route('contrats.location', $r))->assertOk();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['limousine'])->create())->get(route('contrats.location', $r))->assertForbidden();
        $this->actingAs(Utilisateur::factory()->serveur()->create())->get(route('contrats.location', $r))->assertForbidden();

        $limo = Reservation::factory()->service('limousine', $r)->create(['avance' => 2000]);
        $this->actingAs($salle)->get(route('contrats.location', $limo))->assertNotFound();
    }

    public function test_la_fiche_propose_l_impression_selon_l_avance(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $r = Reservation::factory()->create(['avance' => 2000, 'prix_total' => 9000]);
        $this->actingAs($u)->get(route('contrats.fiche', $r))->assertSee('Imprimer le contrat (A4 paysage)')
            ->assertSee(route('contrats.location', ['reservation' => $r, 'imprimer' => 1]), false)->assertDontSee('contrat_location.php');

        $r->update(['avance' => 200]);
        $this->actingAs($u)->get(route('contrats.fiche', $r))->assertDontSee('Imprimer le contrat (A4 paysage)')
            ->assertSee("Contrat dès 1 000 TND d'avance", false)->assertSee('manque 800,000 TND');
    }
}
