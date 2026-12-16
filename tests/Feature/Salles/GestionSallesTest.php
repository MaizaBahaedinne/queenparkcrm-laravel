<?php

namespace Tests\Feature\Salles;

use App\Livewire\Salles\Gestion;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Models\VitrineSalle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GestionSallesTest extends TestCase
{
    use RefreshDatabase;

    private function gestionnaire(): Utilisateur
    {
        return Utilisateur::factory()->avecPermissions(['dashboard', 'gestion_salles'])->create();
    }

    public function test_acces_avec_la_permission(): void
    {
        Salle::factory()->create(['nom' => 'Ellila Ersi']);
        $this->actingAs(Utilisateur::factory()->avecPermissions(['dashboard', 'salle'])->create())->get(route('salles.gestion'))->assertForbidden();
        $this->actingAs($this->gestionnaire())->get(route('salles.gestion'))->assertOk()->assertSee('Ellila Ersi')->assertSee('À préciser');
    }

    public function test_ajouter_modifier_l_espace_et_desactiver(): void
    {
        Salle::factory()->create(['nom' => 'Ellila Ersi']);
        $t = Livewire::actingAs($this->gestionnaire())->test(Gestion::class)
            ->call('ouvrir')->set('nom', 'Soltana')->set('espace', 'plein_air')->set('capacite', '600')->call('enregistrer')->assertHasNoErrors();

        $s = Salle::where('nom', 'Soltana')->sole();
        $f = VitrineSalle::where('id_salle', $s->id)->sole();
        $this->assertSame([true, 'plein_air', 600, true], [(bool) $s->active, $f->espace, (int) $f->capacite, (bool) $f->visible]);

        // espace invalide, nom en double
        $t->call('ouvrir', $s->id)->assertSet('espace', 'plein_air')->assertSet('capacite', '600')
            ->set('espace', 'piscine')->set('nom', 'Ellila Ersi')->call('enregistrer')->assertHasErrors(['espace', 'nom']);
        $t->set('nom', 'Soltana')->set('espace', 'interieur')->set('capacite', '')->set('visible', false)->call('enregistrer')->assertHasNoErrors();
        $f->refresh();
        $this->assertSame(['interieur', null, false], [$f->espace, $f->capacite, (bool) $f->visible]);

        $t->call('basculerActive', $s->id);
        $this->assertFalse((bool) $s->refresh()->active);
        $this->assertSame(2, Salle::count());
    }
}
