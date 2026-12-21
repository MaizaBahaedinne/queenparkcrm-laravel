<?php

namespace Tests\Feature\Partenaire;

use App\Livewire\Partenaire\Espace;
use App\Models\LieuSauvegarde;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EspaceTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $troupe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->troupe = Utilisateur::factory()->avecPermissions('troupe')->create(['nom' => 'zaza', 'email' => 'troupe@queenpark.test']);
    }

    private function contrat(string $date, string $couple = 'Sarra & Youssef'): Reservation
    {
        return Reservation::factory()->le($date)->create([
            'service_id' => Salle::factory()->create(['nom' => 'Soltana'])->id, 'noms_maries' => $couple, 'telephone' => '22 123 456 (Le marié)',
        ]);
    }

    public function test_la_troupe_arrive_sur_son_espace_avec_ses_fetes_a_venir(): void
    {
        $contrat = $this->contrat(today()->addDays(5)->toDateString());
        Reservation::factory()->service('troupe', $contrat)->le($contrat->date_reservation->toDateString())->create([
            'heure_debut' => '21:00:00', 'heure_fin' => '01:00:00', 'noms_maries' => null, 'prix_total' => 1987, 'reste' => 500,
            'options_choisies' => json_encode(['musiciens' => '7', 'chanteurs' => ['Zahra Lahmedi', 'Adel Ben Ali']]),
        ]);
        Reservation::factory()->service('prestation', $contrat)->le($contrat->date_reservation->toDateString())->create(['options_choisies' => json_encode(['artiste' => 'Hamza DJ'])]);
        Reservation::factory()->service('troupe')->annulee()->le(today()->addDays(6)->toDateString())->create(['noms_maries' => 'Annulé & Annulée']);
        Reservation::factory()->service('troupe')->le(today()->subDays(6)->toDateString())->create(['noms_maries' => 'Passé & Passée']);

        $this->actingAs($this->troupe)->get(route('accueil'))->assertRedirect(route('partenaire.espace', 'troupe'));
        $this->actingAs($this->troupe)->get(route('partenaire.espace', 'troupe'))->assertOk()
            ->assertSee('Espace Troupe')->assertSee('troupe@queenpark.test')->assertSee('Bienvenue, Zaza')->assertSee('Partenaire Queen Park')
            ->assertSee('Sarra &amp; Youssef', false)->assertSee('21:00 - 01:00')->assertSee('Soltana')
            ->assertSee('7 Musiciens')->assertSee('Zahra Lahmedi + Adel Ben Ali')->assertSee('Extra : Hamza DJ')
            ->assertSee('1 987 DT')->assertSee('Reste à payer : 500 DT')
            ->assertDontSee('Annulé &amp; Annulée', false)->assertDontSee('Passé &amp; Passée', false);

        // la fête à venir reste nommée dans « Prochain » ; le planning « Passé » ne la liste pas
        $t = Livewire::actingAs($this->troupe)->test(Espace::class, ['service' => 'troupe'])
            ->call('choisirVue', 'passe')->assertSee('Passé &amp; Passée', false);
        $this->assertSame(['Passé & Passée'], $t->instance()->fetes->pluck('noms_maries')->all());
    }

    public function test_recherche_d_une_date_passee_ou_a_venir(): void
    {
        Reservation::factory()->service('troupe')->le('2025-06-14')->create(['noms_maries' => 'Amel & Karim']);
        Reservation::factory()->service('troupe')->le(today()->addDays(3)->toDateString())->create(['noms_maries' => 'Rim & Sami']);

        $t = Livewire::actingAs($this->troupe)->test(Espace::class, ['service' => 'troupe'])
            ->set('date', '2025-06-14')
            ->assertSee('Amel &amp; Karim', false)->assertSee('Le 14/06/2025');
        $this->assertSame(['Amel & Karim'], $t->instance()->fetes->pluck('noms_maries')->all());
        $t
            ->set('date', '2025-06-15')->assertSee('Aucun événement le 15/06/2025.')
            ->call('effacerDate')->assertSee('Rim &amp; Sami', false);
    }

    public function test_stat_par_nombre_de_musiciens(): void
    {
        foreach ([[7, 1000, 0], [7, 1500, 200], [9, 2000, 0]] as [$n, $prix, $reste]) {
            Reservation::factory()->service('troupe')->le('2026-05-10')->create(['options_choisies' => json_encode(['musiciens' => $n]), 'prix_total' => $prix, 'reste' => $reste]);
        }
        Reservation::factory()->service('troupe')->annulee()->le('2026-05-11')->create(['options_choisies' => json_encode(['musiciens' => 7])]);

        Livewire::actingAs($this->troupe)->test(Espace::class, ['service' => 'troupe'])
            ->call('choisirVue', 'stat')
            ->assertSee('Fêtes par nombre de musiciens')->assertSee('Payé')
            ->assertSeeInOrder(['7 musiciens', '2', '2 500 DT', '200 DT', '9 musiciens', '1', '2 000 DT', 'Total', '3', '4 500 DT']);
    }

    public function test_un_partenaire_n_ouvre_que_son_espace(): void
    {
        $this->actingAs($this->troupe)->get(route('partenaire.espace', 'limousine'))->assertForbidden();
        $this->actingAs($this->troupe)->get('/espace/salle')->assertNotFound();
        Livewire::actingAs($this->troupe)->test(Espace::class, ['service' => 'troupe'])
            ->call('enregistrerPosition', 1, 'etape', 0, 36.8, 10.2)->assertForbidden();
    }

    public function test_le_chauffeur_voit_le_trajet_et_enregistre_sa_position(): void
    {
        $chauffeur = Utilisateur::factory()->avecPermissions('limousine')->create();
        $contrat = $this->contrat(today()->addDays(2)->toDateString(), 'Ines & Omar');
        $limo = Reservation::factory()->service('limousine', $contrat)->le(today()->addDays(2)->toDateString())->create([
            'telephone' => null, 'noms_maries' => null, 'prix_total' => 777,
            'options_choisies' => json_encode(['voiture' => 'Mercedes', 'destinations' => ['Maison mariée|36.81,10.18', 'Coiffeur Lac'], 'arrivee' => 'Queen Park', 'a_retour' => 1, 'lieu_retour' => 'Hôtel Mövenpick']),
        ]);

        $this->actingAs($chauffeur)->get(route('accueil'))->assertRedirect(route('partenaire.espace', 'limousine'));
        $this->actingAs($chauffeur)->get(route('partenaire.espace', 'limousine'))->assertOk()
            ->assertSee('Ines &amp; Omar', false)->assertSee('https://www.google.com/maps?q=36.81,10.18')
            ->assertSee('Coiffeur Lac')->assertSee('Hôtel Mövenpick')->assertSee('tel:22123456')
            ->assertDontSee('777,000');

        Livewire::actingAs($chauffeur)->test(Espace::class, ['service' => 'limousine'])
            ->call('enregistrerPosition', $limo->id, 'etape', 1, 36.84, 10.23)
            ->assertDispatched('position-enregistree', nom: 'Coiffeur Lac')
            ->call('enregistrerPosition', $limo->id, 'retour', 0, 36.85, 10.33)
            ->call('enregistrerPosition', $limo->id, 'etape', 0, 'abc', 10)
            ->assertDispatched('position-refusee');

        $options = json_decode($limo->fresh()->options_choisies, true);
        $this->assertSame(['Maison mariée|36.81,10.18', 'Coiffeur Lac|36.840000,10.230000'], $options['destinations']);
        $this->assertSame('Hôtel Mövenpick|36.850000,10.330000', $options['lieu_retour']);
        $this->assertTrue(LieuSauvegarde::where('nom_lieu', 'Coiffeur Lac')->exists());
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => $limo->id, 'action' => 'Position GPS du chauffeur']);
    }
}
