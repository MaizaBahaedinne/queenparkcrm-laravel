<?php

namespace App\Livewire\Salles;

use App\Livewire\SiteVitrine\Page as PageVitrine;
use App\Models\Salle;
use App\Models\VitrineSalle;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * 🏛 Administration des salles (permission « gestion_salles ») : nom, salle active ou non, type d'espace
 * (intérieur / plein air, filtre du simulateur « Programmer mon mariage »), capacité et présence sur le site.
 * Une salle n'est jamais supprimée (ses réservations la gardent) : on la désactive.
 */
#[Title('Gestion des salles')]
class Gestion extends Component
{
    /** null : fermé · 0 : nouvelle salle · id : modification */
    #[Locked]
    public ?int $edite = null;

    public string $nom = '';

    public bool $active = true;

    public string $espace = '';

    public string $capacite = '';

    public bool $visible = true;

    public function mount(): void
    {
        $this->authorize('gestion_salles');
    }

    /** @return Collection<int, Salle> les salles, chacune avec sa fiche du site (si elle existe) */
    #[Computed]
    public function salles(): Collection
    {
        $fiches = VitrineSalle::all()->keyBy('id_salle');

        return Salle::orderByDesc('active')->orderBy('id')->get()
            ->each(fn (Salle $s) => $s->setRelation('fiche', $fiches->get($s->id)));
    }

    public function ouvrir(int $id = 0): void
    {
        $this->resetValidation();
        $this->edite = $id;
        if ($id === 0) {
            $this->reset('nom', 'espace', 'capacite');
            [$this->active, $this->visible] = [true, true];

            return;
        }
        $s = Salle::findOrFail($id);
        $f = VitrineSalle::where('id_salle', $id)->first();
        $this->nom = (string) $s->nom;
        $this->active = (bool) $s->active;
        $this->espace = (string) $f?->espace;
        $this->capacite = $f?->capacite ? (string) $f->capacite : '';
        $this->visible = $f ? (bool) $f->visible : true;
    }

    public function fermer(): void
    {
        $this->edite = null;
        $this->resetValidation();
    }

    public function enregistrer(SiteVitrine $site): void
    {
        $this->authorize('gestion_salles');
        abort_if($this->edite === null, 404);
        $this->nom = trim($this->nom);
        $d = $this->validate([
            'nom' => ['required', 'string', 'max:100', Rule::unique('salles', 'nom')->ignore($this->edite ?: null)],
            'active' => ['boolean'],
            'espace' => ['nullable', Rule::in(array_keys(PageVitrine::ESPACES))],
            'capacite' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'visible' => ['boolean'],
        ], ['nom.unique' => 'Une salle porte déjà ce nom.'], ['nom' => 'nom de la salle', 'capacite' => 'capacité']);

        $salle = $this->edite ? Salle::findOrFail($this->edite) : new Salle;
        $salle->forceFill(['nom' => $d['nom'], 'active' => $d['active']])->save();

        // la fiche du site est créée pour chaque salle active ; une salle inactive garde la sienne si elle existe
        $site->fiches();
        VitrineSalle::where('id_salle', $salle->id)->update([
            'espace' => $d['espace'] ?: null,
            'capacite' => filled($d['capacite']) ? (int) $d['capacite'] : null,
            'visible' => $d['visible'],
        ]);

        session()->flash('succes', 'Salle « '.$salle->nom.' » '.($this->edite ? 'modifiée' : 'ajoutée').'.');
        $this->edite = null;
        unset($this->salles);
    }

    public function basculerActive(int $id): void
    {
        $this->authorize('gestion_salles');
        $s = Salle::findOrFail($id);
        $s->forceFill(['active' => ! $s->active])->save();
        session()->flash('succes', 'Salle « '.$s->nom.' » '.($s->active ? 'réactivée : elle est de nouveau proposée.' : 'désactivée : elle n’est plus proposée (les réservations existantes restent).'));
        unset($this->salles);
    }

    public function render()
    {
        return view('livewire.salles.gestion', ['espaces' => PageVitrine::ESPACES]);
    }
}
