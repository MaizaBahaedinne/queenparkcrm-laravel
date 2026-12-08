<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriqueModification extends Model
{
    protected $table = 'historique_modifications';

    protected function casts(): array
    {
        return ['date_modification' => 'datetime'];
    }

    /** Texte lisible d'un champ, y compris pour les anciennes lignes écrites en HTML (<b>, <br>). */
    public static function texte(?string $valeur): string
    {
        $valeur = preg_replace('/<br\s*\/?>/i', "\n", (string) $valeur);

        return trim(html_entity_decode(strip_tags($valeur), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }
}
