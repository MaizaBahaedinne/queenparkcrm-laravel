<?php

namespace App\Livewire\Crm;

use App\Livewire\Crm\Concerns\FormulaireProspect;
use App\Models\Prospect;
use App\Models\Salle;
use App\Services\Crm\ProspectsService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** 🎯 CRM · fiche d'un prospect : informations, statut, échanges et relance, passage en pré-réservation (devis). */
class FicheProspect extends Component
{
    use FormulaireProspect;

    #[Locked]
    public Prospect $prospect;

    // Nouvel échange
    public string $typeEchange = 'appel';

    public string $texteEchange = '';

    public string $relance = '';

    // Passage à « perdu »
    public bool $perteOuverte = false;

    public string $motif = '';

    public function mount(Prospect $prospect, ProspectsService $service): void
    {
        $this->authorize('crm');
        if (! auth()->user()->estLectureSeule()) {
            $service->suivreReservations();
        }
        $this->prospect = $prospect->fresh();
        $this->relance = today()->addDays((int) config('queenpark.crm.jours_relance'))->toDateString();
    }

    public function modifier(): void
    {
        $this->remplirFormulaire($this->prospect);
    }

    public function enregistrer(): void
    {
        $this->prospect = $this->enregistrerFormulaire($this->prospect)->fresh();
        session()->now('succes', 'Prospect enregistré.');
    }

    public function ajouterEchange(ProspectsService $service): void
    {
        $this->authorize('crm');
        $this->texteEchange = trim($this->texteEchange);
        $this->validate([
            'typeEchange' => ['required', Rule::in(['appel', 'whatsapp', 'visite', 'note'])],
            'texteEchange' => ['required', 'string', 'max:2000'],
            'relance' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], ['relance.after_or_equal' => "La relance doit être aujourd'hui ou plus tard."], ['texteEchange' => 'compte rendu', 'relance' => 'prochaine relance']);

        $service->ajouterEchange($this->prospect, $this->typeEchange, $this->texteEchange, $this->relance ?: null, $this->utilisateur());
        $this->prospect->refresh();
        $this->texteEchange = '';
        $this->relance = today()->addDays((int) config('queenpark.crm.jours_relance'))->toDateString();
        session()->now('succes', 'Échange noté.');
    }

    public function statut(string $statut, ProspectsService $service): void
    {
        $this->authorize('crm');
        abort_unless(array_key_exists($statut, config('queenpark.crm.statuts')), 400);
        if ($statut === 'perdu') {
            $this->perteOuverte = true;
            $this->motif = '';

            return;
        }
        $service->changerStatut($this->prospect, $statut, null, $this->utilisateur());
        $this->prospect->refresh();
    }

    public function confirmerPerte(ProspectsService $service): void
    {
        $this->authorize('crm');
        $this->validate(['motif' => ['required', Rule::in(config('queenpark.crm.motifs_perte'))]], [], ['motif' => 'raison']);
        $service->changerStatut($this->prospect, 'perdu', $this->motif, $this->utilisateur());
        $this->prospect->refresh();
        $this->perteOuverte = false;
    }

    /** Lien « Créer la pré-réservation (devis) » : le formulaire est prérempli avec ce prospect. */
    public function lienDevis(): string
    {
        $date = $this->prospect->date_souhaitee && $this->prospect->date_souhaitee->gte(today()) ? $this->prospect->date_souhaitee->toDateString() : null;

        return route('salles.nouveau', array_filter(['type' => 'pre_contrat', 'date' => $date, 'prospect' => $this->prospect->id]));
    }

    #[Computed]
    public function salles()
    {
        return Salle::orderBy('id')->get(['id', 'nom']);
    }

    public function render()
    {
        return view('livewire.crm.fiche-prospect', [
            'echanges' => $this->prospect->echanges()->get(),
            'reservation' => $this->prospect->reservation,
        ])->title('Prospect · '.$this->prospect->nomComplet());
    }
}
