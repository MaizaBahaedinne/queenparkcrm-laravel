<?php

namespace Tests\Feature\Lieux;

use App\Livewire\Lieux\Page;
use App\Livewire\Limousine\Nouvelle;
use App\Models\LieuSauvegarde;
use App\Models\Utilisateur;
use App\Services\Lieux\LieuxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LieuxTest extends TestCase
{
    use RefreshDatabase;

    private function gestionnaire(): Utilisateur
    {
        return Utilisateur::factory()->avecPermissions(['dashboard', 'lieux'])->create();
    }

    private function lieu(array $d = []): LieuSauvegarde
    {
        return LieuSauvegarde::forceCreate($d + ['nom_lieu' => 'Salon Lina', 'type' => 'coiffeur', 'ville' => 'Ennasr', 'gouvernorat' => 'Ariana',
            'latitude' => 36.86, 'longitude' => 10.16, 'utilisations' => 0, 'archive' => false]);
    }

    public function test_acces_avec_la_permission(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions(['dashboard', 'salle'])->create())->get(route('lieux'))->assertForbidden();
        $this->lieu();
        $this->actingAs($this->gestionnaire())->get(route('lieux'))->assertOk()->assertSee('Salon Lina')->assertSee('Ajouter un lieu');
    }

    public function test_ajouter_modifier_et_refuser_une_maison(): void
    {
        $t = Livewire::actingAs($this->gestionnaire())->test(Page::class)
            ->call('ouvrir')->set('nom_lieu', 'Hôtel Laico')->set('type', 'hotel')->call('enregistrer')->assertHasErrors('coords')
            ->call('placerSurCarte', 'lieu', 'Avenue Mohamed V, Tunis', '36.8065,10.1815')
            ->set('gouvernorat', 'Tunis')->call('enregistrer')->assertHasNoErrors()->assertSee('« Hôtel Laico » ajouté');
        $l = LieuSauvegarde::where('nom_lieu', 'Hôtel Laico')->firstOrFail();
        $this->assertSame(['hotel', 'Avenue Mohamed V, Tunis', 'Tunis', 36.8065], [$l->type, $l->adresse, $l->gouvernorat, $l->latitude]);

        // la maison d'un client n'est pas un type proposé
        $t->call('ouvrir')->set('nom_lieu', 'Chez les Ben Ali')->set('type', 'maison_marie')->set('coords', '36.80,10.18')
            ->call('enregistrer')->assertHasErrors('type');
        // doublon de nom
        $t->set('nom_lieu', 'hôtel laico ')->set('type', 'hotel')->call('enregistrer')->assertHasErrors('nom_lieu');
        $this->assertSame(1, LieuSauvegarde::count());
    }

    public function test_fusion_archive_et_suppression(): void
    {
        $garde = $this->lieu(['utilisations' => 5, 'telephone' => null]);
        $doublon = $this->lieu(['nom_lieu' => 'salon lina ennasr', 'utilisations' => 3, 'telephone' => '22 000 000', 'note' => 'Parking derrière']);

        $t = Livewire::actingAs($this->gestionnaire())->test(Page::class)
            ->call('ouvrirFusion', $doublon->id)->set('fusionVers', (string) $garde->id)->call('fusionner')->assertHasNoErrors();
        $garde->refresh();
        $this->assertSame([8, '22 000 000', 'Parking derrière'], [$garde->utilisations, $garde->telephone, $garde->note]);
        $this->assertNull(LieuSauvegarde::find($doublon->id));

        try {
            Livewire::actingAs($this->gestionnaire())->test(Page::class)->call('supprimer', $garde->id); // pas archivé : refusé
        } catch (\Throwable) {
        }
        $this->assertNotNull($garde->fresh());
        $t->call('archiver', $garde->id);
        $this->assertTrue($garde->fresh()->archive);
        $this->assertSame(0, LieuSauvegarde::proposes()->count());
        $t->call('supprimer', $garde->id);
        $this->assertSame(0, LieuSauvegarde::count());
    }

    public function test_dans_le_trajet_lieu_propose_et_maison_jamais_gardee(): void
    {
        $this->lieu(['nom_lieu' => 'Salon Lina', 'utilisations' => 2]);
        $u = Utilisateur::factory()->avecPermissions(['limousine', 'dashboard'])->create(['role' => 'admin']);

        $t = Livewire::actingAs($u)->test(Nouvelle::class)
            ->set('etapes.0.adresse', 'salon lina')
            ->assertSet('etapes.0.coords', '36.86,10.16')->assertSet('etapes.0.type', 'coiffeur')
            ->assertSet('etapes.0.gouvernorat', 'Ariana');
        $this->assertSame(3, LieuSauvegarde::first()->utilisations);

        // une maison de client placée sur la carte avec « garder » coché : pas dans la base
        $t->set('etapes.0.type', 'maison_mariee')->set('etapes.0.adresse', 'Rue des Roses 12')
            ->call('placerSurCarte', 'etape.0', 'Rue des Roses 12', '36.85,10.19', true)
            ->assertSet('etapes.0.coords', '36.85,10.19');
        $this->assertSame(1, LieuSauvegarde::count());

        // un hôtel, oui
        $t->set('etapes.0.type', 'hotel')->call('placerSurCarte', 'etape.0', 'Hôtel Mouradi', '36.84,10.20', true);
        $this->assertSame('hotel', LieuSauvegarde::where('nom_lieu', 'Hôtel Mouradi')->value('type'));
    }

    public function test_suggestions_et_choix_d_un_lieu_remplissent_le_trajet(): void
    {
        $l = $this->lieu(['nom_lieu' => 'Salle Les Jasmins', 'type' => 'salle', 'adresse' => 'Route de la Marsa km 5', 'gouvernorat' => 'Tunis', 'ville' => 'La Marsa']);
        $this->lieu(['nom_lieu' => 'Ancienne salle', 'type' => 'salle', 'archive' => true]);
        $this->lieu(['nom_lieu' => 'Salon Lina']);
        $u = Utilisateur::factory()->avecPermissions(['limousine', 'dashboard'])->create(['role' => 'admin']);
        $t = Livewire::actingAs($u)->test(Nouvelle::class);

        $res = $t->instance()->chercherLieux('jasm');
        $this->assertSame([['id' => $l->id, 'nom' => 'Salle Les Jasmins', 'detail' => 'Salle des fêtes · Route de la Marsa km 5 · La Marsa']], $res);
        $this->assertSame([], $t->instance()->chercherLieux('ancienne'));
        $this->assertSame([], $t->instance()->chercherLieux('j'));

        // filtre par type : seulement ce type, et toute la liste sans texte
        $this->assertSame([], $t->instance()->chercherLieux('jasm', 'hotel'));
        $this->assertSame([$l->id], array_column($t->instance()->chercherLieux('', 'salle'), 'id'));
        $this->assertSame(['Salon Lina'], array_column($t->instance()->chercherLieux('', 'coiffeur'), 'nom'));
        $this->assertSame([], $t->instance()->chercherLieux('', 'maison_mariee'));
        $this->assertSame([], $t->instance()->chercherLieux('', ''));

        $t->set('etapes.0.type', 'coiffeur')->set('etapes.0.gouvernorat', 'Ariana')
            ->call('choisirLieu', 'etape.0', $l->id)
            ->assertSet('etapes.0.adresse', 'Salle Les Jasmins, Route de la Marsa km 5')
            ->assertSet('etapes.0.type', 'salle')
            ->assertSet('etapes.0.gouvernorat', 'Tunis')
            ->assertSet('etapes.0.coords', '36.86,10.16');
        $this->assertSame(1, $l->fresh()->utilisations);

        // en quittant le champ, « Nom, rue » retrouve le lieu : le point reste
        $t->set('etapes.0.adresse', 'Salle Les Jasmins, Route de la Marsa km 5')->assertSet('etapes.0.coords', '36.86,10.16');
    }

    public function test_service_garder_depuis_trajet(): void
    {
        $this->assertFalse(LieuxService::garderDepuisTrajet('Maison', '36.8,10.1', ['type' => 'maison_marie']));
        $this->assertTrue(LieuxService::garderDepuisTrajet('Point shooting Sidi Bou', '36.87,10.34', ['type' => 'shooting', 'ville' => 'Sidi Bou Said']));
        $this->assertSame(1, LieuSauvegarde::count());
    }
}
