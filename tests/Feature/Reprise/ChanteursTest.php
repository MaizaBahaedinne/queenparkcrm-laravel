<?php

namespace Tests\Feature\Reprise;

use App\Support\Chanteurs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChanteursTest extends TestCase
{
    use RefreshDatabase;

    public function test_noms_propres_quelle_que_soit_la_forme(): void
    {
        $o = ['adel tlili' => 'Adel Tlili', 'amira said' => 'Amira Said'];

        $this->assertSame(['Adel Tlili', 'Amira Said'], Chanteurs::nettoyer('["adel tlili","Amira said"]', $o));
        // liste JSON déjà coupée aux virgules (import d'avant), avec un morceau « " » seul
        $this->assertSame(['Adel Tlili', 'Amira Said'], Chanteurs::nettoyer(['["adel tlili"', '"', '"Amira said"]'], $o));
        $this->assertSame(['Adel Tlili', 'Amira Said'], Chanteurs::nettoyer(["[\"adel tlili\"\n\"\n\"Amira said\"]"], $o));
        $this->assertSame(['Ahmed', 'Mohamed'], Chanteurs::nettoyer('Ahmed, Mohamed', $o));
        $this->assertSame(['Adel Tlili', 'Inconnu'], Chanteurs::nettoyer(['Adel Tlili', 'ADEL TLILI', ' Inconnu '], $o));
        $this->assertSame([], Chanteurs::nettoyer(['', '[]', '"'], $o));
        $this->assertSame(['Saber'], Chanteurs::nettoyer('["Saber"]', $o));
    }

    public function test_commande_de_reparation(): void
    {
        DB::table('chanteurs')->insert([['nom_chanteur' => 'Adel Tlili', 'prix' => 0], ['nom_chanteur' => 'Amira Said', 'prix' => 0]]);
        $base = ['type_service' => 'troupe', 'date_reservation' => '2030-06-20', 'heure_debut' => '21:00:00', 'heure_fin' => '21:00:00',
            'prix_total' => 0, 'avance' => 0, 'reste' => 0, 'statut' => 'valide', 'type_contrat' => 'contrat'];
        $abime = DB::table('reservations')->insertGetId($base + ['options_choisies' => json_encode(
            ['nom_troupe' => 'Troupe Lahmedi', 'chanteurs' => ['["adel tlili"', '"', '"Amira said"]'], 'musiciens' => '8'])]);
        $propre = DB::table('reservations')->insertGetId($base + ['options_choisies' => json_encode(['nom_troupe' => 'T', 'chanteurs' => ['Adel Tlili']])]);

        $this->artisan('queenpark:reparer-chanteurs', ['--essai' => true])->expectsOutputToContain('1 troupe(s) à réparer')->assertSuccessful();
        $this->assertStringContainsString('[\"adel', (string) DB::table('reservations')->where('id', $abime)->value('options_choisies'));

        $this->artisan('queenpark:reparer-chanteurs')->expectsOutputToContain('1 troupe(s) réparée(s)')->assertSuccessful();
        $this->assertSame(['nom_troupe' => 'Troupe Lahmedi', 'chanteurs' => ['Adel Tlili', 'Amira Said'], 'musiciens' => '8'],
            json_decode((string) DB::table('reservations')->where('id', $abime)->value('options_choisies'), true));
        $this->assertSame(['nom_troupe' => 'T', 'chanteurs' => ['Adel Tlili']], json_decode((string) DB::table('reservations')->where('id', $propre)->value('options_choisies'), true));
    }
}
