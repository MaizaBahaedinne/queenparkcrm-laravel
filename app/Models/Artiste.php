<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

/** Artiste pour une prestation (chanteur, DJ…), avec son prix et sa couleur au calendrier. */
class Artiste extends Model
{
    protected $table = 'artistes';

    public const COLONNE_NOM = 'nom_artiste';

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
