<?php

namespace App\Livewire\SiteVitrine;

use App\Models\VitrineArtiste;
use App\Services\Tarifs\PhotoArtiste;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * 🌐 Site vitrine → Artistes : la page publique de chaque artiste de « Tarifs & artistes » (adresse, style,
 * description en fr / ar / en, ordre, visible) et ses photos et vidéos. Le prix n'est jamais affiché.
 */
class Artistes extends Component
{
    public const LANGUES = ['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'];

    #[Url(as: 'artiste', except: 0)]
    public int $ouvert = 0;

    public array $fiche = [];

    public function mount(SiteVitrine $site): void
    {
        $this->authorize('vitrine');
        $fiches = $site->fichesArtistes();
        if (! $fiches->contains('id_artiste', $this->ouvert)) {
            $this->ouvert = (int) $fiches->first()?->id_artiste;
        }
        $this->charger();
    }

    public function ouvrir(int $idArtiste): void
    {
        $this->ouvert = $idArtiste;
        $this->resetValidation();
        $this->charger();
    }

    public function basculerVisible(int $idArtiste): void
    {
        $this->authorize('vitrine');
        $f = VitrineArtiste::where('id_artiste', $idArtiste)->firstOrFail();
        $f->update(['visible' => ! $f->visible]);
        if ($idArtiste === $this->ouvert) {
            $this->fiche['visible'] = $f->visible;
        }
    }

    public function enregistrer(): void
    {
        $this->authorize('vitrine');
        $f = $this->ficheOuverte() ?? abort(404);
        $this->fiche['slug'] = trim(mb_strtolower((string) ($this->fiche['slug'] ?? '')));
        $regles = [
            'fiche.slug' => ['required', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('vitrine_artistes', 'slug')->ignore($f->id)],
            'fiche.ordre' => ['required', 'integer', 'min:0', 'max:999'],
            'fiche.visible' => ['boolean'],
        ];
        foreach (array_keys(self::LANGUES) as $l) {
            $regles["fiche.style_$l"] = ['nullable', 'string', 'max:120'];
            $regles["fiche.description_$l"] = ['nullable', 'string', 'max:4000'];
        }
        $v = $this->validate($regles, [
            'fiche.slug.regex' => "L'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets (ex. : hamza-dj).",
            'fiche.slug.unique' => 'Cette adresse est déjà prise par un autre artiste.',
        ], ['fiche.slug' => 'adresse de la page', 'fiche.ordre' => 'ordre'])['fiche'];

        $f->update(array_map(fn ($x) => is_string($x) ? (trim($x) === '' ? null : trim($x)) : $x, $v));
        session()->flash('succes', 'Page de « '.$f->artiste?->nom.' » enregistrée.');
    }

    public function render(SiteVitrine $site)
    {
        $fiches = $site->fichesArtistes();
        $ouverte = $fiches->firstWhere('id_artiste', $this->ouvert);

        return view('livewire.site-vitrine.artistes', [
            'fiches' => $fiches,
            'ouverte' => $ouverte,
            'portrait' => $ouverte ? PhotoArtiste::url($ouverte->artiste->photo) : null,
        ]);
    }

    private function ficheOuverte(): ?VitrineArtiste
    {
        return $this->ouvert ? VitrineArtiste::with('artiste')->where('id_artiste', $this->ouvert)->first() : null;
    }

    private function charger(): void
    {
        $f = $this->ficheOuverte();
        $this->fiche = $f ? $f->only(['slug', 'ordre', 'visible', 'style_fr', 'style_ar', 'style_en', 'description_fr', 'description_ar', 'description_en']) : [];
    }
}
