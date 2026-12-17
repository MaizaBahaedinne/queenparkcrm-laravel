<?php

namespace Tests\Feature\Salles;

use App\Livewire\Salles\NouveauContrat;
use App\Livewire\ScanCin\Telephone;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Clients\ScanCin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScanCinTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $accueil;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accueil = Utilisateur::factory()->avecPermissions(['salle'])->create();
    }

    private function formulaire(string $type = 'contrat')
    {
        $salle = Salle::factory()->create(['nom' => 'Soltana']);

        return Livewire::actingAs($this->accueil)->withQueryParams(['type' => $type, 'date' => today()->addMonth()->toDateString()])
            ->test(NouveauContrat::class)->set('heure_debut', '19:00')->set('heure_fin', '23:00')
            ->call('chercher')->call('choisirSalle', $salle->id);
    }

    public function test_le_telephone_scanne_et_le_formulaire_du_pc_se_remplit(): void
    {
        $pc = $this->formulaire()->assertSee('Scanner avec le téléphone')->call('ouvrirScanCin');
        $jeton = $pc->get('jetonScan');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{40}$/', $jeton);
        $this->assertStringContainsString('scan-cin\\/'.$jeton, $pc->html()); // URL du QR code
        $pc->assertSee('En attente du téléphone');

        // Le téléphone ouvre le lien (sans être connecté)
        auth()->logout();
        $this->get(route('scan-cin', $jeton))->assertOk()->assertSee('Recto')->assertSee('worker.min.js', false)
            ->assertSee('noindex', false);
        $this->actingAs($this->accueil); // de retour sur le PC
        $pc->call('verifierScanCin')->assertSet('etatScan', 'telephone')->assertSee('Téléphone connecté');

        Livewire::test(Telephone::class, ['jeton' => $jeton])
            ->call('envoyer', ['cin' => '08 123 456', 'nom_client' => 'بن صالح', 'prenom_client' => 'سارة', 'adresse' => 'نهج الحبيب سوسة',
                'wilaya' => 'Sousse', 'date_delivrance' => '2015-06-15', 'autre' => 'ignoré'])
            ->assertSet('envoye', true)->assertReturned(true);

        $pc->call('verifierScanCin')
            ->assertSet('jetonScan', null)
            ->assertSet('cin', '08123456')->assertSet('nom_client', 'بن صالح')->assertSet('prenom_client', 'سارة')
            ->assertSet('adresse', 'نهج الحبيب سوسة')->assertSet('wilaya', 'Sousse')->assertSet('date_delivrance', '2015-06-15')
            ->assertSee('Pièce scannée');

        // à usage unique
        Livewire::test(Telephone::class, ['jeton' => $jeton])->assertSet('valide', false)->assertSee('plus valable');
    }

    public function test_le_resultat_n_est_lu_que_par_celui_qui_a_ouvert_le_scan(): void
    {
        $scan = app(ScanCin::class);
        $jeton = $scan->ouvrir($this->accueil->id);
        $scan->deposer($jeton, ['cin' => '08123456']);
        $autre = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->assertNull($scan->recuperer($jeton, $autre->id));
        $this->assertSame(['cin' => '08123456'], $scan->recuperer($jeton, $this->accueil->id));
        $this->assertNull($scan->recuperer($jeton, $this->accueil->id));
    }

    public function test_les_valeurs_recues_sont_nettoyees(): void
    {
        $this->assertSame(['cin' => '08123456', 'nom_client' => 'Ben Salah'], ScanCin::nettoyer([
            'cin' => '08-123-456', 'nom_client' => ' <b>Ben</b>  Salah ', 'wilaya' => 'Paris', 'date_delivrance' => today()->addDay()->toDateString(),
        ]));
        $this->assertSame([], ScanCin::nettoyer(['date_delivrance' => '2015-02-30', 'adresse' => '   ']));
    }

    public function test_lien_inconnu_ou_expire(): void
    {
        $this->get('/scan-cin/'.str_repeat('a', 40))->assertOk()->assertSee('plus valable');
        $this->get('/scan-cin/court')->assertNotFound();

        $pc = $this->formulaire()->call('ouvrirScanCin');
        app(ScanCin::class)->fermer($pc->get('jetonScan'));
        $pc->call('verifierScanCin')->assertSet('jetonScan', null)->assertSee('Le QR code a expiré');
    }

    public function test_pas_de_scan_pour_une_pre_reservation_ni_en_lecture_seule(): void
    {
        $this->formulaire('pre_contrat')->assertDontSee('Scanner avec le téléphone');

        $lecteur = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $salle = Salle::factory()->create(['nom' => 'Laylina']);
        $page = Livewire::actingAs($lecteur)->withQueryParams(['type' => 'contrat', 'date' => today()->addMonth()->toDateString()])
            ->test(NouveauContrat::class)->set('heure_debut', '19:00')->set('heure_fin', '23:00')
            ->call('chercher')->call('choisirSalle', $salle->id);
        config(["queenpark.types_comptes.{$lecteur->role}.lecture_seule" => true]);
        $page->call('ouvrirScanCin')->assertForbidden();
    }
}
