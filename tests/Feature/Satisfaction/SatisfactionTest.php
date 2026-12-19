<?php

namespace Tests\Feature\Satisfaction;

use App\Livewire\Satisfaction\Page;
use App\Models\Artiste;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Satisfaction;
use App\Models\Utilisateur;
use App\Services\Satisfaction\Diaporama;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SatisfactionTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('satisfaction');
        $this->gerant = Utilisateur::factory()->avecPermissions(['satisfaction'])->create();
    }

    private function png(): string
    {
        return UploadedFile::fake()->image('p.png', 20, 20)->getContent();
    }

    private function evaluation(Reservation $r, array $attrs = []): Satisfaction
    {
        return Satisfaction::create($attrs + ['id_reservation' => $r->id, 'note_salle' => 5, 'note_service' => 4, 'ajoute_par' => 'Ali', 'date_ajout' => now()]);
    }

    public function test_acces_et_moyennes_par_salle(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('satisfaction'))->assertForbidden();

        $ellila = Salle::factory()->create(['nom' => 'Ellila']);
        Salle::factory()->create(['nom' => 'Soltana']);
        $this->evaluation(Reservation::factory()->create(['service_id' => $ellila->id]), ['note_salle' => 5, 'note_service' => 3]);
        $this->evaluation(Reservation::factory()->create(['service_id' => $ellila->id]), ['note_salle' => 4, 'note_service' => 0]); // service pas noté
        $this->evaluation(Reservation::factory()->create(['service_id' => $ellila->id, 'statut' => 'Annulé']), ['note_salle' => 1, 'note_service' => 1]);

        $this->actingAs($this->gerant)->get(route('satisfaction'))->assertOk()
            ->assertSeeInOrder(['Ellila', '2 évaluations', 'Note salle', '90 %', '(4,5 / 5)', 'Note service', '60 %', '(3,0 / 5)', 'Soltana', "Pas encore d'évaluation"], false);
    }

    public function test_liste_filtre_par_salle_et_ecran_diaporama(): void
    {
        $a = Salle::factory()->create(['nom' => 'Ellila']);
        $b = Salle::factory()->create(['nom' => 'Soltana']);
        $avec = $this->evaluation(Reservation::factory()->create(['service_id' => $a->id, 'noms_maries' => 'Sami & Rim']), ['photo_client' => 'data:image/png;base64,'.base64_encode($this->png()), 'remarque' => 'Très belle soirée']);
        $sans = $this->evaluation(Reservation::factory()->create(['service_id' => $b->id, 'noms_maries' => 'Omar & Lina']));

        $t = Livewire::actingAs($this->gerant)->test(Page::class)->call('choisirOnglet', 'evaluations')
            ->assertSee('Sami &amp; Rim', false)->assertSee('Omar &amp; Lina', false)->assertSee('Très belle soirée')->assertSee('Sans photo')
            ->set('salle', $b->id)->assertDontSee('Sami &amp; Rim', false)->assertSee('Omar &amp; Lina', false)
            ->set('salle', 0)
            ->call('diaporama', $avec->id, true)->assertSee("montrée sur l'écran diaporama");
        $this->assertTrue($avec->fresh()->afficher_diaporama);

        $t->call('diaporama', $sans->id, true)->assertSee("n'a pas de photo");
        $this->assertFalse($sans->fresh()->afficher_diaporama);

        $t->call('diaporama', $avec->id, false);
        $this->assertFalse($avec->fresh()->afficher_diaporama);
    }

    public function test_ecran_tv_montre_seulement_les_photos_choisies(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('diaporama'))->assertForbidden();
        $this->actingAs($this->gerant)->get(route('diaporama'))->assertOk()->assertSee('Votre date')->assertDontSee('Ils nous ont fait confiance');

        $salle = Salle::factory()->create(['nom' => 'Ellila']);
        $photo = 'data:image/png;base64,'.base64_encode($this->png());
        $montree = $this->evaluation(Reservation::factory()->create(['service_id' => $salle->id, 'noms_maries' => 'Sami & Rim']),
            ['photo_client' => $photo, 'afficher_diaporama' => true, 'remarque' => 'Soirée magique', 'note_salle' => 5, 'note_service' => 4]);
        $this->evaluation(Reservation::factory()->create(['noms_maries' => 'Omar & Lina']), ['photo_client' => $photo, 'afficher_diaporama' => false]);
        $this->evaluation(Reservation::factory()->create(['noms_maries' => 'Sans Photo']), ['afficher_diaporama' => true]);

        $this->actingAs($this->gerant)->get(route('diaporama'))->assertOk()
            ->assertSee('Ils nous ont fait confiance')->assertSee('Sami &amp; Rim', false)->assertSee('Salle Ellila')->assertSee('Soirée magique')->assertSee('Excellent')->assertSee('Bien')
            ->assertSee(route('satisfaction.photo', $montree->id))
            ->assertDontSee('Omar &amp; Lina', false)->assertDontSee('Sans Photo');
        $this->actingAs($this->gerant)->get(route('satisfaction'))->assertSee(route('diaporama'));
    }

    public function test_ecran_tv_ouverture_avis_et_final_avec_les_prenoms_seulement(): void
    {
        $photo = 'data:image/png;base64,'.base64_encode($this->png());
        foreach (['Sami & Rim', 'Omar & Lina', 'Ali & Sara'] as $couple) {
            $this->evaluation(Reservation::factory()->create(['noms_maries' => 'Mariage : '.$couple.' Ben Salah']), ['photo_client' => $photo, 'afficher_diaporama' => true, 'note_salle' => 5, 'note_service' => 5]);
        }
        $types = array_column(app(Diaporama::class)->scenes(), 'type');

        $this->assertSame('ouverture', $types[0]);
        $this->assertSame('final', end($types));
        $this->assertSame(3, count(array_keys($types, 'avis')));
        $this->actingAs($this->gerant)->get(route('diaporama'))->assertOk()->assertSee('Omar &amp; Lina', false)->assertDontSee('Ben Salah');
    }

    public function test_ecran_tv_artistes_les_plus_reserves_d_abord(): void
    {
        foreach (['Amine DJ' => 1, 'Saif Echem' => 2, 'Hamza DJ' => 3] as $nom => $i) {
            Artiste::create(['nom_artiste' => $nom, 'type' => 'dj', 'prix' => 500, 'ordre' => $i, 'photo' => "artiste_{$i}_abc.jpg"]);
        }
        $reserver = fn (string $nom, string $statut = 'confirmé') => Reservation::factory()->create(['type_service' => 'prestation', 'statut' => $statut, 'options_choisies' => json_encode(['artiste' => $nom])]);
        $reserver('Hamza DJ');
        $reserver('hamza dj');
        $reserver('Saif Echem (5)');
        $reserver('Amine DJ', 'annulé');
        $reserver('Amine DJ', 'annulée');

        $scene = collect(app(Diaporama::class)->scenes())->firstWhere('type', 'artistes');
        // Hamza (2) puis Saif (1) ; Amine n'a que des réservations annulées
        $this->assertSame(['Hamza DJ', 'Saif Echem', 'Amine DJ'], array_column($scene['artistes'], 'nom'));
    }

    public function test_photo_en_base64_ou_en_fichier(): void
    {
        $r = Reservation::factory()->create();
        Storage::disk('satisfaction')->put('abc123.png', $this->png());
        $fichier = $this->evaluation($r, ['photo_client' => 'uploads/satisfaction/abc123.png']);
        $base64 = $this->evaluation(Reservation::factory()->create(), ['photo_client' => 'data:image/png;base64,'.base64_encode($this->png())]);
        $faux = $this->evaluation(Reservation::factory()->create(), ['photo_client' => 'data:image/png;base64,'.base64_encode('<script>')]);
        $chemin = $this->evaluation(Reservation::factory()->create(), ['photo_client' => 'uploads/../config/database.php']);

        $this->actingAs($this->gerant)->get(route('satisfaction.photo', $fichier))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($this->gerant)->get(route('satisfaction.photo', $base64))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($this->gerant)->get(route('satisfaction.photo', $faux))->assertNotFound();
        $this->actingAs($this->gerant)->get(route('satisfaction.photo', $chemin))->assertNotFound();
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('satisfaction.photo', $fichier))->assertOk(); // fiche du contrat (Jour J)
        $this->actingAs(Utilisateur::factory()->avecPermissions('limousine')->create())->get(route('satisfaction.photo', $fichier))->assertForbidden();
    }

    public function test_avis_des_maries_et_reclamations(): void
    {
        $r1 = Reservation::factory()->create(['noms_maries' => 'Sami & Rim']);
        $r2 = Reservation::factory()->create(['noms_maries' => 'Omar & Lina']);
        DB::table('clients_avis')->insert([
            ['id_reservation' => $r1->id, 'note_salle' => 5, 'note_service' => 5, 'reclamation' => null, 'date_avis' => now()],
            ['id_reservation' => $r2->id, 'note_salle' => 2, 'note_service' => 1, 'reclamation' => 'La climatisation ne marchait pas', 'date_avis' => now()],
        ]);

        Livewire::actingAs($this->gerant)->withQueryParams(['onglet' => 'avis'])->test(Page::class)
            ->assertSee('Sami &amp; Rim', false)->assertSee('La climatisation ne marchait pas')->assertSee('1 réclamation')
            ->set('reclamations', true)->assertDontSee('Sami &amp; Rim', false)->assertSee('Omar &amp; Lina', false);
    }
}
