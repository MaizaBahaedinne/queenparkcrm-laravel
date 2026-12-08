<?php

namespace App\Models;

/** Lieu enregistré depuis la carte (maison de la mariée, coiffeur…), proposé dans les trajets de la limousine. */
class LieuSauvegarde extends Model
{
    protected $table = 'lieux_sauvegardes';

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }
}
