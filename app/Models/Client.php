<?php

namespace App\Models;

/** Carnet des clients (rempli depuis les contrats, une ligne par numéro d'identité). */
class Client extends Model
{
    protected $table = 'clients';

    /** Noms de personnes : première lettre de chaque mot en majuscule (Model::boot). */
    protected array $nomsPropres = ['nom', 'prenom'];

    protected function casts(): array
    {
        return ['date_delivrance' => 'date', 'date_ajout' => 'datetime'];
    }
}
