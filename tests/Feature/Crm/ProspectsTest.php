<?php

namespace Tests\Feature\Crm;

use App\Livewire\Barre\Notifications;
use App\Livewire\Crm\FicheProspect;
use App\Livewire\Crm\Prospects;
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
        Livewire::actingAs($u)->test(Prospects::class)
            ->assertSee('Ben Salah')->assertDontSee('Abandon')->assertSee('en retard')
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
        $t->call('statut', 'visite')->assertSee('Contacté → Visite prévue');
        $t->call('statut', 'perdu')->assertSet('perteOuverte', true)->call('confirmerPerte')->assertHasErrors('motif')
            ->set('motif', 'Prix trop élevé')->call('confirmerPerte')->assertHasNoErrors();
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
            ->assertSee('title="2 nouveaux à contacter · 2 à relancer">3</span>', false)
            ->assertSee('en attente', false);

        Prospect::query()->update(['statut' => 'perdu']);
        $this->actingAs($crm)->get(route('crm.prospects'))->assertOk()->assertDontSee('à contacter')->assertDontSee('en attente');
        // sans le module CRM, pas de pastille
        $this->actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->get(route('salles'))->assertDontSee('à contacter');
    }
}
