<?php

namespace App\Support;

use App\Models\Utilisateur;

/**
 * Les modules du menu du personnel (config/queenpark.php) et leurs droits d'accès.
 */
final class Modules
{
    /** @return array<string, array{label: string, icone: string, permission: string|list<string>, route: ?string, ancien: string}> */
    public static function tous(): array
    {
        return config('queenpark.modules');
    }

    /** @return array{label: string, icone: string, permission: string|list<string>, route: ?string, ancien: string}|null */
    public static function trouver(string $cle): ?array
    {
        return self::tous()[$cle] ?? null;
    }

    public static function accessible(Utilisateur $utilisateur, string $cle): bool
    {
        $module = self::trouver($cle);

        return $module !== null && $utilisateur->peutVoirUne((array) $module['permission']);
    }

    /** @return array<string, array{label: string, icone: string, permission: string|list<string>, route: ?string, ancien: string}> */
    public static function visibles(Utilisateur $utilisateur): array
    {
        return array_filter(self::tous(), fn (array $m, string $cle) => self::accessible($utilisateur, $cle), ARRAY_FILTER_USE_BOTH);
    }

    public static function url(string $cle): string
    {
        $module = self::trouver($cle);

        return $module && $module['route'] ? route($module['route']) : route('module', $cle);
    }

    public static function urlAncienne(string $cle): string
    {
        return rtrim(config('queenpark.ancienne_app_url'), '/').'/'.ltrim(self::trouver($cle)['ancien'] ?? '', '/');
    }
}
