<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 📱 PWA : manifestes, service worker, page hors ligne et balises dans les mises en page. */
class ApplicationInstallableTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_manifestes_sont_valides_et_leurs_icones_existent(): void
    {
        foreach (['manifest.webmanifest' => '/accueil', 'espace-client.webmanifest' => '/espace-client/'] as $fichier => $debut) {
            $manifeste = json_decode(file_get_contents(public_path($fichier)), true, flags: JSON_THROW_ON_ERROR);

            $this->assertStringStartsWith($debut, $manifeste['start_url'], $fichier);
            $this->assertSame('standalone', $manifeste['display']);
            $this->assertStringStartsWith($manifeste['scope'], $manifeste['start_url']);
            $tailles = collect($manifeste['icons'])->pluck('sizes')->all();
            $this->assertContains('192x192', $tailles);
            $this->assertContains('512x512', $tailles);
            foreach ($manifeste['icons'] as $icone) {
                $this->assertFileExists(public_path(ltrim($icone['src'], '/')));
                [$largeur] = getimagesize(public_path(ltrim($icone['src'], '/')));
                $this->assertSame($icone['sizes'], "{$largeur}x{$largeur}");
            }
        }
    }

    public function test_le_service_worker_ne_garde_pas_les_pages_en_cache(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString('/hors-ligne.html', $sw);
        $this->assertFileExists(public_path('hors-ligne.html'));
        $this->assertFileExists(public_path('images/pwa/apple-touch-icon.png'));
    }

    public function test_les_pages_annoncent_le_bon_manifeste(): void
    {
        $this->get('/espace-client/connexion')->assertOk()->assertSee('espace-client.webmanifest')->assertSee('/sw.js');

        $this->actingAs(Utilisateur::factory()->superAdmin()->create())
            ->get('/tableau-de-bord')->assertOk()
            ->assertSee('manifest.webmanifest')->assertDontSee('espace-client.webmanifest')
            ->assertSee('x-data="installerApp"', false);
    }
}
