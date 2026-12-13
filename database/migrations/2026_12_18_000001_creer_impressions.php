<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🖨️ Impression automatique : un PC relié à une imprimante (tâche planifiée Windows) vient chercher chaque minute
 * les fiches de pré-réservation à imprimer. `impression_postes` : les PC autorisés (clé secrète, stockée hachée) ;
 * `impressions` : la file d'attente (une ligne par impression demandée, réimpressions comprises).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('impression_postes')) {
            Schema::create('impression_postes', function (Blueprint $t) {
                $t->id();
                $t->string('nom', 60);
                $t->char('jeton_hash', 64)->unique();
                $t->boolean('actif')->default(true);
                $t->timestamp('vu_le')->nullable();
                $t->string('ip', 45)->nullable();
                $t->string('version', 30)->nullable();
                $t->string('cree_par', 100)->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('impressions')) {
            Schema::create('impressions', function (Blueprint $t) {
                $t->id();
                $t->integer('id_reservation')->index();
                $t->string('etat', 20)->default('en_attente')->index();
                $t->unsignedTinyInteger('essais')->default(0);
                $t->string('erreur', 500)->nullable();
                $t->foreignId('poste_id')->nullable()->constrained('impression_postes')->nullOnDelete();
                $t->string('demandee_par', 100)->nullable();
                $t->timestamp('prise_le')->nullable();
                $t->timestamp('imprimee_le')->nullable();
                $t->timestamps();

                $t->foreign('id_reservation')->references('id')->on('reservations')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('impressions');
        Schema::dropIfExists('impression_postes');
    }
};
