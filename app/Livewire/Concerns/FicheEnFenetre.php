<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Locked;

/**
 * Fiche d'un service (limousine, troupe, artiste, photographe) ouverte dans une fenêtre au-dessus de la fiche
 * du contrat de salle : le contrat est prévenu de chaque changement (paiement, modification, annulation) pour se
 * mettre à jour, et la feuille d'annulation s'ouvre dans l'aperçu des documents au lieu d'une autre page.
 */
trait FicheEnFenetre
{
    #[Locked]
    public bool $dansFenetre = false;

    protected function prevenirContrat(): void
    {
        if ($this->dansFenetre) {
            $this->dispatch('service-modifie');
        }
    }

    /** Après l'annulation : feuille à signer, dans l'aperçu (fenêtre) ou dans sa page (fiche seule). */
    protected function montrerFeuilleAnnulation(int $id)
    {
        if (! $this->dansFenetre) {
            return $this->redirectRoute('annulations.feuille', ['reservation' => $id, 'imprimer' => 1]);
        }
        $this->edition = null;
        $this->dispatch('service-modifie');
        $this->dispatch('ouvrir-document', titre: "Feuille d'annulation", url: route('annulations.feuille', ['reservation' => $id]), imprimer: true);

        return null;
    }
}
