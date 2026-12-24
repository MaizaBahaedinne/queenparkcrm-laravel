<?php

namespace Tests\Feature\Tarifs;

use App\Livewire\Tarifs\AnciensNoms;
use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Statistiques\StatistiquesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnciensNomsTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = Utilisateur::factory()->avecPermissions('artiste')->create();
    }

    private function prestation(string $artiste): Reservation
    {
        return Reservation::factory()->service('prestation')->create(['options_choisies' => json_encode(['artiste' => $artiste])]);
    }

    public function test_les_noms_hors_liste_sont_proposes_avec_le_plus_proche(): void
    {
        Artiste::create(['nom_artiste' => 'Saif Echem', 'prix' => 1500]);
        Artiste::create(['nom_artiste' => 'Houcine Ameur El Efrit', 'prix' => 2500]);
        $this->prestation('Seif El Shem');
        $this->prestation('Seif El Shem');
        $this->prestation('Houssine el efrit');
        $this->prestation('Dakhla tounsia (8)');
        $this->prestation('saif  echem'); // même nom aux majuscules et espaces près : déjà relié

        $this->actingAs($this->gerant)->get(route('tarifs', ['onglet' => 'anciens']))->assertOk()
            ->assertSee(['Anciens noms', 'Seif El Shem', 'Houssine el efrit', 'Dakhla tounsia (8)', 'Saif Echem (proposé)'])
            ->assertDontSee('saif  echem');

        Livewire::actingAs($this->gerant)->test(AnciensNoms::class)
            ->assertSet('choix.artiste.'.AnciensNoms::code('Seif El Shem'), 'Saif Echem')
            ->assertSet('choix.artiste.'.AnciensNoms::code('Houssine el efrit'), 'Houcine Ameur El Efrit')
            ->assertSet('choix.artiste.'.AnciensNoms::code('Dakhla tounsia (8)'), '');
    }

    public function test_tout_corriger_renomme_les_reservations_et_regroupe_les_stats(): void
    {
        Artiste::create(['nom_artiste' => 'Saif Echem', 'prix' => 1500]);
        $a = $this->prestation('Seif El Shem');
        $b = $this->prestation('Seif El Shem');
        $c = $this->prestation('Dakhla tounsia (8)');

        Livewire::actingAs($this->gerant)->test(AnciensNoms::class)
            ->set('choix.artiste.'.AnciensNoms::code('Dakhla tounsia (8)'), AnciensNoms::AJOUTER)
            ->call('toutRattacher', 'artiste')->assertHasNoErrors()
            ->assertSee('2 noms corrigés dans 3 réservations.')
            ->assertDontSee('Seif El Shem');

        foreach ([$a, $b] as $r) {
            $this->assertSame('Saif Echem', json_decode($r->fresh()->options_choisies, true)['artiste']);
        }
        $this->assertSame('Dakhla Tounsia (8)', json_decode($c->fresh()->options_choisies, true)['artiste']);
        $this->assertTrue(Artiste::where('nom_artiste', 'Dakhla Tounsia (8)')->exists());

        $stats = app(StatistiquesService::class)->prestataires(null, 0)['detail']['prestation']->pluck('total', 'nom')->all();
        $this->assertSame(2, $stats['Saif Echem']);
    }

    public function test_corriger_un_chanteur_dans_une_troupe_sans_doublon(): void
    {
        Chanteur::create(['nom_chanteur' => 'Zahra Fares', 'prix' => 300]);
        $t = Reservation::factory()->service('troupe')->create(['options_choisies' => json_encode(['musiciens' => '8', 'chanteurs' => ['Zahra Fars', 'Zahra Fares', 'Adel']])]);

        Livewire::actingAs($this->gerant)->test(AnciensNoms::class)
            ->set('choix.chanteur.'.AnciensNoms::code('Zahra Fars'), 'Zahra Fares')
            ->call('rattacher', 'chanteur', AnciensNoms::code('Zahra Fars'))->assertHasNoErrors()
            ->assertSee('« Zahra Fars » corrigé dans 1 réservation.');

        $this->assertSame(['Zahra Fares', 'Adel'], json_decode($t->fresh()->options_choisies, true)['chanteurs']);
    }

    public function test_reserve_a_la_permission_tarifs(): void
    {
        Livewire::actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->test(AnciensNoms::class)->assertForbidden();
    }
}
