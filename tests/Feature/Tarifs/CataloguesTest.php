<?php

namespace Tests\Feature\Tarifs;

use App\Livewire\Tarifs\Catalogues;
use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\PackPhoto;
use App\Models\Reservation;
use App\Models\TarifMusiciens;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CataloguesTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('artistes');
        $this->gerant = Utilisateur::factory()->avecPermissions('artiste')->create();
        TarifMusiciens::query()->delete();
    }

    public function test_acces_reserve_a_la_permission_tarifs(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('tarifs'))->assertForbidden();
        $this->actingAs($this->gerant)->get(route('tarifs'))->assertOk()->assertSee(['Artistes & prestations', 'Packs photographe', 'Chanteurs (troupe)', 'Tarifs musiciens'])
            ->assertDontSee('Tarifs par nombre de musiciens'); // un onglet à la fois
        $this->actingAs($this->gerant)->get(route('tarifs', ['onglet' => 'musicien']))->assertOk()->assertSee('Tarifs par nombre de musiciens');
    }

    public function test_ajouter_un_artiste_avec_whatsapp_et_couleur(): void
    {
        Livewire::actingAs($this->gerant)->test(Catalogues::class)
            ->call('ajouter', 'artiste')->assertSet('couleur', '#f59e0b')
            ->set('nom', '  DJ   Amin ')->set('telephone', '22 123 456')->set('prix', '800')->set('couleur', '#123abc')
            ->call('enregistrer')->assertHasNoErrors()->assertSet('liste', null)->assertSee('DJ Amin');

        $a = Artiste::sole();
        $this->assertSame(['DJ Amin', '21622123456', '#123abc'], [$a->nom_artiste, $a->telephone, $a->couleur]);
        $this->assertEquals(800, (float) $a->prix);

        // Numéro invalide : gardé tel quel (affiché en rouge), nom en double refusé.
        Livewire::actingAs($this->gerant)->test(Catalogues::class)
            ->call('ajouter', 'artiste')->set('nom', 'dj amin')->set('prix', '500')->call('enregistrer')->assertHasErrors('nom')
            ->set('nom', 'Hamza')->set('telephone', '123')->call('enregistrer')->assertHasNoErrors()
            ->assertSee('Numéro invalide');
        $this->assertSame('123', Artiste::where('nom_artiste', 'Hamza')->value('telephone'));
    }

    public function test_renommer_change_le_nom_dans_les_reservations(): void
    {
        $c = Chanteur::create(['nom_chanteur' => 'Zahra', 'prix' => 300]);
        $troupe = Reservation::factory()->service('troupe')->create(['options_choisies' => json_encode(['musiciens' => '8', 'chanteurs' => ['zahra', 'Adel']])]);
        $autre = Reservation::factory()->service('prestation')->create(['options_choisies' => json_encode(['artiste' => 'Zahra'])]);

        Livewire::actingAs($this->gerant)->test(Catalogues::class)
            ->call('modifier', 'chanteur', $c->id)->assertSet('nom', 'Zahra')->assertSet('prix', '300')
            ->set('nom', 'Zahra Lahmedi')->set('prix', '350')->call('enregistrer')->assertHasNoErrors()
            ->assertSee('Nom mis à jour dans 1 réservation.');

        $this->assertSame(['Zahra Lahmedi', 'Adel'], json_decode($troupe->fresh()->options_choisies, true)['chanteurs']);
        $this->assertSame('Zahra', json_decode($autre->fresh()->options_choisies, true)['artiste']); // autre service : pas touché
        $this->assertEquals(350, (float) $c->fresh()->prix);
    }

    public function test_photo_recadree_puis_enlevee(): void
    {
        $a = Artiste::create(['nom_artiste' => 'Hamza', 'prix' => 800]);
        $t = Livewire::actingAs($this->gerant)->test(Catalogues::class)
            ->call('modifier', 'artiste', $a->id)
            ->set('photo', UploadedFile::fake()->image('hamza.jpg', 800, 1200))->set('cadre', '0.1,0.2,0.5')
            ->call('enregistrer')->assertHasNoErrors();

        $photo = $a->fresh()->photo;
        $this->assertMatchesRegularExpression('/^artiste_'.$a->id.'_[a-f0-9]+\.jpg$/', $photo);
        Storage::disk('artistes')->assertExists([$photo, substr($photo, 0, -4).'_o.jpg']);
        $this->assertSame([240, 240], array_slice(getimagesize(Storage::disk('artistes')->path($photo)), 0, 2));

        $t->call('recadrer', 'artiste', $a->id, '0,0,1');
        $nouvelle = $a->fresh()->photo;
        $this->assertNotSame($photo, $nouvelle);
        Storage::disk('artistes')->assertMissing($photo);
        Storage::disk('artistes')->assertExists(substr($nouvelle, 0, -4).'_o.jpg');

        $t->call('modifier', 'artiste', $a->id)->set('enleverPhoto', true)->call('enregistrer')->assertHasNoErrors();
        $this->assertNull($a->fresh()->photo);
        Storage::disk('artistes')->assertMissing($nouvelle);
    }

    public function test_fichier_qui_n_est_pas_une_photo_refuse(): void
    {
        $a = Artiste::create(['nom_artiste' => 'Hamza', 'prix' => 800]);
        Livewire::actingAs($this->gerant)->test(Catalogues::class)
            ->call('modifier', 'artiste', $a->id)->set('photo', UploadedFile::fake()->create('virus.php', 10, 'text/plain'))
            ->call('enregistrer')->assertHasErrors('photo');
        $this->assertNull($a->fresh()->photo);
    }

    public function test_supprimer_un_pack_garde_le_nom_dans_les_reservations(): void
    {
        $p = PackPhoto::create(['nom_pack' => 'Pack Gold', 'prix' => 1500]);
        $r = Reservation::factory()->service('photographe')->create(['options_choisies' => json_encode(['pack' => 'Pack Gold'])]);

        Livewire::actingAs($this->gerant)->test(Catalogues::class)->call('supprimer', 'pack', $p->id);
        $this->assertModelMissing($p);
        $this->assertSame('Pack Gold', json_decode($r->fresh()->options_choisies, true)['pack']);
    }

    public function test_tarifs_musiciens_un_seul_par_nombre(): void
    {
        $t = Livewire::actingAs($this->gerant)->test(Catalogues::class)
            ->call('ajouter', 'musicien')->set('nombre', '8')->set('prix', '2500')->call('enregistrer')->assertHasNoErrors()
            ->call('ajouter', 'musicien')->set('nombre', '8')->set('prix', '2600')->call('enregistrer')->assertHasErrors('nombre');
        $this->assertSame(1, TarifMusiciens::count());

        $id = TarifMusiciens::sole()->id;
        $t->call('modifier', 'musicien', $id)->set('prix', '2700')->call('enregistrer')->assertHasNoErrors();
        $this->assertEquals(2700, (float) TarifMusiciens::find($id)->prix);
        $t->set('recherche.musicien', '8')->assertSee('8 musiciens')->set('recherche.musicien', '9')->assertSee('Aucun tarif ne correspond.');
        $t->call('supprimer', 'musicien', $id);
        $this->assertSame(0, TarifMusiciens::count());
    }
}
