<?php

namespace App\Support;

use Illuminate\Support\Str;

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

    /**
     * Contour d'une ville (OpenStreetMap, relevé une fois : resources/data/tunisie-villes.json) :
     * centre, rayon en mètres, et le tracé de la ville quand OpenStreetMap le connaît.
     *
     * @return array{centre: string, rayon: int, contour: list<array{0: float, 1: float}>}|null
     */
    public static function zoneVille(?string $gouvernorat, ?string $ville): ?array
    {
        static $villes = null;
        $villes ??= json_decode((string) @file_get_contents(resource_path('data/tunisie-villes.json')), true) ?: [];
        $v = $villes[$gouvernorat.'|'.$ville] ?? null;

        return $v ? ['centre' => (string) $v['c'], 'rayon' => (int) $v['r'], 'contour' => $v['p'] ?? []] : null;
    }

    public static function villeValide(?string $gouvernorat, ?string $ville): bool
    {
        return in_array((string) $ville, self::villes($gouvernorat), true);
    }

    /**
     * Wilaya (liste config('queenpark.wilayas')) trouvée dans une adresse écrite d'un bloc (« 12 rue X Ariana 2080 »).
     * Le gouvernorat (ou une ville connue) le plus loin dans le texte l'emporte ; un nom de gouvernorat en fin d'adresse
     * (suivi au plus d'un code postal) est retiré de l'adresse, une ville est gardée.
     *
     * @return array{adresse: ?string, wilaya: ?string}
     */
    public static function separerAdresse(?string $texte): array
    {
        $texte = trim((string) preg_replace('/\s+/u', ' ', (string) $texte));
        if ($texte === '' || ! preg_match_all("/[\p{L}\p{N}]+/u", $texte, $m, PREG_OFFSET_CAPTURE)) {
            return ['adresse' => $texte ?: null, 'wilaya' => null];
        }
        $mots = array_map(fn ($x) => self::norme($x[0]), $m[0]);
        $meilleur = null; // [fin, est gouvernorat, longueur, début, wilaya]
        foreach (self::alias() as [$alias, $wilaya, $gouv]) {
            $n = count($alias);
            for ($i = 0; $i + $n <= count($mots); $i++) {
                if (array_slice($mots, $i, $n) === $alias) {
                    $cand = [$i + $n - 1, $gouv ? 1 : 0, $n, $i, $wilaya];
                    if ($meilleur === null || array_slice($cand, 0, 3) > array_slice($meilleur, 0, 3)) {
                        $meilleur = $cand;
                    }
                }
            }
        }
        if ($meilleur === null) {
            return ['adresse' => $texte, 'wilaya' => null];
        }
        [$fin, $gouv, , $debut, $wilaya] = $meilleur;
        $apres = array_slice($mots, $fin + 1);
        $adresse = $texte;
        if ($gouv && array_filter($apres, fn ($w) => ! ctype_digit($w)) === []) {
            $coupe = $m[0][$debut][1];
            $suite = $m[0][$fin][1] + strlen($m[0][$fin][0]);
            $adresse = trim(trim(substr($texte, 0, $coupe), ' ,;-/').' '.trim(substr($texte, $suite), ' ,;-/'));
        }

        return ['adresse' => $adresse !== '' ? $adresse : null, 'wilaya' => $wilaya];
    }

    /**
     * Ville et gouvernorat cités dans un texte libre (« Coiffeur La Marsa », « Maison Hammamet ») :
     * la ville la plus longue trouvée (avec son gouvernorat), sinon un gouvernorat, sinon null.
     *
     * @return array{gouvernorat: string, ville: ?string}|null
     */
    public static function devinerLieu(?string $texte): ?array
    {
        $mots = fn (string $s) => ' '.trim((string) preg_replace('/[^a-z0-9]+/', ' ', self::norme($s))).' ';
        $t = $mots((string) $texte);
        if (trim($t) === '') {
            return null;
        }
        $sansArticle = fn (string $s) => preg_replace('/^ (le|la|el) /', ' ', $s);
        $trouve = null;
        $longueur = 0;
        foreach ((array) config('tunisie.gouvernorats') as $g => $info) {
            foreach ((array) ($info['villes'] ?? []) as $ville) {
                foreach (array_unique([$mots($ville), $sansArticle($mots($ville))]) as $v) {
                    if (strlen($v) > 4 && strlen($v) > $longueur && str_contains($t, $v)) {
                        [$trouve, $longueur] = [['gouvernorat' => $g, 'ville' => $ville], strlen($v)];
                    }
                }
            }
        }
        if ($trouve) {
            return $trouve;
        }
        foreach (self::gouvernorats() as $g) {
            if (str_contains($t, $mots($g)) || str_contains($t, (string) $sansArticle($mots($g)))) {
                return ['gouvernorat' => $g, 'ville' => null];
            }
        }
        $w = self::separerAdresse($texte)['wilaya'] ?? null; // variantes (La Manouba, Le Kef…)
        foreach ($w ? self::gouvernorats() : [] as $g) {
            if ($sansArticle($mots($g)) === $sansArticle($mots($w))) {
                return ['gouvernorat' => $g, 'ville' => null];
            }
        }

        return null;
    }

    /** @return list<array{0: list<string>, 1: string, 2: bool}> mots normalisés → wilaya, gouvernorat ? */
    private static function alias(): array
    {
        static $alias = null;
        if ($alias !== null) {
            return $alias;
        }
        $wilayas = (array) config('queenpark.wilayas');
        $vers = function (string $nom) use ($wilayas): ?string {
            foreach ($wilayas as $w) {
                if (self::norme($w) === self::norme($nom) || preg_replace('/^(le|la|el) /', '', self::norme($w)) === self::norme($nom)) {
                    return $w;
                }
            }

            return null;
        };
        $mots = fn (string $s) => array_values(array_filter(explode(' ', (string) preg_replace('/[^a-z0-9]+/', ' ', self::norme($s)))));
        $alias = [];
        foreach ($wilayas as $w) {
            $alias[] = [$mots($w), $w, true];
            $court = preg_replace('/^(Le|La|El) /u', '', $w);
            if ($court !== $w) {
                $alias[] = [$mots($court), $w, true];
                $alias[] = [$mots('El '.$court), $w, true];
            }
        }
        foreach ((array) config('tunisie.gouvernorats') as $g => $info) {
            $w = $vers($g);
            foreach ($w ? (array) ($info['villes'] ?? []) : [] as $ville) {
                $vers($ville) === null && $alias[] = [$mots($ville), $w, false];
            }
        }

        return $alias;
    }

    private static function norme(string $s): string
    {
        return mb_strtolower(trim(Str::ascii($s)));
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
