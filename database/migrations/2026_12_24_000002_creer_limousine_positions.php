<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 🛰 Positions du boîtier GPS de la limousine (parcours affiché sur la fiche).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('limousine_positions', function (Blueprint $t) {
            $t->id();
            $t->decimal('lat', 9, 6);
            $t->decimal('lng', 9, 6);
            $t->unsignedSmallInteger('vitesse')->default(0); // km/h
            $t->unsignedSmallInteger('angle')->default(0);
            $t->dateTime('date_gps')->unique();
            $t->dateTime('cree_le');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('limousine_positions');
    }
};
