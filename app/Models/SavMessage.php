<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Message d'une demande SAV : auteur 'client' ou 'equipe' (auteur_nom = qui a répondu). */
class SavMessage extends Model
{
    protected $table = 'sav_messages';

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(SavDemande::class, 'id_demande');
    }
}
