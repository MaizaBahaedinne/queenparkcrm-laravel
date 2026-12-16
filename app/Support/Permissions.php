<?php

namespace App\Support;

/**
 * Les clés de permission de Queen Park (une par module), reprises telles quelles de l'ancienne application.
 */
final class Permissions
{
    public const TOUT = 'all';

    /** Clé → libellé affiché dans « Équipe & Accès ». */
    public const LIBELLES = [
        'dashboard' => 'Tableau de bord',
        'salle' => 'Salles',
        'limousine' => 'Limousine',
        'caisse_limousine' => 'Caisse limousine',
        'suivi_limousine' => 'Suivi GPS de la limousine',
        'lieux' => 'Lieux (adresses)',
        'gestion_salles' => 'Gestion des salles', 'grille_tarifaire' => 'Grille tarifaire (modifier les prix)',
        'troupe' => 'Troupe',
        'prestation' => 'Prestation',
        'photographe' => 'Photographe',
        'annulation' => 'Annulations',
        'pre_reservation' => 'Pré-réservations',
        'revenu' => 'Revenus',
        'artiste' => 'Tarifs & artistes',
        'service' => 'Personnel',
        'utilisateur' => 'Comptes & accès',
        'comptabilite' => 'Salaires',
        'satisfaction' => 'Satisfaction',
        'whatsapp' => 'WhatsApp',
        'messages' => 'Messages clients',
        'email' => 'E-mails',
        'statistiques' => 'Statistiques',
        'crm' => 'CRM / Prospects',
        'vitrine' => 'Site vitrine',
    ];

    /** Les pages à cocher dans « Comptes & accès », rangées par thème : clé => [libellé, icône]. */
    public const GROUPES = [
        'Général' => ['dashboard' => ['Tableau de bord', 'bi-speedometer2']],
        'CRM' => ['crm' => ['Prospects', 'bi-person-plus'], 'pre_reservation' => ['Pré-réservations (devis)', 'bi-hourglass-split']],
        'Réservation' => [
            'salle' => ['Salles', 'bi-building'], 'limousine' => ['Limousine', 'bi-car-front'], 'suivi_limousine' => ['Suivi GPS limousine', 'bi-geo-alt'], 'troupe' => ['Troupes', 'bi-music-note-beamed'],
            'prestation' => ['Prestations', 'bi-mic'], 'photographe' => ['Photographes', 'bi-camera'], 'annulation' => ['Annulations', 'bi-x-circle'],
        ],
        'Finance' => ['revenu' => ['Revenus', 'bi-graph-up-arrow'], 'caisse_limousine' => ['Caisse limousine', 'bi-cash-coin'], 'artiste' => ['Tarifs & artistes', 'bi-tags'], 'grille_tarifaire' => ['Grille tarifaire (modifier)', 'bi-cash-stack']],
        'Statistique' => ['statistiques' => ['Statistiques', 'bi-bar-chart-line'], 'satisfaction' => ['Satisfaction', 'bi-star']],
        'Communication' => ['messages' => ['Messages clients', 'bi-chat-dots'], 'whatsapp' => ['WhatsApp & SMS', 'bi-whatsapp'], 'email' => ['E-mails', 'bi-envelope'], 'vitrine' => ['Site vitrine', 'bi-globe2']],
        'Ressources humaines' => ['service' => ['Personnel', 'bi-person-vcard'], 'comptabilite' => ['Salaires', 'bi-wallet2']],
        'Administration' => ['utilisateur' => ['Comptes & accès', 'bi-shield-lock'], 'lieux' => ['Lieux (adresses)', 'bi-pin-map'], 'gestion_salles' => ['Gestion des salles', 'bi-building-gear']],
    ];

    public const SERVICES_PARTENAIRES = ['photographe', 'troupe', 'limousine', 'prestation'];

    /** @return list<string> */
    public static function cles(): array
    {
        return array_keys(self::LIBELLES);
    }

    /**
     * Lit le texte stocké en base : liste « a,b,c » ou ancien format JSON « ["a","b"] ».
     *
     * @return list<string>
     */
    public static function analyser(?string $texte): array
    {
        $nettoye = mb_strtolower(str_replace(['[', ']', '"', "'", ' '], '', (string) $texte));

        return array_values(array_unique(array_filter(explode(',', $nettoye), 'strlen')));
    }
}
