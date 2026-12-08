<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

/** Pack du photographe (table « photographes » de l'ancienne application). */
class PackPhoto extends Model
{
    protected $table = 'photographes';

    public const COLONNE_NOM = 'nom_pack';

    protected function casts(): array
    {
        return ['prix' => 'decimal:3', 'ordre' => 'integer'];
    }

    public function getNomAttribute(): string
    {
        return (string) $this->{self::COLONNE_NOM};
    }

    /** Ordre de l'ancienne application : prix, puis ordre choisi, puis id. */
    public function scopeTries(Builder $q): void
    {
        $q->orderBy('prix')->orderBy('ordre')->orderBy('id');
    }
}
