<?php

namespace Tests\Feature\Limousine;

use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Limousine\CalculItineraire;
use App\Services\Limousine\Course;
use App\Support\Tunisie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Lieu sans point sur la carte : on montre sa zone géographique (ville, sinon gouvernorat). */
class ZoneLieuTest extends TestCase
{
    use RefreshDatabase;

    public function test_deviner_la_ville_ou_le_gouvernorat_dans_un_nom(): void
    {
        $this->assertSame(['gouvernorat' => 'Tunis', 'ville' => 'La Marsa'], Tunisie::devinerLieu('Coiffeur La Marsa'));
        $this->assertSame(['gouvernorat' => 'Tunis', 'ville' => 'La Marsa'], Tunisie::devinerLieu('maison marsa plage'));
        $this->assertSame(['gouvernorat' => 'Nabeul', 'ville' => 'Hammamet'], Tunisie::devinerLieu('Hôtel à Hammamet'));
        $this->assertSame('Sousse', Tunisie::devinerLieu('Salon Sousse centre')['gouvernorat']);
        $this->assertNull(Tunisie::devinerLieu('Maison de la mariée'));
    }

    public function test_zone_par_la_ville_sinon_le_gouvernorat(): void
    {
        $c = app(CalculItineraire::class);
        // point précis : gardé
        $this->assertSame('point', $c->zone(['coords' => '36.81,10.18'])['niveau']);
        // la ville seule, avec son contour relevé sur OpenStreetMap (sans appel réseau : pas de service de géocodage ici)
        $z = $c->zone(['nom' => 'Coiffeur', 'ville' => 'Mornag', 'gouvernorat' => 'Ben Arous']);
        $this->assertSame(['ville', 'Mornag (Ben Arous)'], [$z['niveau'], $z['zone']]);
        $this->assertLessThan(1500, $z['rayon']);
        $this->assertGreaterThan(5, count($z['contour']));
        $this->assertTrue(CalculItineraire::dansLaZone('36.6807,10.2902', $z, 0.25)); // centre de Mornag
        $this->assertFalse(CalculItineraire::dansLaZone('36.7531,10.2189', $z, 0.25)); // Ben Arous : ville voisine
        $z = $c->zone(['nom' => 'Coiffeur La Marsa']); // ville trouvée dans le nom ; pas de contour : petit cercle
        $this->assertSame(['ville', 'La Marsa (Tunis)'], [$z['niveau'], $z['zone']]);
        $this->assertLessThanOrEqual(2500, $z['rayon']);
        $this->assertNull($c->zone(['nom' => 'Maison de la mariée']));
        // gouvernorat seul : son centre
        $z = $c->zone(['gouvernorat' => 'Tunis']);
        $this->assertSame(['gouvernorat', '36.806500,10.181500'], [$z['niveau'], $z['coords']]);

        // ville absente du relevé : géocodée (OpenStreetMap) ; seul le nom de la ville part, jamais celui du lieu
        config(['queenpark.limousine.itineraire.geocodage_url' => 'https://geo.test']);
        Http::fake(['geo.test/*' => Http::response([['lat' => '35.9', 'lon' => '9.2']])]);
        $z = $c->zone(['nom' => 'Salle Sana', 'ville' => 'Er Rouhia', 'gouvernorat' => 'Siliana']);
        $this->assertSame(['ville', '35.900000,9.200000', 'Er Rouhia (Siliana)'], [$z['niveau'], $z['coords'], $z['zone']]);
        Http::assertSent(fn ($r) => str_contains(urldecode($r->url()), 'Er Rouhia, Siliana, Tunisie') && ! str_contains($r->url(), 'Sana'));
    }

    public function test_la_fiche_admin_et_la_course_montrent_la_zone(): void
    {
        $gerant = Utilisateur::factory()->avecPermissions(['limousine', 'salle'])->create();
        $limo = Reservation::factory()->service('limousine')->le(today()->toDateString())->create([
            'heure_debut' => '17:00:00',
            'options_choisies' => json_encode([
                'destinations' => ['Maison de la mariée', 'Coiffeur Ennasr'], 'etapes_details' => [['gouvernorat' => 'Ben Arous', 'ville' => 'Mornag'], []],
                'arrivee' => 'Queen Park', 'a_retour' => 1, 'lieu_retour' => 'Hôtel Hammamet',
            ]),
        ]);

        $this->actingAs($gerant)->get(route('limousine.fiche', $limo))->assertOk()
            ->assertSee('Zone : Mornag (Ben Arous)')->assertSee('Zone : Ennasr (Ariana)')->assertSee('Zone : Hammamet (Nabeul)')
            ->assertSee('maps/search/?api=1&amp;query=Mornag%2C%20Ben%20Arous%2C%20Tunisie', false)
            ->assertDontSee('Pas de point sur la carte');

        $points = Course::points($limo);
        $this->assertTrue($points[0]['approx']);
        $this->assertSame('Mornag (Ben Arous)', $points[0]['zone']);
        $this->assertLessThan(1500, $points[0]['rayon']);
        $this->assertNotEmpty($points[0]['contour']);
        $this->assertFalse($points[2]['approx']); // Queen Park
    }
}
