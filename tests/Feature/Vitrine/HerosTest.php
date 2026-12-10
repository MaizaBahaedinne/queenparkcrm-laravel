<?php

namespace Tests\Feature\Vitrine;

use App\Livewire\SiteVitrine\Heros;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Models\VitrineHero;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HerosTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('vitrine');
        Salle::factory()->create(['nom' => 'Soltana', 'active' => true]);
        $this->admin = Utilisateur::factory()->avecPermissions(['vitrine'])->create();
    }

    private function photo(): UploadedFile
    {
        $img = imagecreatetruecolor(400, 200);
        ob_start();
        imagejpeg($img);

        return UploadedFile::fake()->createWithContent('fond.jpg', (string) ob_get_clean());
    }

    public function test_sans_reglage_chaque_page_garde_ses_textes(): void
    {
        $this->get(route('vitrine.salles', ['langue' => 'fr']))->assertOk()->assertSee(__('vitrine.salles.intro'));
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertOk()->assertSee('Queen Park · Mornag')->assertSee(trans('vitrine.defauts.accueil_titre', [], 'fr'));
    }

    public function test_en_tete_personnalise_textes_photo_et_voile(): void
    {
        $t = Livewire::actingAs($this->admin)->test(Heros::class)->call('choisir', 'services')
            ->set('form.titre_fr', 'Tout pour votre fête')->set('form.intro_fr', 'Une seule équipe, du début à la fin.')
            ->set('form.titre_ar', 'كل شيء لحفلتكم')->set('form.voile', 'fort')
            ->assertSee('Tout pour votre fête') // aperçu en direct
            ->call('enregistrer')->assertHasNoErrors();
        $t->set('photo', $this->photo())->assertHasNoErrors();

        $h = VitrineHero::findOrFail('services');
        $this->assertSame('fort', $h->voile);
        $this->assertStringStartsWith('hero_services_', $h->photo);
        Storage::disk('vitrine')->assertExists($h->photo);

        $this->get(route('vitrine.services', ['langue' => 'fr']))->assertSee('Tout pour votre fête')->assertSee('Une seule équipe, du début à la fin.')
            ->assertSee($h->photo, false)->assertSee('opacity-20', false)
            ->assertSee(__('vitrine.services.titre').' · Queen Park', false); // le titre de l'onglet (SEO) ne change pas
        $this->get(route('vitrine.services', ['langue' => 'ar']))->assertSee('كل شيء لحفلتكم');
        $this->get(route('vitrine.services', ['langue' => 'en']))->assertSee('Tout pour votre fête'); // pas de traduction : le français

        // Nouvelle photo : l'ancienne est effacée ; retirer : la page reprend son fond par défaut
        $ancienne = $h->photo;
        $t->set('photo', $this->photo());
        Storage::disk('vitrine')->assertMissing($ancienne);
        $t->call('retirerPhoto');
        $this->assertNull($h->fresh()->photo);
    }

    public function test_accueil_reprend_les_textes_deja_ecrits_et_se_personnalise(): void
    {
        Livewire::actingAs($this->admin)->test(Heros::class)
            ->set('form.surtitre_fr', 'Mornag · depuis 2010')->set('form.titre_fr', 'Le plus beau jour de votre vie')->call('enregistrer');

        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertSee('Mornag · depuis 2010')->assertSee('Le plus beau jour de votre vie')
            ->assertSee(trans('vitrine.defauts.accueil_sous_titre', [], 'fr')); // intro vide : texte par défaut
    }

    public function test_reserve_a_la_permission_et_onglet_visible(): void
    {
        Livewire::actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->test(Heros::class)->assertForbidden();
        $this->actingAs($this->admin)->get(route('site-vitrine', ['onglet' => 'heros']))->assertOk()->assertSee('Voile sur la photo');
    }
}
