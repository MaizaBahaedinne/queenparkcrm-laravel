<?php

namespace Tests\Feature\Crm;

use App\Livewire\Crm\FicheProspect;
use App\Livewire\Salles\FicheContrat;
use App\Models\Prospect;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Le numéro du prospect relie le client, ses pré-réservations, ses réservations et ses autres demandes ; le contrat renvoie au prospect. */
class DossierTelephoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_fiche_prospect_montre_tout_ce_qui_porte_son_numero(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['crm', 'salle', 'pre_reservation'])->create();
        $p = Prospect::create(['nom' => 'Trabelsi', 'prenom' => 'Ines', 'telephone' => '+216 22 123 456', 'statut' => 'contacte']);

        $contrat = Reservation::factory()->create(['telephone' => '22123456 (La mariée)', 'nom_client' => 'Trabelsi', 'prenom_client' => 'Ines', 'prix_total' => 12000]);
        $pre = Reservation::factory()->preContrat()->create(['telephone' => '99 000 000', 'telephone2' => '22 123 456']);
        $limo = Reservation::factory()->service('limousine')->create(['telephone' => '0021622123456']);
        $autreNumero = Reservation::factory()->create(['telephone' => '55 555 555']);
        $doublon = Prospect::create(['nom' => 'Trabelsi', 'prenom' => 'Sami', 'telephone' => '22123456', 'statut' => 'perdu']);

        $t = Livewire::actingAs($u)->test(FicheProspect::class, ['prospect' => $p])
            ->assertSee('Ce numéro chez Queen Park')
            ->assertSee('Déjà client')->assertSee('2 contrats')
            ->assertSee(['Pré-réservations (1)', 'Réservations (2)', 'Autres demandes de ce numéro (1)', 'Sami Trabelsi']);
        $ids = collect($t->instance()->dossier['pre'])->pluck('id')->merge(collect($t->instance()->dossier['reservations'])->pluck('id'))->all();
        sort($ids);
        $attendus = [$contrat->id, $pre->id, $limo->id];
        sort($attendus);
        $this->assertSame($attendus, $ids);
        $this->assertNotContains($autreNumero->id, $ids);
        unset($doublon);
    }

    public function test_numero_inconnu_et_pas_encore_client(): void
    {
        $u = Utilisateur::factory()->avecPermissions(['crm'])->create();
        $p = Prospect::create(['nom' => 'Ben Ali', 'telephone' => '12', 'statut' => 'nouveau']);
        Livewire::actingAs($u)->test(FicheProspect::class, ['prospect' => $p])->assertSee('Numéro non reconnu');

        $p->update(['telephone' => '98 765 432']);
        Livewire::actingAs($u)->test(FicheProspect::class, ['prospect' => $p->fresh()])->assertSee('Pas encore client.');
    }

    public function test_la_fiche_contrat_renvoie_au_prospect(): void
    {
        $contrat = Reservation::factory()->create(['telephone' => '22 123 456']);
        Prospect::create(['nom' => 'Trabelsi', 'prenom' => 'Ines', 'telephone' => '22123456', 'statut' => 'devis']);

        Livewire::actingAs(Utilisateur::factory()->avecPermissions(['salle', 'crm'])->create())->test(FicheContrat::class, ['reservation' => $contrat])
            ->assertSee('Prospect CRM')->assertSee('Ines Trabelsi');
        // sans l'accès CRM : pas de lien
        Livewire::actingAs(Utilisateur::factory()->avecPermissions(['salle'])->create())->test(FicheContrat::class, ['reservation' => $contrat])
            ->assertDontSee('Prospect CRM');
    }
}
