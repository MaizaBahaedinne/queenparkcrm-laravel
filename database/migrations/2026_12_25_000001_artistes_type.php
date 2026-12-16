<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 🎤 Type d'un artiste (chanteur, animation, musicien…) : classe les artistes sur le site et dans « Programmer mon mariage ».
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('artistes', 'type')) {
            Schema::table('artistes', fn (Blueprint $t) => $t->string('type', 30)->nullable()->after('nom_artiste'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('artistes', 'type')) {
            Schema::table('artistes', fn (Blueprint $t) => $t->dropColumn('type'));
        }
    }
};
