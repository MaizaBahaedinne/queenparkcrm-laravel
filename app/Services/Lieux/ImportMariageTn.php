<?php

namespace App\Services\Lieux;

use App\Models\LieuSauvegarde;
use App\Support\Tunisie;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * 📍 Import de lieux depuis l'annuaire public mariage.com.tn (salles, hôtels, coiffeurs, hammams, maisons d'hôtes).
 * Seulement les faits utiles au trajet : nom, adresse, gouvernorat, ville, point GPS. Ni descriptions, ni photos, ni prix.
 * Relançable : un lieu déjà importé (même « source ») est mis à jour sans écraser ce qui a été corrigé à la main.
 */
class ImportMariageTn
{
    /** catégorie de l'annuaire → [type de lieu, note] */
    public const CATEGORIES = [
        'salles-des-fetes' => ['salle', null],
        'hotels' => ['hotel', null],
        'coiffeurs-femme' => ['coiffeur', 'Coiffeuse (femmes)'],
        'coiffeurs-homme' => ['coiffeur', 'Coiffeur (hommes)'],
        'hammams' => ['hammam', null],
        'maisons-hotes' => ['hotel', "Maison d'hôte"],
    ];

    /**
     * @param  list<string>  $categories
     * @return array<string, array{recus: int, crees: int, mis_a_jour: int, ignores: int}>
     */
    public function importer(array $categories = []): array
    {
        $rapport = [];
        foreach ($categories ?: array_keys(self::CATEGORIES) as $slug) {
            if (! isset(self::CATEGORIES[$slug])) {
                throw new RuntimeException("Catégorie inconnue : {$slug}");
            }
            $r = ['recus' => 0, 'crees' => 0, 'mis_a_jour' => 0, 'ignores' => 0];
            foreach ($this->lire($slug) as $x) {
                $r['recus']++;
                $r[$this->enregistrer($x, ...self::CATEGORIES[$slug])]++;
            }
            $rapport[$slug] = $r;
        }

        return $rapport;
    }

    /** @return list<array<string, mixed>> toutes les pages d'une catégorie */
    private function lire(string $slug): array
    {
        $tout = [];
        $base = rtrim((string) config('queenpark.limousine.import_lieux_url'), '/');
        for ($page = 1; $page <= 50; $page++) {
            try {
                $r = Http::timeout(30)->retry(2, 1000, throw: false)->withHeaders(['User-Agent' => 'QueenPark-CRM/1.0', 'Accept' => 'application/json'])
                    ->get($base.'/service', ['locale' => 'fr', 'limit' => 100, 'page' => $page, 'category' => $slug]);
            } catch (ConnectionException $e) {
                throw new RuntimeException("Annuaire injoignable pour « {$slug} » : ".mb_substr($e->getMessage(), 0, 160));
            }
            if (! $r->successful() || ! is_array($r->json('data'))) {
                throw new RuntimeException("Annuaire injoignable pour « {$slug} » (HTTP {$r->status()}).");
            }
            array_push($tout, ...$r->json('data'));
            if (! $r->json('pagination.hasMore')) {
                break;
            }
        }

        return $tout;
    }

    /** @return 'crees'|'mis_a_jour'|'ignores' */
    private function enregistrer(array $x, string $type, ?string $note): string
    {
        $nom = trim(html_entity_decode((string) ($x['title'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $coords = round((float) ($x['latitude'] ?? 0), 6).','.round((float) ($x['longitude'] ?? 0), 6);
        if ($nom === '' || ! isset($x['id']) || ! Tunisie::contient($coords)) {
            return 'ignores';
        }
        $source = 'mariage.com.tn:'.(int) $x['id'];
        $gouvernorat = in_array($g = trim((string) ($x['state']['defaultName'] ?? '')), Tunisie::gouvernorats(), true) ? $g : null;
        $infos = [
            'type' => $type,
            'adresse' => mb_substr(trim((string) ($x['address'] ?? '')), 0, 255) ?: null,
            'gouvernorat' => $gouvernorat,
            'ville' => $gouvernorat ? self::ville($gouvernorat, (string) ($x['city'] ?? '')) : null,
            'note' => $note,
        ];
        [$lat, $lng] = explode(',', $coords);

        // déjà importé, ou même nom saisi à la main : on complète sans écraser
        $lieu = LieuSauvegarde::where('source', $source)->first()
            ?? LieuSauvegarde::whereNull('source')->whereRaw('LOWER(TRIM(nom_lieu)) = ?', [mb_strtolower($nom)])->first();
        if ($lieu) {
            $lieu->forceFill(['source' => $source, 'modifie_le' => now()]
                + array_filter($infos, fn ($v, $k) => $v !== null && blank($lieu->{$k}), ARRAY_FILTER_USE_BOTH))->save();

            return 'mis_a_jour';
        }
        $nomLibre = LieuSauvegarde::whereRaw('LOWER(TRIM(nom_lieu)) = ?', [mb_strtolower($nom)])->exists() ? $nom.' ('.($infos['ville'] ?? $x['city'] ?? 'bis').')' : $nom;
        LieuSauvegarde::forceCreate(['nom_lieu' => mb_substr($nomLibre, 0, 255), 'latitude' => (float) $lat, 'longitude' => (float) $lng,
            'source' => $source, 'utilisations' => 0, 'archive' => false, 'modifie_le' => now()] + $infos);

        return 'crees';
    }

    /** Ville de l'annuaire → ville de notre liste (« Marsa » → « La Marsa », « Sfax-ville » → « Sfax Ville »), sinon null. */
    /** Quartiers connus de l'annuaire → ville de notre liste */
    private const ALIAS = [
        'gammarth' => 'La Marsa', 'lac1' => 'Les Berges du Lac', 'lac2' => 'Les Berges du Lac', 'lac' => 'Les Berges du Lac',
        'jardinsdecarthage' => 'Carthage', 'sitearcheologiquedecarthage' => 'Carthage',
    ];

    public static function ville(string $gouvernorat, string $ville): ?string
    {
        $alias = self::ALIAS[preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii(trim($ville))))] ?? null;
        if ($alias !== null && Tunisie::villeValide($gouvernorat, $alias)) {
            return $alias;
        }
        $normaliser = fn (string $v) => preg_replace('/[^a-z0-9]/', '', preg_replace('/^(el|la|le|les)\s+/', '', Str::lower(Str::ascii(trim($v)))));
        $cherche = $normaliser($ville);
        $sansVille = preg_replace('/ville$/', '', $cherche);
        if ($cherche === '') {
            return null;
        }
        foreach (Tunisie::villes($gouvernorat) as $v) {
            $n = $normaliser($v);
            if ($n === $cherche || preg_replace('/ville$/', '', $n) === $sansVille) {
                return $v;
            }
        }
        foreach (Tunisie::villes($gouvernorat) as $v) {
            $n = $normaliser($v);
            // « Hammamet Sud » → « Hammamet » : notre nom au début du leur
            if ((strlen($cherche) >= 5 && levenshtein($n, $cherche) <= 2) || (strlen($sansVille) >= 5 && str_starts_with($n, $sansVille))
                || (strlen($n) >= 6 && str_starts_with($cherche, $n))) {
                return $v;
            }
        }

        return null;
    }
}
