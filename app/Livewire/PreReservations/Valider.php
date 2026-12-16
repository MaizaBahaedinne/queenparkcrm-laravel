<?php

namespace App\Livewire\PreReservations;

use App\Exceptions\RegleMetier;
use App\Exceptions\SalleOccupee;
use App\Livewire\Concerns\ReimpressionPre;
use App\Livewire\Salles\Concerns\ChampsContratSalle;
use App\Models\Reservation;
use App\Models\Salle;
use App\Services\Salles\ContratSalleService;
use App\Services\Salles\Disponibilite;
use App\Services\Salles\PreReservationService;
use App\Support\Telephone;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * Gérer une pré-réservation (ancien modifier_pre_contrat.php) : la valider en contrat officiel
 * (fiche client complète + avance), changer sa date limite ou l'annuler.
 *
 * Accès : pré-réservations ou salles, comme avant ; pas pour les comptes partenaires.
 */
class Valider extends Component
{
    use ChampsContratSalle, ReimpressionPre;

    #[Locked]
    public int $preId;

    // Salle et horaire, modifiables au moment de la validation
    public ?int $service_id = null;

    public string $date_reservation = '';

    public string $heure_debut = '';

    public string $heure_fin = '';

    /** null | date | date_limite | annuler */
    public ?string $fenetre = null;

    public string $nouvelle_date_limite = '';

    public string $motif = '';

    /** Fenêtre « Changer la date » : jour et horaire, même salle */
    public array $nouvelleDate = ['date' => '', 'debut' => '', 'fin' => ''];

    public function mount(Reservation $reservation, PreReservationService $service)
    {
        abort_unless($reservation->type_service === 'salle', 404);
        $utilisateur = $this->utilisateur();
        abort_unless($utilisateur->peutVoirUne(['pre_reservation', 'salle']) && ! $utilisateur->estPartenaire(), 403);

        $this->preId = $reservation->id;
        if (! $reservation->estPreContrat()) {
            return $this->redirectRoute('contrats.fiche', $reservation, navigate: true);
        }
        if (! auth()->user()->estLectureSeule()) {
            $service->expirer();
        }
        $this->remplir($reservation->refresh());
    }

    /** Le formulaire est celui d'un contrat complet. */
    public function estPreContrat(): bool
    {
        return false;
    }

    #[Computed]
    public function pre(): Reservation
    {
        return Reservation::with('salle')->findOrFail($this->preId);
    }

    public function estOuverte(): bool
    {
        $p = $this->pre;

        return $p->estPreContrat() && ! $p->estAnnulee() && ! $p->delaiDepasse();
    }

    #[Computed]
    public function salles()
    {
        // une salle fermée reste proposée si c'est déjà celle de la pré-réservation
        return Salle::where('active', true)->orWhere('id', $this->pre->service_id)->orderBy('id')->get();
    }

    /** Une autre réservation occupe-t-elle la salle sur l'horaire choisi ? (avertissement avant d'enregistrer) */
    #[Computed]
    public function occupant(): ?Reservation
    {
        if (! $this->service_id || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date_reservation)
            || ! preg_match('/^\d{2}:\d{2}$/', $this->heure_debut) || ! preg_match('/^\d{2}:\d{2}$/', $this->heure_fin)
            || $this->heure_fin <= $this->heure_debut) {
            return null;
        }

        return app(Disponibilite::class)->conflit($this->service_id, $this->date_reservation, $this->heure_debut, $this->heure_fin, $this->preId);
    }

    // ── Valider en contrat ──────────────────────────────────────────────

    public function enregistrer(ContratSalleService $service)
    {
        $this->verifierAcces();
        abort_unless($this->estOuverte(), 409);

        $regles = $this->reglesContrat();
        $regles['service_id'] = ['required', 'integer', Rule::exists('salles', 'id')];
        $regles['date_reservation'] = ['required', 'date_format:Y-m-d', 'after_or_equal:today'];
        $regles['heure_fin'] = ['required', 'date_format:H:i', 'after:heure_debut'];

        $donnees = $this->completerDonnees($this->validate($regles, [
            'date_reservation.after_or_equal' => 'La fête ne peut pas être dans le passé.',
            'heure_fin.after' => "L'heure de fin doit être après l'heure de début (un événement ne passe pas minuit).",
        ], $this->nomsChamps()));
        if ($donnees === null) {
            return null;
        }

        try {
            $contrat = $service->finaliserPreContrat($this->pre, $donnees, $this->utilisateur());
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

        session()->flash('succes', 'Pré-réservation validée : c\'est maintenant un contrat officiel.');

        return $this->redirectRoute('contrats.fiche', $contrat, navigate: true);
    }

    // ── Date de la fête (pré-réservation seulement) ─────────────────────

    public function ouvrirDate(): void
    {
        $this->verifierAcces();
        abort_unless($this->estOuverte(), 409);
        $p = $this->pre;
        $this->nouvelleDate = ['date' => (string) $p->date_reservation?->toDateString(),
            'debut' => substr((string) $p->heure_debut, 0, 5), 'fin' => substr((string) $p->heure_fin, 0, 5)];
        $this->resetErrorBag();
        $this->fenetre = 'date';
    }

    /** Qui occupe déjà la salle au nouveau jour et horaire (avertissement dans la fenêtre). */
    #[Computed]
    public function occupantNouvelleDate(): ?Reservation
    {
        ['date' => $d, 'debut' => $h1, 'fin' => $h2] = $this->nouvelleDate + ['date' => '', 'debut' => '', 'fin' => ''];
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) || ! preg_match('/^\d{2}:\d{2}$/', (string) $h1)
            || ! preg_match('/^\d{2}:\d{2}$/', (string) $h2) || $h2 <= $h1 || ! $this->pre->service_id) {
            return null;
        }

        return app(Disponibilite::class)->conflit((int) $this->pre->service_id, $d, $h1, $h2, $this->preId);
    }

    public function enregistrerDate(PreReservationService $service): void
    {
        $this->verifierAcces();
        $this->validate([
            'nouvelleDate.date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'nouvelleDate.debut' => ['required', 'date_format:H:i'],
            'nouvelleDate.fin' => ['required', 'date_format:H:i', 'after:nouvelleDate.debut'],
        ], [
            'nouvelleDate.date.after_or_equal' => 'La fête ne peut pas être dans le passé.',
            'nouvelleDate.fin.after' => "L'heure de fin doit être après l'heure de début (un événement ne passe pas minuit).",
        ], ['nouvelleDate.date' => 'date', 'nouvelleDate.debut' => 'début', 'nouvelleDate.fin' => 'fin']);

        try {
            $service->changerDate($this->pre, $this->nouvelleDate['date'], $this->nouvelleDate['debut'], $this->nouvelleDate['fin'], $this->utilisateur());
        } catch (RegleMetier $e) {
            $champ = ['date_reservation' => 'nouvelleDate.date', 'heure_fin' => 'nouvelleDate.fin'][$e->champ] ?? 'nouvelleDate.date';
            $this->addError($champ, $e->getMessage());

            return;
        }

        $this->fenetre = null;
        unset($this->pre, $this->occupant);
        // le formulaire de validation reprend la nouvelle date
        $this->date_reservation = $this->nouvelleDate['date'];
        $this->heure_debut = $this->nouvelleDate['debut'];
        $this->heure_fin = $this->nouvelleDate['fin'];
        session()->flash('succes', 'Date de la pré-réservation modifiée.');
    }

    // ── Date limite ─────────────────────────────────────────────────────

    public function ouvrirDateLimite(): void
    {
        $this->verifierAcces();
        $this->nouvelle_date_limite = (string) $this->pre->date_limite?->toDateString();
        $this->resetErrorBag();
        $this->fenetre = 'date_limite';
    }

    public function enregistrerDateLimite(PreReservationService $service): void
    {
        $this->verifierAcces();
        $this->validate(['nouvelle_date_limite' => ['required', 'date_format:Y-m-d']], [], ['nouvelle_date_limite' => 'date limite']);

        try {
            $service->changerDateLimite($this->pre, $this->nouvelle_date_limite, $this->utilisateur());
        } catch (RegleMetier $e) {
            $this->addError('nouvelle_date_limite', $e->getMessage());

            return;
        }

        $this->fenetre = null;
        unset($this->pre);
        session()->flash('succes', 'Date limite enregistrée.');
    }

    // ── Annuler ─────────────────────────────────────────────────────────

    public function ouvrirAnnulation(): void
    {
        $this->verifierAcces();
        $this->motif = '';
        $this->resetErrorBag();
        $this->fenetre = 'annuler';
    }

    public function annuler(PreReservationService $service)
    {
        $this->verifierAcces();
        $this->validate(['motif' => ['nullable', 'string', 'max:500']]);

        try {
            $service->annuler($this->pre, $this->utilisateur(), $this->motif);
        } catch (RegleMetier $e) {
            $this->addError('motif', $e->getMessage());

            return null;
        }

        session()->flash('succes', 'Pré-réservation annulée : la salle est libérée.');

        return $this->redirectRoute('pre-reservations', navigate: true);
    }

    public function fermer(): void
    {
        $this->fenetre = null;
        $this->resetErrorBag();
    }

    private function verifierAcces(): void
    {
        $u = $this->utilisateur();
        abort_unless($u->peutVoirUne(['pre_reservation', 'salle']) && ! $u->estPartenaire(), 403);
    }

    /** Reprend ce que la pré-réservation contient déjà ; la CIN et l'adresse sont à compléter. */
    private function remplir(Reservation $p): void
    {
        $this->service_id = $p->service_id;
        $this->date_reservation = (string) $p->date_reservation?->toDateString();
        $this->heure_debut = substr((string) $p->heure_debut, 0, 5);
        $this->heure_fin = substr((string) $p->heure_fin, 0, 5);
        $this->type_evenement = in_array($p->typeEvenement(), config('queenpark.types_evenement'), true) ? $p->typeEvenement() : '';
        $this->nombre_invites = $p->nombre_invites ? min((int) $p->nombre_invites, (int) config('queenpark.salles.invites_max')) : null;
        $this->noms_maries = (string) $p->noms_maries;
        $this->options = array_values(array_intersect($p->optionsSalle(), config('queenpark.options_salle')));
        $this->source_client = in_array($p->source_client, config('queenpark.sources_client'), true) ? $p->source_client : '';
        $this->cin = (string) $p->cin;
        $this->date_delivrance = (string) $p->date_delivrance?->toDateString();
        $this->nom_client = (string) $p->nom_client;
        $this->prenom_client = (string) $p->prenom_client;
        $this->adresse = (string) $p->adresse;
        $this->wilaya = (string) $p->wilaya;
        foreach ([1 => 'telephone', 2 => 'telephone2', 3 => 'telephone3'] as $i => $champ) {
            [$numero, $nom] = Telephone::decouper($p->{$champ});
            $this->telephones[$i] = ['numero' => $numero, 'nom' => $nom];
        }
        [$this->whatsapp_pays, $this->whatsapp_numero] = Telephone::decouperWhatsapp($p->whatsapp);
        $this->prix_total = (string) (float) $p->prix_total;
        $this->avance = '0';
    }

    protected function reservationFiche(): Reservation
    {
        return $this->pre;
    }

    public function render()
    {
        return view('livewire.pre-reservations.valider')
            ->title('Pré-réservation n° '.($this->pre->numero ?? $this->pre->id));
    }
}
