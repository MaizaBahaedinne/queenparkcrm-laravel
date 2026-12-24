<?php

namespace App\Models;

use App\Support\DetailsService;
use Illuminate\Database\Eloquent\Builder;

/** Chanteur de la troupe (page Tarifs & artistes). */
class Chanteur extends Model
{
    protected $table = 'chanteurs';

    /** Noms de personnes : première lettre de chaque mot en majuscule (Model::boot). */
    protected array $nomsPropres = ['nom_chanteur'];

    public const COLONNE_NOM = 'nom_chanteur';

    protected function casts(): array
    {
        return ['prix' => 'decimal:3', 'ordre' => 'integer'];
    }

    /** La fiche des services relit les noms de la liste (DetailsService) : on oublie l'ancienne liste. */
    protected static function booted(): void
    {
        static::saved(fn () => DetailsService::oublierOfficiels());
        static::deleted(fn () => DetailsService::oublierOfficiels());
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
