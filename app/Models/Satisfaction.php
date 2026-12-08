<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Évaluation de fin de soirée (table reservation_satisfaction), remplie par l'équipe avec le client :
 * notes salle et service sur 5, remarque, photo (montrée sur l'écran diaporama si on le choisit).
 * `photo_client` contient soit un chemin « uploads/satisfaction/… », soit une image « data:image/…;base64 ».
 */
class Satisfaction extends Model
{
    protected $table = 'reservation_satisfaction';

    protected function casts(): array
    {
        return ['afficher_diaporama' => 'boolean', 'date_ajout' => 'datetime', 'note_salle' => 'integer', 'note_service' => 'integer'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }
}
