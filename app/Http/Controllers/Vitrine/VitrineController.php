<?php

namespace App\Http\Controllers\Vitrine;

use App\Http\Controllers\Controller;
use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\PackPhoto;
use App\Models\Satisfaction;
use App\Models\VitrineArticle;
use App\Services\Satisfaction\SatisfactionService;
use App\Services\Tarifs\PhotoArtiste;
use App\Services\Vitrine\Connecteurs;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route as RouteLaravel;
use Illuminate\Support\Facades\Route;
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
            'artistes' => $this->site->artistes()->take(8),
            'chiffres' => $this->chiffres($salles, $satisfaction, $nbAvis),
        ]);
    }

    /** Les chiffres montrés (accueil, à propos) : seulement ceux qui sont flatteurs et sûrs. */
    private function chiffres($salles, ?int $satisfaction, int $nbAvis): array
    {
        return array_filter([
            'salles' => $salles->count() ?: null,
            'invites' => $salles->max('capacite') ?: null,
            'avis' => $satisfaction !== null && $nbAvis >= 5 ? $satisfaction.' %' : null,
            'evenements' => ($n = $this->site->fetesCelebrees()) ? number_format($n, 0, ',', ' ').'+' : null,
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
        // noms propres (« adel tlili » → « Adel Tlili »), un seul par nom
        $avecPhoto = fn ($liste, string $colonne) => $liste->map(fn ($x) => ['nom' => SiteVitrine::nomPropre($x->{$colonne}), 'photo' => PhotoArtiste::url($x->photo)])
            ->unique(fn ($x) => mb_strtolower($x['nom']))->values();

        return view('vitrine.services', [
            'chanteurs' => $avecPhoto(Chanteur::orderBy('ordre')->orderBy('id')->get(), Chanteur::COLONNE_NOM),
            'artistes' => $avecPhoto(Artiste::orderBy('ordre')->orderBy('id')->get(), Artiste::COLONNE_NOM),
            'packs' => PackPhoto::orderBy('ordre')->orderBy('id')->pluck(PackPhoto::COLONNE_NOM),
        ]);
    }

    public function artistes(): View
    {
        return view('vitrine.artistes', ['artistes' => $this->site->artistes()]);
    }

    public function artiste(string $langue, string $slug): View
    {
        $artistes = $this->site->artistes();
        $artiste = $artistes->firstWhere('slug', $slug) ?? abort(404);

        return view('vitrine.artiste', ['artiste' => $artiste, 'autres' => $artistes->where('slug', '!=', $slug)->take(4)->values()]);
    }

    public function photographe(): View
    {
        return view('vitrine.prestation', [
            'page' => 'photographe',
            'medias' => $this->site->medias('photographe'),
            'packs' => PackPhoto::orderBy('ordre')->orderBy('id')->get(['id', PackPhoto::COLONNE_NOM, 'couleur']),
        ]);
    }

    public function limousine(): View
    {
        return view('vitrine.prestation', ['page' => 'limousine', 'medias' => $this->site->medias('limousine'), 'packs' => collect()]);
    }

    public function apropos(): View
    {
        [$satisfaction, $nbAvis] = $this->site->satisfaction();
        $salles = $this->site->salles();

        return view('vitrine.apropos', [
            'galerie' => $this->site->photosSite(6),
            'couverture' => $this->site->couverture(),
            'avis' => $this->site->avis(3),
            'chiffres' => $this->chiffres($salles, $satisfaction, $nbAvis),
        ]);
    }

    public function avis(): View
    {
        [$satisfaction, $nbAvis] = $this->site->satisfaction();

        return view('vitrine.avis', ['avis' => $this->site->avis(30), 'satisfaction' => $satisfaction, 'nbAvis' => $nbAvis, 'lienAvisGoogle' => Connecteurs::valeur('avis_google')]);
    }

    /** Galerie : vide, elle n'est ni dans le menu ni ouverte (une page « bientôt » ne donne pas confiance). */
    private function galerieVide(): bool
    {
        return $this->site->galerie(1)->isEmpty();
    }

    public function galerie(string $langue): View|RedirectResponse
    {
        if ($this->galerieVide()) {
            return redirect()->route('vitrine.accueil', ['langue' => $langue]);
        }

        return view('vitrine.galerie', ['photos' => $this->site->galerie()]);
    }

    public function faq(): View
    {
        return view('vitrine.faq', ['questions' => $this->site->faq()]);
    }

    /** Blog : guides, mariages réels et actualités écrits dans la langue de la page (filtre par type). */
    public function blog(Request $request, string $langue): View
    {
        $type = array_key_exists((string) $request->query('type'), VitrineArticle::TYPES) ? (string) $request->query('type') : null;
        $tous = $this->site->articles($langue);

        return view('vitrine.blog', [
            'articles' => $type ? $tous->where('type', $type)->values() : $tous,
            'type' => $type,
            'types' => $tous->pluck('type')->unique()->values()->all(),
        ]);
    }

    /**
     * Un article. Pas encore traduit dans cette langue : renvoi vers la version française.
     * Brouillon : visible seulement par le lien d'aperçu signé donné dans l'administration.
     */
    public function article(Request $request, string $langue, string $slug): View|RedirectResponse
    {
        $article = VitrineArticle::with(['photos', 'salle'])->where('slug', $slug)->first() ?? abort(404);
        $apercu = $request->has('signature') && $request->hasValidSignature();
        abort_unless($article->estEnLigne() || $apercu, 404);
        if (! $article->aLaLangue($langue)) {
            abort_unless($article->aLaLangue('fr'), 404);

            return redirect()->route('vitrine.article', ['langue' => 'fr', 'slug' => $slug]);
        }
        $fiche = $article->id_salle ? $this->site->salles()->firstWhere('id_salle', $article->id_salle) : null;

        return view('vitrine.article', [
            'article' => $article, 'apercu' => ! $article->estEnLigne(), 'fiche' => $fiche,
            'autres' => $this->site->articles($langue)->where('id', '!=', $article->id)->take(3)->values(),
        ]);
    }

    /** Pages légales : confidentialité, conditions d'utilisation, suppression des données (en français). */
    public function legal(Request $request): View
    {
        return view('vitrine.legal', ['page' => $request->route('page')]);
    }

    /** Photo d'un avis : seulement si l'administration l'a choisie pour être montrée. */
    public function photoAvis(Satisfaction $satisfaction, SatisfactionService $service): Response
    {
        abort_unless($satisfaction->afficher_diaporama, 404);
        [$contenu, $mime] = $service->photo($satisfaction) ?? abort(404);

        return response($contenu, 200, ['Content-Type' => $mime, 'Cache-Control' => 'public, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    /**
     * robots.txt : le site public est ouvert à tous les robots (moteurs de recherche et moteurs IA) ; les pages
     * du personnel et de l'espace client sont fermées. La liste est tirée des routes : un nouveau module y entre seul.
     */
    public function robots(): Response
    {
        if (config('queenpark.vitrine.noindex')) {
            return response("# Site de test : fermé aux moteurs de recherche.\nUser-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        $publics = ['', 'avis', 'robots.txt', 'sitemap.xml', 'llms.txt', 'storage', 'up', ...SiteVitrine::LANGUES];
        $prives = collect(Route::getRoutes()->getRoutes())
            ->map(fn (RouteLaravel $r) => explode('/', $r->uri())[0])
            ->unique()
            ->reject(fn ($s) => in_array($s, $publics, true) || str_starts_with($s, '{') || str_starts_with($s, 'livewire'))
            ->sort()->values();

        $lignes = ['# Queen Park : site public ouvert à tous les robots, back-office fermé.', 'User-agent: *'];
        foreach ($prives as $segment) {
            $lignes[] = "Disallow: /{$segment}";
        }
        $lignes[] = 'Allow: /';
        $lignes[] = '';
        $lignes[] = 'Sitemap: '.route('vitrine.sitemap');

        return response(implode("\n", $lignes)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** llms.txt : fiche de Queen Park pour les moteurs de réponse IA (ChatGPT, Perplexity, Gemini, Claude…). */
    public function llms(): Response
    {
        [$satisfaction, $nbAvis] = $this->site->satisfaction();

        return response()->view('vitrine.llms', [
            'salles' => $this->site->salles(),
            'societe' => config('queenpark.societe'),
            'satisfaction' => $satisfaction,
            'nbAvis' => $nbAvis,
            'fetes' => $this->site->fetesCelebrees(),
            'faq' => $this->site->faq(),
            'articles' => $this->site->articles('fr', null, 30),
            'ficheGoogle' => Connecteurs::valeur('fiche_google'),
        ])->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** sitemap.xml : chaque page dans ses trois langues, reliées entre elles (hreflang) pour Google. */
    public function sitemap(): Response
    {
        $pages = collect(['accueil', 'salles', 'artistes', 'services', 'photographe', 'limousine', 'apropos', 'programmer', 'avis', ...($this->galerieVide() ? [] : ['galerie']), 'disponibilite', 'devis', ...($this->site->faq()->isNotEmpty() ? ['faq'] : [])])
            ->map(fn ($p) => fn ($l) => route("vitrine.$p", ['langue' => $l]));
        foreach ($this->site->salles() as $s) {
            $pages->push(fn ($l) => route('vitrine.salle', ['langue' => $l, 'slug' => $s->slug]));
        }
        foreach ($this->site->artistes() as $a) {
            $pages->push(fn ($l) => route('vitrine.artiste', ['langue' => $l, 'slug' => $a->slug]));
        }
        $urls = [];
        foreach ($pages as $lien) {
            $versions = collect(SiteVitrine::LANGUES)->mapWithKeys(fn ($l) => [$l => $lien($l)])->all();
            foreach ($versions as $url) {
                $urls[] = ['loc' => $url, 'versions' => $versions];
            }
        }
        // Blog : la liste dans les langues qui ont des articles, chaque article seulement dans ses langues
        $langsBlog = array_values(array_filter(SiteVitrine::LANGUES, fn ($l) => $this->site->articles($l, null, 1)->isNotEmpty()));
        $versions = collect($langsBlog)->mapWithKeys(fn ($l) => [$l => route('vitrine.blog', ['langue' => $l])])->all();
        foreach ($versions as $url) {
            $urls[] = ['loc' => $url, 'versions' => $versions];
        }
        foreach (VitrineArticle::enLigne()->orderByDesc('publie_le')->get() as $a) {
            $versions = collect($a->langues())->mapWithKeys(fn ($l) => [$l => route('vitrine.article', ['langue' => $l, 'slug' => $a->slug])])->all();
            foreach ($versions as $url) {
                $urls[] = ['loc' => $url, 'versions' => $versions, 'modifie' => $a->updated_at?->toAtomString()];
            }
        }

        return response()->view('vitrine.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }
}
