<?php

namespace App\Support;

use App\Models\Utilisateur;

/**
 * Super admin : passer d'une interface à l'autre depuis son menu (administration, espace serveur, espaces des partenaires).
 * L'espace serveur s'ouvre en aperçu, pour le serveur choisi (EspaceServeurService::fiche).
 */
final class Interfaces
{
    /** Clé de session : fiche du serveur regardée en aperçu. */
    public const APERCU_SERVEUR = 'qp.apercu_serveur';

    /** @return list<array{cle: string, label: string, court: string, icone: string, url: string, actif: bool}> */
    public static function liste(?Utilisateur $u): array
    {
        if (! $u?->estSuperAdmin()) {
            return [];
        }
        $partenaires = ['limousine' => ['Limousine', 'bi-car-front-fill'], 'troupe' => ['Troupe', 'bi-music-note-beamed'],
            'prestation' => ['Artiste', 'bi-mic-fill'], 'photographe' => ['Photographe', 'bi-camera-fill']];
        $liste = [
            ['cle' => 'admin', 'label' => 'Administration', 'court' => 'Admin', 'icone' => 'bi-speedometer2', 'url' => route('accueil'),
                'actif' => ! request()->routeIs('serveur.*', 'partenaire.*')],
            ['cle' => 'serveur', 'label' => 'Espace serveur', 'court' => 'Serveur', 'icone' => 'bi-person-badge', 'url' => route('serveur.accueil'), 'actif' => request()->routeIs('serveur.*')],
        ];
        foreach ($partenaires as $service => [$label, $icone]) {
            $liste[] = ['cle' => $service, 'label' => 'Espace '.mb_strtolower($label), 'court' => $label, 'icone' => $icone, 'url' => route('partenaire.espace', $service),
                'actif' => request()->routeIs('partenaire.*') && request()->route('service') === $service];
        }

        return $liste;
    }
}
