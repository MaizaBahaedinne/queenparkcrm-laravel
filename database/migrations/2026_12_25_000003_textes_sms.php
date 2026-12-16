<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un texte SMS à part pour chaque message : un SMS fait 160 caractères (70 avec un accent rare, un émoji ou de l'arabe),
 * le texte WhatsApp est bien plus long. Vide : le SMS reprend le texte WhatsApp sans émojis ni mise en forme.
 * Textes de départ courts, sans caractère qui ferait passer le SMS à 70 caractères (ê, ç, î, émojis…).
 */
return new class extends Migration
{
    public const TEXTES = [
        'contrat_nouveau' => "Bonjour {client}, votre contrat Queen Park du {date} est enregistré. Total {total} TND, avance {avance} TND, reste {reste} TND.\n{acces}",
        'pre_contrat_nouveau' => 'Bonjour {client}, pré-réservation Queen Park : salle {salle} le {date}, prix {total} TND. A payer avant le {date_limite}, sinon la salle sera libérée.',
        'paiement_recu' => 'Bonjour {client}, Queen Park confirme votre paiement de {montant} TND. Reste à payer : {reste} TND. Merci !',
        'rappel_reste_doux' => 'Bonjour {client}, votre soirée du {date} approche (J-{jours}). Pensez à régler le reste de {reste} TND. Queen Park',
        'rappel_reste' => 'Rappel Queen Park : {client}, il reste {reste} TND à régler avant votre soirée du {date} (J-{jours}).',
        'rappel_reste_urgent' => 'URGENT Queen Park : plus que {jours} jours avant votre soirée du {date}. Reste à payer : {reste} TND. Merci de passer rapidement.',
        'rappel_reste_ultime' => "Queen Park : votre soirée a lieu dans {jours} jours ({date}) et il reste {reste} TND à payer. Merci de régler aujourd'hui.",
        'acces_client' => "Queen Park, votre espace client :\n{acces}",
        'client_reponse' => 'Queen Park a répondu à votre message. Lisez-le dans votre espace : {lien}',
        'presta_nouveau' => 'Queen Park, nouvelle réservation : {date} à {heure}, {maries}, {lieu}.',
        'presta_modif' => 'Queen Park, réservation modifiée : {date} à {heure}, {maries}, {lieu}.',
        'presta_annul' => 'Queen Park : la réservation du {date} ({maries}) est annulée.',
        'presta_rappel' => 'Queen Park, rappel : demain {date} à {heure}, {maries}, {lieu}.',
        'fete_ramadan' => 'Queen Park vous souhaite un bon mois de Ramadan, à vous et à votre famille. Ramadan Moubarak !',
        'fete_aid_fitr' => 'Queen Park vous souhaite un joyeux Aid el-Fitr, à vous et à votre famille. Aid Moubarak !',
        'fete_aid_adha' => 'Queen Park vous souhaite un joyeux Aid el-Adha, à vous et à votre famille. Aid Moubarak !',
        'fete_an_hegirien' => 'Queen Park vous souhaite une bonne année hégirienne, à vous et à votre famille.',
        'fete_mouled' => 'Queen Park vous souhaite un bon Mouled, à vous et à votre famille.',
        'fete_an_nouveau' => 'Queen Park vous souhaite une bonne et heureuse année, à vous et à votre famille !',
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('whatsapp_modeles', 'texte_sms')) {
            Schema::table('whatsapp_modeles', function (Blueprint $t) {
                $t->text('texte_sms')->nullable()->after('texte');
            });
        }
        foreach (self::TEXTES as $code => $texte) {
            DB::table('whatsapp_modeles')->where('code', $code)->whereNull('texte_sms')->update(['texte_sms' => $texte]);
        }
    }

    public function down(): void
    {
        Schema::table('whatsapp_modeles', function (Blueprint $t) {
            $t->dropColumn('texte_sms');
        });
    }
};
