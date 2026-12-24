<?php

namespace App\Livewire\Limousine;

use App\Exceptions\RegleMetier;
use App\Livewire\Concerns\ConfirmationPreService;
use App\Livewire\Concerns\EditionClientService;
use App\Livewire\Concerns\FicheEnFenetre;
use App\Livewire\Concerns\ReimpressionPre;
use App\Livewire\Limousine\Concerns\ChampsTrajet;
use App\Models\PartenaireApporteur;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Annulations\AnnulationService;
use App\Services\Limousine\CalculItineraire;
use App\Services\Limousine\LimousineService;
use App\Services\Paiements\PaiementService;
use App\Support\Format;
use App\Support\Telephone;
use App\Support\TrajetLimousine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * Fiche d'une réservation de la limousine (ancien voir_limousine.php) :
 * client, trajet avec liens Google Maps, paiements, modification, annulation, historique, impressions.
 *
 * Lecture : limousine, salle, annulation ou revenu (pas les comptes partenaires).
 * Liée à un contrat de salle : la date et le client suivent le contrat.
 */
class Fiche extends Component
{
    use ChampsTrajet, ConfirmationPreService, EditionClientService, FicheEnFenetre, ReimpressionPre;

    #[Locked]
    public int $limoId;

    /** null | trajet | client | partenaire | annulation */
    public ?string $edition = null;

    /** La fenêtre du client sert à compléter une réservation express (CIN obligatoire). */
    public bool $completion = false;

    public string $id_apporteur = '';

    public string $paye_par = 'passager';

    public string $montant = '';

    public string $date_reservation = '';

    public string $motif_choix = '';

    public string $motif_details = '';

    public function mount(Reservation $reservation, bool $dansFenetre = false): void
    {
        $this->dansFenetre = $dansFenetre;
        abort_unless($reservation->type_service === 'limousine', 404);
        $u = $this->utilisateur();
        abort_unless(! $u->estPartenaire() && $u->peutVoirUne(['limousine', 'salle', 'annulation', 'revenu']), 403);
        $this->limoId = $reservation->id;
    }

    #[Computed]
    public function limo(): Reservation
    {
        return Reservation::with([
            'contratSalle.salle',
            'apporteur',
            'paiements' => fn ($q) => $q->orderByDesc('date_paiement')->orderByDesc('id'),
            'historique' => fn ($q) => $q->orderByDesc('date_modification')->orderByDesc('id'),
        ])->findOrFail($this->limoId);
    }

    #[Computed]
    public function trajetActuel(): TrajetLimousine
    {
        return TrajetLimousine::depuis($this->limo);
    }

    /** 🗺 Itinéraire dessiné sur la carte (lecture seule) : heure d'arrivée estimée à chaque arrêt, durée de chaque tronçon. */
    #[Computed]
    public function carteItineraire(): array
    {
        return app(CalculItineraire::class)->carte(
            $this->trajetActuel,
            $this->arriveeALaSalle() ? (string) config('queenpark.limousine.itineraire.queen_park') : null,
            substr((string) $this->limo->heure_debut, 0, 5) ?: null,
        );
    }

    /** Client : celui du contrat de salle quand la limousine y est liée (comme le COALESCE de l'ancienne page). */
    public function infoClient(string $champ): mixed
    {
        return $this->limo->{$champ} ?: $this->limo->contratSalle?->{$champ};
    }

    public function peutModifier(): bool
    {
        $l = $this->limo;
        $u = $this->utilisateur();

        return ! $l->estAnnulee() && ! $u->estPartenaire() && ! $u->estServeur()
            && ($u->peutVoir('limousine') || ($l->id_contrat_salle && $u->peutVoir('salle')));
    }

    public function peutEncaisser(): bool
    {
        $l = $this->limo;
        $u = $this->utilisateur();

        return ! $l->estAnnulee() && (float) $l->reste > 0 && ! $u->estPartenaire()
            && $u->peutVoirUne(['limousine', 'salle', 'revenu']);
    }

    public function peutAnnuler(): bool
    {
        $u = $this->utilisateur();

        return ! $this->limo->estAnnulee() && $u->peutVoir('annulation') && ! $u->estPartenaire();
    }

    // ── Paiement ───────────────────────────────────────────────────────

    public function encaisser(PaiementService $paiements): void
    {
        abort_unless($this->peutEncaisser(), 403);
        $this->validate(['montant' => ['required', 'numeric', 'gt:0']], [], ['montant' => 'montant']);

        try {
            $p = $paiements->enregistrer($this->limo, (float) str_replace(',', '.', $this->montant), $this->utilisateur());
        } catch (RegleMetier $e) {
            $this->addError('montant', $e->getMessage());

            return;
        }

        $this->reset('montant');
        unset($this->limo);
        $this->prevenirContrat();
        session()->flash('succes', 'Paiement de '.Format::montant($p->montant).' enregistré.');
    }

    // ── Trajet, heure, prix ────────────────────────────────────────────

    public function modifierTrajet(): void
    {
        abort_unless($this->peutModifier(), 403);
        $l = $this->limo;
        $this->date_reservation = $l->date_reservation->toDateString();
        $this->heure_debut = substr((string) $l->heure_debut, 0, 5);
        $this->prix_total = (string) (float) $l->prix_total;
        $this->remplirTrajet($this->trajetActuel);
        $this->resetErrorBag();
        $this->edition = 'trajet';
    }

    #[Computed]
    public function coursesDuJour()
    {
        if ($this->edition !== 'trajet' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date_reservation)) {
            return collect();
        }

        return app(LimousineService::class)->coursesDuJour($this->date_reservation, $this->limoId);
    }

    protected function arriveeALaSalle(): bool
    {
        return (bool) $this->limo->id_contrat_salle;
    }

    public function enregistrerTrajet(LimousineService $service): void
    {
        abort_unless($this->peutModifier(), 403);
        $lie = (bool) $this->limo->id_contrat_salle;
        $this->validate($this->reglesTrajet($lie) + ($lie ? [] : ['date_reservation' => ['required', 'date_format:Y-m-d']]), [], $this->nomsChampsTrajet());

        try {
            $service->modifier($this->limo, [
                'date_reservation' => $this->date_reservation,
                'heure_debut' => $this->heure_debut,
                'trajet' => $this->trajet(),
                'prix_total' => $this->prix_total,
            ], $this->utilisateur());
        } catch (RegleMetier $e) {
            $this->addError($e->champ === 'general' ? 'heure_debut' : $e->champ, $e->getMessage());
            unset($this->coursesDuJour);

            return;
        } catch (RuntimeException $e) {
            $this->addError('heure_debut', $e->getMessage());

            return;
        }

        $this->edition = null;
        unset($this->limo, $this->trajetActuel);
        $this->prevenirContrat();
        session()->flash('succes', 'Trajet enregistré.');
    }

    // ── Client (limousine externe seulement) : trait EditionClientService ──

    protected function serviceCourant(): Reservation
    {
        return $this->limo;
    }

    protected function apresModification(): void
    {
        unset($this->limo, $this->trajetActuel);
        $this->prevenirContrat();
    }

    // ── Réservation express : la compléter (elle redevient normale, le contrat est disponible) ──

    public function completerReservation(): void
    {
        abort_unless($this->peutModifier() && $this->limo->estExpress(), 403);
        $this->modifierClient();
        $this->completion = true;
    }

    public function enregistrerCompletion(LimousineService $service): void
    {
        abort_unless($this->peutModifier() && $this->limo->estExpress(), 403);
        $d = $this->validate([
            'client.noms_maries' => ['nullable', 'string', 'max:150'],
            'client.nom_client' => ['required', 'string', 'max:100'],
            'client.prenom_client' => ['required', 'string', 'max:100'],
            'client.cin' => ['required', 'regex:/^[A-Za-z0-9]{4,20}$/'],
            'client.date_delivrance' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'client.adresse' => ['nullable', 'string', 'max:500'],
            'telephones.1.numero' => ['required', 'string', 'max:20'],
            'telephones.*.numero' => ['nullable', 'string', 'max:20'],
            'telephones.*.nom' => ['nullable', 'string', 'max:40'],
            'whatsapp_pays' => ['required', Rule::in(array_column(config('pays'), 0))],
        ], [], ['client.nom_client' => 'nom', 'client.prenom_client' => 'prénom', 'client.cin' => 'CIN', 'telephones.1.numero' => 'téléphone 1']);

        try {
            $whatsapp = Telephone::whatsapp($this->whatsapp_numero, $this->whatsapp_pays);
            $service->completer($this->limo, $d['client'] + [
                'telephone' => Telephone::avecNom($this->telephones[1]['numero'], $this->telephones[1]['nom'] ?? ''),
                'telephone2' => Telephone::avecNom($this->telephones[2]['numero'] ?? '', $this->telephones[2]['nom'] ?? ''),
                'telephone3' => Telephone::avecNom($this->telephones[3]['numero'] ?? '', $this->telephones[3]['nom'] ?? ''),
                'whatsapp' => $whatsapp,
            ], $this->utilisateur());
        } catch (InvalidArgumentException $e) {
            $this->addError('whatsapp_numero', $e->getMessage());

            return;
        } catch (RegleMetier $e) {
            $this->addError($e->champ === 'general' ? 'client.cin' : $e->champ, $e->getMessage());

            return;
        }

        $this->edition = null;
        $this->completion = false;
        $this->apresModification();
        session()->flash('succes', 'Réservation complétée : le contrat de la limousine est disponible.');
    }

    // ── Partenaire qui a commandé (hôtel, agence…) ──────────────────────

    #[Computed]
    public function apporteurs()
    {
        return PartenaireApporteur::query()
            ->where(fn ($q) => $q->where('actif', true)->orWhere('id', (int) $this->limo->id_apporteur))
            ->orderBy('nom')->get(['id', 'nom', 'type']);
    }

    public function modifierPartenaire(): void
    {
        abort_unless($this->peutModifier() && ! $this->limo->id_contrat_salle, 403);
        $this->id_apporteur = (string) ($this->limo->id_apporteur ?? '');
        $this->paye_par = $this->limo->paye_par ?: 'passager';
        $this->resetErrorBag();
        $this->edition = 'partenaire';
    }

    public function enregistrerPartenaire(LimousineService $service): void
    {
        abort_unless($this->peutModifier() && ! $this->limo->id_contrat_salle, 403);
        $this->validate([
            'id_apporteur' => ['nullable', Rule::exists('partenaires_apporteurs', 'id')],
            'paye_par' => ['required', Rule::in(['passager', 'partenaire'])],
        ], [], ['id_apporteur' => 'partenaire']);
        try {
            $service->changerApporteur($this->limo, $this->id_apporteur !== '' ? (int) $this->id_apporteur : null, $this->paye_par, $this->utilisateur());
        } catch (RegleMetier $e) {
            $this->addError('id_apporteur', $e->getMessage());

            return;
        }
        $this->edition = null;
        unset($this->limo);
        session()->flash('succes', 'Partenaire enregistré.');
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
            'motif_choix' => ['required', Rule::in([...AnnulationService::motifs('limousine'), 'autre'])],
            'motif_details' => ['nullable', 'required_if:motif_choix,autre', 'string', 'max:400'],
        ], ['motif_details.required_if' => 'Écrivez le motif.'], ['motif_choix' => 'motif', 'motif_details' => 'détails']);
        $motif = AnnulationService::motif($this->motif_choix, $this->motif_details, 'limousine');
        if ($motif === '') {
            $this->addError('motif_details', 'Écrivez le motif.');

            return null;
        }

        try {
            $annulations->annulerService($this->limo, $this->utilisateur(), $motif);
        } catch (RegleMetier $e) {
            $this->addError('motif_choix', $e->getMessage());

            return null;
        }

        return $this->montrerFeuilleAnnulation($this->limoId);
    }

    public function fermer(): void
    {
        $this->edition = null;
        $this->completion = false;
        $this->resetErrorBag();
    }

    protected function reservationFiche(): Reservation
    {
        return $this->limo;
    }

    protected function oublierReservationFiche(): void
    {
        unset($this->limo);
    }

    private function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    public function render()
    {
        return view('livewire.limousine.fiche')->title('Limousine n° '.($this->limo->numero ?? $this->limo->id));
    }
}
