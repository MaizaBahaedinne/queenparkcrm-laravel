<?php

namespace App\Livewire\Limousine;

use App\Livewire\Limousine\Concerns\FormulaireApporteur;
use App\Models\DemandeLimousine;
use App\Models\PartenaireApporteur;
use App\Models\Reservation;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Fiche d'un partenaire apporteur : coordonnées, accès à son espace (numéro + code à 6 chiffres, lien direct),
 * ses réservations avec ce qui est payé et ce qui reste, et ses demandes.
 */
class PartenaireFiche extends Component
{
    use FormulaireApporteur;

    #[Locked]
    public int $apporteurId;

    public function mount(PartenaireApporteur $apporteur): void
    {
        $u = auth()->user();
        abort_unless(! $u->estPartenaire() && $u->peutVoir('limousine'), 403);
        $this->apporteurId = $apporteur->id;
    }

    #[Computed]
    public function apporteur(): PartenaireApporteur
    {
        return PartenaireApporteur::findOrFail($this->apporteurId);
    }

    #[Computed]
    public function reservations()
    {
        return Reservation::query()->deType('limousine')->where('id_apporteur', $this->apporteurId)
            ->orderByDesc('date_reservation')->orderByDesc('heure_debut')->get();
    }

    #[Computed]
    public function demandes()
    {
        return DemandeLimousine::where('id_apporteur', $this->apporteurId)->latest('id')->limit(50)->get();
    }

    public function peutGerer(): bool
    {
        return $this->peutGererApporteurs();
    }

    public function nouveauCode(): void
    {
        abort_unless($this->peutGererApporteurs(), 403);
        $this->apporteur->nouveauCode();
        unset($this->apporteur);
        session()->flash('succes', 'Nouveau code d\'accès : l\'ancien ne marche plus (le lien direct change aussi).');
    }

    protected function apresFormulaire(): void
    {
        unset($this->apporteur);
    }

    public function render()
    {
        return view('livewire.limousine.partenaire-fiche')->title($this->apporteur->nom.' · Partenaire');
    }
}
