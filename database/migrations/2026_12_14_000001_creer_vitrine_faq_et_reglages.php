<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🌐 Site vitrine, suite :
 *  - vitrine_faq : questions fréquentes (fr / ar / en), page /faq du site et données FAQPage pour Google et les moteurs IA ;
 *  - vitrine_reglages : connecteurs (Google Search Console, Bing, Google Analytics, fiche et avis Google), une ligne par clé.
 * Nouvelles tables seulement : rien ne change pour l'ancienne application.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vitrine_faq')) {
            Schema::create('vitrine_faq', function (Blueprint $t) {
                $t->id();
                foreach (['fr', 'ar', 'en'] as $l) {
                    $t->string("question_$l", 255)->nullable();
                    $t->text("reponse_$l")->nullable();
                }
                $t->boolean('visible')->default(true);
                $t->unsignedSmallInteger('ordre')->default(0);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('vitrine_reglages')) {
            Schema::create('vitrine_reglages', function (Blueprint $t) {
                $t->string('cle', 60)->primary();
                $t->text('valeur')->nullable();
                $t->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vitrine_reglages');
        Schema::dropIfExists('vitrine_faq');
    }
};
