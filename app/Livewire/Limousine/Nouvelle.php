<?php

namespace App\Livewire\Limousine;

use App\Exceptions\RegleMetier;
use App\Livewire\Concerns\ClientExterne;
use App\Livewire\Concerns\ModePreReservation;
use App\Livewire\Limousine\Concerns\ChampsTrajet;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Limousine\LimousineService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

/**
 * Nouvelle réservation de la limousine (ancien ajouter_limousine.php et ajout depuis voir_contrat.php).
 *  - client externe : date, client et trajet complets ;
 *  - ?contrat=ID : la limousine suit le contrat de salle (date, client et arrivée repris du contrat).
 */
#[Title('Nouvelle réservation limousine')]
class Nouvelle extends Component
{
    use ChampsTrajet, ClientExterne, ModePreReservation;

    #[Url(as: 'date')]
    public string $date_reservation = '';

    #[Locked]
    public ?int $contratId = null;

    public string $avance = '0';

    public function mount(): void
    {
        $this->authorize('gerer');
        $u = $this->utilisateur();
        $this->contratId = request()->integer('contrat') ?: null;

        if ($this->contratId) {
            abort_unless($u->peutVoirUne(['salle', 'limousine']), 403);
            $c = $this->contrat;
            abort_unless($c && $c->type_service === 'salle', 404);
            if ($c->estAnnulee()) {
                session()->flash('erreur', 'Ce contrat est annulé : on ne peut plus y ajouter de limousine.');
                $this->redirectRoute('contrats.fiche', $c, navigate: true);

                return;
            }
            if ($existante = $c->services()->deType('limousine')->actives()->first()) {
                session()->flash('succes', 'Ce contrat a déjà une limousine : la voici.');
                $this->redirectRoute('limousine.fiche', $existante, navigate: true);

                return;
            }
            $this->date_reservation = $c->date_reservation->toDateString();
        } else {
            abort_unless($u->peutVoir('limousine'), 403);
            if ($this->date_reservation && (! strtotime($this->date_reservation) || $this->date_reservation < today()->toDateString())) {
                $this->date_reservation = '';
            }
            // ?debut=HH:MM : heure venue de la page Disponibilité
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) request()->query('debut'))) {
                $this->heure_debut = (string) request()->query('debut');
            }
        }
        $this->normaliserModePre();
    }

    #[Computed]
    public function contrat(): ?Reservation
    {
        return $this->contratId ? Reservation::with('salle')->find($this->contratId) : null;
    }

    /** Courses déjà prévues le jour choisi (aide au choix de l'heure). */
    #[Computed]
    public function coursesDuJour()
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date_reservation)) {
            return collect();
        }

        return app(LimousineService::class)->coursesDuJour($this->date_reservation);
    }

    public function enregistrer(LimousineService $service)
    {
        $this->authorize('gerer');
        $contrat = $this->contrat;
        $regles = $this->reglesTrajet($contrat !== null) + ($this->estPreReservation() ? [] : ['avance' => ['required', 'numeric', 'min:0', 'lte:prix_total']]);
        if (! $contrat) {
            $regles += ['date_reservation' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']] + $this->reglesClientExterne();
        }
        if ($this->estPreReservation()) {
            $regles = $this->reglesPre() + $regles;
        }
        $this->validate($regles, [], $this->nomsChampsTrajet() + $this->nomsChampsClient());

        $d = [
            'heure_debut' => $this->heure_debut,
            'trajet' => $this->trajet(),
            'prix_total' => $this->prix_total,
            'avance' => $this->avance,
        ] + $this->donneesPre();
        if (! $contrat) {
            $client = $this->donneesClientExterne();
            if ($client === null) {
                return null;
            }
            $d += ['date_reservation' => $this->date_reservation] + $client;
        }

        try {
            $limo = $service->creer($d, $this->utilisateur(), $contrat);
        } catch (RegleMetier $e) {
            $this->addError($e->champ === 'general' ? 'heure_debut' : $e->champ, $e->getMessage());
            unset($this->coursesDuJour);

            return null;
        } catch (RuntimeException $e) {
            $this->addError('heure_debut', $e->getMessage());

            return null;
        }

        if ($this->estPreReservation()) {
            session()->flash('succes', 'Pré-réservation limousine enregistrée : départ à '.substr($this->heure_debut, 0, 5).'.');

            return $this->retourVers === 'dispo' ? $this->retourDisponibilite($limo) : $this->redirectRoute('limousine.fiche', $limo, navigate: true);
        }
        session()->flash('succes', 'Limousine réservée : départ à '.substr($this->heure_debut, 0, 5).'.');

        return $contrat
            ? $this->redirectRoute('contrats.fiche', $contrat, navigate: true)
            : $this->redirectRoute('limousine.fiche', $limo, navigate: true);
    }

    protected function arriveeALaSalle(): bool
    {
        return $this->contratId !== null;
    }

    private function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    public function render()
    {
        return view('livewire.limousine.nouvelle');
    }
}
