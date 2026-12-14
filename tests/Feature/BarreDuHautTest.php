<?php

namespace Tests\Feature;

use App\Livewire\Barre\MessagesClients;
use App\Livewire\Barre\Notifications;
use App\Livewire\Barre\Profil;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BarreDuHautTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_barre_montre_ce_que_le_compte_peut_voir(): void
    {
        $admin = Utilisateur::factory()->superAdmin()->create(['nom' => 'Sonia']);
        $this->actingAs($admin)->get(route('salles'))->assertOk()
            ->assertSee('aria-label="Notifications', false)->assertSee('aria-label="Messages des clients', false)->assertSee('Menu du compte');

        // Un compte « limousine » seulement : la cloche (activité limousine), pas les messages des clients
        $limo = Utilisateur::factory()->avecPermissions(['limousine', 'dashboard'])->create();
        $this->actingAs($limo)->get(route('limousine'))->assertOk()
            ->assertSee('aria-label="Notifications', false)->assertDontSee('aria-label="Messages des clients', false)->assertSee('Menu du compte');

        // Tableau de bord seulement : aucune notification possible, pas de cloche
        $rien = Utilisateur::factory()->avecPermissions(['dashboard'])->create();
        $this->actingAs($rien)->get(route('tableau-de-bord'))->assertOk()->assertDontSee('aria-label="Notifications', false);
    }

    public function test_notifications_impayes_pre_reservations_et_whatsapp(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['salle', 'pre_reservation', 'whatsapp'])->create();
        Reservation::factory()->le(today()->addDays(5)->toDateString())->create(['noms_maries' => 'Ali & Rim', 'prix_total' => 9000, 'avance' => 6000, 'reste' => 3000]);
        Reservation::factory()->le(today()->addDays(6)->toDateString())->create(['noms_maries' => 'Paye & Paye', 'prix_total' => 9000, 'avance' => 9000, 'reste' => 0]);
        Reservation::factory()->le(today()->addDays(60)->toDateString())->create(['noms_maries' => 'Loin & Loin', 'prix_total' => 9000, 'avance' => 0, 'reste' => 9000]);
        Reservation::factory()->le(today()->addDays(5)->toDateString())->annulee()->create(['noms_maries' => 'Annule & Annule', 'prix_total' => 9000, 'avance' => 0]);
        Reservation::factory()->le(today()->addDays(20)->toDateString())->preContrat(today()->addDay()->toDateString())->create(['noms_maries' => 'Pre & Pre']);
        DB::table('whatsapp_messages')->insert(['cle' => 'x1', 'type' => 'test', 'telephone' => '21620000000', 'message' => 'Bonjour', 'statut' => 'en_attente', 'source' => 'test']);

        Livewire::actingAs($u)->test(Notifications::class)->set('onglet', 'a_faire')
            ->assertSee('Ali &amp; Rim', false)->assertSee('Reste 3 000')->assertSee('J-5')
            ->assertDontSee('Paye &amp;', false)->assertDontSee('Loin &amp;', false)->assertDontSee('Annule')
            ->assertSee('Pre &amp; Pre', false)->assertSee('1 message prêt')
            ->assertViewHas('totalAFaire', 3);

        // Sans la permission WhatsApp ni pré-réservations : seulement les impayés
        $salle = Utilisateur::factory()->avecPermissions(['salle'])->create();
        Livewire::actingAs($salle)->test(Notifications::class)->set('onglet', 'a_faire')->assertViewHas('totalAFaire', 1)->assertDontSee('Pre &amp; Pre', false);
    }

    public function test_messages_clients_non_lus(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['messages'])->create();
        $r = Reservation::factory()->create(['noms_maries' => 'Sami & Ines']);
        MessageClient::create(['id_reservation' => $r->id, 'message' => 'Bonjour, une question', 'auteur' => 'client', 'lu' => false, 'date_message' => now()]);

        Livewire::actingAs($u)->test(MessagesClients::class)
            ->assertViewHas('nonLus', 1)->assertSee('Sami &amp; Ines', false)->assertSee('Bonjour, une question')->assertSee('1 non lu');
    }

    public function test_profil_nom_photo_et_mot_de_passe(): void
    {
        Storage::fake('avatars');
        $u = Utilisateur::factory()->avecPermissions(['salle'])->create(['nom' => 'sonia', 'mot_de_passe' => Hash::make('ancien-123')]);
        $img = imagecreatetruecolor(20, 20);
        ob_start();
        imagepng($img);
        $photo = UploadedFile::fake()->createWithContent('moi.png', (string) ob_get_clean());

        $t = Livewire::actingAs($u)->test(Profil::class)
            ->call('ouvrir', 'profil')->assertSet('nom', 'sonia')
            ->set('nom', 'Sonia Ben Ali')->set('photo', $photo)->call('enregistrerProfil')->assertHasNoErrors()
            ->assertSet('fenetre', null)->assertSee('Profil enregistré.');
        $u->refresh();
        $this->assertSame('Sonia Ben Ali', $u->nom);
        Storage::disk('avatars')->assertExists($u->photo);
        $this->assertNotNull($u->urlAvatar());

        $t->call('ouvrir', 'mot_de_passe')->set('actuel', 'faux')->set('nouveau', 'nouveau-123')->set('nouveau_confirmation', 'nouveau-123')
            ->call('changerMotDePasse')->assertHasErrors('actuel')
            ->set('actuel', 'ancien-123')->set('nouveau_confirmation', 'autre')->call('changerMotDePasse')->assertHasErrors('nouveau')
            ->set('nouveau_confirmation', 'nouveau-123')->call('changerMotDePasse')->assertHasNoErrors()->assertSee('Mot de passe changé.');
        $this->assertTrue(Hash::check('nouveau-123', $u->fresh()->mot_de_passe));

        $ancienne = $u->photo;
        $t->call('retirerPhoto');
        $this->assertNull($u->fresh()->photo);
        Storage::disk('avatars')->assertMissing($ancienne);
    }
}
