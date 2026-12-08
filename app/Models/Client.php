<?php

namespace App\Models;

/** Carnet des clients (rempli depuis les contrats, une ligne par numéro d'identité). */
class Client extends Model
{
    protected $table = 'clients';

    protected function casts(): array
    {
        return ['date_delivrance' => 'date', 'date_ajout' => 'datetime'];
    }
}
