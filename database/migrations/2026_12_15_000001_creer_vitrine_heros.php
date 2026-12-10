<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 🌐 En-têtes (heros) des pages du site vitrine, personnalisés dans l'administration : surtitre, titre et
 * introduction (fr / ar / en), photo de fond et voile. Un champ vide = texte ou photo par défaut.
 * Le titre et le sous-titre de l'accueil, écrits jusqu'ici dans « Textes du site », sont repris ici.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vitrine_heros')) {
            return;
        }
        Schema::create('vitrine_heros', function (Blueprint $t) {
            $t->string('page', 30)->primary();
            foreach (['fr', 'ar', 'en'] as $l) {
                $t->string("surtitre_$l", 120)->nullable();
                $t->string("titre_$l", 200)->nullable();
                $t->text("intro_$l")->nullable();
            }
            $t->string('photo', 120)->nullable();
            $t->string('voile', 10)->default('moyen');
            $t->timestamp('updated_at')->nullable();
        });

        if (Schema::hasTable('vitrine_textes')) {
            $textes = DB::table('vitrine_textes')->whereIn('cle', ['accueil_titre', 'accueil_sous_titre'])->get()->keyBy('cle');
            if ($textes->isNotEmpty()) {
                $ligne = ['page' => 'accueil', 'updated_at' => now()];
                foreach (['fr', 'ar', 'en'] as $l) {
                    $ligne["titre_$l"] = $textes['accueil_titre']->{$l} ?? null;
                    $ligne["intro_$l"] = $textes['accueil_sous_titre']->{$l} ?? null;
                }
                DB::table('vitrine_heros')->insert($ligne);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vitrine_heros');
    }
};
