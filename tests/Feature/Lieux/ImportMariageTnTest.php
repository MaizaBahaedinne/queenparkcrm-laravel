<?php

namespace Tests\Feature\Lieux;

use App\Models\LieuSauvegarde;
use App\Services\Lieux\ImportMariageTn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportMariageTnTest extends TestCase
{
    use RefreshDatabase;

    private function service(int $id, string $titre, string $ville, string $etat, ?string $lat = '36.8781', ?string $lng = '10.3247'): array
    {
        return ['id' => $id, 'title' => $titre, 'city' => $ville, 'address' => 'Route touristique, '.$ville, 'latitude' => $lat, 'longitude' => $lng,
            'description' => 'Texte publicitaire', 'coverImage' => 'https://x/y.avif', 'state' => ['defaultName' => $etat]];
    }

    public function test_import_relancable_sans_doublon_ni_ecraser_les_corrections(): void
    {
        config(['queenpark.limousine.import_lieux_url' => 'https://annuaire.test']);
        Http::fake(function ($requete) {
            parse_str((string) parse_url($requete->url(), PHP_URL_QUERY), $q);
            $donnees = match ($q['category'].'-'.$q['page']) {
                'salles-des-fetes-1' => [$this->service(1, 'Salle Gammarth', 'Gammarth', 'Tunis'), $this->service(2, 'Salle Sans Point', 'Tunis', 'Tunis', null, null)],
                'salles-des-fetes-2' => [$this->service(3, 'Espace Mourouj', 'Mourouj', 'Ben Arous', '36.73', '10.21')],
                'coiffeurs-homme-1' => [$this->service(9, 'Salon Ali', 'Sfax-ville', 'Sfax', '34.74', '10.76')],
                default => [],
            };

            return Http::response(['data' => $donnees, 'pagination' => ['hasMore' => $q['category'] === 'salles-des-fetes' && $q['page'] === '1']]);
        });
        // déjà saisi à la main avec le même nom : complété, pas dupliqué
        LieuSauvegarde::forceCreate(['nom_lieu' => 'espace mourouj', 'type' => null, 'note' => 'Parking devant', 'latitude' => 36.7, 'longitude' => 10.2, 'utilisations' => 4, 'archive' => false]);

        $rapport = app(ImportMariageTn::class)->importer(['salles-des-fetes', 'coiffeurs-homme']);

        $this->assertSame(['recus' => 3, 'crees' => 1, 'mis_a_jour' => 1, 'ignores' => 1], $rapport['salles-des-fetes']);
        $this->assertSame(3, LieuSauvegarde::count());
        $g = LieuSauvegarde::where('source', 'mariage.com.tn:1')->firstOrFail();
        $this->assertSame(['salle', 'Tunis', 'La Marsa', 36.8781], [$g->type, $g->gouvernorat, $g->ville, $g->latitude]);
        $m = LieuSauvegarde::where('source', 'mariage.com.tn:3')->firstOrFail();
        $this->assertSame(['espace mourouj', 'salle', 'El Mourouj', 'Parking devant', 4], [$m->nom_lieu, $m->type, $m->ville, $m->note, $m->utilisations]);
        $this->assertSame(['coiffeur', 'Coiffeur (hommes)', 'Sfax Ville'], array_values(LieuSauvegarde::where('source', 'mariage.com.tn:9')->firstOrFail()->only(['type', 'note', 'ville'])));

        // correction à la main puis relance : rien d'écrasé, rien de dupliqué
        $g->forceFill(['nom_lieu' => 'Salle Gammarth (entrée côté mer)', 'ville' => 'Carthage'])->save();
        app(ImportMariageTn::class)->importer(['salles-des-fetes']);
        $this->assertSame(3, LieuSauvegarde::count());
        $this->assertSame(['Salle Gammarth (entrée côté mer)', 'Carthage'], array_values($g->fresh()->only(['nom_lieu', 'ville'])));
        $this->assertNull(LieuSauvegarde::where('source', 'mariage.com.tn:1')->value('note')); // ni description ni photo reprises
    }

    public function test_commande_et_categorie_inconnue(): void
    {
        Http::fake(['*' => Http::response(['data' => [], 'pagination' => ['hasMore' => false]])]);
        $this->artisan('queenpark:importer-lieux', ['categories' => ['hammams']])->assertSuccessful();
        $this->artisan('queenpark:importer-lieux', ['categories' => ['pizzerias']])->expectsOutputToContain('Catégorie inconnue')->assertFailed();
    }
}
