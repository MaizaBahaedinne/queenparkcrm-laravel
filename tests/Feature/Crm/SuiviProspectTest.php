<?php

namespace Tests\Feature\Crm;

use App\Livewire\Crm\FicheProspect;
use App\Livewire\Crm\Prospects;
use App\Models\Prospect;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Parcours du prospect : agent en charge (direction), contacté, visite, devis envoyé, gagné, perdu — chacun avec son détail. */
class SuiviProspectTest extends TestCase
{
    use RefreshDatabase;

    private function prospect(array $attributs = []): Prospect
    {
        return Prospect::create($attributs + ['nom' => 'Trabelsi', 'prenom' => 'Ines', 'telephone' => '22 123 456', 'statut' => 'nouveau']);
    }

    public function test_seule_la_direction_designe_l_agent_en_charge(): void
    {
        $p = $this->prospect();
        $directeur = Utilisateur::factory()->avecPermissions(['crm'])->create(['role' => 'directeur', 'nom' => 'Karim']);
        $agent = Utilisateur::factory()->avecPermissions(['crm'])->create(['role' => 'admin', 'nom' => 'Sonia']);
        $sansCrm = Utilisateur::factory()->avecPermissions(['salle'])->create(['role' => 'admin', 'nom' => 'Hors Crm']);

        Livewire::actingAs($directeur)->test(FicheProspect::class, ['prospect' => $p])
            ->assertSee('Sonia')->assertDontSee('Hors Crm')
            ->set('agent', (string) $sansCrm->id)->assertHasErrors('agent')
            ->set('agent', (string) $agent->id)->assertHasNoErrors()->assertSee('Agent en charge : Sonia.');
        $this->assertSame($agent->id, (int) $p->fresh()->id_agent);

        // un agent voit qui est en charge, sans pouvoir changer
        Livewire::actingAs($agent)->test(FicheProspect::class, ['prospect' => $p])
            ->assertSee('Sonia')->assertDontSee('Choisir l')
            ->set('agent', '')->assertHasErrors('agent');
        $this->assertSame($agent->id, (int) $p->fresh()->id_agent);

        Livewire::actingAs($agent)->test(Prospects::class)->assertSee('Sonia');
    }

    public function test_chaque_etape_garde_son_detail(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['crm'])->create(['nom' => 'Sonia']);
        $p = $this->prospect();
        $t = Livewire::actingAs($u)->test(FicheProspect::class, ['prospect' => $p]);

        $t->call('statut', 'contacte')->call('confirmerEtape')->assertHasErrors('resultat')
            ->set('resultat', 'injoignable')->call('confirmerEtape')->assertHasNoErrors()->assertSee('Nouveau → Contacté (Non joignable)');
        $this->assertSame(['contacte', 'injoignable'], [$p->fresh()->statut, $p->fresh()->contact_resultat]);

        // même étape : le détail est mis à jour
        $t->call('statut', 'contacte')->assertSet('resultat', 'injoignable')->set('resultat', 'repondu')->call('confirmerEtape')->assertSee('Contacté : Joignable');
        $this->assertSame('repondu', $p->fresh()->contact_resultat);

        $jour = today()->addDays(4)->format('Y-m-d');
        $t->call('statut', 'visite')->call('confirmerEtape')->assertHasErrors('visite')
            ->set('visite', $jour.'T16:00')->call('confirmerEtape')->assertHasNoErrors();
        $p->refresh();
        $this->assertSame([$jour.' 16:00', $jour], [$p->date_visite->format('Y-m-d H:i'), $p->date_relance->toDateString()]);

        $t->call('statut', 'devis')->call('confirmerEtape')->assertHasErrors('canal')
            ->set('canal', 'email')->set('detail', '')->call('confirmerEtape')->assertHasErrors('detail')
            ->set('detail', 'Formule soirée, 300 invités, 12 000 DT')->call('confirmerEtape')->assertHasNoErrors()
            ->assertSee('Par e-mail')->assertSee('12 000 DT');
        $p->refresh();
        $this->assertSame(['devis', 'email', today()->toDateString()], [$p->statut, $p->devis_canal, $p->devis_envoye_le->toDateString()]);

        $t->call('statut', 'perdu')->set('motif', 'Autre')->call('confirmerEtape')->assertHasErrors('precision')
            ->set('precision', 'Mariage à l\'étranger')->call('confirmerEtape')->assertHasNoErrors();
        $this->assertSame(['perdu', 'Autre : Mariage à l\'étranger'], [$p->fresh()->statut, $p->fresh()->motif_perte]);
    }

    public function test_gagne_en_rattachant_ou_en_creant_la_reservation(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['crm', 'salle', 'pre_reservation'])->create();
        $p = $this->prospect(['statut' => 'devis']);
        $r = Reservation::factory()->create(['nom_client' => 'Trabelsi', 'prenom_client' => 'Ines']);
        $annule = Reservation::factory()->create(['nom_client' => 'Trabelsi', 'statut' => 'annule']);

        // le bouton Gagné ne passe pas sans réservation : il propose de la créer ou de la rattacher
        $t = Livewire::actingAs($u)->test(FicheProspect::class, ['prospect' => $p])
            ->call('statut', 'gagne')->assertSet('etapeOuverte', 'gagne')
            ->assertSee(['Créer le contrat', 'Créer la pré-réservation'])
            ->assertSee(route('salles.nouveau', ['type' => 'contrat', 'prospect' => $p->id, 'gagne' => 1]));
        $this->assertSame('devis', $p->fresh()->statut);

        $t->set('rechercheReservation', 'trabel')->assertSee('N° '.($r->fresh()->numero ?: $r->id))
            ->call('rattacher', $annule->id)->assertHasErrors('rechercheReservation')
            ->call('rattacher', $r->id)->assertHasNoErrors()->assertSet('etapeOuverte', null);
        $this->assertSame(['gagne', $r->id], [$p->fresh()->statut, (int) $p->fresh()->id_reservation]);
    }
}
