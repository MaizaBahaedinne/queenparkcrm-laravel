<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Remise du contrat de salle au client : les points de la checklist cochés par l'employé
 * (explication du contrat, connexion à l'espace client, présentation des services).
 */
class RemiseContrat extends Model
{
    protected $table = 'remises_contrat';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['points' => 'array', 'terminee_le' => 'datetime'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public function estCoche(string $cle): bool
    {
        return isset(($this->points ?? [])[$cle]);
    }
}
