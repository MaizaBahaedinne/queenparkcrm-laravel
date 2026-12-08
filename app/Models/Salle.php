<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Salle extends Model
{
    protected $table = 'salles';

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'service_id')->where('type_service', 'salle');
    }
}
