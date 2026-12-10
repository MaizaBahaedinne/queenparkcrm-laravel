<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🌐 Site vitrine, nouvelles pages :
 *  - vitrine_artistes : page publique de chaque artiste (adresse, style, description fr / ar / en, ordre, visible) ;
 *  - vitrine_medias : photos et vidéos (Instagram, TikTok, Facebook, YouTube) d'une page : « artiste-12 », « photographe », « limousine » ;
 *  - vitrine_salles.espace : salle intérieure, en plein air ou les deux (pour le simulateur « Programmer mon mariage »).
 * Nouvelles tables et colonne facultative : rien ne change pour l'ancienne application.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vitrine_artistes')) {
            Schema::create('vitrine_artistes', function (Blueprint $t) {
                $t->id();
                $t->integer('id_artiste')->unique();
                $t->string('slug', 80)->unique();
                foreach (['fr', 'ar', 'en'] as $l) {
                    $t->string("style_$l", 120)->nullable();
                    $t->text("description_$l")->nullable();
                }
                $t->boolean('visible')->default(true);
                $t->unsignedSmallInteger('ordre')->default(0);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('vitrine_medias')) {
            Schema::create('vitrine_medias', function (Blueprint $t) {
                $t->id();
                $t->string('cible', 40)->index();
                $t->string('type', 10); // photo | video
                $t->string('fichier', 120)->nullable();
                $t->string('url', 500)->nullable();
                $t->string('reseau', 20)->nullable();
                foreach (['fr', 'ar', 'en'] as $l) {
                    $t->string("legende_$l", 160)->nullable();
                }
                $t->unsignedSmallInteger('ordre')->default(0);
                $t->timestamps();
            });
        }
        if (Schema::hasTable('vitrine_salles') && ! Schema::hasColumn('vitrine_salles', 'espace')) {
            Schema::table('vitrine_salles', function (Blueprint $t) {
                $t->string('espace', 12)->nullable()->after('capacite');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('vitrine_salles', 'espace')) {
            Schema::table('vitrine_salles', fn (Blueprint $t) => $t->dropColumn('espace'));
        }
        Schema::dropIfExists('vitrine_medias');
        Schema::dropIfExists('vitrine_artistes');
    }
};
