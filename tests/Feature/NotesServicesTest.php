<?php

namespace Tests\Feature;

use App\Livewire\Barre\NotesService;
use App\Livewire\NotesServices\Page;
use App\Livewire\Partenaire\Espace;
use App\Livewire\Serveur\Equipe;
use App\Models\NoteService;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Notes de la direction aux services, événement du jour, chanteurs et chiffres du chef d'équipe. */
class NotesServicesTest extends TestCase
{
    use RefreshDatabase;

    private function serveur(string $nom, string $acces = 'affecte'): array
    {
        $u = Utilisateur::factory()->serveur()->create(['nom' => $nom]);
        $id = DB::table('serveurs')->insertGetId(['nom' => $nom, 'type_employe' => 'serveur', 'type_acces' => $acces, 'id_utilisateur' => $u->id]);

        return [$u, $id];
    }

    public function test_l_admin_publie_une_note_vue_par_les_services_choisis(): void
    {
        $admin = Utilisateur::factory()->superAdmin()->create();
        $this->actingAs($admin)->get(route('notes-services'))->assertOk()->assertSee('Notes aux services');

        Livewire::actingAs($admin)->test(Page::class)
            ->call('enregistrer')->assertHasErrors(['titre', 'services'])
            ->set('titre', 'Tenue noire samedi')->set('texte', 'Chemise noire pour tous.')
            ->set('services', ['troupe', 'salle'])->set('importance', 'urgente')
            ->call('enregistrer')->assertHasNoErrors()->assertSee('Tenue noire samedi');
        $note = NoteService::sole();
        $this->assertSame(['troupe', 'salle'], $note->listeServices());

        // la troupe la voit, nouvelle, avec la cloche
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create(['nom' => 'zaza']);
        Livewire::actingAs($troupe)->test(NotesService::class)->assertSee('Tenue noire samedi')->assertSee('1 nouvelle(s) note(s)', false);
        Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])
            ->assertSee('Notes de la direction')->assertSee('Chemise noire pour tous.')->assertSee('Urgent')->assertSee('Nouveau')
            ->call('noteLue', $note->id)->assertDontSee('Nouveau')->assertDispatched('notes-lues');
        Livewire::actingAs($troupe)->test(NotesService::class)->assertDontSee('nouvelle(s) note(s)');

        // le serveur aussi (salle), le photographe non
        [$serveur] = $this->serveur('karim');
        $this->actingAs($serveur)->get(route('serveur.accueil'))->assertOk()->assertSee('Tenue noire samedi');
        $photographe = Utilisateur::factory()->avecPermissions('photographe')->create();
        Livewire::actingAs($photographe)->test(Espace::class, ['service' => 'photographe'])->assertDontSee('Tenue noire samedi');

        // ouvrir la cloche : tout est lu
        Livewire::actingAs($serveur)->test(NotesService::class)->call('toutLu');
        $this->assertDatabaseHas('notes_services_lues', ['id_note' => $note->id, 'id_utilisateur' => $serveur->id]);

        // expirée : plus affichée
        $note->update(['visible_jusqu_au' => today()->subDay()]);
        Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])->assertDontSee('Tenue noire samedi');
    }

    public function test_seul_un_administrateur_publie_les_notes(): void
    {
        $limite = Utilisateur::factory()->avecPermissions(['salle', 'revenu'])->create(['role' => 'admin']);
        $this->actingAs($limite)->get(route('notes-services'))->assertForbidden();
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create();
        $this->actingAs($troupe)->get(route('notes-services'))->assertForbidden();
    }

    public function test_l_evenement_du_jour_est_toujours_en_haut(): void
    {
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create(['nom' => 'zaza']);
        Reservation::factory()->service('troupe')->le(today()->addDays(4)->toDateString())->create(['noms_maries' => 'Rim & Sami']);

        Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])
            ->assertSee('Événement du jour')->assertSee("Pas d'événement aujourd'hui", false)->assertSee('Prochain')->assertSee('dans 4 jours');

        Reservation::factory()->service('troupe')->le(today()->toDateString())->create(['noms_maries' => 'Amel & Karim']);
        $t = Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])
            ->assertSee('Amel &amp; Karim', false)->assertDontSee("Pas d'événement aujourd'hui", false);
        // le planning « À venir » commence demain
        $this->assertSame(['Rim & Sami'], $t->instance()->fetes->pluck('noms_maries')->all());
    }

    public function test_la_troupe_voit_les_photos_des_chanteurs(): void
    {
        DB::table('chanteurs')->insert([['nom_chanteur' => 'Zahra Lahmedi', 'prix' => 0, 'ordre' => 1], ['nom_chanteur' => 'Adel Ben Ali', 'prix' => 0, 'ordre' => 2]]);
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create();
        Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])
            ->assertSee('Les chanteurs')->assertSeeInOrder(['Zahra Lahmedi', 'Adel Ben Ali']);

        $limousine = Utilisateur::factory()->avecPermissions('limousine')->create();
        Livewire::actingAs($limousine)->test(Espace::class, ['service' => 'limousine'])->assertDontSee('Les chanteurs');
    }

    public function test_le_chef_d_equipe_voit_les_chiffres_de_son_equipe(): void
    {
        [$chef] = $this->serveur('moez', 'permanent');
        [, $idKarim] = $this->serveur('karim');
        [$sonia, $idSonia] = $this->serveur('sonia');

        // une soirée passée ce mois (si possible), une à venir sans équipe
        $passee = Reservation::factory()->le(today()->toDateString())->create(['noms_maries' => 'Ali & Rim', 'nombre_invites' => 300]);
        DB::table('reservation_serveurs')->insert([['id_reservation' => $passee->id, 'id_serveur' => $idKarim], ['id_reservation' => $passee->id, 'id_serveur' => $idSonia]]);
        Reservation::factory()->le(today()->addDays(3)->toDateString())->create(['noms_maries' => 'Sami & Ines']);

        // l'accueil du chef : un lien vers la page séparée
        $this->actingAs($chef)->get(route('serveur.accueil'))->assertOk()->assertSee(route('serveur.equipe'), false)->assertDontSee('Soirées par membre');

        $t = Livewire::actingAs($chef)->test(Equipe::class)
            ->assertSee('Mon équipe en chiffres')->assertSee('Soirées par membre')->assertSee('karim')->assertSee('sonia');
        $stats = $t->viewData('stats');
        $this->assertSame(1, $stats['sans_equipe']);
        $this->assertGreaterThanOrEqual(300, $stats['invites_mois']);
        $this->assertSame(1, $stats['classement']->firstWhere('nom', 'karim')->mois);

        // mois précédent : la soirée d'aujourd'hui n'y compte pas
        $t->call('decaler', -1)->assertSet('mois', today()->subMonthNoOverflow()->format('Y-m'));
        $this->assertSame(0, $t->viewData('stats')['classement']->firstWhere('nom', 'karim')->mois);
        $this->actingAs($chef)->get(route('serveur.equipe', ['mois' => 'nimporte']))->assertOk();

        // un serveur simple n'a ni le lien ni la page
        $this->actingAs($sonia)->get(route('serveur.accueil'))->assertOk()->assertDontSee('Mon équipe en chiffres');
        $this->actingAs($sonia)->get(route('serveur.equipe'))->assertForbidden();
    }
}
