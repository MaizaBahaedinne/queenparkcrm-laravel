<?php

namespace App\Livewire\Disponibilite;

use App\Http\Controllers\PreReservations\FicheController;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Disponibilite\DisponibiliteJour;
use App\Services\Salles\PreReservationService;
use App\Services\Tarifs\GrilleTarifaire;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * 📅 Disponibilité (ancien disponibilite.php), pensée pour le téléphone : un service, une date et un horaire
 * (de … à … ; limousine : heure de départ ; photographe : la journée) → disponible ou non.
 * Chacun voit seulement les services de ses permissions ; un partenaire n'y a pas accès (il voit son planning).
 * Libre → formulaire de pré-réservation du service (ou contrat direct), date et heures déjà remplies.
 * Après une pré-réservation, on revient ici (?ok=ID) : confirmation et petite fiche à imprimer.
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

    /** Pré-réservation tout juste enregistrée (retour du formulaire). */
    #[Url(except: '')]
    public string $ok = '';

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

    /** Salles : les formules de la grille tarifaire (Réception, Soirée…), par heure de départ. */
    #[Computed]
    public function formules()
    {
        return $this->service === 'salle' ? app(GrilleTarifaire::class)->formules() : collect();
    }

    /** Une formule remplit l'horaire ; les heures restent modifiables ensuite. */
    public function choisirFormule(int $id): void
    {
        $f = $this->formules->firstWhere('id', $id);
        abort_unless($f, 404);
        $this->debut = substr((string) $f->heure_debut, 0, 5);
        $this->fin = substr((string) $f->heure_fin, 0, 5);
        $this->resetValidation(['debut', 'fin']);
        $this->ok = '';
        unset($this->tarifs, $this->reponse, $this->confirmation);
    }

    public function choisirService(string $service): void
    {
        abort_unless(isset($this->services()[$service]), 403);
        $this->service = $service;
        $this->horaireParDefaut(true);
        $this->resetValidation();
        $this->ok = '';
        unset($this->tarifs, $this->reponse, $this->confirmation);
    }

    /** La pré-réservation de ?ok=…, si elle est bien une pré-réservation de ce service que l'utilisateur peut voir. */
    #[Computed]
    public function confirmation(): ?Reservation
    {
        if (! ctype_digit($this->ok)) {
            return null;
        }
        $r = Reservation::with('salle')->preContrats()->actives()->deType($this->service)->find((int) $this->ok);

        return $r && FicheController::peutVoir($this->utilisateur(), $r) ? $r : null;
    }

    public function fermerConfirmation(): void
    {
        $this->ok = '';
        unset($this->confirmation);
    }

    public function verifier(): void
    {
        $this->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01']] + $this->reglesHoraire(), [
            'date.required' => 'Choisissez une date.', 'date.*' => "Cette date n'est pas valide.",
            'debut.*' => "Donnez l'heure de début.", 'fin.required' => "Donnez l'heure de fin.", 'fin.date_format' => "Donnez l'heure de fin.",
            'fin.after' => "L'heure de fin doit être après l'heure de début (une salle ne passe pas minuit).",
            'fin.different' => "L'heure de fin ne peut pas être la même que l'heure de début.",
        ]);
        unset($this->tarifs, $this->reponse);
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
            $this->ok = '';
            unset($this->tarifs, $this->reponse, $this->confirmation);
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

    /**
     * Salles : les prix de la grille tarifaire pour la date et l'horaire (saison, formule, [id salle => ligne]).
     *
     * @return array{saison: object, formule: object, prix: array<int, object>}|null
     */
    #[Computed]
    public function tarifs(): ?array
    {
        if ($this->service !== 'salle' || ! $this->reponse) {
            return null;
        }
        $grille = app(GrilleTarifaire::class);
        $saison = $grille->saison($this->date);
        $formule = $grille->formulePour($this->debut, $this->fin);
        if (! $saison || ! $formule) {
            return null;
        }

        return ['saison' => $saison, 'formule' => $formule, 'prix' => $grille->prixSaison($saison->id)[(int) $formule->id] ?? []];
    }

    public function aVenir(): bool
    {
        return $this->dateValide($this->date) && $this->date >= today()->toDateString();
    }

    public function peutReserver(): bool
    {
        return $this->aVenir() && $this->utilisateur()->can('gerer');
    }

    /**
     * Lien du formulaire de création du service, date et heures remplies : pré-réservation (retour ici ensuite)
     * ou contrat. Salle : la salle choisie dans la liste, s'il y en a une.
     */
    public function lienCreer(string $type = 'pre_contrat', ?int $salle = null): string
    {
        $heures = array_filter(['debut' => $this->debut, 'fin' => $this->horaire() === 'debut_fin' ? $this->fin : '']);
        $mode = $type === 'pre_contrat' ? ['type' => 'pre_contrat', 'retour' => 'dispo'] : ['type' => 'contrat'];

        return match ($this->service) {
            'salle' => route('salles.nouveau', ['date' => $this->date] + $mode + $heures + array_filter(['salle' => $salle])),
            'limousine' => route('limousine.nouvelle', ['date' => $this->date] + $mode + $heures),
            'photographe' => route('photographe.nouveau', ['date' => $this->date] + $mode),
            default => route($this->service.'.nouveau', ['date' => $this->date] + $mode + $heures),
        };
    }

    public function lienFicheImprimable(Reservation $r): string
    {
        return route('pre-reservations.fiche', $r);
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
