<?php

namespace Tests\Feature;

use App\Livewire\Partenaire\Espace;
use App\Livewire\Partenaire\Programme;
use App\Livewire\Serveur\Accueil;
use App\Livewire\Serveur\Equipe;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\EspaceServeur\EspaceServeurService;
use App\Services\JourJ\JourJService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** Espaces des services : événement du jour, chanteurs, chiffres du chef d'équipe et son affectation d'office. */
class EspacesServicesTest extends TestCase
{
    use RefreshDatabase;

    private function serveur(string $nom, string $acces = 'affecte'): array
    {
        $u = Utilisateur::factory()->serveur()->create(['nom' => $nom]);
        $id = DB::table('serveurs')->insertGetId(['nom' => $nom, 'type_employe' => 'serveur', 'type_acces' => $acces, 'id_utilisateur' => $u->id]);

        return [$u, $id];
    }

    public function test_l_evenement_du_jour_est_toujours_en_haut(): void
    {
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create(['nom' => 'zaza']);
        Reservation::factory()->service('troupe')->le(today()->addDays(4)->toDateString())->create(['noms_maries' => 'Rim & Sami']);

        Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])
            ->assertSee('Événement du jour')->assertSee("Pas d'événement aujourd'hui", false)->assertSee('prochain')->assertSee('Rim &amp; Sami', false)->assertSee('Début dans')->assertSee('jours');

        Reservation::factory()->service('troupe')->le(today()->toDateString())->create(['noms_maries' => 'Amel & Karim']);
        $t = Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])
            ->assertSee('Amel &amp; Karim', false)->assertDontSee("Pas d'événement aujourd'hui", false);
        // le planning « À venir » commence demain
        $this->assertSame(['Rim & Sami'], $t->instance()->fetes->pluck('noms_maries')->all());
    }

    public function test_la_troupe_voit_chanteurs_prix_et_packs_sur_une_page_separee(): void
    {
        DB::table('chanteurs')->insert([['nom_chanteur' => 'Zahra Lahmedi', 'prix' => 900, 'ordre' => 1], ['nom_chanteur' => 'Adel Ben Ali', 'prix' => 1200, 'ordre' => 2]]);
        DB::table('tarifs_musiciens')->insert([['nombre' => 8, 'prix' => 2550], ['nombre' => 6, 'prix' => 1900]]);
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create();

        // l'espace : un lien vers la page, plus la bande des chanteurs
        Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])
            ->assertSee('Chanteurs, prix et packs')->assertSee(route('partenaire.catalogue'), false)->assertDontSee('Les chanteurs');
        $this->actingAs($troupe)->get(route('partenaire.catalogue'))->assertOk()
            ->assertSeeInOrder(['Zahra Lahmedi', '900 DT', 'Adel Ben Ali', '1 200 DT'])
            ->assertSeeInOrder(['Les packs proposés', '6', '1 900 DT', '8', '2 550 DT']);

        $limousine = Utilisateur::factory()->avecPermissions('limousine')->create();
        Livewire::actingAs($limousine)->test(Espace::class, ['service' => 'limousine'])->assertDontSee('Chanteurs, prix et packs');
        $this->actingAs($limousine)->get(route('partenaire.catalogue'))->assertForbidden();
    }

    public function test_la_troupe_organise_le_programme_de_scene(): void
    {
        $contrat = Reservation::factory()->le(today()->addDays(2)->toDateString())->create(['noms_maries' => 'Ali & Rim', 'type_evenement' => 'Fiançailles']);
        $r = Reservation::factory()->service('troupe', $contrat)->le(today()->addDays(2)->toDateString())
            ->create(['noms_maries' => 'Ali & Rim', 'type_evenement' => null, 'heure_debut' => '20:30:00', 'heure_fin' => '23:00:00', 'options_choisies' => json_encode(['chanteurs' => ['Zahra', 'Adel']])]);
        $extra = Reservation::factory()->service('prestation', $contrat)->le(today()->addDays(2)->toDateString())->create(['options_choisies' => json_encode(['artiste' => 'Hatem'])]);
        $troupe = Utilisateur::factory()->avecPermissions('troupe')->create();

        // proposition : entrée 45, Zahra 45, pause 15, Adel 45, pause 15, extra Hatem 45, clôture 15 — à partir de 20:30
        $t = Livewire::actingAs($troupe)->test(Programme::class)->call('ouvrir', $r->id)
            ->assertSet('debut', '20:30')->assertSee('Programme de scène')->assertSee('Ali &amp; Rim', false)
            ->assertSee(['À placer', 'Chanteurs de la soirée', 'Moments de la soirée', 'Planning de la soirée']);
        $this->assertSame(['entree', 'chanteur', 'pause', 'chanteur', 'pause', 'extra', 'cloture'], array_column($t->get('lignes'), 'type'));
        $this->assertSame(['', 'Zahra', '', 'Adel', '', 'Hatem', ''], array_column($t->get('lignes'), 'nom'));
        $this->assertSame([45, 45, 15, 45, 15, 45, 15], array_column($t->get('lignes'), 'duree'));
        $t->assertSee('après la fin de la soirée'); // 20:30 + 225 min = 00:15 > 23:00

        // glisser-déposer : un chanteur de la liste déposé en 2e position, puis l'extra remonté juste après l'entrée
        $t->call('placer', 'P:chanteur|Nadia', 1);
        $this->assertSame(['entree', 'Nadia'], [$t->get('lignes.0.type'), $t->get('lignes.1.nom')]);
        $t->call('retirer', 1)->call('placer', 'L5', 1)->call('duree', 1, -1);
        $this->assertSame(['entree', 'extra', 'chanteur', 'pause', 'chanteur', 'pause', 'cloture'], array_column($t->get('lignes'), 'type'));

        // un chanteur sans nom est refusé, puis enregistré
        $t->call('ajouter', 'chanteur')->call('enregistrer')->assertHasErrors('lignes');
        $t->call('retirer', 7)->call('enregistrer')->assertHasNoErrors()->assertDispatched('programme-enregistre');
        $lignes = DB::table('programmes_scene')->where('id_reservation', $r->id)->orderBy('ordre')->get();
        $this->assertSame(['20:30:00', '21:15:00', '21:55:00', '22:40:00', '22:55:00', '23:40:00', '23:55:00'], $lignes->pluck('heure_debut')->all());
        $this->assertSame([45, 40, 45, 15, 45, 15, 15], $lignes->pluck('duree')->map(fn ($v) => (int) $v)->all());
        $this->assertNull($lignes->first()->nom);

        // la carte montre le programme heure par heure ; l'événement montre son type
        Livewire::actingAs($troupe)->test(Espace::class, ['service' => 'troupe'])
            ->assertSee('Modifier le programme de scène')
            ->assertSeeInOrder(['20:30', 'Entrée', '21:15', 'Hatem', '21:55', 'Zahra', '22:40', 'Pause technique', '23:55', 'Clôture'])->assertSee('Fiançailles');

        // réouvrir : on retrouve le programme enregistré
        Livewire::actingAs($troupe)->test(Programme::class)->call('ouvrir', $r->id)->assertSet('debut', '20:30')->assertSet('lignes.1.duree', 40);

        // un autre service n'y a pas accès
        Livewire::actingAs(Utilisateur::factory()->avecPermissions('limousine')->create())->test(Programme::class)->call('ouvrir', $r->id)->assertForbidden();
        unset($extra);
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

    public function test_le_chef_d_equipe_est_toujours_affecte_aux_soirees_de_salle(): void
    {
        [$chef, $idChef] = $this->serveur('moez', 'permanent');
        [, $idKarim] = $this->serveur('karim');
        [$sonia, $idSonia] = $this->serveur('sonia');
        $r = Reservation::factory()->le(today()->addDays(2)->toDateString())->create(['noms_maries' => 'Ali & Rim']);
        $jourJ = app(JourJService::class);

        // sans rien choisir, le chef est dans l'équipe ; la soirée reste « sans équipe »
        $this->assertSame([$idChef], $jourJ->equipe($r)->pluck('id')->map(fn ($v) => (int) $v)->all());
        $this->assertTrue($jourJ->equipe($r)->first()->est_chef);
        $this->assertSame(1, app(EspaceServeurService::class)->statistiquesEquipe()['sans_equipe']);

        // le chef choisit sonia (en décochant tout le reste) : il reste affecté, sans notification pour lui
        Livewire::actingAs($chef)->test(Accueil::class)->call('ouvrirEquipe', $r->id)->set('choisis', [(string) $idSonia])->call('enregistrerEquipe');
        $ids = DB::table('reservation_serveurs')->where('id_reservation', $r->id)->orderBy('id_serveur')->pluck('id_serveur')->map(fn ($v) => (int) $v)->all();
        $this->assertSame([$idChef, $idSonia], $ids);
        $this->assertSame(0, app(EspaceServeurService::class)->statistiquesEquipe()['sans_equipe']);
        $this->assertDatabaseMissing('notifications_activite', ['id_utilisateur' => $chef->id, 'type' => 'affectation']);
        $this->assertDatabaseHas('notifications_activite', ['id_utilisateur' => $sonia->id, 'type' => 'affectation']);

        // la carte de sonia montre le chef dans l'équipe
        $this->actingAs($chef)->get(route('serveur.accueil'))->assertOk()->assertSee('toujours présent', false)->assertDontSee('Équipe non choisie');

        // le chef compte sur toutes les soirées de salle passées
        Reservation::factory()->le(today()->toDateString())->create();
        $classement = app(EspaceServeurService::class)->statistiquesEquipe()['classement'];
        $this->assertSame(1, $classement->firstWhere('nom', 'moez')->mois);
        $this->assertSame(0, $classement->firstWhere('nom', 'karim')->mois);
    }

    public function test_les_notes_importantes_sont_en_haut_de_l_accueil_de_chaque_service(): void
    {
        $jour = today()->addDays(3)->toDateString();
        $contrat = Reservation::factory()->le($jour)->create(['noms_maries' => 'Sami & Rim']);
        $troupe = Reservation::factory()->service('troupe', $contrat)->le($jour)->create(['noms_maries' => 'Sami & Rim']);
        Reservation::factory()->service('limousine', $contrat)->le($jour)->create(['noms_maries' => 'Sami & Rim']);
        $loin = Reservation::factory()->service('troupe')->le(today()->addDays(90)->toDateString())->create(['noms_maries' => 'Loin & Tard']);
        $note = fn (Reservation $r, string $texte, string $services, array $plus = []) => MessageClient::create($plus + ['id_reservation' => $r->id, 'message' => $texte,
            'auteur' => 'client', 'lu' => true, 'important' => true, 'services' => $services, 'date_message' => now()]);
        $note($contrat, 'Chanson Lamouni', 'troupe', ['note_rappel' => 'Entrée des mariés']);
        $note($contrat, 'Bougies sur les tables', 'salle');
        $note($troupe, 'Micro sans fil', 'troupe', ['date_regle' => now(), 'regle_par' => 'admin']);
        $note($loin, 'Trop loin', 'troupe');

        // troupe : ses notes, en haut ; pas celles de la salle, ni les réglées, ni au-delà de 60 jours
        $this->actingAs(Utilisateur::factory()->avecPermissions('troupe')->create())->get(route('partenaire.espace', 'troupe'))->assertOk()
            ->assertSeeInOrder(['Notes importantes', 'Sami &amp; Rim', 'Entrée des mariés', 'Chanson Lamouni', 'Événement du jour'], false)
            ->assertSee(route('partenaire.espace', ['service' => 'troupe', 'date' => $jour]), false)
            ->assertDontSee('Bougies sur les tables');
        $bloc = Str::between($this->get(route('partenaire.espace', 'troupe'))->getContent(), 'id="titre-notes-importantes"', '</section>');
        $this->assertStringContainsString('Chanson Lamouni', $bloc);
        $this->assertStringNotContainsString('Micro sans fil', $bloc); // déjà réglée (« C'est bon »)
        $this->assertStringNotContainsString('Trop loin', $bloc); // au-delà de 60 jours

        // limousine : rien pour elle
        $this->actingAs(Utilisateur::factory()->avecPermissions('limousine')->create())->get(route('partenaire.espace', 'limousine'))->assertOk()
            ->assertSee('Aucune note importante')->assertDontSee('Chanson Lamouni');

        // serveurs : le chef voit les notes de la salle ; un serveur seulement pour ses soirées
        [$chef] = $this->serveur('moez', 'permanent');
        $this->actingAs($chef)->get(route('serveur.accueil'))->assertOk()
            ->assertSeeInOrder(['Notes importantes', 'Bougies sur les tables', 'Événement du jour'])->assertDontSee('Chanson Lamouni');
        [$karim, $idKarim] = $this->serveur('karim');
        $this->actingAs($karim)->get(route('serveur.accueil'))->assertOk()->assertDontSee('Bougies sur les tables');
        DB::table('reservation_serveurs')->insert(['id_reservation' => $contrat->id, 'id_serveur' => $idKarim]);
        $this->actingAs($karim)->get(route('serveur.accueil'))->assertOk()->assertSee('Bougies sur les tables');
    }
}
