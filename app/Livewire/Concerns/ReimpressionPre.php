<?php

namespace App\Livewire\Concerns;

use App\Models\Reservation;
use App\Services\Impression\ImpressionService;

/** Fiche d'une pré-réservation : renvoyer sa fiche A7 au PC d'impression automatique. */
trait ReimpressionPre
{
    abstract protected function reservationFiche(): Reservation;

    public function reimprimerPre(ImpressionService $impressions): void
    {
        $r = $this->reservationFiche();
        abort_unless(auth()->user()->can('gerer') && $r->estPreContrat() && ! $r->estAnnulee(), 403);
        abort_unless(ImpressionService::actif(), 409, "Aucun PC d'impression n'est en place.");
        $impressions->reimprimer($r, auth()->user());
        session()->now('succes', "Fiche envoyée à l'imprimante : elle sortira dans la minute si le PC d'impression est allumé.");
    }
}
