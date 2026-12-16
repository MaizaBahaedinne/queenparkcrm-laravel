<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Modèles d'e-mails (Communication → Modèles de messages → E-mail), choisis dans « Écrire un e-mail ». */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_modeles', function (Blueprint $t) {
            $t->id();
            $t->string('titre', 100);
            $t->string('sujet', 200);
            $t->text('message');
            $t->boolean('actif')->default(true);
            $t->timestamps();
        });
        DB::table('email_modeles')->insert(array_map(fn ($m) => ['titre' => $m[0], 'sujet' => $m[1], 'message' => $m[2], 'actif' => true, 'created_at' => now(), 'updated_at' => now()], [
            ['Devis', 'Votre devis Queen Park',
                "Bonjour {client},\n\nMerci pour votre demande. Vous trouverez ci-dessous notre proposition pour votre événement du {date}.\n\n\n\nNous restons à votre disposition pour toute question ou pour organiser une visite de nos salles.\n\nBien cordialement,\nL'équipe Queen Park"],
            ['Confirmation de réservation', 'Votre réservation Queen Park du {date}',
                "Bonjour {client},\n\nNous vous confirmons votre réservation chez Queen Park :\n- Date : {date}\n- Salle : {salle}\n- Total : {total} TND\n- Avance versée : {avance} TND\n- Reste à payer : {reste} TND\n\nMerci pour votre confiance.\n\nBien cordialement,\nL'équipe Queen Park"],
            ['Rappel du reste à payer', 'Rappel : reste à payer pour votre événement du {date}',
                "Bonjour {client},\n\nVotre événement du {date} approche. Il reste {reste} TND à régler sur un total de {total} TND.\n\nMerci de passer nous voir pour finaliser le paiement.\n\nBien cordialement,\nL'équipe Queen Park"],
        ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('email_modeles');
    }
};
