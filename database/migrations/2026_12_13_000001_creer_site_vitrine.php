<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🌐 Site vitrine public : ce que l'administration écrit pour les visiteurs (en français, arabe et anglais).
 *  - vitrine_salles : fiche publique de chaque salle (capacité, accroche, description, ordre, visible) ;
 *  - vitrine_photos : photos d'une salle, ou de la galerie générale (id_salle vide) ;
 *  - vitrine_textes : textes du site (accueil, services, à propos…), un par clé et par langue.
 * Nouvelles tables seulement : rien ne change pour l'ancienne application.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vitrine_salles')) {
            Schema::create('vitrine_salles', function (Blueprint $t) {
                $t->id();
                $t->integer('id_salle')->unique();
                $t->string('slug', 80)->unique();
                $t->unsignedSmallInteger('capacite')->nullable();
                foreach (['fr', 'ar', 'en'] as $l) {
                    $t->string("accroche_$l", 200)->nullable();
                    $t->text("description_$l")->nullable();
                }
                $t->boolean('visible')->default(true);
                $t->unsignedSmallInteger('ordre')->default(0);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('vitrine_photos')) {
            Schema::create('vitrine_photos', function (Blueprint $t) {
                $t->id();
                $t->integer('id_salle')->nullable()->index(); // vide = galerie générale
                $t->string('fichier', 120);
                foreach (['fr', 'ar', 'en'] as $l) {
                    $t->string("legende_$l", 200)->nullable();
                }
                $t->unsignedSmallInteger('ordre')->default(0);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('vitrine_textes')) {
            Schema::create('vitrine_textes', function (Blueprint $t) {
                $t->string('cle', 60)->primary();
                $t->text('fr')->nullable();
                $t->text('ar')->nullable();
                $t->text('en')->nullable();
                $t->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vitrine_textes');
        Schema::dropIfExists('vitrine_photos');
        Schema::dropIfExists('vitrine_salles');
    }
};
