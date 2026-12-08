<?php

namespace App\Services;

use App\Models\HistoriqueModification;
use App\Models\Reservation;
use App\Models\Utilisateur;

/**
 * Historique des modifications d'un contrat (table `historique_modifications`).
 * Les nouvelles lignes sont en texte simple ; les anciennes peuvent contenir du HTML (<b>, <br>),
 * nettoyé à l'affichage par HistoriqueModification::texte().
 */
class Historique
{
    /**
     * @param  list<string>  $ancien  une ligne par valeur changée
     * @param  list<string>  $nouveau
     */
    public function noter(Reservation|int $reservation, Utilisateur $par, string $action, array $ancien = [], array $nouveau = []): void
    {
        HistoriqueModification::create([
            'id_reservation' => $reservation instanceof Reservation ? $reservation->id : $reservation,
            'modifie_par' => $par->nom,
            'action' => $action,
            'details_ancien' => $ancien ? implode("\n", $ancien) : null,
            'details_nouveau' => $nouveau ? implode("\n", $nouveau) : null,
            'date_modification' => now(),
        ]);
    }
}
