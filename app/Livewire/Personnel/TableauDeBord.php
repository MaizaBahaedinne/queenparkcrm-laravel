<?php

namespace App\Livewire\Personnel;

use App\Models\Paiement;
use App\Models\Reservation;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tableau de bord')]
class TableauDeBord extends Component
{
    /** @return array<string, int|float|string> */
    #[Computed]
    public function chiffres(): array
    {
        $aujourdhui = today();

        return [
            'evenements_aujourdhui' => Reservation::actives()->contrats()->whereDate('date_reservation', $aujourdhui)->count(),
            'salles_30_jours' => Reservation::actives()->contrats()->deType('salle')
                ->whereBetween('date_reservation', [$aujourdhui, $aujourdhui->copy()->addDays(30)])->count(),
            'pre_contrats' => Reservation::actives()->preContrats()
                ->where(fn ($q) => $q->whereNull('date_limite')->orWhere('date_limite', '>=', $aujourdhui))->count(),
            'encaisse_mois' => (float) Paiement::whereBetween('date_paiement', [now()->startOfMonth(), now()->endOfMonth()])->sum('montant'),
            'reste_a_encaisser' => (float) Reservation::actives()->contrats()->where('date_reservation', '>=', $aujourdhui)->sum('reste'),
        ];
    }

    #[Computed]
    public function prochainsEvenements()
    {
        return Reservation::with('salle')
            ->actives()->contrats()
            ->where('date_reservation', '>=', today())
            ->orderBy('date_reservation')->orderBy('heure_debut')
            ->limit(8)->get();
    }

    #[Computed]
    public function preContratsBientotExpires()
    {
        return Reservation::with('salle')
            ->actives()->preContrats()
            ->whereBetween('date_limite', [today(), today()->addDays(7)])
            ->orderBy('date_limite')
            ->limit(6)->get();
    }

    public function render()
    {
        return view('livewire.personnel.tableau-de-bord');
    }
}
