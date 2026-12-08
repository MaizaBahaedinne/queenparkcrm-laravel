<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Données de départ des messages WhatsApp, comme les anciennes migrations (config/migrations.php) :
 * textes des messages, administration, contacts troupe / limousine, date de mise en route des messages.
 * Tout est ajouté seulement s'il manque : la vraie base garde ses textes, ses numéros et ses réglages.
 */
return new class extends Migration
{
    public function up(): void
    {
        $modeles = [
            ['contrat_nouveau', 'Client : nouveau contrat',
                "Bonjour {client},\nMerci pour votre confiance ! Votre contrat Queen Park est bien enregistré.\n📅 Date : {date}\n🏛️ {service}\n💰 Total : {total} TND | Avance : {avance} TND | Reste : {reste} TND\n{acces}\nQueen Park"],
            ['pre_contrat_nouveau', 'Client : pré-réservation',
                "Bonjour {client},\nVotre pré-réservation chez Queen Park est bien enregistrée.\n🏛️ Salle : {salle}\n📅 Date : {date}\n🕗 Heure : {heure}\n✨ Options : {options}\n💰 Prix : {total} TND\n⏳ Date limite de paiement (مهلة الدفع) : {date_limite}\nAprès cette date, la salle sera libérée.\nQueen Park"],
            ['paiement_recu', 'Client : paiement reçu',
                "Bonjour {client},\nNous confirmons la réception de votre paiement de {montant} TND ({service}).\n💰 Prix {service} : {total} TND\n✅ Payé : {avance} TND | Reste : {reste} TND\nMerci ! Queen Park"],
            ['rappel_reste', 'Client : rappel du reste (30 jours avant)',
                "Bonjour {client},\nVotre événement du {date} approche (J-{jours}).\nIl reste {reste} TND à régler. Merci de passer pour finaliser le paiement.\nQueen Park"],
            ['presta_nouveau', 'Prestataire : nouvelle réservation',
                "Bonjour {presta},\nNouvelle réservation Queen Park :\n📅 {date} à {heure}\n💑 {maries}\n📍 {lieu}\n{details}"],
            ['presta_modif', 'Prestataire : modification',
                "Bonjour {presta},\n⚠️ Modification de la réservation Queen Park :\n📅 {date} à {heure}\n💑 {maries}\n📍 {lieu}\n{details}"],
            ['presta_annul', 'Prestataire : annulation',
                "Bonjour {presta},\n❌ La réservation Queen Park du {date} ({maries}) est annulée."],
            ['presta_rappel', 'Prestataire : rappel J-1',
                "Bonjour {presta},\n⏰ Rappel : demain {date} à {heure}\n💑 {maries}\n📍 {lieu}\n{details}"],
            ['limo_jour', 'Chauffeur : trajet du jour',
                "Bonjour {presta},\n🚗 Trajet d'aujourd'hui {date} à {heure}\n💑 {maries}\n\n{trajet}"],
            ['admin_contrat', 'Administration : nouveau contrat',
                "📢 Nouveau contrat : {service}\n👤 Par : {par}\n🕒 Enregistré le : {date_operation}\n📅 Date de l'événement : {date}\n💑 {maries} (client : {client})\n💰 Prix : {total} TND | Avance : {avance} TND | Reste : {reste} TND"],
            ['admin_paiement', 'Administration : paiement reçu',
                "💵 Paiement reçu : {service}\n💰 Montant : {montant} TND\n👤 Reçu par : {par}\n🕒 Le : {date_operation}\n📅 Date de l'événement : {date}\n💑 {maries} (client : {client})\n📊 Total payé : {avance} TND | Reste : {reste} TND"],
            ['acces_client', "Client : accès à l'espace client",
                "Bonjour {client},\nVoici vos accès à votre espace client Queen Park (contrat, paiements, messages) :\n{acces}\nQueen Park"],
            ['client_reponse', 'Client : réponse à son message',
                "Bonjour {client},\nQueen Park a répondu à votre message :\n\n{texte}\n\n🔐 Votre espace : {lien}"],
            ['admin_message_client', "Administration : message d'un client",
                "💬 Nouveau message client\n💑 {maries} (contrat #{contrat}, le {date})\n👤 {client}\n\n{texte}"],
            ['admin_rappel_demande', "Administration : rappel d'une demande client (jour J)",
                "📌 Rappel — demande du client pour AUJOURD'HUI\n💑 {maries} (contrat #{contrat}, le {date})\n👤 {client}\n\n{texte}{note}"],
            ['fete_ramadan', 'Fête : Ramadan', "Bonjour {client},\n🌙 رمضان مبارك، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite un bon mois de Ramadan, à vous et à votre famille."],
            ['fete_aid_fitr', 'Fête : Aïd el-Fitr', "Bonjour {client},\n🎉 عيدكم مبارك، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite un joyeux Aïd el-Fitr, à vous et à votre famille."],
            ['fete_aid_adha', 'Fête : Aïd el-Adha', "Bonjour {client},\n🐑 عيد أضحى مبارك، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite un joyeux Aïd el-Adha, à vous et à votre famille."],
            ['fete_an_hegirien', 'Fête : Nouvel an hégirien', "Bonjour {client},\n🕌 سنة هجرية مباركة، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite une bonne année hégirienne."],
            ['fete_mouled', 'Fête : Mouled', "Bonjour {client},\n🕯️ مولد نبوي شريف مبارك، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite un bon Mouled, à vous et à votre famille."],
            ['fete_an_nouveau', 'Fête : Nouvel an', "Bonjour {client},\n🎆 سنة سعيدة، كل عام وأنتم بخير\nToute l'équipe Queen Park vous souhaite une bonne et heureuse année, à vous et à votre famille."],
        ];
        DB::table('whatsapp_modeles')->insertOrIgnore(array_map(fn ($m) => ['code' => $m[0], 'titre' => $m[1], 'texte' => $m[2], 'actif' => 1], $modeles));

        if (! DB::table('whatsapp_admins')->exists()) {
            DB::table('whatsapp_admins')->insert([
                ['nom' => 'Propriétaire', 'services' => 'salle', 'evenements' => 'paiement', 'actif' => 1],
                ['nom' => 'Haythem', 'services' => 'limousine,troupe,photographe,prestation', 'evenements' => 'contrat,paiement', 'actif' => 1],
            ]);
        }
        DB::table('contacts_prestataires')->insertOrIgnore([
            ['type' => 'troupe', 'nom' => 'Troupe Lahmedi'],
            ['type' => 'limousine', 'nom' => 'Porsche Cayenne Limousine'],
        ]);

        // Les messages « nouveau contrat / paiement » ne partent que pour ce qui est créé après la mise en route.
        DB::table('parametres')->insertOrIgnore([
            ['cle' => 'notif_debut', 'valeur' => now()->format('Y-m-d H:i:s')],
            ['cle' => 'notif_paiement_min_id', 'valeur' => (string) (DB::table('paiements')->max('id') ?? 0)],
        ]);
    }

    public function down(): void
    {
        // Rien : les textes et les numéros ont pu être modifiés depuis.
    }
};
