<?php

namespace App\Livewire\ServicesLies;

use App\Models\Reservation;
use App\Services\ServicesLies\ServiceLieService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Planning d'une troupe / des artistes / du photographe (ancien index.php?page=…) : calendrier et liste.
 * Un compte partenaire (la troupe, le photographe…) consulte seulement ses dates, sans les montants.
 */
class Planning extends Component
{
    use WithPagination;

    #[Locked]
    public string $type = '';

    /** calendrier | avenir | passe */
    #[Url(as: 'vue')]
    public string $vue = 'calendrier';

    public function mount(string $type): void
    {
        abort_unless(in_array($type, ServiceLieService::TYPES, true), 404);
        $this->type = $type;
        $this->vue = in_array($this->vue, ['calendrier', 'avenir', 'passe'], true) ? $this->vue : 'calendrier';
    }

    public function updatedVue(): void
    {
        $this->resetPage();
    }

    public function choisirDate(string $date)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && $date >= today()->toDateString(), 422);
        $this->authorize('gerer');

        return $this->redirectRoute($this->type.'.nouveau', ['date' => $date], navigate: true);
    }

    public function partenaire(): bool
    {
        return auth()->user()->estPartenaire();
    }

    #[Computed]
    public function liste()
    {
        $passe = $this->vue === 'passe';

        return Reservation::with('contratSalle.salle')
            ->deType($this->type)->actives()
            ->where('date_reservation', $passe ? '<' : '>=', today())
            ->orderBy('date_reservation', $passe ? 'desc' : 'asc')->orderBy('heure_debut')
            ->paginate(15);
    }

    public function render()
    {
        return view('livewire.services-lies.planning')->title(config("queenpark.services_lies.{$this->type}.label"));
    }
}
