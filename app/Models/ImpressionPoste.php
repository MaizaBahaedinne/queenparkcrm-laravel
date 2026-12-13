<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/** PC d'impression autorisé à lire la file (clé secrète, seul son hachage SHA-256 est gardé). */
class ImpressionPoste extends Model
{
    protected $table = 'impression_postes';

    public $timestamps = true;

    /** Sans nouvelles depuis plus longtemps : hors ligne. Le PC passe chaque minute. */
    public const MINUTES_EN_LIGNE = 3;

    protected $hidden = ['jeton_hash'];

    protected function casts(): array
    {
        return ['actif' => 'boolean', 'vu_le' => 'datetime'];
    }

    public function impressions(): HasMany
    {
        return $this->hasMany(Impression::class, 'poste_id');
    }

    public function enLigne(): bool
    {
        return $this->actif && $this->vu_le !== null && $this->vu_le->gt(now()->subMinutes(self::MINUTES_EN_LIGNE));
    }

    public static function hacher(string $jeton): string
    {
        return hash('sha256', $jeton);
    }
}
