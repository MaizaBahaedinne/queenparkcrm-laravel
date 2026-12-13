<?php

namespace App\Support;

use App\Models\Utilisateur;

/**
 * Les modules du menu du personnel (config queenpark.modules), leurs droits d'accès
 * et leur rangement en sous-menus (config queenpark.menu).
 *
 * Un module : label, icone, permission (null = aucune, seulement « roles »), route (null = pas encore développé),
 * parametres (paramètres de l'adresse), roles (réservé à ces types de compte), ancien (page de l'ancienne application),
 * sans_partenaire (caché aux comptes partenaires).
 */
final class Modules
{
    /** @return array<string, array<string, mixed>> */
    public static function tous(): array
    {
        return config('queenpark.modules');
    }

    /** @return array<string, mixed>|null */
    public static function trouver(string $cle): ?array
    {
        return self::tous()[$cle] ?? null;
    }

    public static function accessible(Utilisateur $utilisateur, string $cle): bool
    {
        $module = self::trouver($cle);
        if ($module === null) {
            return false;
        }
        if (isset($module['roles']) && ! in_array($utilisateur->role, $module['roles'], true)) {
            return false;
        }
        if (! empty($module['sans_partenaire']) && $utilisateur->estPartenaire()) {
            return false;
        }

        return $module['permission'] === null || $utilisateur->peutVoirUne((array) $module['permission']);
    }

    /** Pas encore développé : affiché « bientôt » dans le menu, sans lien. */
    public static function bientot(string $cle): bool
    {
        $module = self::trouver($cle);

        return $module !== null && $module['route'] === null && empty($module['ancien']);
    }

    /** @return array<string, array<string, mixed>> */
    public static function visibles(Utilisateur $utilisateur): array
    {
        return array_filter(self::tous(), fn (array $m, string $cle) => self::accessible($utilisateur, $cle), ARRAY_FILTER_USE_BOTH);
    }

    /** Première page utilisable du compte (page d'accueil après connexion). */
    public static function premier(Utilisateur $utilisateur): ?string
    {
        foreach (array_keys(self::visibles($utilisateur)) as $cle) {
            if (! self::bientot($cle)) {
                return $cle;
            }
        }

        return null;
    }

    /**
     * Le menu du compte : les modules hors groupe, puis les groupes qui ont au moins une page autorisée.
     *
     * @return list<array{cle: string, label: ?string, icone: ?string, modules: array<string, array<string, mixed>>}>
     */
    public static function menu(Utilisateur $utilisateur): array
    {
        $visibles = self::visibles($utilisateur);
        $groupes = config('queenpark.menu');
        $ranges = array_merge(...array_values(array_map(fn ($g) => $g['modules'], $groupes)));

        $menu = [];
        $seuls = array_diff_key($visibles, array_flip($ranges));
        if ($seuls) {
            $menu[] = ['cle' => '', 'label' => null, 'icone' => null, 'modules' => $seuls];
        }
        foreach ($groupes as $cle => $groupe) {
            $modules = array_intersect_key($visibles, array_flip($groupe['modules']));
            uksort($modules, fn ($a, $b) => array_search($a, $groupe['modules'], true) <=> array_search($b, $groupe['modules'], true));
            if ($modules) {
                $menu[] = ['cle' => $cle, 'label' => $groupe['label'], 'icone' => $groupe['icone'], 'modules' => $modules];
            }
        }

        return $menu;
    }

    /** Page en cours = ce module (même route, et mêmes paramètres d'adresse s'il en a). */
    public static function actif(string $cle): bool
    {
        $module = self::trouver($cle);
        if ($module === null) {
            return false;
        }
        if (request()->route('module') === $cle) {
            return true;
        }
        if (! $module['route'] || ! self::routeDuModule($module['route'])) {
            return false;
        }
        foreach ($module['parametres'] ?? [] as $nom => $valeur) {
            $demande = request()->query($nom);
            if ($demande !== null && $demande !== $valeur) {
                return false;
            }
            if ($demande === null && self::autreModuleMemeRoute($cle)) {
                // Sans paramètre : la page choisit d'elle-même ; seul le premier module de la route est marqué.
                return array_key_first(array_filter(self::tous(), fn ($m) => $m['route'] === $module['route'])) === $cle;
            }
        }

        return true;
    }

    /**
     * La page en cours appartient à cette route : la route elle-même, ou une page « fille » (crm.prospects.fiche,
     * salles.nouveau…) si aucun autre module n'a exactement cette route (whatsapp.connexion a son propre lien).
     */
    private static function routeDuModule(string $route): bool
    {
        if (request()->routeIs($route)) {
            return true;
        }
        $courante = request()->route()?->getName();

        return $courante !== null && request()->routeIs($route.'.*')
            && ! in_array($courante, array_column(self::tous(), 'route'), true);
    }

    private static function autreModuleMemeRoute(string $cle): bool
    {
        $route = self::trouver($cle)['route'];

        return count(array_filter(self::tous(), fn ($m) => $m['route'] === $route)) > 1;
    }

    public static function url(string $cle): string
    {
        $module = self::trouver($cle);

        return $module && $module['route'] ? route($module['route'], $module['parametres'] ?? []) : route('module', $cle);
    }

    public static function urlAncienne(string $cle): string
    {
        return rtrim(config('queenpark.ancienne_app_url'), '/').'/'.ltrim(self::trouver($cle)['ancien'] ?? '', '/');
    }
}
