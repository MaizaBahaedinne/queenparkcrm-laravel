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
 * 📅 Disponibilité (ancien disponibilite.php), pensée pour le téléphone : un service, une date et un horaire
 * (de … à … ; limousine : heure de départ ; photographe : la journée) → disponible ou non.
 * Chacun voit seulement les services de ses permissions ; un partenaire n'y a pas accès (il voit son planning).
 * Libre → lien vers le formulaire de pré-réservation (salle) ou de réservation (autres services), date et heures déjà remplies.
 */
#[Title('Disponibilité')]
class Page extends Component
{
    #[Url]
    public string $service = '';

    #[Url]
    public string $date = '';

    #[Url]
    public string $debut = '';

    #[Url]
    public string $fin = '';

    public function mount(): void
    {
        $u = $this->utilisateur();
        abort_if($u->estPartenaire(), 403);
        abort_unless($this->services() !== [], 403);
        if (! isset($this->services()[$this->service])) {
            $this->service = (string) array_key_first($this->services());
        }
        $this->date = $this->dateValide($this->date) ? $this->date : '';
        $this->horaireParDefaut(false);
    }

    /** Heures proposées pour le service ; $forcer : on vient de changer de service. */
    private function horaireParDefaut(bool $forcer): void
    {
        $defaut = DisponibiliteJour::HORAIRES[$this->service] ?? null;
        $valide = fn (string $h) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h) === 1;
        if ($forcer || ! $valide($this->debut)) {
            $this->debut = (string) ($defaut[0] ?? '');
        }
        if ($forcer || ! $valide($this->fin)) {
            $this->fin = (string) ($defaut[1] ?? '');
        }
    }

    /** 'debut_fin' | 'depart' | 'journee' */
    public function horaire(): string
    {
        $defaut = DisponibiliteJour::HORAIRES[$this->service] ?? null;

        return $defaut === null ? 'journee' : ($defaut[1] === null ? 'depart' : 'debut_fin');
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
        $this->horaireParDefaut(true);
        $this->resetValidation();
        unset($this->reponse);
    }

    public function verifier(): void
    {
        $this->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01']] + $this->reglesHoraire(), [
            'date.required' => 'Choisissez une date.', 'date.*' => "Cette date n'est pas valide.",
            'debut.*' => "Donnez l'heure de début.", 'fin.required' => "Donnez l'heure de fin.", 'fin.date_format' => "Donnez l'heure de fin.",
            'fin.after' => "L'heure de fin doit être après l'heure de début (une salle ne passe pas minuit).",
            'fin.different' => "L'heure de fin ne peut pas être la même que l'heure de début.",
        ]);
        unset($this->reponse);
    }

    /** @return array<string, list<string>> */
    private function reglesHoraire(): array
    {
        return match ($this->horaire()) {
            'journee' => [],
            'depart' => ['debut' => ['required', 'date_format:H:i']],
            default => ['debut' => ['required', 'date_format:H:i'],
                'fin' => ['required', 'date_format:H:i', $this->service === 'salle' ? 'after:debut' : 'different:debut']],
        };
    }

    public function updated(string $champ): void
    {
        if (in_array($champ, ['date', 'debut', 'fin'], true)) {
            $this->resetValidation($champ);
            unset($this->reponse);
        }
    }

    private function horaireValide(): bool
    {
        return validator(['debut' => $this->debut, 'fin' => $this->fin], $this->reglesHoraire())->passes();
    }

    private function dateValide(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) === 1 && (int) $m[1] >= 2000 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** @return array<string, mixed>|null */
    #[Computed]
    public function reponse(): ?array
    {
        if (! $this->dateValide($this->date) || ! isset($this->services()[$this->service]) || ! $this->horaireValide()) {
            return null;
        }
        app(PreReservationService::class)->expirer(); // une pré-réservation dépassée ne bloque plus la date

        return app(DisponibiliteJour::class)->verifier($this->service, $this->date, $this->debut ?: null, $this->fin ?: null);
    }

    public function aVenir(): bool
    {
        return $this->dateValide($this->date) && $this->date >= today()->toDateString();
    }

    public function peutReserver(): bool
    {
        return $this->aVenir() && $this->utilisateur()->can('gerer');
    }

    /** Lien du formulaire de création, date et heures remplies. Salle : pré-réservation ou contrat, salle choisie ou non. */
    public function lienCreer(string $type = 'pre_contrat', ?int $salle = null): string
    {
        $heures = array_filter(['debut' => $this->debut, 'fin' => $this->horaire() === 'debut_fin' ? $this->fin : '']);

        return match ($this->service) {
            'salle' => route('salles.nouveau', ['date' => $this->date, 'type' => $type] + $heures + array_filter(['salle' => $salle])),
            'limousine' => route('limousine.nouvelle', ['date' => $this->date] + $heures),
            'photographe' => route('photographe.nouveau', ['date' => $this->date]),
            default => route($this->service.'.nouveau', ['date' => $this->date] + $heures),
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
