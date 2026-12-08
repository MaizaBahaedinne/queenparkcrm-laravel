<?php

namespace Tests\Feature;

use App\Models\Paiement;
use App\Models\Reservation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Les règles que la base de données garantit (reprises de l'ancienne base). */
class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_chaque_service_a_sa_propre_suite_de_numeros(): void
    {
        $s1 = Reservation::factory()->create();
        $s2 = Reservation::factory()->create();
        $l1 = Reservation::factory()->service('limousine')->create();

        $this->assertSame([1, 2, 1], [$s1->fresh()->numero, $s2->fresh()->numero, $l1->fresh()->numero]);
    }

    public function test_un_paiement_doit_etre_positif(): void
    {
        $this->expectException(QueryException::class);
        Paiement::create(['id_reservation' => Reservation::factory()->create()->id, 'montant' => 0]);
    }

    public function test_un_contrat_avec_paiements_ne_peut_pas_etre_supprime(): void
    {
        $r = Reservation::factory()->create();
        Paiement::create(['id_reservation' => $r->id, 'montant' => 100]);

        $this->expectException(QueryException::class);
        $r->delete();
    }

    public function test_supprimer_un_contrat_de_salle_detache_ses_services(): void
    {
        $contrat = Reservation::factory()->create();
        $service = Reservation::factory()->service('troupe', $contrat)->create();

        $contrat->delete();

        $this->assertNull($service->fresh()->id_contrat_salle);
    }
}
