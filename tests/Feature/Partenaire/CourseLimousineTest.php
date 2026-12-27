<?php

namespace Tests\Feature\Partenaire;

use App\Livewire\Limousine\PartagePosition;
use App\Livewire\Partenaire\CourseLimousine;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Limousine\Course;
use App\Services\Limousine\InstructionsFr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CourseLimousineTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $chauffeur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->chauffeur = Utilisateur::factory()->avecPermissions('limousine')->create(['nom' => 'karim']);
        config(['queenpark.limousine.itineraire.osrm_url' => 'https://osrm.test']);
        // Itinéraire OSRM : chauffeur → maison (6 min) → coiffeur (10 min) → Queen Park (20 min)
        Http::fake(['*/route/v1/driving/*' => Http::response([
            'code' => 'Ok',
            'routes' => [[
                'geometry' => ['coordinates' => [[10.18, 36.80], [10.181, 36.805], [10.18, 36.81]]],
                'legs' => [
                    ['distance' => 3200, 'duration' => 360, 'steps' => [
                        ['name' => '', 'distance' => 120, 'maneuver' => ['type' => 'depart', 'location' => [10.18, 36.80]]],
                        ['name' => 'شارع الحبيب بورقيبة / Avenue Habib Bourguiba', 'distance' => 900, 'maneuver' => ['type' => 'turn', 'modifier' => 'right', 'location' => [10.181, 36.801]]],
                        ['name' => 'Rue des Jasmins', 'distance' => 300, 'maneuver' => ['type' => 'roundabout', 'exit' => 2, 'location' => [10.182, 36.805]]],
                        ['name' => '', 'distance' => 0, 'maneuver' => ['type' => 'arrive', 'location' => [10.18, 36.81]]],
                    ]],
                    ['distance' => 5000, 'duration' => 600, 'steps' => []],
                    ['distance' => 15000, 'duration' => 1200, 'steps' => []],
                ],
            ]],
        ])]);
    }

    private function course(array $options = []): Reservation
    {
        $contrat = Reservation::factory()->le(today()->toDateString())->create([
            'service_id' => Salle::factory()->create(['nom' => 'Soltana'])->id, 'noms_maries' => 'Ines & Omar', 'telephone' => '22 123 456 (Le marié)',
        ]);

        return Reservation::factory()->service('limousine', $contrat)->le(today()->toDateString())->create([
            'telephone' => null, 'noms_maries' => null, 'heure_debut' => '17:00:00',
            'options_choisies' => json_encode($options + [
                'voiture' => 'Porsche Cayenne Limousine',
                'destinations' => ['Maison mariée|36.810000,10.180000', 'Coiffeur Lac|36.840000,10.230000'],
                'arrivee' => 'Queen Park', 'a_retour' => 0,
            ]),
        ]);
    }

    public function test_la_course_du_jour_s_affiche_en_tete_de_l_espace(): void
    {
        $limo = $this->course();
        Reservation::factory()->service('limousine')->le(today()->addDays(3)->toDateString())->create(['noms_maries' => 'Plus tard & Après']);

        $this->actingAs($this->chauffeur)->get(route('partenaire.espace', 'limousine'))->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)->assertSee('فضاء الليموزين')
            ->assertSee('رحلة اليوم')->assertSee('نقطة الانطلاق')->assertSee('Maison mariée')->assertDontSee('Course du jour')
            ->assertSee('Made with love')->assertSee('Persomy.com')
            ->assertSee('courseChauffeur', false);

        // une autre réservation que celles du jour : refusée
        $autre = Reservation::factory()->service('limousine')->le(today()->addDays(3)->toDateString())->create();
        Livewire::actingAs($this->chauffeur)->test(CourseLimousine::class, ['limoId' => $autre->id])->assertNotFound();
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create();
        Livewire::actingAs($troupe)->test(CourseLimousine::class, ['limoId' => $limo->id])->assertForbidden();
    }

    public function test_le_chauffeur_confirme_demarre_et_suit_l_itineraire_jusqu_a_la_fin(): void
    {
        $this->travelTo(today()->setTime(16, 30));
        $limo = $this->course();
        $c = Livewire::actingAs($this->chauffeur)->test(CourseLimousine::class, ['limoId' => $limo->id]);

        $d = $c->call('action', 'demarrer')->effects['returns'][0];
        $this->assertSame('preparation', $d['etape']); // pas sans avoir appelé le client
        $c->call('action', 'confirmer')->call('action', 'demarrer');
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => $limo->id, 'action' => 'Course démarrée par le chauffeur']);

        // position du chauffeur → itinéraire, heures d'arrivée (6 min ; puis 30 min d'arrêt + 10 min), instructions en arabe
        $d = $c->call('position', 36.80, 10.18, 12, 90, 10)->effects['returns'][0];
        $this->assertSame('en_route', $d['etape']);
        $this->assertSame('en_cours', $d['points'][0]['statut']);
        $this->assertSame('16:36', $d['points'][0]['eta']);
        $this->assertSame('17:16', $d['points'][1]['eta']);
        $this->assertSame('Queen Park', $d['points'][2]['nom']);
        $this->assertSame('انعطف يمينًا في شارع الحبيب بورقيبة', $d['instructions'][1]['texte']);
        $this->assertSame('في مفترق الطرق الدائري، خذ المخرج الثاني نحو Rue des Jasmins', $d['instructions'][2]['texte']);
        $this->assertCount(3, $d['trace']);

        // la position est gardée à part : un envoi GPS en même temps qu'un bouton n'efface pas l'étape de la course
        $etatAvantPosition = app(Course::class)->etat($limo);
        app(Course::class)->positionChauffeur($limo, 36.81, 10.19);
        $this->assertArrayNotHasKey('chauffeur', Cache::get('limousine:course:'.$limo->id));
        $this->assertSame('en_route', app(Course::class)->etat($limo)['etape']);
        $this->assertEqualsWithDelta(36.81, app(Course::class)->etat($limo)['chauffeur']['lat'], 0.0001);
        $this->assertSame('en_route', $etatAvantPosition['etape']);

        // hors de Tunisie : ignorée
        $c->call('position', 48.85, 2.35);
        $this->assertEqualsWithDelta(36.81, $c->call('donnees')->effects['returns'][0]['chauffeur']['lat'], 0.0001);

        $d = $c->call('action', 'arrive')->effects['returns'][0];
        $this->assertSame('sur_place', $d['points'][0]['statut']);
        $this->assertSame('16:30', $d['sur_place']);
        $c->call('action', 'repartir')->call('action', 'repartir');
        $d = $c->call('action', 'repartir')->effects['returns'][0];
        $this->assertSame('termine', $d['etape']);
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => $limo->id, 'action' => 'Course terminée par le chauffeur']);
    }

    public function test_le_client_partage_sa_position_et_le_chauffeur_la_voit(): void
    {
        $limo = $this->course(['destinations' => ['Maison mariée', 'Coiffeur Lac|36.840000,10.230000']]);
        $c = Livewire::actingAs($this->chauffeur)->test(CourseLimousine::class, ['limoId' => $limo->id]);
        $lien = $c->call('lienClient')->effects['returns'][0];
        $this->assertStringStartsWith('https://wa.me/21622123456?text=', $lien['whatsapp']);
        $jeton = basename($lien['url']);

        // la page du client (sans connexion)
        auth()->logout();
        $this->get(route('limousine.partage', $jeton))->assertOk()->assertSee('Partager ma position')->assertSee('Porsche Cayenne Limousine');
        $this->get(route('limousine.partage', str_repeat('a', 40)))->assertOk()->assertSee('plus valable');

        $client = Livewire::test(PartagePosition::class, ['jeton' => $jeton]);
        $vue = $client->call('envoyer', 36.8101, 10.1802, 15)->effects['returns'][0];
        $this->assertSame('bientot', $vue['statut']);
        $this->assertTrue($vue['partage']);

        // le chauffeur voit le client ; le point n'a pas de localisation : il la prend de la position du client
        $d = Livewire::actingAs($this->chauffeur)->test(CourseLimousine::class, ['limoId' => $limo->id])->call('donnees')->effects['returns'][0];
        $this->assertEqualsWithDelta(36.8101, $d['client']['lat'], 0.00001);
        $this->assertNull($d['ecart']);
        $d = Livewire::actingAs($this->chauffeur)->test(CourseLimousine::class, ['limoId' => $limo->id])->call('utiliserPositionClient')->effects['returns'][0];
        $this->assertStringContainsString('Maison mariée', $d['message']);
        $this->assertTrue($d['ecart']['bon_endroit']);
        $this->assertSame(0, $d['ecart']['metres']);
        $this->assertSame('Maison mariée|36.810100,10.180200', json_decode($limo->fresh()->options_choisies, true)['destinations'][0]);

        // le client s'éloigne : le chauffeur est prévenu
        $client->call('envoyer', 36.83, 10.20, 10);
        $d = Livewire::actingAs($this->chauffeur)->test(CourseLimousine::class, ['limoId' => $limo->id])->call('donnees')->effects['returns'][0];
        $this->assertFalse($d['ecart']['bon_endroit']);
        $this->assertGreaterThan(2000, $d['ecart']['metres']);

        $vue = $client->call('arreter')->effects['returns'][0];
        $this->assertFalse($vue['partage']);
    }

    public function test_l_arabe_reste_dans_l_espace_limousine(): void
    {
        $limo = $this->course();
        // la langue suit les requêtes Livewire de la page, même si l'application est en français
        $c = Livewire::actingAs($this->chauffeur)->test(CourseLimousine::class, ['limoId' => $limo->id]);
        app()->setLocale('fr');
        $this->assertSame('الوصول إلى الحفل', $c->call('donnees')->effects['returns'][0]['points'][2]['libelle']);

        app()->setLocale('fr');
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create();
        $this->actingAs($troupe)->get(route('partenaire.espace', 'troupe'))->assertOk()
            ->assertSee('<html lang="fr" dir="ltr">', false)->assertSee('Planning des événements')->assertSee('Made with love');
    }

    public function test_instructions_en_francais(): void
    {
        $t = fn (string $type, ?string $dir = null, string $nom = '', array $plus = []) => InstructionsFr::texte(['name' => $nom, 'maneuver' => ['type' => $type, 'modifier' => $dir] + $plus]);

        $this->assertSame('Tournez à gauche sur Rue de Marseille', $t('turn', 'left', 'Rue de Marseille'));
        $this->assertSame('Continuez tout droit', $t('continue', 'straight'));
        $this->assertSame('Faites demi-tour', $t('turn', 'uturn'));
        $this->assertSame('Prenez la sortie à droite vers Autoroute A1', $t('off ramp', 'right', 'Autoroute A1'));
        $this->assertSame('Au rond-point, prenez la première sortie', $t('roundabout', null, '', ['exit' => 1]));
        $this->assertSame('Vous êtes arrivé : la destination est à droite', $t('arrive', 'right'));
        $this->assertSame('Continuez sur شارع الجمهورية', $t('new name', 'straight', 'شارع الجمهورية'));
    }
}
