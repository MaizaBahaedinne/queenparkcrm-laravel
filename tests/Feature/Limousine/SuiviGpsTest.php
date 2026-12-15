<?php

namespace Tests\Feature\Limousine;

use App\Livewire\Limousine\Suivi;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Limousine\SuiviGps;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class SuiviGpsTest extends TestCase
{
    use RefreshDatabase;

    private const CODE = 'ABCDEF0123456789ABCDEF0123456789';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-20 18:20:00'));
        config([
            'queenpark.limousine.gps.partage' => 'http://www.winnou.tn/index.php?su='.self::CODE,
            'queenpark.limousine.gps.url' => 'https://gps.test',
            'queenpark.limousine.itineraire.osrm_url' => 'https://osrm.test',
        ]);
        Cache::flush();
    }

    /** Réponse de la plateforme GPS (format GPS-Server : [date serveur, date boîtier, lat, lng, altitude, angle, vitesse, paramètres]). */
    private function boitier(float $lat, float $lng, int $vitesse, string $date = '2026-12-20 18:19:50'): void
    {
        Http::fake([
            'gps.test/*' => Http::response(['355710090917902' => ['v' => true, 'st' => $vitesse > 0 ? 'm' : 's', 'ststr' => '…',
                'd' => [['2026-12-20 18:20:00', $date, (string) $lat, (string) $lng, '0', '90', $vitesse, ['acc' => '1']]]]]),
            'osrm.test/*' => Http::response(['code' => 'Ok', 'routes' => [['distance' => 8400, 'duration' => 720]]]),
        ]);
    }

    private function limousine(): Reservation
    {
        return Reservation::factory()->service('limousine')->le('2026-12-20')->create([
            'heure_debut' => '18:00:00',
            'options_choisies' => json_encode(['voiture' => 'Porsche Cayenne', 'destinations' => ['Maison du marié|36.860000,10.160000', 'Maison de la mariée|36.840000,10.200000'],
                'arrivee' => 'Queen Park', 'a_retour' => 0, 'lieu_retour' => ''], JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function test_avancement_du_trajet(): void
    {
        $l = $this->limousine();
        // parcours : passée chez le marié à 18h05, en route vers la mariée
        DB::table('limousine_positions')->insert([
            ['lat' => 36.8701, 'lng' => 10.1500, 'vitesse' => 40, 'angle' => 0, 'date_gps' => '2026-12-20 17:55:00', 'cree_le' => now()],
            ['lat' => 36.8601, 'lng' => 10.1601, 'vitesse' => 0, 'angle' => 0, 'date_gps' => '2026-12-20 18:05:00', 'cree_le' => now()],
            ['lat' => 36.8501, 'lng' => 10.1800, 'vitesse' => 50, 'angle' => 0, 'date_gps' => '2026-12-20 18:15:00', 'cree_le' => now()],
            ['lat' => 36.8402, 'lng' => 10.2001, 'vitesse' => 0, 'angle' => 0, 'date_gps' => '2026-12-19 18:15:00', 'cree_le' => now()], // hier : hors trajet
        ]);
        $this->boitier(36.8450, 10.1900, 45);

        $s = app(SuiviGps::class)->suivi($l);

        $this->assertTrue($s['en_cours']);
        $this->assertTrue($s['en_route']);
        $this->assertFalse($s['hors_ligne']);
        $this->assertSame(45, $s['position']['vitesse']);
        $this->assertSame(['18h05', null, null], array_column($s['points'], 'atteint_a'));
        $this->assertSame('Point 2 · Maison de la mariée', $s['vers']['nom']);
        $this->assertSame(12, $s['vers']['minutes']);
        $this->assertSame('18:32', $s['vers']['arrivee_vers']);
        $this->assertSame('arrivee', $s['points'][2]['type']); // arrivée à la salle : position de Queen Park
        $this->assertCount(4, $s['trace']); // 3 du parcours + la position lue maintenant (hier exclu)

        // le lien de partage n'est jamais envoyé au navigateur
        $this->assertStringNotContainsString(self::CODE, json_encode($s));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'fn_objects.php?su='.self::CODE) && $r['cmd'] === 'load_object_data');
    }

    public function test_position_lue_au_plus_toutes_les_15_secondes_et_hors_ligne(): void
    {
        $l = $this->limousine();
        $this->boitier(36.8450, 10.1900, 0, '2026-12-20 17:50:00'); // rien depuis 30 min

        $gps = app(SuiviGps::class);
        $gps->position();
        $gps->position();
        Http::assertSentCount(1);

        $s = $gps->suivi($l);
        $this->assertTrue($s['hors_ligne']);
        $this->assertNull($s['vers']); // pas de temps restant sur une position trop ancienne
        $this->assertSame(1, DB::table('limousine_positions')->count());
    }

    public function test_fiche_visible_seulement_avec_la_permission(): void
    {
        $l = $this->limousine();
        $this->boitier(36.8450, 10.1900, 30);

        $sans = Utilisateur::factory()->avecPermissions(['limousine', 'dashboard'])->create(['role' => 'admin']);
        $avec = Utilisateur::factory()->avecPermissions(['limousine', 'suivi_limousine', 'dashboard'])->create(['role' => 'admin']);

        $this->actingAs($sans)->get(route('limousine.fiche', $l))->assertOk()->assertDontSee('Suivi en direct');
        $this->actingAs($avec)->get(route('limousine.fiche', $l))->assertOk()->assertSee('Suivi en direct')->assertDontSee(self::CODE);

        Livewire::actingAs($avec)->test(Suivi::class, ['limoId' => $l->id])->call('donnees')->assertOk();

        // un autre jour, avant le trajet : pas de carte
        $this->travelTo(Carbon::parse('2026-12-18 10:00:00'));
        $this->actingAs($avec)->get(route('limousine.fiche', $l))->assertOk()->assertDontSee('Suivi en direct');
    }

    public function test_sans_lien_de_partage(): void
    {
        config(['queenpark.limousine.gps.partage' => '']);
        Http::fake();
        $s = app(SuiviGps::class)->suivi($this->limousine());

        $this->assertFalse($s['actif']);
        $this->assertNull($s['position']);
        Http::assertNothingSent();
    }

    public function test_trajet_termine_et_boitier_qui_ne_repond_pas(): void
    {
        $l = $this->limousine();
        Http::fake(['gps.test/*' => Http::response('Erreur', 500), 'osrm.test/*' => Http::response([], 500)]);

        $s = app(SuiviGps::class)->suivi($l);
        $this->assertSame('en_cours', $s['phase']);
        $this->assertNull($s['position']);
        $this->assertSame('la plateforme GPS répond HTTP 500', $s['erreur']);

        // le lendemain : trajet terminé, plus de lecture du boîtier
        $this->travelTo(Carbon::parse('2026-12-21 12:00:00'));
        Http::fake();
        $s = app(SuiviGps::class)->suivi($l);
        $this->assertSame('apres', $s['phase']);
        $this->assertNull($s['erreur']);
        Http::assertNothingSent();
    }
}
