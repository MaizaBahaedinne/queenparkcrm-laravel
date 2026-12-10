<?php

namespace App\Livewire\SiteVitrine;

use App\Exceptions\RegleMetier;
use App\Models\VitrineMedia;
use App\Services\Vitrine\MediasVitrine;
use App\Support\VideoSociale;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * 🌐 Site vitrine → photos et vidéos d'une page (un artiste, le photographe, la limousine).
 * Vidéos : on colle le lien d'un reel ou d'une vidéo Instagram, TikTok, Facebook ou YouTube ; le site la lit dans la page.
 */
class Medias extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $cible = '';

    public array $photos = [];

    public string $lien = '';

    public function mount(string $cible): void
    {
        $this->authorize('vitrine');
        abort_unless(MediasVitrine::cibleValide($cible), 404);
        $this->cible = $cible;
    }

    public function updatedPhotos(MediasVitrine $service): void
    {
        $this->authorize('vitrine');
        $this->validate(['photos' => ['array', 'max:20'], 'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:12288']], [
            'photos.max' => 'Pas plus de 20 photos à la fois.',
            'photos.*.image' => 'Seules les photos (JPG, PNG, WEBP) sont acceptées.',
            'photos.*.mimes' => 'Seules les photos (JPG, PNG, WEBP) sont acceptées.',
            'photos.*.max' => 'Une photo dépasse 12 Mo.',
        ]);
        $n = 0;
        try {
            foreach ($this->photos as $p) {
                $service->ajouterPhoto($p, $this->cible);
                $n++;
            }
        } catch (RegleMetier $e) {
            $this->addError('photos', $e->getMessage());
        } finally {
            $this->reset('photos');
        }
        if ($n) {
            session()->flash('succes-medias-'.$this->cible, $n.' photo'.($n > 1 ? 's ajoutées' : ' ajoutée').'.');
        }
    }

    public function ajouterVideo(MediasVitrine $service): void
    {
        $this->authorize('vitrine');
        $this->validate(['lien' => ['required', 'string', 'max:500']], ['lien.required' => 'Collez le lien de la vidéo.']);
        try {
            $m = $service->ajouterVideo($this->lien, $this->cible);
        } catch (RegleMetier $e) {
            $this->addError('lien', $e->getMessage());

            return;
        }
        $this->reset('lien');
        session()->flash('succes-medias-'.$this->cible, 'Vidéo '.VideoSociale::RESEAUX[$m->reseau][0].' ajoutée.');
    }

    public function supprimer(int $id, MediasVitrine $service): void
    {
        $this->authorize('vitrine');
        $service->supprimer($this->media($id));
    }

    public function deplacer(int $id, int $sens, MediasVitrine $service): void
    {
        $this->authorize('vitrine');
        $service->deplacer($this->media($id), $sens);
    }

    public function render(MediasVitrine $service)
    {
        return view('livewire.site-vitrine.medias', ['medias' => $service->liste($this->cible)]);
    }

    private function media(int $id): VitrineMedia
    {
        return VitrineMedia::where('cible', $this->cible)->findOrFail($id);
    }
}
