<?php

namespace App\Livewire\Client\Concerns;

use App\Models\EspaceClient;
use App\Models\Reservation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Pages de l'espace client qui portent sur un contrat : le contrat ouvert (gardé dans la session),
 * et le choix d'un autre contrat du même numéro.
 */
trait ContratOuvert
{
    protected function compte(): EspaceClient
    {
        /** @var EspaceClient $compte */
        $compte = Auth::guard('client')->user();

        return $compte;
    }

    protected function idContrat(): int
    {
        return (int) ($this->compte()->id_reservation ?? abort(404));
    }

    /** @return Collection<int, Reservation> */
    public function mesContrats(): Collection
    {
        return $this->compte()->contrats();
    }

    public function choisirContrat(int $id): void
    {
        abort_unless($this->compte()->ouvrirContrat($id), 404);
        $this->apresChoixContrat();
    }

    /** Vider les valeurs calculées après un changement de contrat. */
    protected function apresChoixContrat(): void {}
}
