<?php

namespace App\Support;

/** Gouvernorats et villes de Tunisie (config/tunisie.php). */
final class Tunisie
{
    /** @return list<string> */
    public static function gouvernorats(): array
    {
        return array_keys((array) config('tunisie.gouvernorats'));
    }

    /** @return list<string> */
    public static function villes(?string $gouvernorat): array
    {
        return (array) (config('tunisie.gouvernorats')[(string) $gouvernorat]['villes'] ?? []);
    }

    public static function centre(?string $gouvernorat): ?string
    {
        return config('tunisie.gouvernorats')[(string) $gouvernorat]['centre'] ?? null;
    }

    public static function villeValide(?string $gouvernorat, ?string $ville): bool
    {
        return in_array((string) $ville, self::villes($gouvernorat), true);
    }

    /** « lat,lng » dans le cadre de la Tunisie. */
    public static function contient(?string $coords): bool
    {
        if (! TrajetLimousine::coordsValides($coords)) {
            return false;
        }
        [$lat, $lng] = array_map('floatval', explode(',', (string) $coords));
        $c = config('tunisie.cadre');

        return $lat >= $c['lat_min'] && $lat <= $c['lat_max'] && $lng >= $c['lng_min'] && $lng <= $c['lng_max'];
    }
}
