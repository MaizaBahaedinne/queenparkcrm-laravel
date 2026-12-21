<?php

namespace App\Livewire\Barre;

use App\Models\Utilisateur;
use App\Services\NotesServices\NotesServices;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Cloche des espaces de service (serveurs, troupe, limousine, photographe, artistes) :
 * les notes de l'administration, avec le nombre de notes pas encore lues. Relue toutes les 60 secondes.
 */
class NotesService extends Component
{
    /** « bell », ou « megaphone » quand la cloche d'activité est aussi dans la barre */
    public string $icone = 'bell';

    public static function visible(?Utilisateur $u): bool
    {
        return $u !== null && app(NotesServices::class)->servicesDe($u) !== [];
    }

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    #[Computed]
    public function nonLues(): int
    {
        return app(NotesServices::class)->nonLues($this->moi());
    }

    #[Computed]
    public function notes()
    {
        $notes = app(NotesServices::class);

        return $notes->notes($this->moi(), $notes->servicesDe($this->moi()))->take(15);
    }

    /** Ouverture de la cloche : tout est lu. */
    public function toutLu(): void
    {
        app(NotesServices::class)->marquerLues($this->moi());
        unset($this->nonLues);
        $this->dispatch('notes-lues-cloche');
    }

    #[On('notes-lues')]
    public function rafraichir(): void
    {
        unset($this->nonLues, $this->notes);
    }

    public function render()
    {
        return view('livewire.barre.notes-service');
    }
}
