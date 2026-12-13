<?php

namespace Tests\Feature;

use App\Livewire\Disponibilite\Page;
use App\Livewire\Salles\NouveauContrat;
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

    private function verifier(string $service, ?string $debut = null, ?string $fin = null): array
    {
        return app(DisponibiliteJour::class)->verifier($service, $this->jour, $debut, $fin);
    }

    public function test_salle_selon_l_horaire(): void
    {
        [$a, $b, $c] = [Salle::factory()->create(['nom' => 'Ellila']), Salle::factory()->create(['nom' => 'Farhet']), Salle::factory()->create(['nom' => 'Soltana'])];
        Salle::factory()->create(['nom' => 'Fermée', 'active' => false]);
        Reservation::factory()->le($this->jour)->create(['service_id' => $a->id, 'heure_debut' => '19:00', 'heure_fin' => '23:59']);
        Reservation::factory()->le($this->jour)->create(['service_id' => $b->id, 'heure_debut' => '10:00', 'heure_fin' => '14:00']);
        Reservation::factory()->le($this->jour)->preContrat()->create(['service_id' => $c->id, 'heure_debut' => '20:00', 'heure_fin' => '23:00']);
        Reservation::factory()->le($this->jour)->annulee()->create(['service_id' => $b->id, 'heure_debut' => '20:00', 'heure_fin' => '23:00']);

        // Par défaut : la soirée (19h00 – 23h59)
        $r = $this->verifier('salle');
        $this->assertSame(['libre', '1 salle libre sur 3 de 19h00 à 23h59'], [$r['etat'], $r['note']]);
        $this->assertSame([['Ellila', false, 'Non disponible'], ['Farhet', true, 'Disponible'], ['Soltana', false, 'Pré-réservée']],
            array_map(fn ($l) => [$l['nom'], $l['libre'], $l['etiquette']], $r['lignes']));
        $this->assertSame('réservée de 10h00 à 14h00', $r['lignes'][1]['detail']);
        $this->assertCount(1, $r['pre']);

        // L'après-midi : Farhet est prise, les deux autres sont libres ; 14h00 pile ne gêne pas
        $r = $this->verifier('salle', '12:00', '18:00');
        $this->assertSame([true, false, true], array_column($r['lignes'], 'libre'));
        $this->assertTrue($this->verifier('salle', '14:00', '19:00')['lignes'][1]['libre']);
    }

    public function test_une_pre_reservation_expiree_ne_bloque_plus(): void
    {
        $s = Salle::factory()->create();
        Reservation::factory()->le($this->jour)->preContrat(today()->subDay()->toDateString())->create(['service_id' => $s->id]);

        $this->assertSame('libre', $this->verifier('salle')['etat']);
        $this->assertCount(0, $this->verifier('salle')['pre']);
    }

    public function test_limousine_selon_l_heure_de_depart_et_photographe(): void
    {
        $this->assertSame('Disponible à 18h00', $this->verifier('limousine')['titre']);
        Reservation::factory()->service('limousine')->le($this->jour)->preContrat()->create(['heure_debut' => '15:00', 'heure_fin' => '15:00']);

        $r = $this->verifier('limousine', '16:30');
        $this->assertSame(['pris', 'Non disponible à 16h30'], [$r['etat'], $r['titre']]);
        $this->assertStringContainsString("Pré-réservée à 15h00 : il faut 2 heures d'écart", $r['note']);
        $this->assertSame(['libre', 'Disponible à 17h00'], [$this->verifier('limousine', '17:00')['etat'], $this->verifier('limousine', '17:00')['titre']]);

        Reservation::factory()->service('photographe')->le($this->jour)->count(2)->create(['heure_debut' => '00:00', 'heure_fin' => '00:00']);
        $this->assertSame(['Déjà réservé', '2 réservations ce jour'], [$this->verifier('photographe')['titre'], $this->verifier('photographe')['note']]);
    }

    public function test_troupe_selon_l_horaire_et_meme_chanteur_quel_que_soit_le_nombre_de_musiciens(): void
    {
        DB::table('chanteurs')->insert([['nom_chanteur' => 'Saif Echem (5)'], ['nom_chanteur' => 'Nour']]);
        Reservation::factory()->service('troupe')->le($this->jour)->create(['heure_debut' => '21:00', 'heure_fin' => '01:00',
            'options_choisies' => json_encode(['chanteurs' => ['saif echem (8)'], 'musiciens' => 8])]);
        Reservation::factory()->service('troupe')->le($this->jour)->create(['heure_debut' => '18:00', 'heure_fin' => '20:00', 'options_choisies' => '{}']);

        $r = $this->verifier('troupe');
        $this->assertSame(['libre', '1 chanteur libre sur 2 de 21h00 à 23h59'], [$r['etat'], $r['note']]);
        $this->assertSame([['Saif Echem (5)', false, 'de 21h00 à 01h00'], ['Nour', true, '']], array_map(fn ($l) => [$l['nom'], $l['libre'], $l['detail']], $r['lignes']));
        $this->assertSame('', $r['alerte']); // la troupe sans chanteur finit à 20h00

        // Jusqu'après minuit : toujours pris ; l'après-midi : libre, et l'alerte « sans chanteur » apparaît
        $this->assertFalse($this->verifier('troupe', '23:30', '02:00')['lignes'][0]['libre']);
        $r = $this->verifier('troupe', '17:00', '19:00');
        $this->assertSame([true, true], array_column($r['lignes'], 'libre'));
        $this->assertSame('aussi de 21h00 à 01h00', $r['lignes'][1]['detail']);
        $this->assertStringContainsString('1 réservation sans chanteur précisé sur cet horaire (de 18h00 à 20h00)', $r['alerte']);
        $this->assertSame('saif echem', DisponibiliteJour::cleArtiste(' Saif  Echem ( 12 ) '));
    }

    public function test_un_artiste_pris_en_troupe_n_est_pas_libre_en_prestation_au_meme_moment(): void
    {
        DB::table('artistes')->insert(['nom_artiste' => 'Nour', 'prix' => 800]);
        Reservation::factory()->service('troupe')->le($this->jour)->create(['heure_debut' => '21:00', 'heure_fin' => '23:59', 'options_choisies' => json_encode(['chanteurs' => ['Nour']])]);
        Reservation::factory()->service('prestation')->le($this->jour)->create(['heure_debut' => '15:00', 'heure_fin' => '15:00', 'options_choisies' => json_encode(['artiste' => 'Autre'])]);

        $this->assertSame('pris', $this->verifier('prestation')['etat']);
        $this->assertSame('libre', $this->verifier('prestation', '18:00', '20:00')['etat']);
        // l'autre prestation (entrée 15h00) compte jusqu'à 17h00 pour son artiste
        DB::table('artistes')->insert(['nom_artiste' => 'Autre', 'prix' => 500]);
        $this->assertFalse(collect($this->verifier('prestation', '16:00', '16:30')['lignes'])->firstWhere('nom', 'Autre')['libre']);
        $this->assertTrue(collect($this->verifier('prestation', '17:00', '18:00')['lignes'])->firstWhere('nom', 'Autre')['libre']);
    }

    public function test_la_page(): void
    {
        $s = Salle::factory()->create(['nom' => 'Farhet']);
        Reservation::factory()->le($this->jour)->preContrat()->create(['service_id' => $s->id, 'heure_debut' => '10:00', 'heure_fin' => '14:00',
            'nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'telephone' => '22 123 456 (Le marié)']);
        // Une deuxième pré-réservation le même jour : la salle doit être chargée d'avance (pas de lazy loading)
        Reservation::factory()->le($this->jour)->preContrat()->create(['service_id' => Salle::factory()->create(['nom' => 'Ellila'])->id,
            'heure_debut' => '10:00', 'heure_fin' => '12:00', 'nom_client' => 'Trabelsi']);

        $this->actingAs($this->accueil)->get(route('disponibilite', ['service' => 'salle', 'date' => $this->jour, 'debut' => '18:00', 'fin' => '23:00']))->assertOk()
            ->assertSee('de 18h00 à 23h00')->assertSee('Sami Ben Ali')->assertSee('tel:22123456', false)->assertSee('Le marié')
            ->assertSee(route('salles.nouveau', ['date' => $this->jour, 'type' => 'pre_contrat', 'retour' => 'dispo', 'debut' => '18:00', 'fin' => '23:00', 'salle' => $s->id]));

        // Même salle le matin : prise
        $this->actingAs($this->accueil)->get(route('disponibilite', ['service' => 'salle', 'date' => $this->jour, 'debut' => '09:00', 'fin' => '12:00']))
            ->assertSee('Non disponible');

        Livewire::actingAs($this->accueil)->test(Page::class)
            ->call('choisirService', 'limousine')->assertSet('debut', '18:00')->assertSet('fin', '')
            ->set('date', $this->jour)->set('debut', '15:30')->call('verifier')
            ->assertSee('Disponible à 15h30')->assertSee(route('limousine.nouvelle', ['date' => $this->jour, 'type' => 'pre_contrat', 'retour' => 'dispo', 'debut' => '15:30']))
            ->set('date', '2026-02-30')->call('verifier')->assertHasErrors('date');

        Livewire::actingAs($this->accueil)->test(Page::class)->set('date', $this->jour)
            ->set('debut', '20:00')->set('fin', '19:00')->call('verifier')->assertHasErrors('fin');

        // Date passée : consultation seulement
        $this->actingAs($this->accueil)->get(route('disponibilite', ['service' => 'limousine', 'date' => today()->subDay()->toDateString()]))
            ->assertSee('consultation seulement')->assertDontSee(route('limousine.nouvelle'), false);
    }

    public function test_le_formulaire_de_salle_reprend_l_horaire_et_la_salle(): void
    {
        $s = Salle::factory()->create(['nom' => 'Farhet']);
        Livewire::actingAs($this->accueil)->withQueryParams(['date' => $this->jour, 'type' => 'pre_contrat', 'debut' => '18:00', 'fin' => '23:00', 'salle' => $s->id])
            ->test(NouveauContrat::class)
            ->assertSet('heure_debut', '18:00')->assertSet('heure_fin', '23:00')->assertSet('service_id', $s->id)->assertSet('etape', 2);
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
