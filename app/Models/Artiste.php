<?php

namespace App\Models;

use App\Support\DetailsService;
use Illuminate\Database\Eloquent\Builder;

/** Artiste pour une prestation (chanteur, DJ…), avec son prix et sa couleur au calendrier. */
class Artiste extends Model
{
    protected $table = 'artistes';

    /** Noms de personnes : première lettre de chaque mot en majuscule (Model::boot). */
    protected array $nomsPropres = ['nom_artiste'];

    public const COLONNE_NOM = 'nom_artiste';

    /** Types d'artiste (clé => libellé de l'administration) ; libellés du site : vitrine.artistes.types.* */
    public const TYPES = ['chanteur' => 'Chanteur / chanteuse', 'animation' => 'Animation', 'musicien' => 'Musicien / instrumentiste', 'spectacle' => 'Spectacle', 'dj' => 'DJ'];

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
