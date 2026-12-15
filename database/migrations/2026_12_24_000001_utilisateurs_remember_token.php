<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// « Se souvenir de moi » : la connexion reste ouverte (jeton dans un cookie), sur téléphone comme sur PC.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('utilisateurs', 'remember_token')) {
            Schema::table('utilisateurs', fn (Blueprint $t) => $t->string('remember_token', 100)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('utilisateurs', 'remember_token')) {
            Schema::table('utilisateurs', fn (Blueprint $t) => $t->dropColumn('remember_token'));
        }
    }
};
