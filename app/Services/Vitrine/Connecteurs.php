<?php

namespace App\Services\Vitrine;

use App\Models\VitrineReglage;
use Illuminate\Support\Once;

/**
 * 🌐 Connecteurs du site vitrine, réglés dans l'administration (Site vitrine → Connecteurs & SEO) :
 * vérification Google Search Console et Bing, mesure d'audience Google Analytics 4, fiche et avis Google.
 * Un champ vide = connecteur coupé.
 */
class Connecteurs
{
    /** clé => [libellé, aide, icône, type (verification | ga4 | url), exemple] */
    public const CHAMPS = [
        'google_verification' => ['Google Search Console', 'Search Console → Ajouter une propriété → « Balise HTML » : collez la balise entière ou seulement le code.', 'bi-google', 'verification', '<meta name="google-site-verification" content="…">'],
        'bing_verification' => ['Bing Webmaster Tools', 'Bing alimente aussi ChatGPT et Copilot. Méthode « Balise Meta » : collez la balise entière ou seulement le code.', 'bi-microsoft', 'verification', '<meta name="msvalidate.01" content="…">'],
        'ga4' => ['Google Analytics 4', 'Analytics → Administration → Flux de données → « ID de mesure ». Coupé automatiquement sur la préprod.', 'bi-graph-up-arrow', 'ga4', 'G-XXXXXXXXXX'],
        'fiche_google' => ['Fiche Google (Google Business Profile)', "Lien de votre fiche sur Google Maps : il relie le site à la fiche (même établissement) et sert d'itinéraire.", 'bi-geo-alt-fill', 'url', 'https://maps.app.goo.gl/…'],
        'avis_google' => ['Lien « Laisser un avis Google »', 'Google Business Profile → « Demander des avis » : copiez le lien. Un bouton apparaît sur la page Avis du site.', 'bi-star-fill', 'url', 'https://g.page/r/…/review'],
    ];

    /** @return array<string, ?string> */
    public static function valeurs(): array
    {
        return once(function () {
            $enregistres = VitrineReglage::whereIn('cle', array_keys(self::CHAMPS))->pluck('valeur', 'cle');

            return collect(self::CHAMPS)->mapWithKeys(fn ($_, $cle) => [$cle => $enregistres[$cle] ?? null])->all();
        });
    }

    public static function valeur(string $cle): ?string
    {
        return self::valeurs()[$cle] ?? null;
    }

    /** Ce que l'on colle est rangé : la balise <meta …> complète devient son seul code, l'ID Analytics passe en majuscules. */
    public static function nettoyer(string $cle, ?string $saisie): ?string
    {
        $v = trim((string) $saisie);
        if ($v === '') {
            return null;
        }

        return match (self::CHAMPS[$cle][3] ?? null) {
            'verification' => preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $v, $m) ? trim($m[1]) : $v,
            'ga4' => mb_strtoupper($v),
            default => $v,
        };
    }

    /** @return array<string, list<mixed>> règles de validation, champ par champ */
    public static function regles(): array
    {
        return collect(self::CHAMPS)->mapWithKeys(fn ($c, $cle) => ["valeurs.$cle" => match ($c[3]) {
            'verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]{8,120}$/'],
            'ga4' => ['nullable', 'string', 'regex:/^G-[A-Z0-9]{4,20}$/'],
            default => ['nullable', 'url:https', 'max:500'],
        }])->all();
    }

    /** @param array<string, ?string> $valeurs */
    public static function enregistrer(array $valeurs): void
    {
        foreach (array_keys(self::CHAMPS) as $cle) {
            VitrineReglage::updateOrCreate(['cle' => $cle], ['valeur' => $valeurs[$cle] ?? null, 'updated_at' => now()]);
        }
        Once::flush(); // les pages lues ensuite voient tout de suite les nouveaux réglages
    }
}
