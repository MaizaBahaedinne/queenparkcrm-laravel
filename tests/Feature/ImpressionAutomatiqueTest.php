<?php

namespace Tests\Feature;

use App\Http\Controllers\Impression\OutilsController;
use App\Livewire\Impression\Page;
use App\Livewire\ServicesLies\Fiche;
use App\Models\Impression;
use App\Models\ImpressionPoste;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Impression\ImpressionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** 🖨️ Impression automatique des fiches de pré-réservation par un PC (API à clé + lien signé). */
class ImpressionAutomatiqueTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Utilisateur::factory()->superAdmin()->create(['nom' => 'Admin']);
    }

    /** @return array{0: ImpressionPoste, 1: string} */
    private function poste(string $nom = 'Accueil'): array
    {
        return app(ImpressionService::class)->creerPoste($nom, $this->admin);
    }

    private function pre(): Reservation
    {
        return Reservation::factory()->service('prestation')->le(today()->addMonth()->toDateString())->preContrat()
            ->create(['options_choisies' => json_encode(['artiste' => 'Hamza DJ']), 'nom_client' => 'Ghariani', 'ajoute_par' => 'Sonia']);
    }

    private function api(string $cle, string $methode = 'GET', string $uri = '/api/impression/a-imprimer', array $donnees = [])
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.$cle, 'X-Version-Script' => '1.0'])->json($methode, $uri, $donnees);
    }

    public function test_une_pre_reservation_part_en_file_seulement_si_un_pc_est_en_place(): void
    {
        $this->pre();
        $this->assertSame(0, Impression::count()); // pas de PC : rien ne s'accumule

        $this->poste();
        $pre = $this->pre();
        Reservation::factory()->service('prestation')->create(); // une réservation ferme : pas de fiche
        $this->assertSame([[$pre->id, 'en_attente', 'Sonia']], Impression::get()->map(fn ($i) => [$i->id_reservation, $i->etat, $i->demandee_par])->all());
    }

    public function test_le_pc_prend_imprime_et_confirme(): void
    {
        [$poste, $cle] = $this->poste();
        $pre = $this->pre();

        $this->getJson('/api/impression/a-imprimer')->assertUnauthorized();
        $this->api('qp_mauvaise_cle_1234567890')->assertUnauthorized();

        $fiches = $this->api($cle)->assertOk()->assertJsonPath('poste', 'Accueil')->json('fiches');
        $this->assertCount(1, $fiches);
        $this->assertSame([$pre->id, 'prestation'], [$fiches[0]['reservation'], $fiches[0]['service']]);
        $this->assertSame('en_cours', Impression::sole()->etat);
        $this->assertSame([true, '1.0'], [$poste->fresh()->enLigne(), $poste->fresh()->version]);

        // Déjà prise : pas redonnée
        $this->assertSame([], $this->api($cle)->json('fiches'));

        // La fiche s'ouvre par le lien signé, sans session ; pas sans signature
        $this->get($fiches[0]['url'])->assertOk()->assertSee('PRÉ-RÉSERVATION')->assertSee('Hamza DJ')->assertDontSee('Imprimer (A7)');
        $this->get(route('impression.fiche', Impression::sole()))->assertForbidden();

        $this->api($cle, 'POST', '/api/impression/'.$fiches[0]['id'].'/resultat', ['ok' => true])->assertOk()->assertJsonPath('etat', 'imprimee');
        $this->assertNotNull(Impression::sole()->imprimee_le);
        $this->get($fiches[0]['url'])->assertStatus(410); // plus à imprimer
        $this->api($cle, 'POST', '/api/impression/'.$fiches[0]['id'].'/resultat', ['ok' => true])->assertStatus(409);
    }

    public function test_erreurs_reprise_et_pre_reservation_annulee(): void
    {
        [, $cle] = $this->poste();
        $pre = $this->pre();
        $id = $this->api($cle)->json('fiches.0.id');

        // Deux erreurs : la fiche revient ; la troisième : en erreur
        foreach ([1, 2] as $n) {
            $this->api($cle, 'POST', "/api/impression/$id/resultat", ['ok' => false, 'erreur' => 'Imprimante hors ligne'])->assertJsonPath('etat', 'en_attente');
            $this->assertSame($id, $this->api($cle)->json('fiches.0.id'));
        }
        $this->api($cle, 'POST', "/api/impression/$id/resultat", ['ok' => false, 'erreur' => 'Plus de papier'])->assertJsonPath('etat', 'erreur');
        $this->assertSame([], $this->api($cle)->json('fiches'));

        // Prise puis PC éteint : la fiche revient après 10 minutes
        Impression::whereKey($id)->update(['etat' => 'en_attente']);
        $this->api($cle);
        $this->assertSame([], $this->api($cle)->json('fiches'));
        $this->travel(11)->minutes();
        $this->assertSame($id, $this->api($cle)->json('fiches.0.id'));

        // Annulée avant d'être imprimée : ignorée
        Impression::whereKey($id)->update(['etat' => 'en_attente']);
        $pre->update(['statut' => 'annule']);
        $this->assertSame([], $this->api($cle)->json('fiches'));
        $this->assertSame('ignoree', Impression::find($id)->etat);
    }

    public function test_un_pc_desactive_ou_une_cle_renouvelee_n_a_plus_acces(): void
    {
        [$poste, $cle] = $this->poste();
        $poste->update(['actif' => false]);
        $this->api($cle)->assertUnauthorized();

        $poste->update(['actif' => true]);
        $nouvelle = app(ImpressionService::class)->nouvelleCle($poste);
        $this->api($cle)->assertUnauthorized();
        $this->api($nouvelle)->assertOk();
        $this->assertNotSame($nouvelle, $poste->fresh()->jeton_hash); // seul le hachage est gardé
    }

    public function test_page_administration(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions(['dashboard', 'salle'])->create(['role' => 'directeur']))->get(route('impression'))->assertForbidden();

        $page = Livewire::actingAs($this->admin)->test(Page::class)
            ->set('nom', 'Accueil')->call('creerPoste')->assertHasNoErrors();
        $cle = $page->get('cleAffichee');
        $this->assertStringStartsWith('qp_', $cle);
        $this->assertSame(ImpressionPoste::hacher($cle), ImpressionPoste::sole()->jeton_hash);
        $page->set('nom', 'Accueil')->call('creerPoste')->assertHasErrors('nom');

        $pre = $this->pre();
        $i = Impression::sole();
        $i->update(['etat' => 'erreur', 'essais' => 3, 'erreur' => 'Plus de papier']);
        $page->call('masquerCle')->assertSee('Plus de papier')->call('relancer', $i->id);
        $this->assertSame(['en_attente', 0], [$i->fresh()->etat, $i->fresh()->essais]);
        $page->call('retirer', $i->id);
        $this->assertSame('ignoree', $i->fresh()->etat);

        $this->actingAs($this->admin)->get(route('impression'))->assertOk()->assertSee('Impression automatique');
        $this->assertNotNull($pre);
    }

    public function test_reimprimer_depuis_la_fiche_du_service(): void
    {
        $this->poste();
        $pre = $this->pre();
        $gerant = Utilisateur::factory()->avecPermissions(['dashboard', 'prestation'])->create(['nom' => 'Sonia']);
        $fiche = Livewire::actingAs($gerant)->test(Fiche::class, ['reservation' => $pre])->assertSee('En attente d');

        // Déjà en file : le bouton n'est pas proposé, et un appel ne double pas la demande
        $fiche->assertDontSee('Réimprimer')->call('reimprimerPre');
        $this->assertSame(1, Impression::count());

        Impression::sole()->update(['etat' => 'imprimee', 'imprimee_le' => now()]);
        $fiche->call('$refresh')->assertSee('Imprimée le')->assertSee('Réimprimer')->call('reimprimerPre');
        $this->assertSame(['imprimee', 'en_attente'], Impression::orderBy('id')->pluck('etat')->all());
        $this->assertSame('Sonia', Impression::latest('id')->first()->demandee_par);
    }

    public function test_papier_a4_et_imprimante_hors_ligne(): void
    {
        [$poste, $cle] = $this->poste();
        $this->assertSame('A4', $poste->fresh()->papier);
        $this->pre();

        // Imprimante éteinte : rien n'est pris, la fiche attend ; le PC est en ligne mais pas prêt
        $this->api($cle, 'GET', '/api/impression/a-imprimer?imprimante=hors_ligne')->assertOk()->assertJsonPath('fiches', []);
        $this->assertSame('en_attente', Impression::sole()->etat);
        $this->assertSame([true, false, 'Imprimante hors ligne'], [$poste->fresh()->enLigne(), $poste->fresh()->pret(), $poste->fresh()->libelleImprimante()]);
        $this->assertFalse(ImpressionService::pret());

        // Imprimante prête : la page est déjà au format A4 (fiche A7 en haut à gauche)
        $f = $this->api($cle, 'GET', '/api/impression/a-imprimer?imprimante=ok')->json('fiches.0');
        $this->assertSame('A4', $f['papier']);
        $this->get($f['url'])->assertOk()->assertSee('size: A4 portrait', false);
        $this->assertTrue(ImpressionService::pret());

        // Papier A7 : page de la taille de la fiche ; changer le papier dans l'URL casse la signature
        $poste->update(['papier' => 'A7']);
        Impression::sole()->update(['etat' => 'en_attente']);
        $f = $this->api($cle)->json('fiches.0');
        $this->get($f['url'])->assertOk()->assertSee('size: 74mm 105mm', false)->assertDontSee('size: A4 portrait', false);
        $this->get(str_replace('papier=A7', 'papier=A4', $f['url']))->assertForbidden();
    }

    public function test_scripts_windows_a_telecharger(): void
    {
        $this->actingAs($this->admin)->get(route('impression.outil', 'installer.ps1'))->assertOk()->assertDownload('installer.ps1');
        $this->actingAs($this->admin)->get('/impression/outils/config.json')->assertNotFound();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['dashboard', 'salle'])->create(['role' => 'directeur']))
            ->get(route('impression.outil', 'imprimer.ps1'))->assertForbidden();

        // Scripts en ASCII pur : PowerShell 5.1 lit mal les accents d'un fichier sans BOM
        foreach (OutilsController::FICHIERS as $fichier) {
            $this->assertMatchesRegularExpression('/^[\x00-\x7F]*$/', file_get_contents(resource_path('impression-windows/'.$fichier)), $fichier);
        }
    }

    public function test_impression_de_test_pour_un_pc(): void
    {
        [$accueil, $cle] = $this->poste('Accueil');
        [, $cleBureau] = $this->poste('Bureau');

        Livewire::actingAs($this->admin)->test(Page::class)->call('imprimerTest', $accueil->id)->assertSee('Fiche de test envoy');
        $this->assertSame([true, null], [Impression::sole()->test, Impression::sole()->id_reservation]);

        // Seul le PC visé la reçoit
        $this->assertSame([], $this->api($cleBureau)->json('fiches'));
        $f = $this->api($cle)->json('fiches.0');
        $this->assertSame(['TEST', 'test'], [$f['numero'], $f['service']]);
        $this->get($f['url'])->assertOk()->assertSee('IMPRESSION DE TEST')->assertSee('Fiche de test')->assertSee('Admin');

        $this->api($cle, 'POST', '/api/impression/'.$f['id'].'/resultat', ['ok' => true])->assertJsonPath('etat', 'imprimee');
        Livewire::actingAs($this->admin)->test(Page::class)->assertSee('Impression de test');
    }
}
