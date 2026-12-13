<?php

namespace App\Livewire\Disponibilite;

use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Disponibilite\DisponibiliteJour;
use App\Services\Salles\PreReservationService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * 📅 Disponibilité (ancien disponibilite.php), pensée pour le téléphone : un service, une date → disponible ou non.
 * Chacun voit seulement les services de ses permissions ; un partenaire n'y a pas accès (il voit son planning).
 * Libre → lien vers le formulaire de pré-réservation (salle) ou de réservation (autres services), date déjà remplie.
 */
#[Title('Disponibilité')]
class Page extends Component
{
    #[Url]
    public string $service = '';

    #[Url]
    public string $date = '';

    public function mount(): void
    {
        $u = $this->utilisateur();
        abort_if($u->estPartenaire(), 403);
        abort_unless($this->services() !== [], 403);
        if (! isset($this->services()[$this->service])) {
            $this->service = (string) array_key_first($this->services());
        }
        $this->date = $this->dateValide($this->date) ? $this->date : '';
    }

    private function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    /** @return array<string, array{0: string, 1: string}> */
    #[Computed]
    public function services(): array
    {
        $u = $this->utilisateur();

        return array_filter(DisponibiliteJour::SERVICES, fn ($cle) => $u->peutVoir($cle), ARRAY_FILTER_USE_KEY);
    }

    public function choisirService(string $service): void
    {
        abort_unless(isset($this->services()[$service]), 403);
        $this->service = $service;
        unset($this->reponse);
    }

    public function verifier(): void
    {
        $this->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01']],
            ['date.required' => 'Choisissez une date.', 'date.*' => "Cette date n'est pas valide."]);
        unset($this->reponse);
    }

    public function updatedDate(): void
    {
        $this->resetValidation('date');
        unset($this->reponse);
    }

    private function dateValide(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) === 1 && (int) $m[1] >= 2000 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** @return array<string, mixed>|null */
    #[Computed]
    public function reponse(): ?array
    {
        if (! $this->dateValide($this->date) || ! isset($this->services()[$this->service])) {
            return null;
        }
        app(PreReservationService::class)->expirer(); // une pré-réservation dépassée ne bloque plus la date

        return app(DisponibiliteJour::class)->verifier($this->service, $this->date);
    }

    public function aVenir(): bool
    {
        return $this->dateValide($this->date) && $this->date >= today()->toDateString();
    }

    public function peutReserver(): bool
    {
        return $this->aVenir() && $this->utilisateur()->can('gerer');
    }

    /** Lien du formulaire de création, date remplie. Salle : pré-réservation ou contrat. */
    public function lienCreer(string $type = 'pre_contrat'): string
    {
        return match ($this->service) {
            'salle' => route('salles.nouveau', ['date' => $this->date, 'type' => $type]),
            'limousine' => route('limousine.nouvelle', ['date' => $this->date]),
            default => route($this->service.'.nouveau', ['date' => $this->date]),
        };
    }

    public function lienFiche(Reservation $r): string
    {
        return match ($r->type_service) {
            'salle' => $r->estPreContrat() && $this->utilisateur()->peutVoir('pre_reservation')
                ? route('pre-reservations.valider', $r) : route('contrats.fiche', $r),
            'limousine' => route('limousine.fiche', $r),
            default => route('services.fiche', $r),
        };
    }

    public function render()
    {
        return view('livewire.disponibilite.page');
    }
}
