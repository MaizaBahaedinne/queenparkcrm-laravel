<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** 🌐 Fiche publique d'une salle sur le site vitrine (textes en fr / ar / en). */
class VitrineSalle extends Model
{
    public $timestamps = true;

    protected function casts(): array
    {
        return ['visible' => 'boolean', 'capacite' => 'integer', 'ordre' => 'integer'];
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class, 'id_salle');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VitrinePhoto::class, 'id_salle', 'id_salle')->orderBy('ordre')->orderBy('id');
    }

    /** Texte dans la langue demandée, sinon en français. */
    public function traduit(string $champ, string $langue): ?string
    {
        return $this->{$champ.'_'.$langue} ?: $this->{$champ.'_fr'};
    }
}
