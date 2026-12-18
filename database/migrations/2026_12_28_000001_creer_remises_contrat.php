<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ✅ Remise du contrat de salle : checklist des points expliqués au client (contrat, espace client, services réservés). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('remises_contrat')) {
            Schema::create('remises_contrat', function (Blueprint $t) {
                $t->id();
                $t->integer('id_reservation')->unique();
                $t->json('points')->nullable()->comment('clé du point => {le, par}');
                $t->dateTime('terminee_le')->nullable();
                $t->string('terminee_par', 120)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('remises_contrat');
    }
};
