<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/** Département du personnel (Salle, Cuisine, Administration…). */
class Departement extends Model
{
    protected $table = 'departements';

    public function personnel(): HasMany
    {
        return $this->hasMany(Serveur::class, 'id_departement');
    }
}
