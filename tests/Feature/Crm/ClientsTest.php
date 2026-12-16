<?php

namespace Tests\Feature\Crm;

use App\Livewire\Crm\Clients;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Crm\BaseClients;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** 👥 CRM · base clients tirée des contrats, statistiques, filtres, export. */
class ClientsTest extends TestCase
{
    use RefreshDatabase;

    private function contrat(array $d): Reservation
    {
        return Reservation::factory()->create($d + ['prix_total' => 10000, 'avance' => 10000, 'date_reservation' => today()->subYear()->toDateString(), 'date_creation' => now()->subYears(2)]);
    }

    public function test_acces(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->get(route('crm.clients'))->assertForbidden();
        $this->contrat(['nom_client' => 'Ben Ali', 'prenom_client' => 'Sami']);
        $this->actingAs(Utilisateur::factory()->avecPermissions(['crm'])->create())->get(route('crm.clients'))->assertOk()->assertSee('Sami Ben Ali')->assertSee('Panier moyen');
    }

    public function test_un_client_par_personne_et_statistiques(): void
    {
        // Sami : deux contrats, même CIN mais un autre téléphone ; le 2e (à venir) a une troupe et un reste à payer
        $this->contrat(['cin' => '09876543', 'nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'telephone' => '22 123 456', 'source_client' => 'Facebook', 'wilaya' => 'Tunis']);
        $futur = $this->contrat(['cin' => '09876543', 'nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'telephone' => '98 000 111', 'prix_total' => 12000, 'avance' => 4000,
            'date_reservation' => today()->addMonths(2)->toDateString(), 'date_creation' => now()]);
        Reservation::factory()->service('troupe', $futur)->create(['prix_total' => 3000, 'avance' => 0, 'date_reservation' => $futur->date_reservation]);
        // Rim : sans CIN, reconnue par son téléphone sur deux contrats, l'un annulé
        $this->contrat(['cin' => null, 'nom_client' => 'Trabelsi', 'prenom_client' => 'Rim', 'telephone' => '55 222 333', 'source_client' => 'Instagram']);
        $this->contrat(['cin' => '', 'nom_client' => 'Trabelsi', 'prenom_client' => 'Rim', 'telephone' => '+216 55222333', 'statut' => 'annule']);
        // Pré-contrat : encore un prospect, pas un client
        Reservation::factory()->preContrat()->create(['nom_client' => 'Prospect', 'prenom_client' => 'Pas encore', 'telephone' => '20 000 000']);

        $clients = app(BaseClients::class)->clients()->keyBy('nom');
        $this->assertSame(['Sami Ben Ali', 'Rim Trabelsi'], $clients->keys()->all());
        $sami = $clients['Sami Ben Ali'];
        $this->assertSame([2, 0, 25000.0, 11000.0, today()->addMonths(2)->toDateString()], [$sami->nb, $sami->nb_annules, $sami->ca, $sami->reste, $sami->prochaine]);
        $this->assertContains('troupe', $sami->services);
        $rim = $clients['Rim Trabelsi'];
        $this->assertSame([1, 1, 10000.0], [$rim->nb, $rim->nb_annules, $rim->ca]);

        $s = app(BaseClients::class)->statistiques();
        $this->assertSame([2, 1, 1, 17500.0, 11000.0], [$s['total'], $s['fideles'], $s['a_venir'], $s['panier'], $s['reste']]);
        $this->assertSame(['Facebook', 1, 50], [$s['sources'][0]['libelle'], $s['sources'][0]['n'], $s['sources'][0]['pc']]);
        $this->assertSame(['Troupe', 1, 50], [$s['services'][0]['libelle'], $s['services'][0]['n'], $s['services'][0]['pc']]);
    }

    public function test_filtres_recherche_et_export(): void
    {
        $this->contrat(['cin' => '11111111', 'nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'telephone' => '22 123 456', 'email' => 'sami@exemple.tn']);
        $this->contrat(['cin' => '11111111', 'nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'telephone' => '22 123 456', 'date_reservation' => today()->addMonth()->toDateString(), 'avance' => 1000]);
        $this->contrat(['cin' => '22222222', 'nom_client' => 'Trabelsi', 'prenom_client' => 'Rim', 'telephone' => '55 222 333']);

        $t = Livewire::actingAs(Utilisateur::factory()->avecPermissions(['crm'])->create())->test(Clients::class)
            ->assertSee('Sami Ben Ali')->assertSee('Rim Trabelsi')
            ->set('filtre', 'fideles')->assertSee('Sami Ben Ali')->assertDontSee('Rim Trabelsi')
            ->set('filtre', 'reste')->assertSee('Sami Ben Ali')->assertDontSee('Rim Trabelsi')
            ->set('filtre', 'tous')->set('recherche', '55222333')->assertSee('Rim Trabelsi')->assertDontSee('Sami Ben Ali')
            ->set('recherche', 'sami@')->assertSee('Sami Ben Ali')->assertDontSee('Rim Trabelsi')
            ->set('recherche', '');

        $t->call('exporter')->assertFileDownloaded('clients-queen-park-'.date('Y-m-d').'.csv');
    }
}
