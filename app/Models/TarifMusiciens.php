<?php

namespace App\Models;

/** Prix de la troupe selon le nombre de musiciens (6 à 12 par défaut). */
class TarifMusiciens extends Model
{
    protected $table = 'tarifs_musiciens';

    protected function casts(): array
    {
        return ['prix' => 'decimal:3', 'nombre' => 'integer'];
    }
}
