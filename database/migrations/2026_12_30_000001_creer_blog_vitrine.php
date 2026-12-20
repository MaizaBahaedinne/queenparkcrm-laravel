<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🌐 Blog du site vitrine : articles (guides, mariages réels, actualités) en français, arabe et anglais,
 * avec une photo de couverture et, pour un mariage réel, ses photos.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vitrine_articles')) {
            Schema::create('vitrine_articles', function (Blueprint $t) {
                $t->id();
                $t->string('slug', 120)->unique();
                $t->string('type', 20)->default('guide')->comment('guide | mariage_reel | actualite');
                foreach (['fr', 'ar', 'en'] as $l) {
                    $t->string('titre_'.$l, 160)->nullable();
                    $t->string('resume_'.$l, 300)->nullable()->comment('description pour Google et les cartes');
                    $t->mediumText('contenu_'.$l)->nullable()->comment('texte simple : ## intertitre, **gras**, - liste');
                }
                $t->string('image', 120)->nullable()->comment('photo de couverture (dossier des photos du site)');
                $t->unsignedBigInteger('id_salle')->nullable()->index()->comment('salle de la fête (mariage réel)');
                $t->boolean('publie')->default(false);
                $t->dateTime('publie_le')->nullable()->index();
                $t->string('auteur', 100)->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('vitrine_article_photos')) {
            Schema::create('vitrine_article_photos', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('id_article')->index();
                $t->string('fichier', 120);
                $t->unsignedSmallInteger('ordre')->default(0);
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vitrine_article_photos');
        Schema::dropIfExists('vitrine_articles');
    }
};
