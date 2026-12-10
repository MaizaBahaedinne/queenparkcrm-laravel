<?php

namespace App\Livewire\SiteVitrine;

use App\Exceptions\RegleMetier;
use App\Models\VitrineHero;
use App\Models\VitrinePhoto;
use App\Services\Vitrine\Heros as Service;
use App\Services\Vitrine\PhotosVitrine;
use Illuminate\Support\Once;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * 🌐 Site vitrine → En-têtes des pages : surtitre, titre et introduction (fr / ar / en), photo de fond
 * et voile de chaque page, avec un aperçu. Un champ vide garde le texte par défaut (affiché en gris).
 */
class Heros extends Component
{
    use WithFileUploads;

    #[Url(as: 'page', except: 'accueil')]
    public string $page = 'accueil';

    /** Langue montrée dans l'aperçu. */
    public string $apercu = 'fr';

    public array $form = [];

    /** Nouvelle photo de fond, enregistrée dès qu'elle est envoyée. */
    public $photo = null;

    public function mount(): void
    {
        $this->authorize('vitrine');
        $this->page = isset(Service::PAGES[$this->page]) ? $this->page : 'accueil';
        $this->charger();
    }

    public function choisir(string $page): void
    {
        $this->page = isset(Service::PAGES[$page]) ? $page : 'accueil';
        $this->resetValidation();
        $this->charger();
    }

    public function enregistrer(): void
    {
        $this->authorize('vitrine');
        $regles = ['form.voile' => ['required', Rule::in(array_keys(Service::VOILES))]];
        foreach (['fr', 'ar', 'en'] as $l) {
            $regles["form.surtitre_$l"] = ['nullable', 'string', 'max:120'];
            $regles["form.titre_$l"] = ['nullable', 'string', 'max:200'];
            $regles["form.intro_$l"] = ['nullable', 'string', 'max:600'];
        }
        $v = $this->validate($regles, [], ['form.*' => 'texte'])['form'];
        $this->ligne()->fill(array_map(fn ($x) => trim((string) $x) === '' ? null : trim((string) $x), $v) + ['voile' => $v['voile'], 'updated_at' => now()])->save();
        Once::flush();
        session()->flash('succes', 'En-tête « '.Service::PAGES[$this->page][0].' » enregistré.');
    }

    public function updatedPhoto(PhotosVitrine $photos): void
    {
        $this->authorize('vitrine');
        $this->validate(['photo' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:12288']], [
            'photo.image' => 'Seules les photos (JPG, PNG, WEBP) sont acceptées.',
            'photo.mimes' => 'Seules les photos (JPG, PNG, WEBP) sont acceptées.',
            'photo.max' => 'La photo dépasse 12 Mo.',
        ]);
        try {
            $nom = $photos->ecrire($this->photo, 'hero_'.$this->page);
            $h = $this->ligne();
            $ancienne = $h->photo;
            $h->fill(['photo' => $nom, 'updated_at' => now()])->save();
            $photos->effacerFichier($ancienne);
            $this->form['photo'] = $nom;
            Once::flush();
            session()->flash('succes', 'Photo de fond enregistrée.');
        } catch (RegleMetier $e) {
            $this->addError('photo', $e->getMessage());
        } finally {
            $this->reset('photo');
        }
    }

    public function retirerPhoto(PhotosVitrine $photos): void
    {
        $this->authorize('vitrine');
        $h = VitrineHero::find($this->page);
        if ($h?->photo) {
            $photos->effacerFichier($h->photo);
            $h->update(['photo' => null, 'updated_at' => now()]);
        }
        $this->form['photo'] = null;
        Once::flush();
    }

    /** Vide les textes : la page reprend ses textes par défaut (la photo est gardée). */
    public function textesParDefaut(): void
    {
        foreach (['fr', 'ar', 'en'] as $l) {
            $this->form["surtitre_$l"] = $this->form["titre_$l"] = $this->form["intro_$l"] = '';
        }
    }

    public function render(Service $heros, PhotosVitrine $photos)
    {
        $l = in_array($this->apercu, ['fr', 'ar', 'en'], true) ? $this->apercu : 'fr';
        $defauts = collect(['fr', 'ar', 'en'])->mapWithKeys(fn ($x) => [$x => $heros->parDefaut($this->page, $x)])->all();
        $texte = fn (string $champ) => trim((string) ($this->form["{$champ}_$l"] ?? '')) ?: (trim((string) ($this->form["{$champ}_fr"] ?? '')) ?: $defauts[$l][$champ]);

        return view('livewire.site-vitrine.heros', [
            'pages' => Service::PAGES,
            'voiles' => Service::VOILES,
            'defauts' => $defauts,
            'personnalises' => VitrineHero::pluck('page')->all(),
            'apercuTextes' => ['surtitre' => $texte('surtitre'), 'titre' => $texte('titre'), 'intro' => $texte('intro')],
            'apercuPhoto' => ($this->form['photo'] ?? null) ? asset(VitrinePhoto::DOSSIER.'/'.basename($this->form['photo'])) : null,
            'lienPage' => route('vitrine.'.$this->page, ['langue' => $l]),
        ]);
    }

    private function ligne(): VitrineHero
    {
        return VitrineHero::firstOrNew(['page' => $this->page]);
    }

    private function charger(): void
    {
        $h = VitrineHero::find($this->page);
        $this->form = ['voile' => $h?->voile ?: 'moyen', 'photo' => $h?->photo];
        foreach (['fr', 'ar', 'en'] as $l) {
            foreach (['surtitre', 'titre', 'intro'] as $c) {
                $this->form["{$c}_$l"] = (string) ($h?->{"{$c}_$l"} ?? '');
            }
        }
    }
}
