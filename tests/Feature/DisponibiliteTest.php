<?php

namespace Tests\Feature;

use App\Livewire\Disponibilite\Page;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Disponibilite\DisponibiliteJour;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class DisponibiliteTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $accueil;

    private string $jour;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accueil = Utilisateur::factory()->avecPermissions(['dashboard', 'salle', 'limousine', 'troupe', 'prestation', 'photographe'])->create();
        $this->jour = today()->addMonth()->toDateString();
    }

    private function verifier(string $service): array
    {
        return app(DisponibiliteJour::class)->verifier($service, $this->jour);
    }

    public function test_salle_reponse_pour_la_soiree(): void
    {
        [$a, $b, $c] = [Salle::factory()->create(['nom' => 'Ellila']), Salle::factory()->create(['nom' => 'Farhet']), Salle::factory()->create(['nom' => 'Soltana'])];
        Salle::factory()->create(['nom' => 'Fermée', 'active' => false]);
        Reservation::factory()->le($this->jour)->create(['service_id' => $a->id, 'heure_debut' => '19:00', 'heure_fin' => '23:59']);
        Reservation::factory()->le($this->jour)->create(['service_id' => $b->id, 'heure_debut' => '10:00', 'heure_fin' => '14:00']);
        Reservation::factory()->le($this->jour)->preContrat()->create(['service_id' => $c->id, 'heure_debut' => '20:00', 'heure_fin' => '01:00']);
        Reservation::factory()->le($this->jour)->annulee()->create(['service_id' => $b->id, 'heure_debut' => '20:00', 'heure_fin' => '23:00']);

        $r = $this->verifier('salle');

        $this->assertSame('libre', $r['etat']);
        $this->assertSame('1 salle libre sur 3 pour la soirée', $r['note']);
        $this->assertSame([['Ellila', false, 'Non disponible'], ['Farhet', true, 'Disponible le soir'], ['Soltana', false, 'Pré-réservée']],
            array_map(fn ($l) => [$l['nom'], $l['libre'], $l['etiquette']], $r['lignes']));
        $this->assertSame('réservée de 10h00 à 14h00', $r['lignes'][1]['detail']);
        $this->assertCount(1, $r['pre']);
    }

    public function test_une_pre_reservation_expiree_ne_bloque_plus(): void
    {
        $s = Salle::factory()->create();
        Reservation::factory()->le($this->jour)->preContrat(today()->subDay()->toDateString())->create(['service_id' => $s->id]);

        $this->assertSame('libre', $this->verifier('salle')['etat']);
        $this->assertCount(0, $this->verifier('salle')['pre']);
    }

    public function test_limousine_et_photographe(): void
    {
        $this->assertSame('Disponible', $this->verifier('limousine')['titre']);
        Reservation::factory()->service('limousine')->le($this->jour)->preContrat()->create(['heure_debut' => '15:00', 'heure_fin' => '15:00']);
        $r = $this->verifier('limousine');
        $this->assertSame(['pris', 'Pré-réservée à 15h00'], [$r['etat'], $r['titre']]);
        $this->assertStringContainsString("2 heures d'écart", $r['note']);

        Reservation::factory()->service('photographe')->le($this->jour)->count(2)->create(['heure_debut' => '00:00', 'heure_fin' => '00:00']);
        $this->assertSame(['Déjà réservé', '2 réservations ce jour'], [$this->verifier('photographe')['titre'], $this->verifier('photographe')['note']]);
    }

    public function test_troupe_meme_chanteur_quel_que_soit_le_nombre_de_musiciens(): void
    {
        DB::table('chanteurs')->insert([['nom_chanteur' => 'Saif Echem (5)'], ['nom_chanteur' => 'Nour']]);
        Reservation::factory()->service('troupe')->le($this->jour)->create(['heure_debut' => '21:00', 'heure_fin' => '23:59',
            'options_choisies' => json_encode(['chanteurs' => ['saif echem (8)'], 'musiciens' => 8])]);
        Reservation::factory()->service('troupe')->le($this->jour)->create(['heure_debut' => '18:00', 'heure_fin' => '20:00', 'options_choisies' => '{}']);

        $r = $this->verifier('troupe');

        $this->assertSame(['libre', '1 chanteur libre sur 2'], [$r['etat'], $r['note']]);
        $this->assertSame([['Saif Echem (5)', false, 'à 21h00'], ['Nour', true, '']], array_map(fn ($l) => [$l['nom'], $l['libre'], $l['detail']], $r['lignes']));
        $this->assertStringContainsString('1 réservation sans chanteur précisé (à 18h00)', $r['alerte']);
        $this->assertSame('saif echem', DisponibiliteJour::cleArtiste(' Saif  Echem ( 12 ) '));
    }

    public function test_un_artiste_pris_en_troupe_n_est_pas_libre_en_prestation(): void
    {
        DB::table('artistes')->insert(['nom_artiste' => 'Nour', 'prix' => 800]);
        Reservation::factory()->service('troupe')->le($this->jour)->create(['options_choisies' => json_encode(['chanteurs' => ['Nour']])]);

        $this->assertSame(['pris', 'Non disponible'], [$this->verifier('prestation')['etat'], $this->verifier('prestation')['titre']]);
    }

    public function test_la_page(): void
    {
        $s = Salle::factory()->create(['nom' => 'Farhet']);
        Reservation::factory()->le($this->jour)->preContrat()->create(['service_id' => $s->id, 'heure_debut' => '10:00', 'heure_fin' => '14:00',
            'nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'telephone' => '22 123 456 (Le marié)']);

        $this->actingAs($this->accueil)->get(route('disponibilite', ['service' => 'salle', 'date' => $this->jour]))->assertOk()
            ->assertSee('Disponible le soir')->assertSee('Sami Ben Ali')->assertSee('tel:22123456', false)->assertSee('Le marié')
            ->assertSee(route('salles.nouveau', ['date' => $this->jour, 'type' => 'pre_contrat']));

        Livewire::actingAs($this->accueil)->test(Page::class)
            ->call('choisirService', 'limousine')->set('date', $this->jour)->call('verifier')
            ->assertSee('Disponible')->assertSee(route('limousine.nouvelle', ['date' => $this->jour]), false)
            ->set('date', '2026-02-30')->call('verifier')->assertHasErrors('date');

        // Date passée : consultation seulement
        $this->actingAs($this->accueil)->get(route('disponibilite', ['service' => 'limousine', 'date' => today()->subDay()->toDateString()]))
            ->assertSee('consultation seulement')->assertDontSee(route('limousine.nouvelle'), false);
    }

    public function test_droits(): void
    {
        $limo = Utilisateur::factory()->avecPermissions(['dashboard', 'limousine'])->create();
        Livewire::actingAs($limo)->test(Page::class)->assertSet('service', 'limousine')->assertDontSee('Salles')
            ->call('choisirService', 'salle')->assertForbidden();

        $partenaire = Utilisateur::factory()->avecPermissions('troupe')->create();
        $this->actingAs($partenaire)->get(route('disponibilite'))->assertForbidden();
        $this->assertFalse(Modules::accessible($partenaire, 'disponibilite'));
        $this->assertTrue(Modules::accessible($this->accueil, 'disponibilite'));

        $rien = Utilisateur::factory()->avecPermissions('dashboard')->create();
        $this->actingAs($rien)->get(route('disponibilite'))->assertForbidden();
    }
}
