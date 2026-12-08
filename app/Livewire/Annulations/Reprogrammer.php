<?php

namespace App\Livewire\Annulations;

use App\Exceptions\RegleMetier;
use App\Exceptions\SalleOccupee;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Annulations\AnnulationService;
use App\Services\Salles\Disponibilite;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * Réactiver un contrat de salle annulé sur une nouvelle date (ancien reprogrammer.php).
 * Accès : annulations ou salles, comme avant ; pas pour les comptes partenaires.
 */
class Reprogrammer extends Component
{
    #[Locked]
    public int $contratId;

    public ?int $service_id = null;

    public string $date_reservation = '';

    public string $heure_debut = '';

    public string $heure_fin = '';

    public string $type_evenement = '';

    /** @var list<string> */
    public array $options = [];

    public string $prix_total = '';

    public function mount(Reservation $reservation)
    {
        $this->verifierAcces();
        abort_unless($reservation->type_service === 'salle' && ! $reservation->estPreContrat(), 404);
        $this->contratId = $reservation->id;
        if (! $reservation->estAnnulee()) {
            return $this->redirectRoute('contrats.fiche', $reservation, navigate: true);
        }

        $this->service_id = $reservation->service_id;
        $this->heure_debut = substr((string) $reservation->heure_debut, 0, 5);
        $this->heure_fin = substr((string) $reservation->heure_fin, 0, 5);
        $this->type_evenement = in_array($reservation->typeEvenement(), config('queenpark.types_evenement'), true) ? $reservation->typeEvenement() : '';
        $this->options = array_values(array_intersect($reservation->optionsSalle(), config('queenpark.options_salle')));
        $this->prix_total = (string) (float) $reservation->prix_total;
    }

    #[Computed]
    public function contrat(): Reservation
    {
        return Reservation::with('salle')->findOrFail($this->contratId);
    }

    #[Computed]
    public function encaisse(): float
    {
        return $this->contrat->totalEncaisse();
    }

    #[Computed]
    public function servicesReactives()
    {
        return app(AnnulationService::class)->servicesAnnulesAvec($this->contrat);
    }

    #[Computed]
    public function salles()
    {
        return Salle::where('active', true)->orWhere('id', $this->contrat->service_id)->orderBy('id')->get();
    }

    #[Computed]
    public function occupant(): ?Reservation
    {
        if (! $this->service_id || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date_reservation)
            || ! preg_match('/^\d{2}:\d{2}$/', $this->heure_debut) || ! preg_match('/^\d{2}:\d{2}$/', $this->heure_fin)
            || $this->heure_fin <= $this->heure_debut) {
            return null;
        }

        return app(Disponibilite::class)->conflit($this->service_id, $this->date_reservation, $this->heure_debut, $this->heure_fin, $this->contratId);
    }

    public function enregistrer(AnnulationService $annulations)
    {
        $this->verifierAcces();
        $d = $this->validate([
            'service_id' => ['required', 'integer', Rule::exists('salles', 'id')],
            'date_reservation' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i', 'after:heure_debut'],
            'type_evenement' => ['required', Rule::in(config('queenpark.types_evenement'))],
            'options' => ['array'],
            'options.*' => [Rule::in(config('queenpark.options_salle'))],
            'prix_total' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ], [
            'date_reservation.after_or_equal' => 'Choisissez la date du jour ou une date à venir.',
            'heure_fin.after' => "L'heure de fin doit être après l'heure de début.",
        ], ['service_id' => 'salle', 'date_reservation' => 'nouvelle date', 'type_evenement' => "type d'événement", 'prix_total' => 'prix']);

        try {
            $contrat = $annulations->reprogrammer($this->contrat, $d, $this->utilisateur());
        } catch (SalleOccupee $e) {
            $this->addError('service_id', $e->getMessage());

            return null;
        } catch (RegleMetier $e) {
            $this->addError($e->champ, $e->getMessage());

            return null;
        } catch (RuntimeException $e) {
            $this->addError('service_id', $e->getMessage());

            return null;
        }

        session()->flash('succes', 'Contrat réactivé et reprogrammé au '.$contrat->date_reservation->format('d/m/Y').'.');

        return $this->redirectRoute('contrats.fiche', $contrat, navigate: true);
    }

    private function verifierAcces(): void
    {
        $u = $this->utilisateur();
        abort_unless($u->peutVoirUne(['annulation', 'salle']) && ! $u->estPartenaire(), 403);
    }

    private function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    public function render()
    {
        return view('livewire.annulations.reprogrammer')->title('Reprogrammer le contrat n° '.($this->contrat->numero ?? $this->contrat->id));
    }
}
