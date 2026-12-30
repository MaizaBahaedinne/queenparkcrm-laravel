<?php

namespace App\Livewire\PreReservations;

use App\Models\Reservation;
use App\Services\Salles\PreReservationService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Liste des pré-réservations (ancien pre_reservations.php) : chiffres par état, filtre par année,
 * recherche (client, téléphone, salle, date), et accès à la validation.
 */
class Liste extends Component
{
    use WithPagination;

    public const ETATS = ['en_cours', 'depasse', 'annule_manuel', 'tout'];

    #[Url(except: 'en_cours')]
    public string $etat = 'en_cours';

    /** a_venir (année en cours et suivantes, par défaut) | toutes | une année */
    #[Url(except: 'a_venir')]
    public string $annee = 'a_venir';

    #[Url(as: 'q', except: '')]
    public string $recherche = '';

    public function mount(PreReservationService $service): void
    {
        abort_unless(auth()->user()->peutVoir('pre_reservation'), 403);
        if (! auth()->user()->estLectureSeule()) {
            $service->expirer();
        }
        if (! in_array($this->etat, self::ETATS, true)) {
            $this->etat = 'en_cours';
        }
    }

    public function filtrer(string $etat): void
    {
        $this->etat = in_array($etat, self::ETATS, true) ? $etat : 'en_cours';
        $this->resetPage();
    }

    public function updatedAnnee(): void
    {
        $this->resetPage();
    }

    public function updatedRecherche(): void
    {
        $this->resetPage();
    }

    private function anneeChoisie(): ?int
    {
        return ctype_digit($this->annee) ? (int) $this->annee : null;
    }

    /** « année en cours et + » : à partir du 1er janvier de cette année. */
    private function depuis(): ?int
    {
        return $this->annee === 'a_venir' ? (int) now()->year : null;
    }

    /** @return array{tout: int, en_cours: int, depasse: int, annule_manuel: int} */
    #[Computed]
    public function chiffres(): array
    {
        return app(PreReservationService::class)->chiffres($this->anneeChoisie(), $this->depuis());
    }

    /** @return list<int> */
    #[Computed]
    public function annees(): array
    {
        return app(PreReservationService::class)->annees();
    }

    #[Computed]
    public function preReservations()
    {
        $service = app(PreReservationService::class);
        $q = Reservation::preContrats()->with('salle')
            ->when($this->anneeChoisie(), fn ($q, $a) => $q->whereYear('date_reservation', $a))
            ->when($this->depuis(), fn ($q, $a) => $q->whereYear('date_reservation', '>=', $a));
        $service->filtrer($q, $this->etat);

        $texte = trim($this->recherche);
        if ($texte !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texte).'%';
            $q->where(fn (Builder $q) => $q
                ->where('nom_client', 'like', $like)
                ->orWhere('prenom_client', 'like', $like)
                ->orWhere('noms_maries', 'like', $like)
                ->orWhere('telephone', 'like', $like)
                ->orWhereRaw("DATE_FORMAT(date_reservation, '%d/%m/%Y') LIKE ?", [$like])
                ->orWhereHas('salle', fn ($s) => $s->where('nom', 'like', $like)));
        }

        // En cours d'abord, la date limite la plus proche en tête.
        return $q->orderByRaw("CASE WHEN statut LIKE 'annul%' THEN 1 ELSE 0 END")
            ->orderByRaw('date_limite IS NULL')
            ->orderBy('date_limite')
            ->orderBy('date_reservation')
            ->paginate(20);
    }

    public function render()
    {
        return view('livewire.pre-reservations.liste')->title('Pré-réservations');
    }
}
