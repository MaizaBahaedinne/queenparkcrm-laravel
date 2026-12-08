<?php

namespace Tests\Feature\Equipe;

use App\Exceptions\RegleMetier;
use App\Livewire\Equipe\Page;
use App\Models\Utilisateur;
use App\Services\Equipe\ComptesService;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Types de compte : Super admin (géré seulement par un super admin), Administration, Directeur (lecture seule), autres. */
class TypesComptesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Utilisateur
    {
        return Utilisateur::factory()->avecPermissions(['service', 'utilisateur'])->create(['role' => 'admin']);
    }

    private function donnees(string $role, string $email): array
    {
        return ['nom' => 'Nouveau', 'email' => $email, 'mot_de_passe' => 'secret12', 'role' => $role];
    }

    public function test_l_administration_ne_gere_pas_les_super_admins(): void
    {
        $chef = Utilisateur::factory()->superAdmin()->create(['nom' => 'Direction']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('equipe', ['vue' => 'acces', 'onglet' => 'super_admin']))->assertOk()
            ->assertSee('Direction')->assertSee('Protégé');

        $t = Livewire::actingAs($admin)->test(Page::class, ['vue' => 'acces']);
        $t->call('modifierCompte', $chef->id)->assertForbidden();
        Livewire::actingAs($admin)->test(Page::class, ['vue' => 'acces'])->call('supprimerCompte', $chef->id)->assertSee('ne peut pas être supprimé');
        $this->assertModelExists($chef);

        // Le type « Super admin » n'est pas proposé, et refusé s'il est forcé
        Livewire::actingAs($admin)->test(Page::class, ['vue' => 'acces'])->call('nouveauCompte')
            ->assertDontSee('<option value="super_admin">', false)->assertSee('<option value="directeur">', false)
            ->set('role', 'super_admin')->assertSet('role', 'admin');
        try {
            app(ComptesService::class)->creer($this->donnees('super_admin', 'x@queenpark.tn') + ['pages' => []], $admin);
            $this->fail('Un admin ne doit pas pouvoir créer un super admin.');
        } catch (RegleMetier $e) {
            $this->assertSame('role', $e->champ);
        }
        $this->assertDatabaseMissing('utilisateurs', ['email' => 'x@queenpark.tn']);

        // Un compte Administration se gère normalement ; on ne peut pas le passer en super admin
        $autre = Utilisateur::factory()->create(['role' => 'admin']);
        Livewire::actingAs($admin)->test(Page::class, ['vue' => 'acces'])->call('modifierCompte', $autre->id)
            ->set('role', 'super_admin')->assertSet('role', 'admin');
        $this->expectException(RegleMetier::class);
        app(ComptesService::class)->modifier($autre, ['nom' => 'X', 'email' => $autre->email, 'mot_de_passe' => null, 'role' => 'super_admin', 'pages' => []], $admin);
    }

    public function test_un_super_admin_gere_les_super_admins_sauf_lui_meme(): void
    {
        $moi = Utilisateur::factory()->superAdmin()->create();
        $autre = Utilisateur::factory()->superAdmin()->create(['nom' => 'Associé']);

        Livewire::actingAs($moi)->test(Page::class, ['vue' => 'acces'])->call('nouveauCompte')
            ->assertSee('<option value="super_admin">', false)
            ->fill($this->donnees('super_admin', 'associe2@queenpark.tn'))->call('enregistrerCompte')->assertHasNoErrors();
        $this->assertSame('super_admin', Utilisateur::where('email', 'associe2@queenpark.tn')->value('role'));

        Livewire::actingAs($moi)->test(Page::class, ['vue' => 'acces'])->call('modifierCompte', $autre->id)
            ->set('nom', 'Associé principal')->call('enregistrerCompte')->assertHasNoErrors();
        $this->assertSame('Associé principal', $autre->fresh()->nom);

        Livewire::actingAs($moi)->test(Page::class, ['vue' => 'acces'])->call('supprimerCompte', $autre->id);
        $this->assertModelMissing($autre);
        Livewire::actingAs($moi)->test(Page::class, ['vue' => 'acces'])->call('supprimerCompte', $moi->id)->assertSee('ne peut pas être supprimé');
        $this->assertModelExists($moi);
    }

    public function test_le_directeur_voit_toutes_les_pages_sauf_les_comptes(): void
    {
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(Page::class, ['vue' => 'acces'])->call('nouveauCompte')
            ->fill($this->donnees('directeur', 'directeur@queenpark.tn'))->call('enregistrerCompte')->assertHasNoErrors();
        $d = Utilisateur::where('email', 'directeur@queenpark.tn')->sole();
        $this->assertSame(['directeur', ''], [$d->role, (string) $d->autorisations]);
        $this->assertTrue($d->estLectureSeule());

        foreach (Modules::visibles($d) as $cle => $module) {
            $this->actingAs($d)->get(Modules::url($cle))->assertOk();
        }
        $this->assertArrayNotHasKey('comptes', Modules::visibles($d));
        $this->assertFalse($d->can('gerer'));
        $this->actingAs($d)->get(route('salles'))->assertSee('Lecture seule');
        $this->actingAs($d)->get(route('salles.nouveau'))->assertForbidden();
        $this->actingAs($d)->get(route('equipe', ['vue' => 'acces']))->assertOk()->assertDontSee('Nouveau compte');
    }
}
