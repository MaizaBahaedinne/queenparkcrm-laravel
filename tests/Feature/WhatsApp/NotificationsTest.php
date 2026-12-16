<?php

namespace Tests\Feature\WhatsApp;

use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\WhatsApp\Fetes;
use App\Services\WhatsApp\Notifications;
use App\Services\WhatsApp\Parametres;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Parametres::ecrire('notif_debut', '2000-01-01 00:00:00');
        Parametres::ecrire('notif_paiement_min_id', '0');
        DB::table('whatsapp_admins')->delete();
    }

    private function synchroniser(): int
    {
        return app(Notifications::class)->synchroniser();
    }

    private function message(string $cle): ?object
    {
        return DB::table('whatsapp_messages')->where('cle', $cle)->first();
    }

    private function admin(string $nom, ?string $tel, string $services, string $evenements): int
    {
        return DB::table('whatsapp_admins')->insertGetId(['nom' => $nom, 'telephone' => $tel, 'services' => $services, 'evenements' => $evenements, 'actif' => 1]);
    }

    public function test_nouveau_contrat_avec_acces_espace_client_et_message_admin(): void
    {
        $admin = $this->admin('Haythem', '21698000111', 'salle', 'contrat,paiement');
        $r = Reservation::factory()->create(['nom_client' => 'Ben Ali', 'prenom_client' => 'Sami', 'noms_maries' => 'Sami & Rim',
            'telephone' => '22 123 456 (Le marié)', 'whatsapp' => null, 'prix_total' => 9000, 'avance' => 2000, 'date_reservation' => today()->addMonths(3)->toDateString()]);

        $this->assertSame(2, $this->synchroniser());
        $m = $this->message("contrat:{$r->id}");
        $this->assertSame(['contrat_nouveau', '21622123456', 'en_attente', "client:{$r->id}"], [$m->type, $m->telephone, $m->statut, $m->source]);
        $this->assertStringContainsString('Bonjour Sami Ben Ali', $m->message);
        $this->assertStringContainsString('Total : 9 000,000 TND | Avance : 2 000,000 TND | Reste : 7 000,000 TND', $m->message);
        // Le compte du numéro est créé et son code d'accès est dans le message
        $compte = EspaceClient::sole();
        $this->assertSame('22123456', $compte->telephone);
        $this->assertStringContainsString("📱 Numéro : 22 123 456\n🔑 Code d'accès : ".$compte->code_acces, $m->message);

        $a = $this->message("admin_contrat:{$r->id}:$admin");
        $this->assertSame('21698000111', $a->telephone);
        $this->assertStringContainsString('Nouveau contrat : Salle', $a->message);

        // Relancer n'ajoute rien
        $this->assertSame(0, $this->synchroniser());
    }

    public function test_un_numero_avec_deux_roles_recoit_un_seul_message(): void
    {
        $this->admin('Le patron', '22 123 456', 'salle', 'contrat');
        $r = Reservation::factory()->create(['telephone' => '22123456', 'date_reservation' => today()->addMonth()->toDateString()]);

        $this->synchroniser();
        $this->assertSame(1, DB::table('whatsapp_messages')->where('telephone', '21622123456')->count());
        $this->assertNull($this->message("contrat:{$r->id}")); // l'administration (plus détaillée) passe d'abord
    }

    public function test_paiements_et_rappel_du_reste(): void
    {
        $r = Reservation::factory()->create(['telephone' => '22123456', 'prix_total' => 9000, 'avance' => 3000,
            'date_reservation' => today()->addDays(20)->toDateString(), 'date_creation' => now()->subDays(10)]);
        $initial = DB::table('paiements')->insertGetId(['id_reservation' => $r->id, 'montant' => 2000, 'type_service' => 'Salle', 'date_paiement' => now()->subDays(10)->addMinute()]);
        $suivant = DB::table('paiements')->insertGetId(['id_reservation' => $r->id, 'montant' => 1000, 'type_service' => 'Salle', 'date_paiement' => now()]);

        $this->synchroniser();
        $this->assertNull($this->message("paiement:$initial")); // déjà annoncé avec le contrat
        $this->assertStringContainsString('paiement de 1 000,000 TND', $this->message("paiement:$suivant")->message);
        $rappel = $this->message("rappel_reste:{$r->id}:J20");
        $this->assertSame('rappel_reste', $rappel->type);
        $this->assertStringContainsString('(J-20)', $rappel->message);
        $this->assertStringContainsString('Il reste 6 000,000 TND', $rappel->message);
    }

    public function test_calendrier_des_relances_et_alerte_du_jour_j(): void
    {
        $admin = $this->admin('Propriétaire', '21654000111', 'salle', 'paiement,reste');
        $contrat = fn (int $jours, array $d = []) => Reservation::factory()->create($d + ['telephone' => '22123456', 'telephone2' => '98765432', 'prix_total' => 9000, 'avance' => 3000,
            'date_reservation' => today()->addDays($jours)->toDateString(), 'date_creation' => now()->subDays(60)]);
        $doux = $contrat(40);
        $urgent = $contrat(15);
        $sansRelance = $contrat(18);
        $paye = $contrat(7, ['avance' => 9000]);
        $recent = $contrat(5, ['date_creation' => now()->subDay()]);
        $memeNumero = $contrat(3, ['telephone2' => '22 123 456']);
        $jourJ = $contrat(0);

        $this->synchroniser();
        // J-40 : relance douce, au premier numéro seulement
        $this->assertSame('rappel_reste_doux', $this->message("rappel_reste:{$doux->id}:J40")->type);
        $this->assertNull($this->message("rappel_reste:{$doux->id}:J40:2"));
        // J-15 : relance urgente, aux deux numéros
        $this->assertSame('21622123456', $this->message("rappel_reste:{$urgent->id}:J15")->telephone);
        $this->assertSame(['rappel_reste_urgent', '21698765432'], [$this->message("rappel_reste:{$urgent->id}:J15:2")->type, $this->message("rappel_reste:{$urgent->id}:J15:2")->telephone]);
        $this->assertStringContainsString('Plus que 15 jours', $this->message("rappel_reste:{$urgent->id}:J15")->message);
        // Pas un jour de relance, déjà payé, contrat de la veille : rien
        foreach ([$sansRelance, $paye, $recent] as $r) {
            $this->assertSame(0, DB::table('whatsapp_messages')->where('id_reservation', $r->id)->where('cle', 'like', 'rappel_reste:%')->count());
        }
        // J-3 : dernière relance ; le 2e numéro est le même, un seul message
        $this->assertSame('rappel_reste_ultime', $this->message("rappel_reste:{$memeNumero->id}:J3")->type);
        $this->assertNull($this->message("rappel_reste:{$memeNumero->id}:J3:2"));
        // Jour J : l'administration est prévenue, pas le client
        $alerte = $this->message("admin_reste:{$jourJ->id}:$admin");
        $this->assertSame(['admin_reste_jour_j', '21654000111'], [$alerte->type, $alerte->telephone]);
        $this->assertStringContainsString('Reste : 6 000,000 TND', $alerte->message);
        $this->assertSame(0, DB::table('whatsapp_messages')->where('id_reservation', $jourJ->id)->where('cle', 'like', 'rappel_reste:%')->count());

        // Relancer le même jour n'ajoute rien
        $this->assertSame(0, $this->synchroniser());
    }

    public function test_prestataires_nouveau_modification_annulation_et_veille(): void
    {
        $chanteur = DB::table('chanteurs')->insertGetId(['nom_chanteur' => 'Nour', 'telephone' => '55 111 222']);
        $salle = Reservation::factory()->create(['noms_maries' => 'Sami & Rim', 'date_reservation' => today()->addDay()->toDateString()]);
        $troupe = Reservation::factory()->service('troupe', $salle)->create(['noms_maries' => 'Sami & Rim', 'date_reservation' => today()->addDay()->toDateString(), 'heure_debut' => '21:00:00',
            'options_choisies' => json_encode(['nom_troupe' => 'Inconnue', 'musiciens' => 8, 'chanteurs' => ['nour']])]);
        $ck = "chanteur:$chanteur";

        $this->synchroniser();
        $nouveau = $this->message("presta_new:{$troupe->id}:$ck");
        $this->assertSame('21655111222', $nouveau->telephone);
        $this->assertStringContainsString('Bonjour Nour', $nouveau->message);
        $this->assertStringContainsString('💑 Sami & Rim', $nouveau->message);
        $this->assertStringContainsString('🎶 Musiciens : 8', $nouveau->message);
        $this->assertNotNull($this->message("presta_j1:{$troupe->id}:$ck:{$troupe->date_reservation->toDateString()}"));

        $troupe->update(['heure_debut' => '22:00:00']);
        $this->synchroniser();
        $modif = DB::table('whatsapp_messages')->where('type', 'presta_modif')->sole();
        $this->assertStringContainsString('à 22:00', $modif->message);

        $troupe->update(['statut' => 'annule']);
        $this->synchroniser();
        $this->assertStringContainsString('est annulée', $this->message("presta_annul:{$troupe->id}:$ck")->message);
        $this->assertSame(0, $this->synchroniser());
    }

    public function test_numero_manquant_puis_corrige(): void
    {
        $r = Reservation::factory()->create(['telephone' => '123', 'date_reservation' => today()->addMonth()->toDateString()]);
        $this->synchroniser();
        $this->assertSame('numero_invalide', $this->message("contrat:{$r->id}")->statut);

        $r->update(['whatsapp' => '+33612345678']);
        $this->synchroniser();
        $m = $this->message("contrat:{$r->id}");
        $this->assertSame(['en_attente', '33612345678'], [$m->statut, $m->telephone]);
    }

    public function test_modele_desactive_et_fetes(): void
    {
        DB::table('whatsapp_modeles')->where('code', 'contrat_nouveau')->update(['actif' => 0]);
        $r = Reservation::factory()->create(['date_reservation' => today()->addMonth()->toDateString()]);
        $this->synchroniser();
        $this->assertNull($this->message("contrat:{$r->id}"));

        $this->assertSame('2027-01-01', Fetes::dateCalculee('fete_an_nouveau', '2026-12-08'));
        $this->assertSame('2026-01-01', Fetes::dateCalculee('fete_an_nouveau', '2026-01-01'));
        // Ramadan 1448 : vers le 8 février 2027 (à un jour près)
        $ramadan = Fetes::dateCalculee('fete_ramadan', '2026-12-08');
        $this->assertTrue($ramadan >= '2027-02-06' && $ramadan <= '2027-02-10', $ramadan);

        Reservation::factory()->create(['telephone' => '22123456', 'date_reservation' => today()->addMonth()->toDateString()]);
        Reservation::factory()->create(['telephone' => '22 123 456', 'date_reservation' => today()->addMonths(2)->toDateString()]); // même numéro
        $this->assertSame(2, app(Fetes::class)->preparer('fete_aid_fitr'));
        $this->assertSame(0, app(Fetes::class)->preparer('fete_aid_fitr')); // déjà reçu
    }
}
