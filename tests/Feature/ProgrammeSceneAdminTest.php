<?php

namespace Tests\Feature;

use App\Livewire\Partenaire\Espace;
use App\Livewire\Partenaire\Programme;
use App\Livewire\ServicesLies\Fiche;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Programme de scène modifiable depuis la fiche de l'administration ; planning de la soirée dans l'espace troupe le jour J. */
class ProgrammeSceneAdminTest extends TestCase
{
    use RefreshDatabase;

    private function troupe(string $date): Reservation
    {
        $contrat = Reservation::factory()->le($date)->create(['noms_maries' => 'Ali & Rim', 'heure_debut' => '20:00:00', 'heure_fin' => '01:00:00']);

        return Reservation::factory()->service('troupe', $contrat)->le($date)
            ->create(['heure_debut' => '21:00:00', 'heure_fin' => '23:30:00', 'options_choisies' => json_encode(['chanteurs' => ['Zahra']])]);
    }

    public function test_l_administration_modifie_le_programme_depuis_la_fiche(): void
    {
        $r = $this->troupe(today()->addDays(3)->toDateString());
        $admin = Utilisateur::factory()->avecPermissions('salle')->create();

        Livewire::actingAs($admin)->test(Fiche::class, ['reservation' => $r])
            ->assertSee('Programme de scène')->assertSee('Pas encore de programme')->assertSee('Organiser le programme de scène');

        Livewire::actingAs($admin)->test(Programme::class)->call('ouvrir', $r->id)->assertSet('debut', '21:00')
            ->call('enregistrer')->assertHasNoErrors()->assertDispatched('programme-enregistre');
        $this->assertSame(3, DB::table('programmes_scene')->where('id_reservation', $r->id)->count()); // entrée, Zahra, clôture

        Livewire::actingAs($admin)->test(Fiche::class, ['reservation' => $r])
            ->assertSee('Modifier le programme de scène')->assertSeeInOrder(['21:00', 'Entrée', '21:45', 'Zahra', '22:30', 'Clôture']);

        // sans droit de modifier la réservation : pas de bouton, ni accès à la fenêtre
        $revenu = Utilisateur::factory()->avecPermissions('revenu')->create();
        Livewire::actingAs($revenu)->test(Fiche::class, ['reservation' => $r])->assertSee('Zahra')->assertDontSee('Modifier le programme de scène');
        Livewire::actingAs($revenu)->test(Programme::class)->call('ouvrir', $r->id)->assertForbidden();
    }

    public function test_l_espace_troupe_montre_le_planning_de_la_soiree_le_jour_j_seulement(): void
    {
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create();
        $this->troupe(today()->addDays(2)->toDateString());

        Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])->assertDontSee('Planning de la soirée');

        $this->troupe(today()->toDateString());
        Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])->assertSee('Planning de la soirée');
    }
}
