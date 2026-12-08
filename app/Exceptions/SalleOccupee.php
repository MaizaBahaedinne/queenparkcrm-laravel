<?php

namespace App\Exceptions;

use App\Models\Reservation;
use App\Support\Format;

class SalleOccupee extends RegleMetier
{
    public function __construct(public readonly Reservation $occupant)
    {
        parent::__construct(
            'Cette salle a déjà une réservation le '.Format::date($occupant->date_reservation, 'd/m/Y')
            .' de '.Format::heure($occupant->heure_debut).' à '.Format::heure($occupant->heure_fin).'. Rien n\'a été enregistré.',
            'service_id',
            'salle_occupee',
        );
    }
}
