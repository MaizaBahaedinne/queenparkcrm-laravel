<?php

namespace Tests\Feature\Crm;

use App\Livewire\Barre\Notifications;
use App\Livewire\Crm\FicheProspect;
use App\Livewire\Crm\Prospects;
use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\PackPhoto;
use App\Models\Prospect;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Crm\ProspectsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProspectsTest extends TestCase
{
    use RefreshDatabase;

    private function prospect(array $attributs = []): Prospect
    {
        return Prospect::create($attributs + ['nom' => 'Trabelsi', 'prenom' => 'Ines', 'telephone' => '22 123 456', 'statut' => 'nouveau']);
    }

    public function test_acces_avec_la_permission_crm(): void
    {
        $p = $this->prospect();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->get(route('crm.prospects'))->assertForbidden();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->get(route('crm.prospects.fiche', $p))->assertForbidden();
        $this->actingAs(Utilisateur::factory()->avecPermissions(['crm'])->create())->get(route('crm.prospects'))->assertOk()->assertSee('Ines Trabelsi');
    }

    public function test_ajouter_un_prospect_puis_filtrer_et_chercher(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['crm'])->create(['nom' => 'Sonia']);
        $salle = Salle::factory()->create(['nom' => 'Soltana']);

        Livewire::actingAs($u)->test(Prospects::class)
            ->call('nouveau')->assertSet('formulaireOuvert', true)
            ->set('f.nom', '')->set('f.telephone', '12')->call('enregistrer')->assertHasErrors(['f.nom', 'f.telephone'])
            ->set('f.nom', 'Ben Salah')->set('f.prenom', 'Karim')->set('f.telephone', '98 765 432')->set('f.source', 'Facebook')
            ->set('f.wilaya', 'Sfax')->set('f.date_souhaitee', today()->addMonths(3)->toDateString())->set('f.id_salle', (string) $salle->id)
            ->set('f.nombre_invites', '250')->set('f.budget', '9 500,5')
            ->call('enregistrer')->assertHasNoErrors()->assertRedirect();

        $p = Prospect::where('nom', 'Ben Salah')->sole();
        $this->assertSame(['nouveau', 'Sonia', 250, '9500.500', 'Soltana'], [$p->statut, $p->cree_par, $p->nombre_invites, $p->budget, $p->salle->nom]);
        $this->assertSame(today()->addDays(2)->toDateString(), $p->date_relance->toDateString());
        $this->assertDatabaseHas('prospects_echanges', ['id_prospect' => $p->id, 'par' => 'Sonia']);

        $this->prospect(['nom' => 'Abandon', 'statut' => 'perdu']);
        $this->prospect(['nom' => 'Retard', 'date_relance' => today()->subDay()->toDateString()]);
        $this->prospect(['nom' => 'Deja Contacte', 'statut' => 'contacte']);
        Livewire::actingAs($u)->test(Prospects::class)
            ->assertSet('filtre', 'nouveau')->assertSee('Ben Salah')->assertDontSee('Abandon')->assertDontSee('Deja Contacte')->assertSee('en retard')
            ->set('filtre', 'a_relancer')->assertSee('Retard')->assertDontSee('Ben Salah')
            ->set('filtre', 'tous')->assertSee('Abandon')
            ->set('recherche', '98765')->assertSee('Ben Salah')->assertDontSee('Retard');
    }

    public function test_echanges_statuts_et_perte(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['crm'])->create(['nom' => 'Sonia']);
        $p = $this->prospect();

        $t = Livewire::actingAs($u)->test(FicheProspect::class, ['prospect' => $p])
            ->set('typeEchange', 'appel')->set('texteEchange', 'Intéressée par juin, rappeler après visite')
            ->set('relance', today()->addDays(5)->toDateString())->call('ajouterEchange')->assertHasNoErrors()
            ->assertSee('Intéressée par juin');
        $p->refresh();
        $this->assertSame(['contacte', today()->addDays(5)->toDateString()], [$p->statut, $p->date_relance->toDateString()]); // nouveau → contacté

        $t->set('relance', today()->subDay()->toDateString())->set('texteEchange', 'x')->call('ajouterEchange')->assertHasErrors('relance');
        $t->call('statut', 'visite')->assertSet('etapeOuverte', 'visite')->set('visite', today()->addDays(3)->format('Y-m-d').'T15:30')
            ->call('confirmerEtape')->assertHasNoErrors()->assertSee('Contacté → Visite prévue');
        $t->call('statut', 'perdu')->assertSet('etapeOuverte', 'perdu')->call('confirmerEtape')->assertHasErrors('motif')
            ->set('motif', 'Prix trop élevé')->call('confirmerEtape')->assertHasNoErrors()->assertSet('etapeOuverte', null);
        $p->refresh();
        $this->assertSame(['perdu', 'Prix trop élevé', null], [$p->statut, $p->motif_perte, $p->date_relance]);
        $t->call('statut', 'inconnu')->assertStatus(400);
    }

    public function test_devis_preremplit_la_pre_reservation_et_gagne_au_contrat(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['crm', 'salle', 'pre_reservation'])->create();
        $p = $this->prospect(['wilaya' => 'Sfax', 'source' => 'Instagram', 'nombre_invites' => 300, 'type_evenement' => 'Mariage', 'date_souhaitee' => today()->addMonths(2)->toDateString()]);

        $this->actingAs($u)->get(route('crm.prospects.fiche', $p))->assertOk()->assertSee('Créer la pré-réservation (devis)')
            ->assertSee(route('salles.nouveau', ['type' => 'pre_contrat', 'date' => today()->addMonths(2)->toDateString(), 'prospect' => $p->id]));
        $this->actingAs($u)->get(route('salles.nouveau', ['type' => 'pre_contrat', 'prospect' => $p->id]))->assertOk()
            ->assertSee('Devis pour le prospect')->assertSee('Ines Trabelsi');

        // La pré-réservation créée est reliée au prospect → « devis envoyé »
        $r = Reservation::factory()->preContrat()->create();
        app(ProspectsService::class)->lierReservation($p, $r, $u);
        $this->assertSame(['devis', $r->id], [$p->fresh()->statut, $p->fresh()->id_reservation]);

        // Devenue un contrat : le prospect est « gagné » à la prochaine ouverture
        $r->update(['type_contrat' => 'contrat']);
        Livewire::actingAs($u)->test(FicheProspect::class, ['prospect' => $p])->assertSee('Contrat signé');
        $this->assertSame('gagne', $p->fresh()->statut);

        // Sans le droit CRM, ?prospect= est ignoré
        $salle = Utilisateur::factory()->avecPermissions(['salle'])->create();
        $this->actingAs($salle)->get(route('salles.nouveau', ['type' => 'pre_contrat', 'prospect' => $p->id]))->assertOk()->assertDontSee('Devis pour le prospect');
    }

    public function test_relances_dans_la_cloche(): void
    {
        $this->prospect(['nom' => 'Relance', 'date_relance' => today()->toDateString()]);
        $this->prospect(['nom' => 'Plus tard', 'date_relance' => today()->addDays(3)->toDateString()]);
        $this->prospect(['nom' => 'Gagne', 'statut' => 'gagne', 'date_relance' => today()->toDateString()]);

        Livewire::actingAs(Utilisateur::factory()->avecPermissions(['crm'])->create())->test(Notifications::class)->set('onglet', 'a_faire')
            ->assertSee('Prospects à relancer')->assertSee('Ines Relance')->assertDontSee('Plus tard')->assertDontSee('Ines Gagne')
            ->assertViewHas('totalAFaire', 1);
    }

    public function test_pastille_du_menu_pour_les_prospects_en_attente(): void
    {
        $this->prospect(['nom' => 'Nouveau']); // nouveau, à contacter
        $this->prospect(['nom' => 'Relance', 'statut' => 'contacte', 'date_relance' => today()->subDay()->toDateString()]);
        $this->prospect(['nom' => 'Les deux', 'date_relance' => today()->toDateString()]); // compté une seule fois
        $this->prospect(['nom' => 'Plus tard', 'statut' => 'contacte', 'date_relance' => today()->addDays(3)->toDateString()]);
        $this->prospect(['nom' => 'Gagne', 'statut' => 'gagne', 'date_relance' => today()->toDateString()]);

        $crm = Utilisateur::factory()->avecPermissions(['crm', 'dashboard'])->create();
        $this->actingAs($crm)->get(route('crm.prospects'))->assertOk()
            ->assertSee('title="2 nouveaux à contacter">2</span>', false)
            ->assertSee('en attente', false);

        Prospect::query()->update(['statut' => 'perdu']);
        $this->actingAs($crm)->get(route('crm.prospects'))->assertOk()->assertDontSee('à contacter')->assertDontSee('en attente');
        // sans le module CRM, pas de pastille
        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->get(route('salles'))->assertDontSee('à contacter');
    }

    public function test_pastille_rouge_des_contrats_pas_soldes_par_service(): void
    {
        $salle = Salle::factory()->create();
        $dans = fn (int $j) => today()->addDays($j)->toDateString();
        Reservation::factory()->create(['service_id' => $salle->id, 'date_reservation' => $dans(10), 'prix_total' => 9000, 'avance' => 2000]);
        Reservation::factory()->create(['service_id' => $salle->id, 'date_reservation' => $dans(20), 'prix_total' => 9000, 'avance' => 2000]);
        Reservation::factory()->create(['service_id' => $salle->id, 'date_reservation' => $dans(12), 'prix_total' => 9000, 'avance' => 9000]); // soldé
        Reservation::factory()->create(['service_id' => $salle->id, 'date_reservation' => $dans(60), 'prix_total' => 9000, 'avance' => 0]); // plus tard
        Reservation::factory()->annulee()->create(['service_id' => $salle->id, 'date_reservation' => $dans(5), 'prix_total' => 9000, 'avance' => 0]);
        Reservation::factory()->preContrat($dans(3))->create(['service_id' => $salle->id, 'date_reservation' => $dans(8), 'prix_total' => 9000, 'avance' => 0]);
        Reservation::factory()->create(['type_service' => 'limousine', 'service_id' => null, 'date_reservation' => $dans(4), 'prix_total' => 800, 'avance' => 100]);

        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle', 'limousine'])->create())->get(route('salles'))->assertOk()
            ->assertSee('title="2 contrats pas soldés (fête dans moins de 30 jours)">2</span>', false)
            ->assertSee('title="1 contrat pas soldé (fête dans moins de 30 jours)">1</span>', false);
        // seulement les services que l'on voit
        $this->actingAs(Utilisateur::factory()->avecPermissions(['limousine', 'dashboard'])->create())->get(route('limousine'))->assertOk()
            ->assertDontSee('2 contrats pas soldés')->assertSee('1 contrat pas soldé');
        // un partenaire (limousine seule) ne voit pas les paiements
        $this->actingAs(Utilisateur::factory()->avecPermissions(['limousine'])->create())->get(route('limousine'))->assertOk()->assertDontSee('pas soldé');
    }

    public function test_estimation_des_couts_d_apres_la_demande(): void
    {
        $salle = Salle::factory()->create(['nom' => 'Farhet el Amor']);
        $date = today()->addMonths(3)->toDateString();
        $saison = \DB::table('tarif_saisons')->insertGetId(['nom' => 'Haute saison', 'couleur' => 'rouge']);
        \DB::table('tarif_periodes')->insert(['id_saison' => $saison, 'date_debut' => $date, 'date_fin' => $date]);
        $soiree = (int) \DB::table('tarif_formules')->where('nom', 'Soirée')->value('id');
        $reception = (int) \DB::table('tarif_formules')->where('nom', 'Réception')->value('id');
        $ligne = \DB::table('tarif_lignes')->insertGetId(['id_saison' => $saison, 'id_formule' => $soiree, 'prix' => 7000, 'options' => json_encode(['Cuisine' => 500])]);
        \DB::table('tarif_ligne_salle')->insert(['id_ligne' => $ligne, 'id_salle' => $salle->id]);
        $artiste = Artiste::create(['nom_artiste' => 'Hamza DJ', 'type' => 'dj', 'prix' => 1200]);
        $pack = PackPhoto::create(['nom_pack' => 'Pack Gold', 'prix' => 1800]);

        // Demande venue du simulateur du site
        $p = $this->prospect(['id_salle' => $salle->id, 'date_souhaitee' => $date, 'budget' => 12000, 'notes' => implode("\n", [
            'Moments : Soirée (21h – minuit)', 'Troupe musicale : oui', 'Artistes souhaités : Hamza DJ', 'Photographe : oui (Pack Gold)', 'Limousine : oui',
        ])]);
        $crm = Utilisateur::factory()->avecPermissions(['crm', 'dashboard'])->create();
        $t = Livewire::actingAs($crm)->test(FicheProspect::class, ['prospect' => $p])
            ->assertSet('estimation.formules', [(string) $soiree])->assertSet('estimation.musiciens', '6')
            ->assertSet('estimation.artistes', [(string) $artiste->id])->assertSet('estimation.pack', (string) $pack->id)->assertSet('estimation.limousine', '0')
            ->assertSee('Estimation des coûts')->assertSee('Haute saison')->assertSee('Prix selon le trajet');
        // 7000 + 2000 (6 musiciens) + 1200 + 1800 (limousine à préciser)
        $this->assertSame([12000.0, 1], [$t->instance()->calcul['total'], $t->instance()->calcul['manquants']]);

        // Cuisine, réception sans prix, limousine 600, ligne libre, remise
        $t->set('estimation.options', ['Cuisine'])->set('estimation.formules', [(string) $reception, (string) $soiree])
            ->set('estimation.limousine', '600')->call('ajouterLigne')->set('estimation.lignes.0', ['libelle' => 'Décoration', 'montant' => '300'])
            ->set('estimation.remise', '400')->assertSet('estimationModifiee', true);
        $c = $t->instance()->calcul;
        $this->assertSame([13000.0, 1], [$c['total'], $c['manquants']]); // 7000+500+2000+1200+1800+600+300-400 ; réception à préciser
        $this->assertStringContainsString('Total estimé : 13', $t->instance()->texteEstimation());

        $t->call('enregistrerEstimation')->assertHasNoErrors()->assertSet('estimationModifiee', false);
        $this->assertSame('600', $p->fresh()->estimation['limousine']);
        // rechargée telle quelle
        Livewire::actingAs($crm)->test(FicheProspect::class, ['prospect' => $p->fresh()])->assertSet('estimation.remise', '400')->assertSee('dépasse de');

        // valeurs refusées
        $t->set('estimation.musiciens', '99')->set('estimation.remise', '-5')->call('enregistrerEstimation')->assertHasErrors(['estimation.musiciens', 'estimation.remise']);
        // lecture seule : pas d'enregistrement
        $lecteur = Utilisateur::factory()->avecPermissions(['crm', 'dashboard'])->create();
        $page = Livewire::actingAs($lecteur)->test(FicheProspect::class, ['prospect' => $p]);
        config(["queenpark.types_comptes.{$lecteur->role}.lecture_seule" => true]);
        $page->call('enregistrerEstimation')->assertForbidden();
    }

    public function test_estimation_chanteurs_et_artistes_choisis_sur_photo_par_ordre_alphabetique(): void
    {
        $zahra = Chanteur::create(['nom_chanteur' => 'zahra fares', 'prix' => 400, 'photo' => 'chanteur_1_abc.jpg']);
        $adel = Chanteur::create(['nom_chanteur' => 'adel tlili', 'prix' => 300]);
        Artiste::create(['nom_artiste' => 'Saif Echem', 'type' => 'violon', 'prix' => 900]);
        Artiste::create(['nom_artiste' => 'Amine DJ', 'type' => 'dj', 'prix' => 800]);
        $crm = Utilisateur::factory()->avecPermissions(['crm', 'dashboard'])->create();
        $t = Livewire::actingAs($crm)->test(FicheProspect::class, ['prospect' => $this->prospect()]);

        // artistes en vignettes, par ordre alphabétique ; pas de chanteurs sans troupe
        $t->assertSeeInOrder(['Amine DJ', 'Saif Echem'])->assertDontSee('Chanteurs de la troupe');
        $t->set('estimation.musiciens', '6')->assertSeeInOrder(['Chanteurs de la troupe', 'Adel Tlili', 'Zahra Fares'])
            ->assertSee('uploads/artistes/chanteur_1_abc.jpg')->assertSee('AT'); // photo, ou initiales sans photo

        // le prix des chanteurs s'ajoute à celui des musiciens
        $avant = $t->instance()->calcul['total'];
        $t->set('estimation.chanteurs', [(string) $zahra->id, (string) $adel->id]);
        $this->assertSame($avant + 700, $t->instance()->calcul['total']);
        $this->assertStringContainsString('Chanteur · Zahra Fares', $t->instance()->texteEstimation());

        // sans troupe : les chanteurs ne comptent plus et ne sont pas gardés
        $t->set('estimation.musiciens', '')->call('enregistrerEstimation')->assertHasNoErrors()->assertSet('estimation.chanteurs', []);
        $this->assertStringNotContainsString('Chanteur ·', $t->instance()->texteEstimation());
        $t->set('estimation.musiciens', '6')->set('estimation.chanteurs', ['999'])->call('enregistrerEstimation')->assertHasErrors('estimation.chanteurs.0');
    }
}
