<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Relances du reste à payer, comme l'ancienne application (QueenOnline, SMS::autoRelanceCronTest) :
 * J-40 et J-31 (douce), J-29, J-25, J-20 (rappel), J-15, J-12, J-7, J-5 (urgente, aussi au 2e numéro), J-3 (dernière),
 * et le jour J une alerte à l'administration si le reste n'est toujours pas payé.
 * Les textes sont ajoutés seulement s'ils manquent : un texte déjà modifié dans le CRM est gardé.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('whatsapp_modeles')->insertOrIgnore(array_map(fn ($m) => ['code' => $m[0], 'titre' => $m[1], 'texte' => $m[2], 'actif' => 1], [
            ['rappel_reste_doux', 'Client : relance douce du reste (J-40, J-31)',
                "Bonjour {client},\nVotre fête du {date} approche (J-{jours}) 🎉\nPour que tout soit prêt, pensez à régler le reste de {reste} TND.\nQueen Park"],
            ['rappel_reste_urgent', 'Client : relance urgente du reste (J-15, J-12, J-7, J-5)',
                "Bonjour {client},\n⚠️ Plus que {jours} jours avant votre fête du {date}.\nLe reste de {reste} TND n'est pas encore réglé : merci de passer rapidement chez Queen Park.\nQueen Park"],
            ['rappel_reste_ultime', 'Client : dernière relance du reste (J-3)',
                "Bonjour {client},\n🚨 Votre fête a lieu dans {jours} jours ({date}) et il reste {reste} TND à régler.\nMerci de régler dès aujourd'hui pour confirmer tous vos services.\nQueen Park"],
            ['admin_reste_jour_j', 'Administration : reste non payé le jour de la fête',
                "🚨 Fête aujourd'hui, reste non payé\n💑 {maries} (client : {client})\n🏛️ {service}\n📅 {date}\n💰 Total : {total} TND | Payé : {avance} TND | Reste : {reste} TND"],
        ]));
        DB::table('whatsapp_modeles')->where('code', 'rappel_reste')->where('titre', 'Client : rappel du reste (30 jours avant)')
            ->update(['titre' => 'Client : rappel du reste (J-29, J-25, J-20)']);

        // L'alerte du jour J va à ceux qui reçoivent déjà les paiements des salles (dans l'ancienne application : deux numéros fixes).
        DB::table('whatsapp_admins')->where('actif', 1)->get()->each(function ($a) {
            $ev = array_filter(explode(',', (string) $a->evenements));
            if (in_array('salle', explode(',', (string) $a->services), true) && in_array('paiement', $ev, true) && ! in_array('reste', $ev, true)) {
                DB::table('whatsapp_admins')->where('id', $a->id)->update(['evenements' => implode(',', [...$ev, 'reste'])]);
            }
        });
    }

    public function down(): void
    {
        // Rien : les textes ont pu être modifiés depuis.
    }
};
