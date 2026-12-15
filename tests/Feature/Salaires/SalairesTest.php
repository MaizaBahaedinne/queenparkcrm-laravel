<?php

namespace Tests\Feature\Salaires;

use App\Livewire\Salaires\Liste;
use App\Models\Serveur;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SalairesTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(10, 30));
        $this->gerant = Utilisateur::factory()->avecPermissions(['comptabilite'])->create(['nom' => 'Sonia']);
    }

    private function salarie(array $attrs = []): Serveur
    {
        return Serveur::create($attrs + ['nom' => 'Amel', 'type_employe' => 'personnel', 'salaire' => 1000, 'avance' => 0, 'dernier_reset' => '2026-12']);
    }

    public function test_acces_et_liste_du_personnel_mensuel(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('salaires'))->assertForbidden();

        $this->salarie(['avance' => 250]);
        Serveur::create(['nom' => 'Serveur du soir', 'type_employe' => 'serveur']);
        $this->actingAs($this->gerant)->get(route('salaires'))->assertOk()
            ->assertSeeInOrder(['Cycle en cours', '06/12/2026', '05/01/2027'])
            ->assertSee('Amel')->assertDontSee('750,000')->assertSee('Afficher les montants')->assertDontSee('Serveur du soir');

        // 👁 À la demande : une ligne, puis tout
        $amel = Serveur::where('nom', 'Amel')->value('id');
        Livewire::actingAs($this->gerant)->test(Liste::class)
            ->assertDontSee('750,000')
            ->call('basculer', $amel)->assertSee('750,000')->assertSee('Montant caché') // les totaux restent cachés
            ->call('basculer', $amel)->assertDontSee('750,000')
            ->call('basculerTout')->assertSee('750,000')->assertDontSee('Montant caché')->assertSee('Cacher les montants')
            ->call('basculerTout')->assertDontSee('750,000');
    }

    public function test_les_avances_repartent_de_zero_a_chaque_cycle(): void
    {
        $ancien = $this->salarie(['avance' => 300, 'dernier_reset' => '2026-11', 'derniere_avance_note' => 'Ajouté par X']);
        $nul = $this->salarie(['nom' => 'Béchir', 'avance' => 100, 'dernier_reset' => null]);
        $courant = $this->salarie(['nom' => 'Chaima', 'avance' => 200]);

        Livewire::actingAs($this->gerant)->test(Liste::class)->assertSee('les avances sont remises à zéro');

        $this->assertSame(['0.000', '2026-12', ''], [(string) $ancien->fresh()->avance, $ancien->fresh()->dernier_reset, $ancien->fresh()->derniere_avance_note]);
        $this->assertSame('0.000', (string) $nul->fresh()->avance);
        $this->assertSame('200.000', (string) $courant->fresh()->avance);

        // Le 5 janvier, on est encore dans le cycle de décembre.
        $this->travelTo(now()->setDate(2027, 1, 5));
        session()->flush();
        Livewire::actingAs($this->gerant)->test(Liste::class)->assertDontSee('remises à zéro');
        $this->assertSame('200.000', (string) $courant->fresh()->avance);
    }

    public function test_ajouter_puis_corriger_une_avance(): void
    {
        $e = $this->salarie(['avance' => 100]);

        $t = Livewire::actingAs($this->gerant)->test(Liste::class)
            ->call('ouvrir', 'ajouter', $e->id)->set('montant', '0')->call('enregistrer')->assertHasErrors('montant')
            ->set('montant', 'abc')->call('enregistrer')->assertHasErrors('montant')
            ->set('montant', '150,5')->call('enregistrer')->assertHasNoErrors()->assertSet('action', null)
            ->assertSee('Total du mois : 250,500 TND');
        $e->refresh();
        $this->assertSame('250.500', (string) $e->avance);
        $this->assertSame('Ajouté par Sonia le 08/12/2026 à 10:30', $e->derniere_avance_note);

        $t->call('ouvrir', 'fixer', $e->id)->assertSet('montant', '250.5')
            ->set('montant', '-1')->call('enregistrer')->assertHasErrors('montant')
            ->set('montant', '1200')->call('enregistrer')->assertHasNoErrors()
            ->assertDontSee('Avance plus grande que le salaire')->call('basculer', $e->id)
            ->assertSee('Avance plus grande que le salaire');
        $e->refresh();
        $this->assertSame('1200.000', (string) $e->avance);
        $this->assertStringStartsWith('Modifié par Sonia', $e->derniere_avance_note);

        $t->call('ouvrir', 'fixer', $e->id)->set('montant', '0')->call('enregistrer')->assertHasNoErrors();
        $this->assertSame('0.000', (string) $e->fresh()->avance);
    }

    public function test_seul_le_personnel_mensuel_recoit_des_avances(): void
    {
        $serveur = Serveur::create(['nom' => 'Ali', 'type_employe' => 'serveur']);
        Livewire::actingAs($this->gerant)->test(Liste::class)->call('ouvrir', 'ajouter', $serveur->id)->assertNotFound();
    }

    public function test_recu_d_avance(): void
    {
        $sans = $this->salarie(['nom' => 'Sans Avance']);
        $e = $this->salarie(['nom' => 'Amel <b>', 'avance' => 400, 'derniere_avance_note' => 'Ajouté par Sonia le 08/12/2026 à 10:30']);

        $this->actingAs($this->gerant)->get(route('salaires.recu', $sans))->assertRedirect(route('salaires'))->assertSessionHas('erreur');
        $this->actingAs($this->gerant)->get(route('salaires.recu', $e))->assertOk()
            ->assertSee("REÇU D'AVANCE SUR SALAIRE", false)->assertSee('Amel &lt;b&gt;', false)
            ->assertSee('400,000 TND')->assertSee('600,000 TND')->assertSee('Ajouté par Sonia');

        $serveur = Serveur::create(['nom' => 'Ali', 'type_employe' => 'serveur', 'avance' => 50]);
        $this->actingAs($this->gerant)->get(route('salaires.recu', $serveur))->assertNotFound();
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('salaires.recu', $e))->assertForbidden();
    }
}
