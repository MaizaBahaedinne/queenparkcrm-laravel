<?php

namespace App\Services\Vitrine;

use App\Models\VitrineHero;

/**
 * 🌐 En-têtes (heros) des pages du site vitrine : ce que l'administration a écrit (Site vitrine → En-têtes
 * des pages), sinon le texte et la photo par défaut de la page. Les fiches des salles gardent leurs propres photos.
 */
class Heros
{
    /** page => [libellé, icône, clé du surtitre, clé du titre, clé de l'introduction] (traductions vitrine.*) */
    public const PAGES = [
        'accueil' => ['Accueil', 'bi-house-heart', null, 'defauts.accueil_titre', 'defauts.accueil_sous_titre'],
        'salles' => ['Nos salles', 'bi-building', null, 'salles.titre', 'salles.intro'],
        'services' => ['Services', 'bi-stars', null, 'services.titre', 'services.intro'],
        'artistes' => ['Artistes', 'bi-mic-fill', null, 'artistes.titre', 'artistes.intro'],
        'photographe' => ['Photographe', 'bi-camera-fill', 'menu.prestations', 'prestations.photographe.titre', 'prestations.photographe.intro'],
        'limousine' => ['Limousine', 'bi-car-front-fill', 'menu.prestations', 'prestations.limousine.titre', 'prestations.limousine.intro'],
        'apropos' => ['À propos', 'bi-info-circle', null, 'apropos.titre', 'apropos.intro'],
        'programmer' => ['Programmer mon mariage', 'bi-stars', 'menu.programmer', 'programmer.titre', 'programmer.intro'],
        'avis' => ['Avis', 'bi-chat-heart', 'menu.avis', 'avis.titre', 'avis.intro'],
        'galerie' => ['Galerie', 'bi-images', 'menu.galerie', 'galerie.titre', 'galerie.intro'],
        'disponibilite' => ['Disponibilité', 'bi-calendar-check', 'menu.disponibilite', 'dispo.titre', 'dispo.intro'],
        'devis' => ['Demander un devis', 'bi-envelope-paper-heart', 'menu.devis', 'devis.titre', 'devis.intro'],
        'faq' => ['Questions fréquentes', 'bi-question-circle', 'menu.faq', 'faq.titre', 'faq.intro'],
        'blog' => ['Conseils & mariages (blog)', 'bi-journal-richtext', 'menu.blog', 'blog.titre', 'blog.intro'],
    ];

    /** Voile posé sur la photo pour garder le texte lisible : clé => libellé. */
    public const VOILES = ['leger' => 'Léger (photo très visible)', 'moyen' => 'Moyen', 'fort' => 'Fort (texte très lisible)'];

    /** Surtitre par défaut des pages qui n'en ont pas dans les traductions. */
    private const SURTITRE_ACCUEIL = 'Queen Park · Mornag';

    public function __construct(private SiteVitrine $site) {}

    /**
     * En-tête final d'une page dans une langue.
     *
     * @return array{surtitre: string, titre: string, intro: ?string, image: ?string, voile: string, personnalise: bool}
     */
    public function pour(string $page, string $langue, ?string $imageParDefaut = null): array
    {
        $h = once(fn () => VitrineHero::all()->keyBy('page'))[$page] ?? null;
        $defaut = $this->parDefaut($page, $langue);

        return [
            'surtitre' => $h?->traduit('surtitre', $langue) ?? $defaut['surtitre'],
            'titre' => $h?->traduit('titre', $langue) ?? $defaut['titre'],
            'intro' => $h?->traduit('intro', $langue) ?? $defaut['intro'],
            'image' => $h?->urlPhoto() ?? $imageParDefaut,
            'voile' => isset(self::VOILES[$h?->voile]) ? $h->voile : 'moyen',
            'personnalise' => $h !== null,
        ];
    }

    /** @return array{surtitre: string, titre: string, intro: ?string} textes par défaut (traductions, ou Textes du site pour l'accueil) */
    public function parDefaut(string $page, string $langue): array
    {
        [, , $cleSurtitre, $cleTitre, $cleIntro] = self::PAGES[$page];
        if ($page === 'accueil') {
            return ['surtitre' => self::SURTITRE_ACCUEIL, 'titre' => $this->site->texte('accueil_titre', $langue), 'intro' => $this->site->texte('accueil_sous_titre', $langue)];
        }

        return [
            'surtitre' => $cleSurtitre ? (string) trans("vitrine.$cleSurtitre", [], $langue) : 'Queen Park',
            'titre' => (string) trans("vitrine.$cleTitre", [], $langue),
            'intro' => (string) trans("vitrine.$cleIntro", [], $langue) ?: null,
        ];
    }
}
