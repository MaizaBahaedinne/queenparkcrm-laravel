<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 🔑 Bases où la première version de l'espace client par téléphone a déjà tourné (mot de passe + codes par SMS) :
 * on passe au code d'accès fixe à 6 chiffres. Colonne code_acces (chiffrée), plus de mot_de_passe,
 * plus de table clients_codes ni de modèle WhatsApp « code_connexion ». Sans effet sur une base neuve.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('clients_espaces', 'code_acces')) {
            Schema::table('clients_espaces', fn (Blueprint $t) => $t->text('code_acces')->nullable()->after('telephone'));
        }
        // Comptes déjà là sans code : on leur en donne un
        DB::table('clients_espaces')->where(fn ($q) => $q->whereNull('code_acces')->orWhere('code_acces', ''))->pluck('id')
            ->each(fn ($id) => DB::table('clients_espaces')->where('id', $id)
                ->update(['code_acces' => Crypt::encryptString(str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT))]));
        if (Schema::hasColumn('clients_espaces', 'mot_de_passe')) {
            Schema::table('clients_espaces', fn (Blueprint $t) => $t->dropColumn('mot_de_passe'));
        }
        Schema::dropIfExists('clients_codes');
        DB::table('whatsapp_modeles')->where('code', 'code_connexion')->delete();
    }

    public function down(): void {}
};
