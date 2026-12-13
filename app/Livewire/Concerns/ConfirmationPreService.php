<?php

namespace App\Livewire\Concerns;

use App\Exceptions\RegleMetier;
use App\Models\Reservation;
use App\Services\Salles\PreReservationService;

/**
 * Fiche d'un service (limousine, troupe, artiste, photographe) : une pré-réservation se confirme en réservation ferme.
 * Le composant donne la réservation affichée (reservationFiche) et le droit de modifier (peutModifier).
 */
trait ConfirmationPreService
{
    abstract protected function reservationFiche(): Reservation;

    abstract public function peutModifier(): bool;

    public function confirmerPre(PreReservationService $pre): void
    {
        abort_unless($this->peutModifier(), 403);
        try {
            $pre->confirmerService($this->reservationFiche(), auth()->user());
        } catch (RegleMetier $e) {
            session()->flash('erreur', $e->getMessage());
            $this->oublierReservationFiche();

            return;
        }
        session()->flash('succes', 'Pré-réservation confirmée : la réservation est ferme.');
        $this->oublierReservationFiche();
    }

    abstract protected function oublierReservationFiche(): void;
}
