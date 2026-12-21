<?php

namespace App\Livewire\Concerns;

use App\Services\NotesServices\NotesServices;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

/**
 * Notes de la direction affichées en haut d'un espace de service, avec « J'ai lu ».
 */
trait AvecNotesService
{
    /** @return list<string> */
    abstract protected function servicesDesNotes(): array;

    #[Computed]
    public function notesService(): Collection
    {
        return app(NotesServices::class)->notes(Auth::user(), $this->servicesDesNotes());
    }

    public function noteLue(int $id): void
    {
        if ($this->notesService->contains('id', $id)) {
            app(NotesServices::class)->marquerLues(Auth::user(), [$id]);
        }
        unset($this->notesService);
        $this->dispatch('notes-lues');
    }

    #[On('notes-lues-cloche')]
    public function notesLuesDepuisCloche(): void
    {
        unset($this->notesService);
    }
}
