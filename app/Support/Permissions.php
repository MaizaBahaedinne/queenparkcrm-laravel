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
        'statistiques' => 'Statistiques',
    ];

    /** Les pages à cocher dans « Comptes & accès », rangées par thème : clé => [libellé, icône]. */
    public const GROUPES = [
        'Général' => ['dashboard' => ['Tableau de bord', 'bi-speedometer2'], 'statistiques' => ['Statistiques', 'bi-bar-chart-line']],
        'Réservations' => [
            'salle' => ['Salles', 'bi-building'], 'limousine' => ['Limousine', 'bi-car-front'], 'troupe' => ['Troupes', 'bi-music-note-beamed'],
            'prestation' => ['Prestations', 'bi-mic'], 'photographe' => ['Photographes', 'bi-camera'],
            'pre_reservation' => ['Pré-réservations', 'bi-hourglass-split'], 'annulation' => ['Annulations', 'bi-x-circle'],
        ],
        'Argent' => ['revenu' => ['Revenus', 'bi-graph-up-arrow'], 'comptabilite' => ['Salaires', 'bi-wallet2'], 'caisse_limousine' => ['Caisse limousine', 'bi-cash-coin']],
        'Clients' => ['messages' => ['Messages clients', 'bi-chat-dots'], 'whatsapp' => ['WhatsApp', 'bi-whatsapp'], 'satisfaction' => ['Satisfaction', 'bi-star']],
        'Réglages' => ['artiste' => ['Tarifs & artistes', 'bi-tags'], 'service' => ['Personnel', 'bi-person-vcard'], 'utilisateur' => ['Comptes & accès', 'bi-shield-lock']],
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
