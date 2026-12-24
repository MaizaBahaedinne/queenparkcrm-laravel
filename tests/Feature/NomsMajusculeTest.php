<?php

namespace Tests\Feature;

use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\PartenaireApporteur;
use App\Models\Reservation;
use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Support\NomPropre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Noms de personnes : la première lettre de chaque mot toujours en majuscule, pour les nouveaux comme pour les anciens. */
class NomsMajusculeTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_regle(): void
    {
        $this->assertSame('Sami Ben Ali', NomPropre::majuscules('sami ben ali'));
        $this->assertSame('Jean-Pierre & Rim', NomPropre::majuscules('jean-pierre & rim'));
        $this->assertSame('DJ Hamza', NomPropre::majuscules('DJ hamza'));
        $this->assertSame('M. Trabelsi', NomPropre::majuscules('m. trabelsi'));
        $this->assertSame('Rim El Kef', NomPropre::majuscules('  rim   el  kef '));
        $this->assertSame('سامي', NomPropre::majuscules('سامي'));
        $this->assertSame('Élodie Ölçer', NomPropre::majuscules('élodie ölçer'));
        $this->assertNull(NomPropre::majuscules(null));
    }

    public function test_a_chaque_enregistrement(): void
    {
        $r = Reservation::factory()->create(['nom_client' => 'ben ali', 'prenom_client' => 'sami', 'noms_maries' => 'sami - rim']);
        $this->assertSame(['Ben Ali', 'Sami', 'Sami & Rim'], [$r->nom_client, $r->prenom_client, $r->refresh()->noms_maries]);
        $r->update(['prenom_client' => 'amine']);
        $this->assertSame('Amine', $r->refresh()->prenom_client);

        $this->assertSame('Hamza Mezoued', Artiste::create([Artiste::COLONNE_NOM => 'hamza mezoued'])->nom_artiste);
        $this->assertSame('Nour Saidi', Chanteur::create([Chanteur::COLONNE_NOM => 'nour saidi'])->nom_chanteur);
        $this->assertSame('Karim Jlassi', Utilisateur::factory()->create(['nom' => 'karim jlassi'])->nom);
        $this->assertSame('Hôtel Les Jasmins', PartenaireApporteur::create(['nom' => 'hôtel les jasmins', 'telephone' => '71222333'])->nom);
        $s = Serveur::create(['nom' => 'mohamed ali', 'urgence_nom' => 'sa mère', 'type_employe' => 'serveur', 'poste' => 'serveur']);
        $this->assertSame(['Mohamed Ali', 'Sa Mère'], [$s->nom, $s->urgence_nom]);
    }

    public function test_les_anciens_sont_corriges(): void
    {
        $id = Reservation::factory()->create()->id;
        // écrit sans passer par le modèle, comme les anciennes données
        DB::table('reservations')->where('id', $id)->update(['nom_client' => 'trabelsi', 'prenom_client' => 'rim', 'noms_maries' => 'rim & sami']);
        $artiste = DB::table('artistes')->insertGetId([Artiste::COLONNE_NOM => 'dj hamza']);

        (require database_path('migrations/2026_12_31_000009_noms_avec_majuscule.php'))->up();

        $r = DB::table('reservations')->find($id);
        $this->assertSame(['Trabelsi', 'Rim', 'Rim & Sami'], [$r->nom_client, $r->prenom_client, $r->noms_maries]);
        $this->assertSame('Dj Hamza', DB::table('artistes')->where('id', $artiste)->value(Artiste::COLONNE_NOM));
    }
}
