<?php

namespace App\Support;

/** Lien vers la fiche d'une réservation selon son service, et son numéro affiché (« Salle N° 2466 »). */
class LienReservation
{
    public const TYPES = ['salle' => 'Salle', 'troupe' => 'Troupe', 'prestation' => 'Prestation', 'photographe' => 'Photographe', 'limousine' => 'Limousine'];

    public static function fiche(?string $type, int $id): string
    {
        return match ($type ?? 'salle') {
            'salle' => route('contrats.fiche', $id),
            'limousine' => route('limousine.fiche', $id),
            default => route('services.fiche', $id),
        };
    }

    public static function numero(?string $type, mixed $numero, int $id): string
    {
        return (self::TYPES[$type ?? ''] ?? 'Réservation').' N° '.($numero ?: $id);
    }
}
