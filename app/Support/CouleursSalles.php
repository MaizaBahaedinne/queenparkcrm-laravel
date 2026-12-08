<?php

namespace App\Support;

/** Couleur et lettre de chaque salle dans le calendrier (config queenpark.salles.couleurs). */
final class CouleursSalles
{
    /** @return array{lettre: string, fond: string, bord: string, texte: string} */
    public static function pour(?string $nomSalle): array
    {
        $nom = mb_strtolower((string) $nomSalle);
        foreach (config('queenpark.salles.couleurs') as $c) {
            foreach ($c['mots'] as $mot) {
                if (str_contains($nom, $mot)) {
                    return ['lettre' => $c['lettre'], 'fond' => $c['fond'], 'bord' => $c['bord'], 'texte' => $c['texte']];
                }
            }
        }

        return config('queenpark.salles.couleur_defaut') + ['lettre' => mb_strtoupper(mb_substr(trim((string) $nomSalle), 0, 1)) ?: '?'];
    }
}
