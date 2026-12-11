<?php

use App\Services\WhatsApp\AccesEspaceClient;
use Illuminate\Database\Migrations\Migration;

/** 🔑 Les anciens clients reçoivent aussi leur code d'accès : un par numéro de contrat (téléphone 1, 2, 3, WhatsApp). */
return new class extends Migration
{
    public function up(): void
    {
        AccesEspaceClient::creerPourTous();
    }

    public function down(): void {}
};
