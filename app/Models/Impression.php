<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une fiche de pré-réservation à imprimer par le PC d'impression.
 * États : en_attente → en_cours (prise par le PC) → imprimee | erreur (après 3 essais) | ignoree (annulée / confirmée avant).
 */
class Impression extends Model
{
    protected $table = 'impressions';

    public $timestamps = true;

    public const ETATS = [
        'en_attente' => 'En attente',
        'en_cours' => "En cours d'impression",
        'imprimee' => 'Imprimée',
        'erreur' => 'Erreur',
        'ignoree' => 'Ignorée',
    ];

    protected function casts(): array
    {
        return ['prise_le' => 'datetime', 'imprimee_le' => 'datetime', 'essais' => 'integer'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public function poste(): BelongsTo
    {
        return $this->belongsTo(ImpressionPoste::class, 'poste_id');
    }

    public function libelleEtat(): string
    {
        return self::ETATS[$this->etat] ?? $this->etat;
    }
}
