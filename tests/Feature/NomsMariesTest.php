<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Support\NomsMaries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Noms des mariés : toujours « Prénom & Prénom ». */
class NomsMariesTest extends TestCase
{
    use RefreshDatabase;

    public static function exemples(): array
    {
        return [
            ['Sami - Rim', 'Sami & Rim'], ['Sami-Rim', 'Sami & Rim'], ['Sami -Rim', 'Sami & Rim'], ['Sami – Rim', 'Sami & Rim'],
            ['Sami / Rim', 'Sami & Rim'], ['Sami+Rim', 'Sami & Rim'], ['Sami et Rim', 'Sami & Rim'], ['Sami&Rim', 'Sami & Rim'],
            ['  Sami  &   Rim ', 'Sami & Rim'], ['Jean-Pierre & Marie', 'Jean-Pierre & Marie'], ['Jean-Pierre - Marie', 'Jean-Pierre & Marie'],
            ['Mohamed Ali - Ines', 'Mohamed Ali & Ines'], ['Anne-Marie-Claire', 'Anne-Marie-Claire'], ['koussai', 'koussai'], ['', ''],
        ];
    }

    #[DataProvider('exemples')]
    public function test_normaliser(string $avant, string $apres): void
    {
        $this->assertSame($apres, NomsMaries::normaliser($avant));
    }

    public function test_enregistre_toujours_avec_esperluette(): void
    {
        $r = Reservation::factory()->create(['noms_maries' => 'Sami - Rim']);
        $this->assertSame('Sami & Rim', $r->fresh()->noms_maries);
        $r->update(['noms_maries' => 'Ali/Ines']);
        $this->assertSame('Ali & Ines', $r->fresh()->noms_maries);
        $this->assertNull(Reservation::factory()->create(['noms_maries' => null])->fresh()->noms_maries);
    }

    public function test_la_migration_corrige_l_existant(): void
    {
        $id = Reservation::factory()->create()->id;
        DB::table('reservations')->where('id', $id)->update(['noms_maries' => 'Sami - Rim']); // écrit sans passer par le modèle
        (require database_path('migrations/2026_12_31_000005_noms_maries_avec_esperluette.php'))->up();
        $this->assertSame('Sami & Rim', DB::table('reservations')->where('id', $id)->value('noms_maries'));
    }
}
