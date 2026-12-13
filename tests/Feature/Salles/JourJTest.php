<?php

namespace Tests\Feature\Salles;

use App\Livewire\AlerteJourJ;
use App\Livewire\Salles\JourJ;
use App\Models\EspaceClient;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Satisfaction;
use App\Models\Utilisateur;
use App\Services\JourJ\JourJService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class JourJTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $equipe;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('satisfaction');
        $this->equipe = Utilisateur::factory()->avecPermissions(['salle'])->create(['nom' => 'Sonia']);
    }

    private function serveur(string $nom): int
    {
        return DB::table('serveurs')->insertGetId(['nom' => $nom, 'type_employe' => 'serveur']);
    }

    private function png(): UploadedFile
    {
        $img = imagecreatetruecolor(20, 20);
        ob_start();
        imagepng($img);

        return UploadedFile::fake()->createWithContent('ecran.png', (string) ob_get_clean());
    }

    public function test_equipe_et_entrees_avec_historique(): void
    {
        $r = Reservation::factory()->le(today()->toDateString())->create();
        $ali = $this->serveur('ali');
        $sami = $this->serveur('sami');

        $t = Livewire::actingAs($this->equipe)->test(JourJ::class, ['contratId' => $r->id])
            ->call('ouvrir', 'equipe')->set('serveurs', [(string) $ali, (string) $sami])->call('enregistrerEquipe')
            ->assertSeeInOrder(['Ali', 'Sami']);
        $this->assertSame(2, DB::table('reservation_serveurs')->where('id_reservation', $r->id)->count());

        $t->call('ouvrir', 'entrees')
            ->set('lignes', [['id' => null, 'quantite' => '3', 'nature' => 'Gâteau', 'moment' => 'Dessert'], ['id' => null, 'quantite' => '', 'nature' => '', 'moment' => '']])
            ->call('enregistrerEntrees')->assertHasNoErrors();
        $e = DB::table('reservation_entrees')->where('id_reservation', $r->id)->sole();
        $this->assertSame('Sonia', $e->ajoute_par);

        // Une ligne à moitié remplie est refusée
        $t->call('ouvrir', 'entrees')->set('lignes.0.quantite', '')->call('enregistrerEntrees')->assertHasErrors('lignes.0.quantite');

        // Modifier garde la ligne ; vider la retire
        $t->call('ouvrir', 'entrees')->set('lignes.0.quantite', '4')->call('enregistrerEntrees');
        $this->assertSame('4', DB::table('reservation_entrees')->where('id', $e->id)->value('quantite'));
        $t->call('ouvrir', 'entrees')->set('lignes', [])->call('enregistrerEntrees');
        $this->assertSame(0, DB::table('reservation_entrees')->where('id_reservation', $r->id)->count());

        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => $r->id, 'modifie_par' => 'Sonia', 'action' => "Mise à jour de l'équipe des serveurs affectés."]);
    }

    public function test_equipe_affichee_par_categorie_serveurs_en_premier(): void
    {
        $r = Reservation::factory()->create();
        $ids = [
            DB::table('serveurs')->insertGetId(['nom' => 'zineb', 'poste' => 'femme_menage', 'type_employe' => 'personnel']),
            DB::table('serveurs')->insertGetId(['nom' => 'walid', 'poste' => 'securite', 'type_employe' => 'personnel']),
            DB::table('serveurs')->insertGetId(['nom' => 'yassine', 'poste' => 'serveur', 'type_employe' => 'serveur']),
            DB::table('serveurs')->insertGetId(['nom' => 'xavier', 'poste' => null, 'type_employe' => 'serveur']),
            DB::table('serveurs')->insertGetId(['nom' => 'mehdi', 'poste' => 'maintenance', 'type_employe' => 'personnel']),
            DB::table('serveurs')->insertGetId(['nom' => 'lina', 'poste' => 'animation', 'type_employe' => 'personnel']),
        ];
        DB::table('reservation_serveurs')->insert(array_map(fn ($id) => ['id_reservation' => $r->id, 'id_serveur' => $id], $ids));
        $directeur = DB::table('serveurs')->insertGetId(['nom' => 'omar', 'poste' => 'directeur', 'type_employe' => 'personnel']);

        $this->assertSame(['Serveurs', 'Femme de ménage', 'Sécurité', 'Maintenance', 'Animation soirée'],
            JourJService::parCategorie(app(JourJService::class)->equipe($r))->keys()->all());

        $this->actingAs($this->equipe)->get(route('contrats.fiche', $r))->assertOk()
            ->assertSeeInOrder(['Serveurs', 'Xavier', 'Yassine', 'Femme de ménage', 'Zineb', 'Sécurité', 'Walid', 'Maintenance', 'Mehdi', 'Animation soirée', 'Lina']);

        // La fenêtre ne propose que l'équipe de service (pas le directeur) ; on ne peut pas l'y ajouter en forçant l'id
        Livewire::actingAs($this->equipe)->test(JourJ::class, ['contratId' => $r->id])->call('ouvrir', 'equipe')
            ->assertSeeInOrder(['Serveurs', 'xavier', 'yassine', 'zineb', 'walid', 'mehdi', 'lina'])->assertDontSee('omar')
            ->set('serveurs', [$ids[0], $directeur])->call('enregistrerEquipe');
        $this->assertSame([$ids[0]], DB::table('reservation_serveurs')->where('id_reservation', $r->id)->pluck('id_serveur')->map(fn ($v) => (int) $v)->all());
    }

    public function test_evaluation_avec_photo_puis_decharge_imprimable(): void
    {
        $r = Reservation::factory()->le(today()->toDateString())->create(['noms_maries' => 'Sami & Rim']);
        $entree = DB::table('reservation_entrees')->insertGetId(['id_reservation' => $r->id, 'quantite' => '10', 'nature' => 'Boissons', 'moment' => 'Entrée']);

        Livewire::actingAs($this->equipe)->test(JourJ::class, ['contratId' => $r->id])
            ->call('ouvrir', 'evaluation')->assertSet('noteSalle', 5)
            ->set('noteService', 4)->set('receptionnaire', 'Rim B.')->set('relation', 'soeur')->set('remarque', 'Très belle soirée')
            ->set("bilan.$entree", ['consommee' => '8', 'retournee' => '2'])
            ->set('photo', $this->png())
            ->call('enregistrerEvaluation')->assertHasNoErrors()->assertSet('fenetre', 'decharge')
            ->assertSee('Rim B.');

        $e = Satisfaction::where('id_reservation', $r->id)->sole();
        $this->assertSame(4, (int) $e->note_service);
        $this->assertStringStartsWith('uploads/satisfaction/', $e->photo_client);
        Storage::disk('satisfaction')->assertExists(basename($e->photo_client));
        $this->assertSame('8', DB::table('reservation_entrees')->where('id', $entree)->value('quantite_consommee'));

        $this->actingAs($this->equipe)->get(route('contrats.decharge', $r))->assertOk()->assertSee('Sami &amp; Rim', false)->assertSee('Boissons');
        $this->actingAs($this->equipe)->get(route('satisfaction.photo', $e))->assertOk();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['limousine'])->create())->get(route('contrats.decharge', $r))->assertForbidden();
    }

    public function test_pas_de_modification_sur_un_contrat_annule_ou_sans_droit(): void
    {
        $r = Reservation::factory()->annulee()->create();
        Livewire::actingAs($this->equipe)->test(JourJ::class, ['contratId' => $r->id])->call('ouvrir', 'equipe')->assertForbidden();
    }

    public function test_donner_acces_espace_client(): void
    {
        $r = Reservation::factory()->create(['telephone' => '22123456']);

        Livewire::actingAs($this->equipe)->test(JourJ::class, ['contratId' => $r->id])
            ->call('ouvrir', 'compte')->call('donnerAcces')
            ->assertSet('acces.tel', fn ($t) => str_contains((string) $t, '22123456'));
        $this->assertMatchesRegularExpression('/^\d{6}$/', EspaceClient::firstWhere('telephone', '22123456')->code_acces);
    }

    public function test_alerte_du_jour_j(): void
    {
        $aujourdhui = Reservation::factory()->le(today()->toDateString())->create(['noms_maries' => 'Sami & Rim']);
        $plusTard = Reservation::factory()->le(today()->addDays(3)->toDateString())->create(['noms_maries' => 'Omar & Lina']);
        $m = MessageClient::create(['id_reservation' => $aujourdhui->id, 'message' => 'Bougies sur les tables', 'auteur' => 'client', 'lu' => true, 'important' => true, 'date_message' => now()]);
        MessageClient::create(['id_reservation' => $plusTard->id, 'message' => 'Pas encore', 'auteur' => 'client', 'lu' => true, 'important' => true, 'date_message' => now()]);

        $this->assertFalse(AlerteJourJ::visible(Utilisateur::factory()->avecPermissions(['limousine'])->create()));
        $this->actingAs($this->equipe)->get(route('salles'))->assertSee("Demandes importantes d'aujourd'hui : 1", false);

        Livewire::actingAs($this->equipe)->test(AlerteJourJ::class)
            ->assertSee('Bougies sur les tables')->assertDontSee('Pas encore')
            ->call('fait', $m->id)
            ->assertSee("Rien à faire pour aujourd'hui", false)->assertSee('Sonia');
        $this->assertNotNull($m->fresh()->date_regle);
    }
}
