<?php

namespace Tests\Feature\EspaceServeur;

use App\Livewire\Serveur\Accueil;
use App\Livewire\Serveur\Soiree;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Satisfaction;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EspaceServeurTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('satisfaction');
    }

    /** Compte serveur relié à sa fiche du personnel. */
    private function compte(string $nom, string $acces = 'affecte', string $type = 'serveur'): array
    {
        $u = Utilisateur::factory()->serveur()->create(['nom' => $nom]);
        $id = DB::table('serveurs')->insertGetId(['nom' => $nom, 'type_employe' => $type, 'type_acces' => $acces, 'id_utilisateur' => $u->id]);

        return [$u, $id];
    }

    private function affecter(Reservation $r, int $serveur): void
    {
        DB::table('reservation_serveurs')->insert(['id_reservation' => $r->id, 'id_serveur' => $serveur]);
    }

    public function test_chaque_profil_voit_ses_soirees(): void
    {
        $demain = Reservation::factory()->le(today()->addDay()->toDateString())->create(['noms_maries' => 'Ali & Rim']);
        $dans10 = Reservation::factory()->le(today()->addDays(10)->toDateString())->create(['noms_maries' => 'Sami & Ines']);
        $dans40 = Reservation::factory()->le(today()->addDays(40)->toDateString())->create(['noms_maries' => 'Loin & Loin']);
        Reservation::factory()->le(today()->addDay()->toDateString())->annulee()->create(['noms_maries' => 'Annule & Annule']);
        Reservation::factory()->le(today()->subDay()->toDateString())->create(['noms_maries' => 'Passe & Passe']);

        [$chef] = $this->compte('moez', 'permanent');
        [$perso] = $this->compte('hela', 'affecte', 'personnel');
        [$extra, $idExtra] = $this->compte('karim');
        $this->affecter($dans40, $idExtra);

        $this->actingAs($chef)->get(route('serveur.accueil'))->assertOk()->assertSee("Chef d'équipe", false)
            ->assertSee('Ali &amp; Rim', false)->assertSee('Sami &amp; Ines', false)->assertDontSee('Loin &amp; Loin', false)
            ->assertDontSee('Annule')->assertDontSee('Passe &amp;', false)->assertSee('Équipe non choisie');
        $this->actingAs($perso)->get(route('serveur.accueil'))->assertOk()
            ->assertSee('Ali &amp; Rim', false)->assertDontSee('Sami &amp; Ines', false)->assertSee('Accès restreint');
        $this->actingAs($extra)->get(route('serveur.accueil'))->assertOk()
            ->assertSee('Loin &amp; Loin', false)->assertDontSee('Ali &amp; Rim', false);

        // Ouvrir une soirée : le chef toutes, le serveur seulement les siennes, le personnel mensuel aucune
        $this->actingAs($chef)->get(route('serveur.soiree', $demain))->assertOk();
        $this->actingAs($extra)->get(route('serveur.soiree', $dans40))->assertOk();
        $this->actingAs($extra)->get(route('serveur.soiree', $demain))->assertForbidden();
        $this->actingAs($perso)->get(route('serveur.soiree', $demain))->assertForbidden();
    }

    public function test_l_espace_est_reserve_aux_serveurs(): void
    {
        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $r = Reservation::factory()->le(today()->toDateString())->create();

        $this->actingAs($admin)->get(route('serveur.accueil'))->assertForbidden();
        $this->actingAs($admin)->get(route('serveur.soiree', $r))->assertForbidden();
        [$serveur] = $this->compte('karim');
        $this->actingAs($serveur)->get(route('salles'))->assertForbidden();
        $this->actingAs($serveur)->get(route('contrats.decharge', $r))->assertForbidden();
    }

    public function test_le_chef_choisit_l_equipe_et_regle_les_demandes(): void
    {
        $r = Reservation::factory()->le(today()->toDateString())->create(['noms_maries' => 'Ali & Rim']);
        [$chef] = $this->compte('moez', 'permanent');
        [$extra, $idExtra] = $this->compte('karim');
        $m = MessageClient::create(['id_reservation' => $r->id, 'message' => 'Bougies sur les tables', 'auteur' => 'client', 'lu' => true, 'important' => true, 'date_message' => now()]);

        Livewire::actingAs($chef)->test(Accueil::class)->assertSee('Bougies sur les tables')
            ->call('ouvrirEquipe', $r->id)->set('choisis', [(string) $idExtra])->call('enregistrerEquipe')
            ->assertSee("L'équipe de Ali & Rim est enregistrée.")
            ->assertSee("C'est bon", false)->call('fait', $m->id)->assertSee('(réglé)')->assertDontSee("C'est bon", false);
        $this->assertDatabaseHas('reservation_serveurs', ['id_reservation' => $r->id, 'id_serveur' => $idExtra]);
        $this->assertSame('Moez', $m->fresh()->regle_par);

        // Le serveur affecté voit maintenant la soirée ; avec les notes du couple ; il ne peut ni régler une note ni choisir l'équipe
        Livewire::actingAs($extra)->test(Accueil::class)->assertSee('Ali &amp; Rim', false)->assertSee('Bougies sur les tables')->assertDontSee("C'est bon", false)
            ->call('ouvrirEquipe', $r->id)->assertForbidden();
    }

    public function test_le_chef_ne_choisit_que_des_serveurs_et_garde_le_reste_de_l_equipe(): void
    {
        $r = Reservation::factory()->le(today()->addDay()->toDateString())->create(['noms_maries' => 'Ali & Rim']);
        [$chef] = $this->compte('moez', 'permanent');
        [, $idKarim] = $this->compte('karim');
        [, $idFatma] = $this->compte('fatma');
        DB::table('serveurs')->where('id', $idFatma)->update(['poste' => 'femme_menage', 'type_employe' => 'personnel']);
        [, $idSami] = $this->compte('sami');
        DB::table('serveurs')->where('id', $idSami)->update(['poste' => 'securite', 'type_employe' => 'personnel']);
        $this->affecter($r, $idFatma); // choisie par l'administration

        Livewire::actingAs($chef)->test(Accueil::class)->call('ouvrirEquipe', $r->id)
            ->assertSeeHtml('wire:key="choix-'.$idKarim.'"')->assertDontSeeHtml('wire:key="choix-'.$idFatma.'"')->assertDontSeeHtml('wire:key="choix-'.$idSami.'"')
            ->set('choisis', [(string) $idKarim, (string) $idSami])->call('enregistrerEquipe');

        $ids = DB::table('reservation_serveurs')->where('id_reservation', $r->id)->pluck('id_serveur')->map(fn ($v) => (int) $v)->all();
        $this->assertContains($idKarim, $ids);
        $this->assertContains($idFatma, $ids);    // gardée
        $this->assertNotContains($idSami, $ids);  // pas un serveur : refusé
    }

    public function test_entrees_puis_sorties_ferment_les_entrees(): void
    {
        $r = Reservation::factory()->le(today()->toDateString())->create();
        [$u, $id] = $this->compte('karim');
        $this->affecter($r, $id);

        $t = Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $r])
            ->call('ouvrir', 'entrees')
            ->set('lignes', [['id' => null, 'quantite' => '50', 'nature' => 'Jus', 'moment' => 'Début (في البداية)'], ['id' => null, 'quantite' => '2 gâteaux', 'nature' => 'Gâteau', 'moment' => '']])
            ->call('enregistrerEntrees')->assertHasNoErrors();
        [$jus, $gateau] = DB::table('reservation_entrees')->where('id_reservation', $r->id)->orderBy('id')->get()->all();
        $this->assertSame('Karim', $jus->ajoute_par);

        // Le reste est obligatoire et pas plus que l'entrée
        $t->call('ouvrir', 'sorties')->set('restes', [$jus->id => '60', $gateau->id => '0'])->call('enregistrerSorties')->assertHasErrors("restes.{$jus->id}");
        $t->set('restes', [$jus->id => '6', $gateau->id => ''])->call('enregistrerSorties')->assertHasErrors("restes.{$gateau->id}");
        $t->set('restes', [$jus->id => '6,5', $gateau->id => '0'])->call('enregistrerSorties')->assertHasNoErrors();

        $jus = DB::table('reservation_entrees')->find($jus->id);
        $this->assertSame(['6.5', '43.5'], [$jus->quantite_restante, $jus->quantite_consommee]);
        $this->assertSame('2', DB::table('reservation_entrees')->where('id', $gateau->id)->value('quantite_consommee'));
        $this->assertDatabaseHas('historique_modifications', ['id_reservation' => $r->id, 'modifie_par' => 'Karim']);

        // Fermé ensuite
        $t->assertSee('fermées après le compte')->call('ouvrir', 'entrees')->assertForbidden();
        Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $r])->call('ouvrir', 'sorties')->assertForbidden();
        Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $r])
            ->set('lignes', [['id' => null, 'quantite' => '1', 'nature' => 'Triche', 'moment' => '']])->call('enregistrerEntrees')->assertForbidden();
    }

    public function test_le_serveur_ajoute_des_entrees_sans_modifier_ni_supprimer_les_anciennes(): void
    {
        $r = Reservation::factory()->le(today()->toDateString())->create();
        [$u, $id] = $this->compte('karim');
        $this->affecter($r, $id);
        $jus = DB::table('reservation_entrees')->insertGetId(['id_reservation' => $r->id, 'quantite' => '50', 'nature' => 'Jus', 'moment' => '', 'ajoute_par' => 'Accueil', 'date_ajout' => now()]);

        $t = Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $r])->call('ouvrir', 'entrees')
            ->assertSet('lignes', [['id' => null, 'quantite' => '', 'nature' => '', 'moment' => '']])
            ->assertSee('non modifiables');

        // Rien de rempli → erreur, rien n'est touché
        $t->call('enregistrerEntrees')->assertHasErrors('lignes.0.nature');

        // Une ligne qui reprend l'id d'une entrée existante est ajoutée, pas mise à jour ; l'ancienne reste
        $t->set('lignes', [['id' => $jus, 'quantite' => '1', 'nature' => 'Triche', 'moment' => ''], ['id' => null, 'quantite' => '2', 'nature' => 'Gâteau', 'moment' => '']])
            ->call('enregistrerEntrees')->assertHasNoErrors();

        $this->assertSame(['50 Jus', '1 Triche', '2 Gâteau'], DB::table('reservation_entrees')->where('id_reservation', $r->id)->orderBy('id')->get()
            ->map(fn ($e) => $e->quantite.' '.$e->nature)->all());
    }

    public function test_la_soiree_montre_l_equipe_les_options_et_les_demandes_importantes(): void
    {
        $r = Reservation::factory()->le(today()->toDateString())->create(['noms_maries' => 'Sami & Rim', 'options_choisies' => 'Cuisine, Table contrat, Type: Mariage']);
        [$u, $id] = $this->compte('karim');
        [, $idSonia] = $this->compte('sonia');
        $this->affecter($r, $id);
        $this->affecter($r, $idSonia);
        MessageClient::create(['id_reservation' => $r->id, 'message' => 'Des bougies sur les tables', 'auteur' => 'client', 'lu' => true, 'important' => true, 'date_message' => now()]);
        MessageClient::create(['id_reservation' => $r->id, 'message' => 'Merci pour tout', 'auteur' => 'client', 'lu' => true, 'important' => false, 'date_message' => now()]);

        Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $r])
            ->assertSee('Mon équipe ce soir')->assertSee('karim')->assertSee('sonia')->assertSee('Vous')
            ->assertSee('Options de la soirée')->assertSee('Cuisine')->assertSee('Table contrat')->assertDontSee('Type: Mariage')
            ->assertSee('Notes importantes du couple')->assertSee('Des bougies sur les tables')->assertDontSee('Merci pour tout');
    }

    public function test_evaluation_une_seule_fois_avec_photo_et_decharge(): void
    {
        $r = Reservation::factory()->le(today()->toDateString())->create(['noms_maries' => 'Sami & Rim', 'prenom_client' => 'Sami', 'nom_client' => 'Ben Ali']);
        [$u, $id] = $this->compte('karim');
        $this->affecter($r, $id);
        $img = imagecreatetruecolor(20, 20);
        ob_start();
        imagepng($img);
        $photo = UploadedFile::fake()->createWithContent('recep.png', (string) ob_get_clean());

        // Le selfie du client est obligatoire (pris sur place avec la caméra)
        Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $r])
            ->call('ouvrir', 'evaluation')->call('enregistrerEvaluation')
            ->assertHasErrors(['photo' => 'required'])->assertSee('Prenez le selfie du client avant de valider.');
        $this->assertFalse(Satisfaction::where('id_reservation', $r->id)->exists());

        Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $r])
            ->call('ouvrir', 'evaluation')->assertSet('receptionnaire', '')->assertSet('relation', '')
            ->call('enregistrerEvaluation')->assertHasErrors(['receptionnaire' => 'required', 'relation' => 'required'])
            ->set('relation', 'inconnue')->call('enregistrerEvaluation')->assertHasErrors(['relation' => 'in'])
            ->set('receptionnaire', 'Sami Ben Ali')->set('relation', 'frere')
            ->set('noteSalle', 4)->set('noteService', 5)->set('remarque', 'Très bien')->set('photo', $photo)
            ->call('enregistrerEvaluation')->assertHasNoErrors()->assertSet('fenetre', 'decharge')
            ->assertSee('Décharge de Responsabilité');

        $e = Satisfaction::where('id_reservation', $r->id)->sole();
        $this->assertSame([4, 5, 'Sami Ben Ali', 'frere', 'Karim'], [(int) $e->note_salle, (int) $e->note_service, $e->nom_receptionnaire, $e->relation_receptionnaire, $e->ajoute_par]);
        $this->assertNotNull($e->photo_client);

        // Pas de seconde évaluation par le serveur
        Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $r])->call('ouvrir', 'evaluation')->assertForbidden();
        Livewire::actingAs($u)->test(Soiree::class, ['reservation' => $r])->call('enregistrerEvaluation')->assertForbidden();

        $this->actingAs($u)->get(route('serveur.soiree.decharge', $r))->assertOk()->assertSee('Sami Ben Ali')->assertSee('Frère des mariés');
        $this->actingAs($u)->get(route('serveur.soiree.photo', $r))->assertOk();
        [$autre] = $this->compte('nabil');
        $this->actingAs($autre)->get(route('serveur.soiree.decharge', $r))->assertForbidden();
        $this->actingAs($autre)->get(route('serveur.soiree.photo', $r))->assertForbidden();
    }

    public function test_ancien_compte_relie_par_le_nom(): void
    {
        $u = Utilisateur::factory()->serveur()->create(['nom' => 'moez']);
        DB::table('serveurs')->insert(['nom' => 'moez', 'type_employe' => 'serveur', 'type_acces' => 'permanent']);
        Reservation::factory()->le(today()->addDays(2)->toDateString())->create(['noms_maries' => 'Ali & Rim']);

        $this->actingAs($u)->get(route('serveur.accueil'))->assertOk()->assertSee("Chef d'équipe", false)->assertSee('Ali &amp; Rim', false);
    }
}
