<?php

namespace App\Models;

/** Dépense de la limousine (essence, chauffeur, entretien…), table `depenses_limousine`. */
class DepenseLimousine extends Model
{
    protected $table = 'depenses_limousine';

    protected function casts(): array
    {
        return ['date_depense' => 'date', 'montant' => 'decimal:3', 'date_saisie' => 'datetime'];
    }
}
