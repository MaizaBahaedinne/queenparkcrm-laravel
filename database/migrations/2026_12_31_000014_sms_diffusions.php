<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 📣 SMS groupés : un même message (en arabe ou en français) pour un groupe de clients
 * (par exemple les contrats de 2027 et 2028). Chaque SMS rejoint la file sms_messages (clé « diffusion:{id}:{numéro} »).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sms_diffusions')) {
            Schema::create('sms_diffusions', function (Blueprint $t) {
                $t->id();
                $t->text('message')->comment('texte avec {maries} {date} {salle}');
                $t->string('cible', 255)->comment('ex. « Contrats de salle 2027, 2028 »');
                $t->unsignedInteger('destinataires')->default(0);
                $t->unsignedInteger('sms_par_client')->default(1);
                $t->string('cree_par', 100)->nullable();
                $t->dateTime('cree_le')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_diffusions');
    }
};
