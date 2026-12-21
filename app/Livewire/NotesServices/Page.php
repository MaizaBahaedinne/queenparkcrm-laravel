<?php

namespace App\Livewire\NotesServices;

use App\Models\NoteService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Notes aux services (administrateurs) : une consigne écrite ici s'affiche dans l'espace des services choisis
 * (serveurs de la salle, troupe, chauffeur de la limousine, photographe, artistes), avec une cloche « non lue ».
 */
#[Title('Notes aux services')]
class Page extends Component
{
    #[Locked]
    public ?int $edition = null;

    public string $titre = '';

    public string $texte = '';

    /** @var list<string> */
    public array $services = [];

    public string $importance = 'normale';

    public bool $epinglee = false;

    public string $visible_jusqu_au = '';

    public string $filtre = '';

    public function mount(): void
    {
        $this->authorize('notes-services');
    }

    #[Computed]
    public function notes()
    {
        return NoteService::query()->with('auteur')
            ->when($this->filtre !== '' && isset(NoteService::SERVICES[$this->filtre]), fn ($q) => $q->pour([$this->filtre]))
            ->enOrdre()->get();
    }

    /** Nombre de lecteurs par note. */
    #[Computed]
    public function lectures(): array
    {
        return DB::table('notes_services_lues')->selectRaw('id_note, COUNT(*) AS nb')->groupBy('id_note')->pluck('nb', 'id_note')->all();
    }

    public function nouvelle(): void
    {
        $this->reset(['edition', 'titre', 'texte', 'services', 'importance', 'epinglee', 'visible_jusqu_au']);
        $this->resetValidation();
    }

    public function modifier(int $id): void
    {
        $n = NoteService::findOrFail($id);
        $this->edition = $n->id;
        $this->titre = $n->titre;
        $this->texte = (string) $n->texte;
        $this->services = $n->listeServices();
        $this->importance = $n->importance;
        $this->epinglee = $n->epinglee;
        $this->visible_jusqu_au = $n->visible_jusqu_au?->toDateString() ?? '';
        $this->resetValidation();
    }

    public function enregistrer(): void
    {
        $this->authorize('notes-services');
        $v = $this->validate([
            'titre' => ['required', 'string', 'max:160'],
            'texte' => ['nullable', 'string', 'max:5000'],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => [Rule::in(array_keys(NoteService::SERVICES))],
            'importance' => [Rule::in(array_keys(NoteService::IMPORTANCES))],
            'visible_jusqu_au' => ['nullable', 'date'],
        ], [
            'titre.required' => 'Écrivez un titre.',
            'services.required' => 'Choisissez au moins un service.',
            'services.min' => 'Choisissez au moins un service.',
        ]);

        $donnees = [
            'titre' => trim($v['titre']),
            'texte' => trim((string) $v['texte']) ?: null,
            'services' => implode(',', array_values(array_unique($v['services']))),
            'importance' => $v['importance'],
            'epinglee' => $this->epinglee,
            'visible_jusqu_au' => $v['visible_jusqu_au'] ?: null,
        ];

        if ($this->edition) {
            NoteService::findOrFail($this->edition)->update($donnees);
            session()->flash('succes', 'Note modifiée.');
        } else {
            NoteService::create($donnees + ['id_auteur' => Auth::id()]);
            session()->flash('succes', 'Note publiée : elle s\'affiche maintenant dans l\'espace des services choisis.');
        }
        $this->nouvelle();
        unset($this->notes);
    }

    /** « Renvoyer » : la note redevient non lue pour tout le monde. */
    public function renvoyer(int $id): void
    {
        $this->authorize('notes-services');
        DB::table('notes_services_lues')->where('id_note', $id)->delete();
        NoteService::findOrFail($id)->touch();
        unset($this->notes, $this->lectures);
        session()->flash('succes', 'La note est de nouveau signalée comme nouvelle.');
    }

    public function supprimer(int $id): void
    {
        $this->authorize('notes-services');
        DB::table('notes_services_lues')->where('id_note', $id)->delete();
        NoteService::whereKey($id)->delete();
        if ($this->edition === $id) {
            $this->nouvelle();
        }
        unset($this->notes, $this->lectures);
    }

    public function render()
    {
        return view('livewire.notes-services.page');
    }
}
