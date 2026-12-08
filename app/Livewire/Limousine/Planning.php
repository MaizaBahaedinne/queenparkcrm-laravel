<?php

namespace App\Livewire\Limousine;

use App\Models\Reservation;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Planning de la limousine (ancien index.php?page=limousine) : calendrier et courses à venir.
 * Un clic sur un jour ouvre la nouvelle réservation ; un compte partenaire (chauffeur) consulte seulement.
 */
#[Title('Limousine')]
class Planning extends Component
{
    use WithPagination;

    /** calendrier | liste */
    #[Url(as: 'vue')]
    public string $vue = 'calendrier';

    public function choisirDate(string $date)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && $date >= today()->toDateString(), 422);
        $this->authorize('gerer');

        return $this->redirectRoute('limousine.nouvelle', ['date' => $date], navigate: true);
    }

    public function partenaire(): bool
    {
        return auth()->user()->estPartenaire();
    }

    #[Computed]
    public function aVenir()
    {
        return Reservation::with('contratSalle.salle')
            ->deType('limousine')->actives()
            ->where('date_reservation', '>=', today())
            ->orderBy('date_reservation')->orderBy('heure_debut')
            ->paginate(15);
    }

    public function render()
    {
        return view('livewire.limousine.planning');
    }
}
