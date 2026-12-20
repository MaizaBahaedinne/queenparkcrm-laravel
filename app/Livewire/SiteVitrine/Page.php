<?php

namespace App\Livewire\SiteVitrine;

use App\Exceptions\RegleMetier;
use App\Models\Prospect;
use App\Models\VitrinePhoto;
use App\Models\VitrineSalle;
use App\Models\VitrineTexte;
use App\Services\Vitrine\PhotosVitrine;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * 🌐 Administration du site vitrine : fiches publiques des salles (textes fr / ar / en, capacité, photos),
 * galerie générale, textes du site, FAQ, blog et connecteurs (Google, Bing, Analytics). Les demandes de devis arrivent dans les prospects (source « Site web »).
 */
#[Title('Site vitrine')]
class Page extends Component
{
    use WithFileUploads;

    public const ONGLETS = [
        'salles' => ['Salles', 'bi-building'], 'artistes' => ['Artistes', 'bi-mic-fill'], 'photographe' => ['Photographe', 'bi-camera-fill'], 'limousine' => ['Limousine', 'bi-car-front-fill'], 'heros' => ['En-têtes des pages', 'bi-window-fullscreen'], 'galerie' => ['Galerie', 'bi-images'], 'textes' => ['Textes du site', 'bi-fonts'],
        'faq' => ['FAQ', 'bi-question-circle'], 'blog' => ['Blog', 'bi-journal-richtext'], 'connecteurs' => ['Connecteurs & SEO', 'bi-plug'],
    ];

    public const LANGUES = ['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'];

    /** Type d'espace d'une salle (filtre « intérieur ou plein air » du simulateur). */
    public const ESPACES = ['interieur' => 'Salle intérieure', 'plein_air' => 'En plein air', 'mixte' => 'Intérieur et plein air'];

    #[Url(except: 'salles')]
    public string $onglet = 'salles';

    /** Salle ouverte dans l'onglet « Salles » (id de la salle). */
    #[Url(as: 'salle', except: 0)]
    public int $ouverte = 0;

    /** Formulaire de la fiche ouverte. */
    public array $fiche = [];

    /** Photos en cours d'envoi (salle ouverte ou galerie). */
    public array $photos = [];

    /** Légendes de la galerie : id => [fr, ar, en]. */
    public array $legendes = [];

    /** Textes du site : clé => [fr, ar, en]. */
    public array $textes = [];

    public function mount(SiteVitrine $site): void
    {
        $this->authorize('vitrine');
        $this->onglet = $this->onglet === 'prestations' ? 'photographe' : $this->onglet; // ancien onglet « Photographe & limousine »
        $this->onglet = isset(self::ONGLETS[$this->onglet]) ? $this->onglet : 'salles';
        $fiches = $site->fiches();
        if (! $fiches->contains('id_salle', $this->ouverte)) {
            $this->ouverte = (int) $fiches->first()?->id_salle;
        }
        $this->chargerFiche();
        $this->chargerTextes();
        $this->chargerLegendes();
    }

    public function choisirOnglet(string $onglet): void
    {
        $this->onglet = isset(self::ONGLETS[$onglet]) ? $onglet : 'salles';
        $this->reset('photos');
        $this->resetValidation();
    }

    public function ouvrir(int $idSalle): void
    {
        $this->ouverte = $idSalle;
        $this->reset('photos');
        $this->resetValidation();
        $this->chargerFiche();
    }

    public function enregistrerFiche(): void
    {
        $this->authorize('vitrine');
        $f = $this->ficheOuverte() ?? abort(404);
        $this->fiche['slug'] = trim(mb_strtolower((string) ($this->fiche['slug'] ?? '')));
        $regles = [
            'fiche.slug' => ['required', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('vitrine_salles', 'slug')->ignore($f->id)],
            'fiche.capacite' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'fiche.espace' => ['nullable', Rule::in(array_keys(self::ESPACES))],
            'fiche.ordre' => ['required', 'integer', 'min:0', 'max:999'],
            'fiche.visible' => ['boolean'],
        ];
        foreach (array_keys(self::LANGUES) as $l) {
            $regles["fiche.accroche_$l"] = ['nullable', 'string', 'max:160'];
            $regles["fiche.description_$l"] = ['nullable', 'string', 'max:4000'];
        }
        $v = $this->validate($regles, [
            'fiche.slug.regex' => "L'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets (ex. : ellila-ersi).",
            'fiche.slug.unique' => 'Cette adresse est déjà prise par une autre salle.',
        ], ['fiche.slug' => 'adresse de la page', 'fiche.capacite' => 'capacité', 'fiche.ordre' => 'ordre', 'fiche.espace' => 'espace'])['fiche'];

        $f->update(array_map(fn ($x) => is_string($x) ? (trim($x) === '' ? null : trim($x)) : $x, $v) + ['capacite' => null, 'espace' => null]);
        session()->flash('succes', 'Fiche « '.$f->salle?->nom.' » enregistrée.');
    }

    public function basculerVisible(int $idSalle): void
    {
        $this->authorize('vitrine');
        $f = VitrineSalle::where('id_salle', $idSalle)->firstOrFail();
        $f->update(['visible' => ! $f->visible]);
        if ($idSalle === $this->ouverte) {
            $this->fiche['visible'] = $f->visible;
        }
    }

    /** Les photos choisies partent dès qu'elles sont envoyées : dans la salle ouverte, ou dans la galerie. */
    public function updatedPhotos(PhotosVitrine $service): void
    {
        $this->authorize('vitrine');
        $this->validate(['photos' => ['array', 'max:20'], 'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:12288']], [
            'photos.max' => 'Pas plus de 20 photos à la fois.',
            'photos.*.image' => 'Seules les photos (JPG, PNG, WEBP) sont acceptées.',
            'photos.*.mimes' => 'Seules les photos (JPG, PNG, WEBP) sont acceptées.',
            'photos.*.max' => 'Une photo dépasse 12 Mo.',
        ]);
        $album = $this->onglet === 'galerie' ? null : ($this->ficheOuverte()?->id_salle ?? abort(404));
        $n = 0;
        try {
            foreach ($this->photos as $p) {
                $service->ajouter($p, $album);
                $n++;
            }
        } catch (RegleMetier $e) {
            $this->addError('photos', $e->getMessage());
        } finally {
            $this->reset('photos');
        }
        if ($n) {
            session()->flash('succes', $n.' photo'.($n > 1 ? 's ajoutées' : ' ajoutée').'.');
        }
        $this->chargerLegendes();
    }

    public function supprimerPhoto(int $id, PhotosVitrine $service): void
    {
        $this->authorize('vitrine');
        $service->supprimer(VitrinePhoto::findOrFail($id));
        $this->chargerLegendes();
    }

    public function deplacerPhoto(int $id, int $sens, PhotosVitrine $service): void
    {
        $this->authorize('vitrine');
        $service->deplacer(VitrinePhoto::findOrFail($id), $sens);
    }

    public function enregistrerLegendes(): void
    {
        $this->authorize('vitrine');
        $regles = [];
        foreach (array_keys(self::LANGUES) as $l) {
            $regles["legendes.*.$l"] = ['nullable', 'string', 'max:160'];
        }
        $this->validate($regles, [], ['legendes.*.*' => 'légende']);
        foreach (VitrinePhoto::whereIn('id', array_keys($this->legendes))->get() as $p) {
            $p->update(collect(self::LANGUES)->mapWithKeys(fn ($_, $l) => ['legende_'.$l => trim((string) ($this->legendes[$p->id][$l] ?? '')) ?: null])->all());
        }
        session()->flash('succes', 'Légendes enregistrées.');
    }

    public function enregistrerTextes(): void
    {
        $this->authorize('vitrine');
        $regles = [];
        foreach (array_keys(SiteVitrine::TEXTES) as $cle) {
            foreach (array_keys(self::LANGUES) as $l) {
                $regles["textes.$cle.$l"] = ['nullable', 'string', 'max:2000'];
            }
        }
        $this->validate($regles, [], ['textes.*.*' => 'texte']);
        foreach (array_keys(SiteVitrine::TEXTES) as $cle) {
            $valeurs = collect(self::LANGUES)->mapWithKeys(fn ($_, $l) => [$l => trim((string) ($this->textes[$cle][$l] ?? '')) ?: null])->all();
            VitrineTexte::updateOrCreate(['cle' => $cle], $valeurs + ['updated_at' => now()]);
        }
        session()->flash('succes', 'Textes du site enregistrés.');
    }

    /** Remet un texte à sa valeur par défaut (le champ vidé = texte par défaut). */
    public function textesParDefaut(string $cle): void
    {
        if (isset(SiteVitrine::TEXTES[$cle])) {
            $this->textes[$cle] = ['fr' => '', 'ar' => '', 'en' => ''];
        }
    }

    public function render(SiteVitrine $site)
    {
        $fiches = $site->fiches();
        $comptes = VitrinePhoto::whereNotNull('id_salle')->selectRaw('id_salle, count(*) n')->groupBy('id_salle')->pluck('n', 'id_salle');

        return view('livewire.site-vitrine.page', [
            'fiches' => $fiches,
            'comptes' => $comptes,
            'ouverteFiche' => $fiches->firstWhere('id_salle', $this->ouverte),
            'album' => $this->album(),
            'demandes' => Prospect::where('source', SiteVitrine::SOURCE)->where('created_at', '>=', now()->subDays(30))->count(),
            'urlSite' => route('vitrine.accueil', ['langue' => 'fr']),
        ]);
    }

    private function album(): Collection
    {
        return VitrinePhoto::where('id_salle', $this->onglet === 'galerie' ? null : $this->ouverte)->orderBy('ordre')->orderBy('id')->get();
    }

    private function ficheOuverte(): ?VitrineSalle
    {
        return $this->ouverte ? VitrineSalle::with('salle')->where('id_salle', $this->ouverte)->first() : null;
    }

    private function chargerFiche(): void
    {
        $f = $this->ficheOuverte();
        $this->fiche = $f ? $f->only(['slug', 'capacite', 'espace', 'ordre', 'visible', 'accroche_fr', 'accroche_ar', 'accroche_en', 'description_fr', 'description_ar', 'description_en']) : [];
    }

    private function chargerTextes(): void
    {
        $ecrits = VitrineTexte::all()->keyBy('cle');
        foreach (array_keys(SiteVitrine::TEXTES) as $cle) {
            foreach (array_keys(self::LANGUES) as $l) {
                $this->textes[$cle][$l] = (string) ($ecrits[$cle]->{$l} ?? '');
            }
        }
    }

    private function chargerLegendes(): void
    {
        $this->legendes = VitrinePhoto::whereNull('id_salle')->get()
            ->mapWithKeys(fn ($p) => [$p->id => ['fr' => (string) $p->legende_fr, 'ar' => (string) $p->legende_ar, 'en' => (string) $p->legende_en]])->all();
    }
}
