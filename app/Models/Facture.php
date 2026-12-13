<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Facture d'un contrat de salle, établie sur demande. Lignes et montants figés à l'émission
 * (chaque ligne : libelle, detail, montant TTC, id de la réservation pour suivre ce qui est payé).
 */
class Facture extends Model
{
    protected $table = 'factures';

    protected function casts(): array
    {
        return ['lignes' => 'array', 'total_ttc' => 'decimal:3', 'taux_tva' => 'decimal:2', 'emise_le' => 'datetime'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public function reference(): string
    {
        return sprintf('FAC-%d-%04d', $this->annee, $this->numero);
    }
}
