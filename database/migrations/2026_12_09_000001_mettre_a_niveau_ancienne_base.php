<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Met une base de l'ancienne application à jour (versions 1 à 27 de son config/migrations.php),
 * avec EXACTEMENT les mêmes étapes que l'ancienne application : le fichier est recopié tel quel dans
 * database/ancienne-base/migrations.php, et les versions appliquées sont notées dans qp_schema_migrations
 * (l'ancienne application ne les refait donc pas).
 *
 * Seulement des ajouts : colonnes, tables, index, déclencheur du numéro affiché, textes WhatsApp manquants.
 * Rien n'est supprimé.
 *
 * Base créée par Laravel (schéma déjà au niveau 27, sans qp_schema_migrations) : on note seulement 1 à 27.
 */
return new class extends Migration
{
    private const DERNIERE = 27;

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql' && DB::getDriverName() !== 'mariadb') {
            return;
        }
        if (! Schema::hasTable('qp_schema_migrations') && Schema::hasColumn('reservations', 'numero') && Schema::hasTable('cin_recherches')) {
            DB::statement('CREATE TABLE qp_schema_migrations (version INT PRIMARY KEY, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');
            DB::table('qp_schema_migrations')->insert(array_map(fn ($v) => ['version' => $v], range(1, self::DERNIERE)));

            return;
        }

        require_once database_path('ancienne-base/migrations.php');
        $version = qp_run_migrations(DB::getPdo());
        if ($version < self::DERNIERE) {
            throw new RuntimeException("Mise à niveau de l'ancienne base incomplète : version $version sur ".self::DERNIERE.' (une autre mise à jour était peut-être en cours : relancer php artisan migrate).');
        }
        $this->verifier();
    }

    /** L'ancienne application ignore les erreurs d'une étape : on vérifie ce dont le nouveau site a besoin. */
    private function verifier(): void
    {
        $manque = [];
        if (! Schema::hasColumn('reservations', 'numero')) {
            $manque[] = 'colonne reservations.numero';
        }
        if (! DB::select("SHOW TRIGGERS WHERE `Trigger` = 'reservations_numero'")) {
            $manque[] = "déclencheur reservations_numero (droit TRIGGER de l'utilisateur MySQL, ou log_bin_trust_function_creators=1)";
        }
        foreach (['sms_messages', 'cin_recherches', 'clients_messages_fichiers', 'clients_avis', 'salaires_mois'] as $table) {
            if (! Schema::hasTable($table)) {
                $manque[] = "table $table";
            }
        }
        if ($manque) {
            throw new RuntimeException('Base pas complètement à jour, il manque : '.implode(' ; ', $manque).'. Voir les erreurs « Queen Park migration » dans le journal PHP.');
        }
    }

    public function down(): void
    {
        // Rien : on ne retire jamais de colonnes d'une base partagée avec l'ancienne application.
    }
};
