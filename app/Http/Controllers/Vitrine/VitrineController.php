<?php

namespace App\Http\Controllers\Vitrine;

use App\Http\Controllers\Controller;
use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\PackPhoto;
use App\Models\Satisfaction;
use App\Services\Satisfaction\SatisfactionService;
use App\Services\Tarifs\PhotoArtiste;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** 🌐 Pages publiques du site vitrine (aucune connexion, aucun prix, aucun client). */
class VitrineController extends Controller
{
    public function __construct(private SiteVitrine $site) {}

    /** « / » du site : la langue du navigateur (fr, ar ou en), français par défaut. */
    public function racine(Request $request): RedirectResponse
    {
        $langue = $request->getPreferredLanguage(SiteVitrine::LANGUES) ?: 'fr';

        return redirect()->route('vitrine.accueil', ['langue' => $langue]);
    }

    public function accueil(): View
    {
        [$satisfaction, $nbAvis] = $this->site->satisfaction();
        $salles = $this->site->salles();

        return view('vitrine.accueil', [
            'salles' => $salles,
            'avis' => $this->site->avis(6),
            'galerie' => $this->site->galerie(8),
            'couverture' => $this->site->couverture(),
            'chiffres' => array_filter([
                'salles' => $salles->count() ?: null,
                'invites' => $salles->max('capacite') ?: null,
                'avis' => $satisfaction !== null && $nbAvis >= 5 ? $satisfaction.' %' : null,
                'evenements' => ($n = $this->site->fetesCelebrees()) ? number_format($n, 0, ',', ' ').'+' : null,
            ]),
        ]);
    }

    public function salles(): View
    {
        return view('vitrine.salles', ['salles' => $this->site->salles()]);
    }

    public function salle(string $langue, string $slug): View
    {
        $salle = $this->site->salle($slug) ?? abort(404);

        return view('vitrine.salle', ['salle' => $salle, 'autres' => $this->site->salles()->where('slug', '!=', $slug)->values()]);
    }

    public function services(): View
    {
        $avecPhoto = fn ($liste, string $colonne) => $liste->map(fn ($x) => ['nom' => $x->{$colonne}, 'photo' => PhotoArtiste::url($x->photo)]);

        return view('vitrine.services', [
            'chanteurs' => $avecPhoto(Chanteur::orderBy('ordre')->orderBy('id')->get(), Chanteur::COLONNE_NOM),
            'artistes' => $avecPhoto(Artiste::orderBy('ordre')->orderBy('id')->get(), Artiste::COLONNE_NOM),
            'packs' => PackPhoto::orderBy('ordre')->orderBy('id')->pluck(PackPhoto::COLONNE_NOM),
        ]);
    }

    public function avis(): View
    {
        [$satisfaction, $nbAvis] = $this->site->satisfaction();

        return view('vitrine.avis', ['avis' => $this->site->avis(30), 'satisfaction' => $satisfaction, 'nbAvis' => $nbAvis]);
    }

    public function galerie(): View
    {
        return view('vitrine.galerie', ['photos' => $this->site->galerie()]);
    }

    /** Photo d'un avis : seulement si l'administration l'a choisie pour être montrée. */
    public function photoAvis(Satisfaction $satisfaction, SatisfactionService $service): Response
    {
        abort_unless($satisfaction->afficher_diaporama, 404);
        [$contenu, $mime] = $service->photo($satisfaction) ?? abort(404);

        return response($contenu, 200, ['Content-Type' => $mime, 'Cache-Control' => 'public, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function sitemap(): Response
    {
        $pages = ['accueil', 'salles', 'services', 'avis', 'galerie', 'disponibilite', 'devis'];
        $urls = [];
        foreach (SiteVitrine::LANGUES as $l) {
            foreach ($pages as $p) {
                $urls[] = route("vitrine.$p", ['langue' => $l]);
            }
            foreach ($this->site->salles() as $s) {
                $urls[] = route('vitrine.salle', ['langue' => $l, 'slug' => $s->slug]);
            }
        }

        return response()->view('vitrine.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }
}
