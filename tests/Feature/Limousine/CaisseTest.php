<?php

namespace Tests\Feature\Limousine;

use App\Livewire\Limousine\Caisse;
use App\Models\DepenseLimousine;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CaisseTest extends TestCase
{
    use RefreshDatabase;

    public function test_depenses_chiffre_d_affaires_et_benefice(): void
    {
        $caissier = Utilisateur::factory()->avecPermissions(['caisse_limousine'])->create(['nom' => 'Karim']);
        $annee = (int) today()->year;
        Reservation::factory()->service('limousine')->create(['date_reservation' => "{$annee}-03-10", 'prix_total' => 600, 'avance' => 600, 'reste' => 0]);
        Reservation::factory()->service('limousine')->create(['date_reservation' => "{$annee}-03-20", 'prix_total' => 400, 'avance' => 100, 'reste' => 300]);
        Reservation::factory()->service('limousine')->annulee()->create(['date_reservation' => "{$annee}-03-25", 'prix_total' => 999]);

        $t = Livewire::actingAs($caissier)->test(Caisse::class)
            ->set('categorie', 'Essence')->set('montant', '120.5')->set('date_depense', "{$annee}-03-05")->set('description', 'Plein')
            ->call('ajouter')->assertHasNoErrors();

        $d = DepenseLimousine::sole();
        $this->assertSame('Karim', $d->ajoute_par);
        $this->assertEquals(120.5, (float) $d->montant);

        $r = $t->set('mois', 3)->get('resume');
        $this->assertSame(2, $r['courses']);
        $this->assertEquals(1000, $r['revenu']);
        $this->assertEquals(700, $r['encaisse']);
        $this->assertEquals(879.5, $r['benefice']);
        $this->assertEquals(120.5, $r['parCategorie']['Essence']);

        $mars = $t->get('parMois')->firstWhere('mois', 3);
        $this->assertSame(2, $mars['courses']);
        $this->assertEquals(120.5, $mars['depenses']);

        $t->call('supprimer', $d->id);
        $this->assertSame(0, DepenseLimousine::count());
    }

    public function test_categorie_inconnue_refusee_et_acces_reserve(): void
    {
        $caissier = Utilisateur::factory()->avecPermissions(['caisse_limousine'])->create();
        Livewire::actingAs($caissier)->test(Caisse::class)
            ->set('categorie', 'Vacances')->set('montant', '10')->call('ajouter')->assertHasErrors('categorie');

        $autre = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($autre)->get(route('limousine.caisse'))->assertForbidden();
        $this->actingAs($caissier)->get(route('limousine.caisse'))->assertOk();
    }
}
