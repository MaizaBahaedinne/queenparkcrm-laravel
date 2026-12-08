<?php

namespace Tests\Feature\Equipe;

use App\Http\Middleware\LectureSeule;
use App\Models\Utilisateur;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PDOException;
use Tests\TestCase;

/**
 * Compte d'un type marqué « lecture_seule » (aucun pour l'instant, on en crée un pour le test) : pendant ses requêtes, la session MySQL passe en « READ ONLY » (MySQL refuse alors toute écriture,
 * erreur 1792), puis repasse en écriture. Dans les tests, la transaction de RefreshDatabase est déjà ouverte :
 * on vérifie donc les instructions envoyées et la réponse à l'erreur 1792, sans compter sur MySQL.
 */
class LectureSeuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['queenpark.types_comptes.observateur' => ['label' => 'Observateur', 'icone' => 'bi-eye-fill', 'couleur' => '#0f766e', 'defaut' => [], 'propre_espace' => false, 'lecture_seule' => true]]);
    }

    /** @return list<string> instructions « SET SESSION TRANSACTION … » envoyées pendant la requête */
    private function bascules(callable $requete): array
    {
        $sql = [];
        DB::listen(function ($q) use (&$sql) {
            if (str_starts_with($q->sql, 'SET SESSION TRANSACTION')) {
                $sql[] = $q->sql;
            }
        });
        $requete();

        return $sql;
    }

    public function test_la_session_passe_en_lecture_seule_pour_un_compte_lecture_seule(): void
    {
        $observateur = Utilisateur::factory()->create(['role' => 'observateur', 'autorisations' => 'salle']);
        $admin = Utilisateur::factory()->avecPermissions(['salle'])->create(['role' => 'admin']);

        $this->assertSame(['SET SESSION TRANSACTION READ ONLY', 'SET SESSION TRANSACTION READ WRITE'],
            $this->bascules(fn () => $this->actingAs($observateur)->get(route('salles'))->assertOk()));
        $this->assertSame([], $this->bascules(fn () => $this->actingAs($admin)->get(route('salles'))->assertOk()));
        // Se déconnecter reste possible
        $this->assertSame([], $this->bascules(fn () => $this->actingAs($observateur)->post(route('deconnexion'))->assertRedirect()));
    }

    public function test_une_ecriture_refusee_par_mysql_devient_un_403_clair(): void
    {
        Route::middleware('web')->post('/test-ecriture', function () {
            $pdo = new PDOException('SQLSTATE[25006]: Read only sql transaction: 1792 Cannot execute statement in a READ ONLY transaction.');
            $pdo->errorInfo = ['25006', LectureSeule::ERREUR_MYSQL, 'Cannot execute statement in a READ ONLY transaction.'];
            throw new QueryException('mysql', 'insert into prospects ...', [], $pdo);
        });

        $this->actingAs(Utilisateur::factory()->create(['role' => 'observateur']))->post('/test-ecriture')
            ->assertForbidden()->assertSee('lecture seule');
    }
}
