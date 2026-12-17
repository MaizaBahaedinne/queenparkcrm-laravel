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
        // sans géocodage : centre du gouvernorat
        $z = $c->zone(['nom' => 'Coiffeur', 'ville' => 'La Marsa', 'gouvernorat' => 'Tunis']);
        $this->assertSame(['gouvernorat', '36.806500,10.181500', 'La Marsa, gouvernorat de Tunis'], [$z['niveau'], $z['coords'], $z['zone']]);
        $this->assertNull($c->zone(['nom' => 'Maison de la mariée']));

        // avec géocodage (OpenStreetMap) : la ville ; seul le nom de la ville part, jamais celui du lieu
        config(['queenpark.limousine.itineraire.geocodage_url' => 'https://geo.test']);
        Http::fake(['geo.test/*' => Http::response([['lat' => '36.8782', 'lon' => '10.3247']])]);
        $z = $c->zone(['nom' => 'Coiffeur Sana La Marsa']);
        $this->assertSame(['ville', '36.878200,10.324700', 'La Marsa (Tunis)'], [$z['niveau'], $z['coords'], $z['zone']]);
        Http::assertSent(fn ($r) => str_contains(urldecode($r->url()), 'La Marsa, Tunis, Tunisie') && ! str_contains($r->url(), 'Sana'));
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
            ->assertSee('Zone : Mornag, gouvernorat de Ben Arous')->assertSee('Zone : Ennasr, gouvernorat de Ariana')->assertSee('Zone : Hammamet, gouvernorat de Nabeul')
            ->assertSee('maps/search/?api=1&amp;query=Ben%20Arous%2C%20Tunisie', false)
            ->assertDontSee('Pas de point sur la carte');

        $points = Course::points($limo);
        $this->assertTrue($points[0]['approx']);
        $this->assertSame('36.753100,10.218900', $points[0]['coords']);
        $this->assertSame(8000, $points[0]['rayon']);
        $this->assertFalse($points[2]['approx']); // Queen Park
    }
}
