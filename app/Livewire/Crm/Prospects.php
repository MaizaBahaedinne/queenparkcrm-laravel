<?php

namespace App\Livewire\Crm;

use App\Livewire\Crm\Concerns\FormulaireProspect;
use App\Models\Prospect;
use App\Models\Salle;
use App\Services\Crm\ProspectsService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** 🎯 CRM · liste des prospects : filtres par statut, relances du jour, recherche, ajout. */
#[Title('Prospects')]
class Prospects extends Component
{
    use FormulaireProspect;
    use WithPagination;

    /** ouverts | a_relancer | tous | un statut ; par défaut les nouveaux (à contacter) */
    #[Url(except: 'nouveau')]
    public string $filtre = 'nouveau';

    #[Url(as: 'q', except: '')]
    public string $recherche = '';

    public function mount(ProspectsService $service): void
    {
        $this->authorize('crm');
        if (! auth()->user()->estLectureSeule()) {
            $service->suivreReservations();
        }
    }

    public function updatedFiltre(): void
    {
        $this->resetPage();
    }

    public function updatedRecherche(): void
    {
        $this->resetPage();
    }

    public function nouveau(): void
    {
        $this->remplirFormulaire(null);
    }

    public function enregistrer()
    {
        $p = $this->enregistrerFormulaire(null);
        session()->flash('succes', "Prospect {$p->nomComplet()} ajouté.");

        return $this->redirectRoute('crm.prospects.fiche', $p, navigate: true);
    }

    /** @return array<string, int> */
    #[Computed]
    public function compteurs(): array
    {
        $parStatut = Prospect::query()->selectRaw('statut, COUNT(*) n')->groupBy('statut')->pluck('n', 'statut')->map(fn ($n) => (int) $n)->all();

        return $parStatut + [
            'ouverts' => Prospect::ouverts()->count(),
            'a_relancer' => Prospect::aRelancer()->count(),
            'tous' => array_sum($parStatut),
        ];
    }

    #[Computed]
    public function salles()
    {
        return Salle::orderBy('id')->get(['id', 'nom']);
    }

    public function render()
    {
        $q = Prospect::with(['salle', 'agent.serveur'])
            ->withMax('echanges as dernier_echange', 'created_at');
        match ($this->filtre) {
            'tous' => null,
            'a_relancer' => $q->aRelancer(),
            'ouverts' => $q->ouverts(),
            default => array_key_exists($this->filtre, config('queenpark.crm.statuts')) ? $q->where('statut', $this->filtre) : $q->ouverts(),
        };
        if (($r = trim($this->recherche)) !== '') {
            $chiffres = preg_replace('/\D+/', '', $r);
            $q->where(function ($w) use ($r, $chiffres) {
                $w->where(DB::raw("CONCAT_WS(' ', prenom, nom)"), 'like', "%$r%")->orWhere(DB::raw("CONCAT_WS(' ', nom, prenom)"), 'like', "%$r%");
                if (strlen($chiffres) >= 3) {
                    $w->orWhereRaw("REPLACE(REPLACE(telephone, ' ', ''), '.', '') LIKE ?", ["%$chiffres%"])
                        ->orWhereRaw("REPLACE(REPLACE(telephone2, ' ', ''), '.', '') LIKE ?", ["%$chiffres%"]);
                }
            });
        }
        // Relances en retard d'abord, puis les plus proches ; sans relance à la fin
        $q->orderByRaw('date_relance IS NULL')->orderBy('date_relance')->orderByDesc('id');

        return view('livewire.crm.prospects', ['prospects' => $q->paginate(25)]);
    }
}
