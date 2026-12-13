<?php

namespace App\Livewire\ServicesLies;

use App\Exceptions\RegleMetier;
use App\Livewire\Concerns\ClientExterne;
use App\Livewire\Concerns\ModePreReservation;
use App\Livewire\ServicesLies\Concerns\ChampsDetails;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\ServicesLies\ServiceLieService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Nouvelle troupe / prestation d'artiste / photographe (anciens ajouter_*.php et ajouts depuis voir_contrat.php).
 *  - client externe : date, client et détails ;
 *  - ?contrat=ID : le service suit le contrat de salle (date et client repris du contrat).
 */
class Nouveau extends Component
{
    use ChampsDetails, ClientExterne, ModePreReservation;

    #[Url(as: 'date')]
    public string $date_reservation = '';

    #[Locked]
    public ?int $contratId = null;

    public string $avance = '0';

    public function mount(string $type): void
    {
        abort_unless(in_array($type, ServiceLieService::TYPES, true), 404);
        $this->type = $type;
        $this->authorize('gerer');
        $u = $this->utilisateur();
        $this->contratId = request()->integer('contrat') ?: null;

        if ($this->contratId) {
            abort_unless($u->peutVoirUne(['salle', $type]), 403);
            $c = $this->contrat;
            abort_unless($c && $c->type_service === 'salle', 404);
            if ($c->estAnnulee()) {
                session()->flash('erreur', 'Ce contrat est annulé : on ne peut plus y ajouter de service.');
                $this->redirectRoute('contrats.fiche', $c, navigate: true);

                return;
            }
            if (! config("queenpark.services_lies.$type.plusieurs_par_contrat")
                && ($existant = $c->services()->deType($type)->actives()->first())) {
                session()->flash('succes', 'Ce contrat a déjà ce service : le voici.');
                $this->redirectRoute('services.fiche', $existant, navigate: true);

                return;
            }
            $this->date_reservation = $c->date_reservation->toDateString();
            $this->heure_debut = $type === 'troupe' ? substr((string) $c->heure_debut, 0, 5) : '';
            $this->heure_fin = $type === 'troupe' ? substr((string) $c->heure_fin, 0, 5) : '';
        } else {
            abort_unless($u->peutVoir($type), 403);
            if ($this->date_reservation && (! strtotime($this->date_reservation) || $this->date_reservation < today()->toDateString())) {
                $this->date_reservation = '';
            }
            // ?debut=HH:MM&fin=HH:MM : heures venues de la page Disponibilité
            foreach (['debut' => 'heure_debut', 'fin' => 'heure_fin'] as $param => $champ) {
                if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) request()->query($param))) {
                    $this->{$champ} = (string) request()->query($param);
                }
            }
        }
        $this->normaliserModePre();
    }

    #[Computed]
    public function contrat(): ?Reservation
    {
        return $this->contratId ? Reservation::with('salle')->find($this->contratId) : null;
    }

    /** Autres réservations du même service ce jour-là. */
    #[Computed]
    public function autresDuJour()
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date_reservation)) {
            return collect();
        }

        return app(ServiceLieService::class)->autresDuJour($this->type, $this->date_reservation);
    }

    public function enregistrer(ServiceLieService $service)
    {
        $this->authorize('gerer');
        $contrat = $this->contrat;
        $regles = $this->reglesDetails($contrat !== null) + ($this->estPreReservation() ? [] : ['avance' => ['required', 'numeric', 'min:0', 'lte:prix_total']]);
        if (! $contrat) {
            $regles += ['date_reservation' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']] + $this->reglesClientExterne();
        }
        if ($this->estPreReservation()) {
            $regles = $this->reglesPre() + $regles;
        }
        $this->validate($regles, $this->messagesDetails(), $this->nomsChampsDetails() + $this->nomsChampsClient());

        $d = [
            'details' => $this->details(),
            'heure_debut' => $this->heure_debut,
            'heure_fin' => $this->heure_fin,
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
            $s = $service->creer($this->type, $d, $this->utilisateur(), $contrat);
        } catch (RegleMetier $e) {
            $this->addError($e->champ === 'general' ? 'prix_total' : $e->champ, $e->getMessage());

            return null;
        }

        if ($this->estPreReservation()) {
            session()->flash('succes', 'Pré-réservation enregistrée : '.config("queenpark.services_lies.{$this->type}.titre").'.');

            return $this->retourVers === 'dispo' ? $this->retourDisponibilite($s) : $this->redirectRoute('services.fiche', $s, navigate: true);
        }
        session()->flash('succes', config("queenpark.services_lies.{$this->type}.titre").' enregistré(e).');

        return $contrat
            ? $this->redirectRoute('contrats.fiche', $contrat, navigate: true)
            : $this->redirectRoute('services.fiche', $s, navigate: true);
    }

    private function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    public function render()
    {
        return view('livewire.services-lies.nouveau')->title(($this->estPreReservation() ? 'Pré-réservation · ' : 'Nouvelle réservation · ').config("queenpark.services_lies.{$this->type}.titre"));
    }
}
