<?php

namespace App\Livewire\Apporteur;

use App\Models\DemandeLimousine;
use App\Models\PartenaireApporteur;
use App\Models\Reservation;
use App\Services\Limousine\SuiviGps;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Accueil de l'espace partenaire : la course en direct le jour J, les demandes en attente (ou refusées, avec le motif),
 * et toutes ses réservations avec le prix, ce qui est payé et ce qui reste.
 */
#[Layout('layouts::apporteur')]
#[Title('Mes réservations')]
class Accueil extends Component
{
    /** avenir | passe */
    public string $vue = 'avenir';

    public function partenaire(): PartenaireApporteur
    {
        /** @var PartenaireApporteur $p */
        $p = Auth::guard('apporteur')->user();

        return $p;
    }

    public function choisirVue(string $vue): void
    {
        $this->vue = $vue === 'passe' ? 'passe' : 'avenir';
    }

    /** @return Collection<int, Reservation> */
    #[Computed]
    public function reservations(): Collection
    {
        return Reservation::query()->deType('limousine')->where('id_apporteur', $this->partenaire()->id)
            ->orderBy('date_reservation')->orderBy('heure_debut')->get();
    }

    /** Courses du jour (ou de la nuit d'hier, tant que le suivi est ouvert) : la voiture en direct dès le départ. */
    #[Computed]
    public function coursesDuJour(): Collection
    {
        return $this->reservations->filter(fn (Reservation $r) => ! $r->estAnnulee()
            && ($r->date_reservation->isToday() || ($r->date_reservation->isYesterday() && now()->lt(SuiviGps::fenetre($r)[1]))))->values();
    }

    /** Demandes encore en attente, et celles refusées ces 30 derniers jours (avec le motif). */
    #[Computed]
    public function demandes(): Collection
    {
        return DemandeLimousine::where('id_apporteur', $this->partenaire()->id)
            ->where(fn ($q) => $q->where('statut', 'en_attente')
                ->orWhere(fn ($q) => $q->where('statut', 'refusee')->where('traite_le', '>=', now()->subDays(30))))
            ->orderBy('date_course')->orderBy('heure')->get();
    }

    /** @return array{a_payer: float, reste: float, a_venir: int} */
    #[Computed]
    public function resume(): array
    {
        $actives = $this->reservations->reject(fn (Reservation $r) => $r->estAnnulee());
        $reste = fn (Reservation $r) => max(0, round((float) $r->prix_total - (float) $r->avance, 3));

        return [
            'a_payer' => round($actives->where('paye_par', 'partenaire')->sum($reste), 3),
            'reste' => round($actives->sum($reste), 3),
            'a_venir' => $actives->filter(fn (Reservation $r) => $r->date_reservation->gte(today()))->count(),
        ];
    }

    /** Le partenaire annule une demande pas encore traitée. */
    public function annulerDemande(int $id): void
    {
        $d = DemandeLimousine::where('id_apporteur', $this->partenaire()->id)->enAttente()->findOrFail($id);
        $d->forceFill(['statut' => 'annulee', 'traite_le' => now()])->save();
        unset($this->demandes);
        session()->flash('succes', 'Demande annulée.');
    }

    public function render()
    {
        return view('livewire.apporteur.accueil');
    }
}
