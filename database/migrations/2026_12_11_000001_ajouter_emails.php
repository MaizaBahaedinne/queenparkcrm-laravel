<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ✉️ E-mails écrits à la main (page Communication → E-mails).
 *  - adresse e-mail facultative du client (reservations.email) et du prospect (prospects.email) ;
 *  - historique des e-mails envoyés (emails_envoyes, nouvelle table).
 * Seulement des ajouts : l'ancienne application ignore ces colonnes (ses requêtes nomment leurs colonnes).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reservations', 'email')) {
            Schema::table('reservations', fn (Blueprint $t) => $t->string('email', 150)->nullable());
        }
        if (! Schema::hasColumn('prospects', 'email')) {
            Schema::table('prospects', fn (Blueprint $t) => $t->string('email', 150)->nullable()->after('telephone2'));
        }
        if (! Schema::hasTable('emails_envoyes')) {
            Schema::create('emails_envoyes', function (Blueprint $t) {
                $t->id();
                $t->string('destinataire', 150);
                $t->string('nom', 150)->nullable();
                $t->integer('id_reservation')->nullable()->index();
                $t->unsignedBigInteger('id_prospect')->nullable()->index();
                $t->string('sujet', 200);
                $t->text('message');
                $t->string('statut', 20)->index(); // envoye · erreur
                $t->text('erreur')->nullable();
                $t->string('envoye_par', 100);
                $t->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('emails_envoyes');
        if (Schema::hasColumn('prospects', 'email')) {
            Schema::table('prospects', fn (Blueprint $t) => $t->dropColumn('email'));
        }
        if (Schema::hasColumn('reservations', 'email')) {
            Schema::table('reservations', fn (Blueprint $t) => $t->dropColumn('email'));
        }
    }
};
