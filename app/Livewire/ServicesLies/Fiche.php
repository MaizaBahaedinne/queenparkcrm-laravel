<?php

namespace App\Livewire\ServicesLies;

use App\Exceptions\RegleMetier;
use App\Livewire\Concerns\ConfirmationPreService;
use App\Livewire\Concerns\EditionClientService;
use App\Livewire\Concerns\FicheEnFenetre;
use App\Livewire\Concerns\ReimpressionPre;
use App\Livewire\ServicesLies\Concerns\ChampsDetails;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Annulations\AnnulationService;
use App\Services\Paiements\PaiementService;
use App\Services\ServicesLies\ServiceLieService;
use App\Services\Troupe\ProgrammeScene;
use App\Support\DetailsService;
use App\Support\Format;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Fiche d'une troupe, d'un artiste ou d'un photographe (anciens voir_troupe/prestation/photographe.php) :
 * détails, client, paiements, modification, annulation, historique, documents.
 *
 * Lecture : la permission du service, salle, annulation ou revenu (pas les comptes partenaires).
 */
class Fiche extends Component
{
    use ChampsDetails, ConfirmationPreService, EditionClientService, FicheEnFenetre, ReimpressionPre;

    #[Locked]
    public int $serviceId;

    /** null | details | client | annulation */
    public ?string $edition = null;

    public string $montant = '';

    public string $date_reservation = '';

    public string $motif_choix = '';

    public string $motif_details = '';

    public function mount(Reservation $reservation, bool $dansFenetre = false): void
    {
        $this->dansFenetre = $dansFenetre;
        abort_unless(in_array($reservation->type_service, ServiceLieService::TYPES, true), 404);
        $u = $this->utilisateur();
        abort_unless(! $u->estPartenaire() && $u->peutVoirUne([$reservation->type_service, 'salle', 'annulation', 'revenu']), 403);
        $this->serviceId = $reservation->id;
        $this->type = $reservation->type_service;
    }

    #[Computed]
    public function service(): Reservation
    {
        return Reservation::with([
            'contratSalle.salle',
            'paiements' => fn ($q) => $q->orderByDesc('date_paiement')->orderByDesc('id'),
            'historique' => fn ($q) => $q->orderByDesc('date_modification')->orderByDesc('id'),
        ])->findOrFail($this->serviceId);
    }

    #[Computed]
    public function detailsActuels(): DetailsService
    {
        return DetailsService::depuis($this->service);
    }

    /** Client : celui du contrat de salle quand le service y est lié. */
    public function infoClient(string $champ): mixed
    {
        return $this->service->{$champ} ?: $this->service->contratSalle?->{$champ};
    }

    public function peutModifier(): bool
    {
        $s = $this->service;
        $u = $this->utilisateur();

        return ! $s->estAnnulee() && ! $u->estPartenaire() && ! $u->estServeur()
            && ($u->peutVoir($s->type_service) || ($s->id_contrat_salle && $u->peutVoir('salle')));
    }

    /** Troupe : programme de scène (heures de passage). */
    #[Computed]
    public function programme()
    {
        return $this->service->type_service === 'troupe' ? app(ProgrammeScene::class)->lignes($this->service) : collect();
    }

    /** Le programme vient d'être enregistré dans la fenêtre. */
    #[On('programme-enregistre')]
    public function programmeEnregistre(): void
    {
        unset($this->programme);
    }

    public function peutEncaisser(): bool
    {
        $s = $this->service;
        $u = $this->utilisateur();

        return ! $s->estAnnulee() && (float) $s->reste > 0 && ! $u->estPartenaire()
            && $u->peutVoirUne([$s->type_service, 'salle', 'revenu']);
    }

    public function peutAnnuler(): bool
    {
        $u = $this->utilisateur();

        return ! $this->service->estAnnulee() && $u->peutVoir('annulation') && ! $u->estPartenaire();
    }

    // ── Paiement ───────────────────────────────────────────────────────

    public function encaisser(PaiementService $paiements): void
    {
        abort_unless($this->peutEncaisser(), 403);
        $this->validate(['montant' => ['required', 'numeric', 'gt:0']], [], ['montant' => 'montant']);

        try {
            $p = $paiements->enregistrer($this->service, (float) str_replace(',', '.', $this->montant), $this->utilisateur());
        } catch (RegleMetier $e) {
            $this->addError('montant', $e->getMessage());

            return;
        }

        $this->reset('montant');
        unset($this->service);
        $this->prevenirContrat();
        session()->flash('succes', 'Paiement de '.Format::montant($p->montant).' enregistré.');
    }

    // ── Détails, date, prix ────────────────────────────────────────────

    public function modifierDetails(): void
    {
        abort_unless($this->peutModifier(), 403);
        $this->date_reservation = $this->service->date_reservation->toDateString();
        $this->remplirDetails($this->service);
        $this->resetErrorBag();
        $this->edition = 'details';
    }

    #[Computed]
    public function autresDuJour()
    {
        if ($this->edition !== 'details' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date_reservation)) {
            return collect();
        }

        return app(ServiceLieService::class)->autresDuJour($this->type, $this->date_reservation, $this->serviceId);
    }

    public function enregistrerDetails(ServiceLieService $service): void
    {
        abort_unless($this->peutModifier(), 403);
        $lie = (bool) $this->service->id_contrat_salle;
        $this->validate($this->reglesDetails($lie) + ($lie ? [] : ['date_reservation' => ['required', 'date_format:Y-m-d']]),
            $this->messagesDetails(), $this->nomsChampsDetails());

        try {
            $service->modifier($this->service, [
                'date_reservation' => $this->date_reservation,
                'heure_debut' => $this->heure_debut,
                'heure_fin' => $this->heure_fin,
                'details' => $this->details(),
                'prix_total' => $this->prix_total,
            ], $this->utilisateur());
        } catch (RegleMetier $e) {
            $this->addError($e->champ === 'general' ? 'prix_total' : $e->champ, $e->getMessage());

            return;
        }

        $this->edition = null;
        $this->apresModification();
        session()->flash('succes', 'Modifications enregistrées.');
    }

    // ── Client : trait EditionClientService ────────────────────────────

    protected function serviceCourant(): Reservation
    {
        return $this->service;
    }

    protected function apresModification(): void
    {
        unset($this->service, $this->detailsActuels);
        $this->prevenirContrat();
    }

    // ── Annulation ─────────────────────────────────────────────────────

    public function ouvrirAnnulation(): void
    {
        abort_unless($this->peutAnnuler(), 403);
        $this->reset('motif_choix', 'motif_details');
        $this->resetErrorBag();
        $this->edition = 'annulation';
    }

    public function annuler(AnnulationService $annulations)
    {
        abort_unless($this->peutAnnuler(), 403);
        $this->validate([
            'motif_choix' => ['required', Rule::in([...AnnulationService::motifs($this->type), 'autre'])],
            'motif_details' => ['nullable', 'required_if:motif_choix,autre', 'string', 'max:400'],
        ], ['motif_details.required_if' => 'Écrivez le motif.'], ['motif_choix' => 'motif', 'motif_details' => 'détails']);
        $motif = AnnulationService::motif($this->motif_choix, $this->motif_details, $this->type);
        if ($motif === '') {
            $this->addError('motif_details', 'Écrivez le motif.');

            return null;
        }

        try {
            $annulations->annulerService($this->service, $this->utilisateur(), $motif);
        } catch (RegleMetier $e) {
            $this->addError('motif_choix', $e->getMessage());

            return null;
        }

        return $this->montrerFeuilleAnnulation($this->serviceId);
    }

    public function fermer(): void
    {
        $this->edition = null;
        $this->resetErrorBag();
    }

    protected function reservationFiche(): Reservation
    {
        return $this->service;
    }

    protected function oublierReservationFiche(): void
    {
        unset($this->service);
    }

    private function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    public function render()
    {
        $s = $this->service;

        return view('livewire.services-lies.fiche')
            ->title(config("queenpark.services_lies.{$s->type_service}.label").' n° '.($s->numero ?? $s->id));
    }
}
