<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

/**
 * 📍 Lieu de la base des lieux (coiffeur, hôtel, salle, point shooting…), proposé dans les trajets de la limousine
 * et les lieux des services. Jamais la maison d'un client (adresse privée : seulement sur sa réservation).
 */
class LieuSauvegarde extends Model
{
    protected $table = 'lieux_sauvegardes';

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'archive' => 'boolean', 'utilisations' => 'integer', 'modifie_le' => 'datetime'];
    }

    /** Lieux proposés dans les formulaires : pas archivés, les plus utilisés d'abord. */
    public function scopeProposes(Builder $q): void
    {
        $q->where('archive', false)->orderByDesc('utilisations')->orderBy('nom_lieu');
    }

    /** @return array<string, string> types qu'on peut garder dans la base (sans les maisons des clients) */
    public static function typesPublics(): array
    {
        return array_diff_key(config('queenpark.limousine.types_lieux'), array_flip(config('queenpark.limousine.types_lieux_prives')));
    }

    public static function typePrive(?string $type): bool
    {
        return in_array((string) $type, config('queenpark.limousine.types_lieux_prives'), true);
    }

    public function coords(): string
    {
        return $this->latitude.','.$this->longitude;
    }
}
