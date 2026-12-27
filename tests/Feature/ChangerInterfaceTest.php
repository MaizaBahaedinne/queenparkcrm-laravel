<?php

namespace Tests\Feature;

use App\Livewire\Serveur\Accueil;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Support\Interfaces;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Super admin : passer de l'administration à l'espace serveur (en aperçu) et aux espaces des partenaires. */
class ChangerInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_super_admin_change_d_interface_depuis_son_menu(): void
    {
        $sa = Utilisateur::factory()->superAdmin()->create();
        $this->actingAs($sa)->get(route('accueil'))->assertRedirect();
        $page = $this->actingAs($sa)->get(route('salles'))->assertOk()->assertSee("Changer d'interface")
            ->assertSee(route('serveur.accueil'), false);
        foreach (['limousine', 'troupe', 'prestation', 'photographe'] as $service) {
            $page->assertSee(route('partenaire.espace', $service), false);
            $this->actingAs($sa)->get(route('partenaire.espace', $service))->assertOk()->assertSee($service === 'limousine' ? 'تغيير الواجهة' : "Changer d'interface"); // limousine : en arabe
            app()->setLocale('fr'); // comme au début d'une nouvelle requête
        }

        // un administrateur ordinaire n'a pas ce menu, ni l'espace serveur
        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($admin)->get(route('salles'))->assertOk()->assertDontSee("Changer d'interface");
        $this->actingAs($admin)->get(route('serveur.accueil'))->assertForbidden();
    }

    public function test_l_espace_serveur_en_apercu_pour_le_serveur_choisi(): void
    {
        $sa = Utilisateur::factory()->superAdmin()->create();
        $u = Utilisateur::factory()->serveur()->create(['nom' => 'moez']);
        $id = DB::table('serveurs')->insertGetId(['nom' => 'moez', 'type_employe' => 'serveur', 'type_acces' => 'permanent', 'id_utilisateur' => $u->id]);
        Reservation::factory()->le(today()->addDay()->toDateString())->create(['noms_maries' => 'Ali & Rim']);

        // d'abord le choix du serveur, puis son espace
        $this->actingAs($sa)->get(route('serveur.accueil'))->assertOk()->assertSee('Choisissez le serveur')->assertSee('moez');
        Livewire::actingAs($sa)->test(Accueil::class)->call('apercu', $id)
            ->assertSee('Aperçu de l')->assertSee('Bienvenue, Moez')->assertSee('Ali &amp; Rim', false);
        $this->assertSame($id, session(Interfaces::APERCU_SERVEUR));
        $this->actingAs($sa)->get(route('serveur.accueil'))->assertOk()->assertSee("Chef d'équipe", false);

        Livewire::actingAs($sa)->test(Accueil::class)->call('changerApercu')->assertSee('Choisissez le serveur');
        $this->assertNull(session(Interfaces::APERCU_SERVEUR));
    }
}
