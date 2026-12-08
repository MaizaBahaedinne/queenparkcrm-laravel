<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un échange avec un prospect : appel, WhatsApp, visite, note, ou changement de statut (écrit automatiquement). */
class ProspectEchange extends Model
{
    protected $table = 'prospects_echanges';

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class, 'id_prospect');
    }
}
