<?php

namespace Tests\Feature;

use App\Livewire\Partenaire\Espace;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Photo de fond des en-têtes : la salle réservée, ou la photo du service, dans l'administration et les espaces de service. */
class PhotoHeroTest extends TestCase
{
    use RefreshDatabase;

    private Reservation $contrat;

    private Reservation $limo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->contrat = Reservation::factory()->le(today()->toDateString())->create(['noms_maries' => 'Sami & Rim', 'heure_debut' => '20:00:00', 'heure_fin' => '23:30:00']);
        $this->limo = Reservation::factory()->service('limousine', $this->contrat)->le(today()->toDateString())->create([
            'options_choisies' => json_encode(['voiture' => 'X', 'destinations' => ['Maison'], 'arrivee' => ''])]);
        DB::table('vitrine_photos')->insert(['id_salle' => $this->contrat->service_id, 'fichier' => 'salle-reservee.jpg', 'ordre' => 1]);
        DB::table('vitrine_medias')->insert(['cible' => 'limousine', 'type' => 'photo', 'fichier' => 'limousine-blanche.jpg', 'ordre' => 1]);
    }

    public function test_les_fiches_de_l_administration(): void
    {
        $admin = Utilisateur::factory()->avecPermissions(['salle', 'limousine'])->create();

        $this->actingAs($admin)->get(route('contrats.fiche', $this->contrat))->assertOk()->assertSee('uploads/vitrine/salle-reservee.jpg');
        $this->get(route('limousine.fiche', $this->limo))->assertOk()->assertSee('uploads/vitrine/limousine-blanche.jpg');
    }

    public function test_l_evenement_du_jour_des_espaces_de_service(): void
    {
        // serveur affecté à la soirée : la salle
        $u = Utilisateur::factory()->serveur()->create(['nom' => 'moez']);
        $id = DB::table('serveurs')->insertGetId(['nom' => 'moez', 'type_employe' => 'serveur', 'poste' => 'serveur', 'type_acces' => 'affecte', 'id_utilisateur' => $u->id]);
        DB::table('reservation_serveurs')->insert(['id_reservation' => $this->contrat->id, 'id_serveur' => $id]);
        $this->actingAs($u)->get(route('serveur.accueil'))->assertOk()->assertSee('uploads/vitrine/salle-reservee.jpg');

        // chauffeur de la limousine : la photo de la limousine
        $chauffeur = Utilisateur::factory()->avecPermissions('limousine')->create();
        Livewire::actingAs($chauffeur)->test(Espace::class, ['service' => 'limousine'])->assertSee('uploads/vitrine/limousine-blanche.jpg');
    }

    public function test_la_fiche_d_un_artiste_montre_sa_photo(): void
    {
        DB::table('artistes')->insert(['nom_artiste' => 'Hamza DJ', 'photo' => 'artiste_7_ab12cd.jpg']);
        $artiste = Reservation::factory()->service('prestation', $this->contrat)->le(today()->toDateString())->create(['options_choisies' => json_encode(['artiste' => 'Hamza DJ'])]);
        $admin = Utilisateur::factory()->avecPermissions(['prestation', 'salle'])->create();

        $this->actingAs($admin)->get(route('services.fiche', $artiste))->assertOk()->assertSee('uploads/artistes/artiste_7_ab12cd.jpg');
    }
}
