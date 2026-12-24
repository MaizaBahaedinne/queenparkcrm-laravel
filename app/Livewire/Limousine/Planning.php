<?php

namespace App\Livewire\Limousine;

use App\Exceptions\RegleMetier;
use App\Models\DemandeLimousine;
use App\Models\Reservation;
use App\Services\Limousine\LimousineService;
use App\Support\Format;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

/**
 * Planning de la limousine (ancien index.php?page=limousine) : calendrier et courses à venir.
 * Un clic sur un jour ouvre la nouvelle réservation ; un compte partenaire (chauffeur) consulte seulement.
 *
 * Pour l'équipe, en haut : les demandes envoyées par les partenaires apporteurs (accepter → réservation express,
 * ou refuser avec un motif) et les réservations express encore à compléter.
 */
#[Title('Limousine')]
class Planning extends Component
{
    use WithPagination;

    /** calendrier | liste */
    #[Url(as: 'vue')]
    public string $vue = 'calendrier';

    /** Demande ouverte dans la fenêtre « accepter » ou « refuser ». */
    #[Locked]
    public ?int $demandeId = null;

    /** null | accepter | refuser */
    #[Locked]
    public ?string $action = null;

    public string $prix_total = '';

    public string $avance = '0';

    public string $paye_par = 'passager';

    public string $motif_refus = '';

    public function choisirDate(string $date)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && $date >= today()->toDateString(), 422);
        $this->authorize('gerer');

        return $this->redirectRoute('limousine.nouvelle', ['date' => $date], navigate: true);
    }

    public function partenaire(): bool
    {
        return auth()->user()->estPartenaire();
    }

    /** L'équipe qui gère les réservations (pas le chauffeur). */
    public function peutGerer(): bool
    {
        return ! $this->partenaire() && auth()->user()->can('gerer');
    }

    #[Computed]
    public function aVenir()
    {
        return Reservation::with('contratSalle.salle', 'apporteur')
            ->deType('limousine')->actives()
            ->where('date_reservation', '>=', today())
            ->orderBy('date_reservation')->orderBy('heure_debut')
            ->paginate(15);
    }

    /** Demandes des partenaires en attente de réponse. */
    #[Computed]
    public function demandes()
    {
        if (! $this->peutGerer()) {
            return collect();
        }

        return DemandeLimousine::with('apporteur')->enAttente()->orderBy('date_course')->orderBy('heure')->get();
    }

    /** Réservations express pas encore complétées (pas de contrat tant qu'elles le sont). */
    #[Computed]
    public function aCompleter()
    {
        if (! $this->peutGerer()) {
            return collect();
        }

        return Reservation::with('apporteur')->deType('limousine')->actives()->where('express', true)
            ->orderBy('date_reservation')->orderBy('heure_debut')->get();
    }

    #[Computed]
    public function demande(): ?DemandeLimousine
    {
        return $this->demandeId ? DemandeLimousine::with('apporteur')->find($this->demandeId) : null;
    }

    /** Course déjà prévue à moins de 2 heures de la demande ouverte (la voiture n'est pas libre). */
    #[Computed]
    public function conflitDemande(): ?Reservation
    {
        $d = $this->demande;

        return $d ? app(LimousineService::class)->conflit($d->date_course->toDateString(), substr((string) $d->heure, 0, 5)) : null;
    }

    public function ouvrirAcceptation(int $id): void
    {
        abort_unless($this->peutGerer(), 403);
        $d = DemandeLimousine::enAttente()->findOrFail($id);
        $this->demandeId = $d->id;
        $this->action = 'accepter';
        $this->reset('prix_total', 'avance', 'paye_par', 'motif_refus');
        $this->resetErrorBag();
        unset($this->demande, $this->conflitDemande);
    }

    public function ouvrirRefus(int $id): void
    {
        abort_unless($this->peutGerer(), 403);
        $d = DemandeLimousine::enAttente()->findOrFail($id);
        $this->demandeId = $d->id;
        $this->action = 'refuser';
        $this->reset('motif_refus');
        $this->resetErrorBag();
        unset($this->demande, $this->conflitDemande);
    }

    public function accepter(LimousineService $service)
    {
        abort_unless($this->peutGerer() && $this->action === 'accepter', 403);
        $demande = $this->demande ?? abort(404);
        $this->validate([
            'prix_total' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'avance' => ['required', 'numeric', 'min:0', 'lte:prix_total'],
            'paye_par' => ['required', Rule::in(['passager', 'partenaire'])],
        ], [], ['prix_total' => 'prix', 'avance' => 'avance']);

        try {
            $limo = $service->accepterDemande($demande, [
                'prix_total' => $this->prix_total, 'avance' => $this->avance, 'paye_par' => $this->paye_par,
            ], Auth::user());
        } catch (RegleMetier $e) {
            $this->addError(in_array($e->champ, ['avance', 'prix_total'], true) ? $e->champ : 'prix_total', $e->getMessage());

            return null;
        } catch (RuntimeException $e) {
            $this->addError('prix_total', $e->getMessage());

            return null;
        }

        session()->flash('succes', 'Demande acceptée : limousine express réservée à '.Format::heure($limo->heure_debut).'. Le chauffeur est prévenu.');

        return $this->redirectRoute('limousine.fiche', $limo, navigate: true);
    }

    public function refuser(LimousineService $service): void
    {
        abort_unless($this->peutGerer() && $this->action === 'refuser', 403);
        $demande = $this->demande ?? abort(404);
        $this->validate(['motif_refus' => ['required', 'string', 'max:400']], [], ['motif_refus' => 'motif']);
        try {
            $service->refuserDemande($demande, $this->motif_refus, Auth::user());
        } catch (RegleMetier $e) {
            $this->addError('motif_refus', $e->getMessage());

            return;
        }
        $this->fermer();
        unset($this->demandes);
        session()->flash('succes', 'Demande refusée : le partenaire voit le motif dans son espace.');
    }

    public function fermer(): void
    {
        $this->demandeId = null;
        $this->action = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.limousine.planning');
    }
}
