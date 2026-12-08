<?php

namespace App\Livewire\Salles;

use App\Models\Reservation;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Salles')]
class Planning extends Component
{
    use WithPagination;

    /** calendrier | liste */
    #[Url(as: 'vue')]
    public string $vue = 'calendrier';

    #[Url(as: 'date')]
    public string $filtreDate = '';

    public string $numero = '';

    public int $parPage = 10;

    /** Date choisie dans le calendrier (fenêtre « contrat ou pré-contrat »). */
    public ?string $dateChoisie = null;

    public function choisirDate(string $date): void
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && $date >= today()->toDateString(), 422);
        $this->authorize('gerer');
        $this->dateChoisie = $date;
    }

    /** Ouvre un contrat par son numéro affiché (une suite par type de service). */
    public function ouvrirNumero()
    {
        $n = (int) preg_replace('/\D+/', '', $this->numero);
        $contrat = $n > 0 ? Reservation::deType('salle')->where('numero', $n)->first() : null;

        if (! $contrat) {
            $this->addError('numero', "N° {$n} introuvable.");

            return null;
        }

        return $this->redirectRoute('contrats.fiche', $contrat, navigate: true);
    }

    public function updatedFiltreDate(): void
    {
        $this->resetPage();
    }

    public function updatedParPage(): void
    {
        $this->parPage = in_array($this->parPage, [10, 50, 100], true) ? $this->parPage : 10;
        $this->resetPage();
    }

    #[Computed]
    public function aVenir()
    {
        return Reservation::with('salle')
            ->withCount([
                'services as nb_limousine' => fn ($q) => $q->deType('limousine')->actives(),
                'services as nb_troupe' => fn ($q) => $q->deType('troupe')->actives(),
                'services as nb_prestation' => fn ($q) => $q->deType('prestation')->actives(),
                'services as nb_photographe' => fn ($q) => $q->deType('photographe')->actives(),
            ])
            ->deType('salle')->actives()
            ->when($this->filtreDate, fn ($q) => $q->whereDate('date_reservation', $this->filtreDate),
                fn ($q) => $q->where('date_reservation', '>=', today()))
            ->orderBy('date_reservation')->orderBy('heure_debut')
            ->paginate($this->parPage);
    }

    public function render()
    {
        return view('livewire.salles.planning');
    }
}
