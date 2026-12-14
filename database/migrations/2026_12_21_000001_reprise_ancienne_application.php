<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 📦 Colonnes pour reprendre les données de l'ancienne application QueenOnline
 * (commande queenpark:importer-ancienne-base) : rien n'est supprimé, tout est facultatif.
 */
return new class extends Migration
{
    private const CLIENTS = ['email', 'date_naissance', 'sexe', 'matricule_fiscal', 'raison_sociale'];

    public function up(): void
    {
        Schema::table('clients', function (Blueprint $t) {
            foreach ([
                'email' => fn () => $t->string('email', 150)->nullable(),
                'date_naissance' => fn () => $t->date('date_naissance')->nullable(),
                'sexe' => fn () => $t->string('sexe', 10)->nullable(),
                'matricule_fiscal' => fn () => $t->string('matricule_fiscal', 50)->nullable(),
                'raison_sociale' => fn () => $t->string('raison_sociale', 150)->nullable(),
            ] as $colonne => $ajouter) {
                if (! Schema::hasColumn('clients', $colonne)) {
                    $ajouter();
                }
            }
        });
        if (! Schema::hasColumn('paiements', 'libelle')) {
            Schema::table('paiements', fn (Blueprint $t) => $t->string('libelle', 255)->nullable()->comment('Libellé de l\'ancienne application'));
        }
        if (! Schema::hasColumn('reservations', 'ancienne_ref')) {
            Schema::table('reservations', fn (Blueprint $t) => $t->string('ancienne_ref', 40)->nullable()->index()
                ->comment('Ligne d\'origine dans QueenOnline, ex. salle:123 ou limousine:45'));
        }
    }

    public function down(): void
    {
        Schema::table('reservations', fn (Blueprint $t) => $t->dropColumn('ancienne_ref'));
        Schema::table('paiements', fn (Blueprint $t) => $t->dropColumn('libelle'));
        Schema::table('clients', fn (Blueprint $t) => $t->dropColumn(self::CLIENTS));
    }
};
