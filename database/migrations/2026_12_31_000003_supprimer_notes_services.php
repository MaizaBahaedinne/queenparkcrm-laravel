<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Suppression des « Notes aux services » (annonces générales de la direction) : remplacées par les demandes
 * importantes du couple, marquées pour chaque service sur chaque réservation (clients_messages.services).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('notes_services_lues');
        Schema::dropIfExists('notes_services');
    }

    public function down(): void
    {
        // pas de retour : la fonction n'existe plus
    }
};
