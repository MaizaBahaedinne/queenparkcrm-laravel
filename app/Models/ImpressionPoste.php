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

    /** Papier mis dans l'imprimante. A4 : la fiche A7 en haut à gauche, avec un trait de coupe. */
    public const PAPIERS = ['A4' => 'A4 (fiche en haut à gauche, à découper)', 'A7' => 'A7 (fiche seule)'];

    /** État de l'imprimante signalé par le PC. */
    public const ETATS_IMPRIMANTE = ['ok' => 'Imprimante prête', 'hors_ligne' => 'Imprimante hors ligne', 'introuvable' => 'Imprimante introuvable', 'erreur' => "Erreur de l'imprimante"];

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

    /** En ligne et imprimante prête (ou état pas encore connu). */
    public function pret(): bool
    {
        return $this->enLigne() && in_array($this->etat_imprimante, [null, 'ok'], true);
    }

    public function libelleImprimante(): ?string
    {
        return $this->etat_imprimante ? (self::ETATS_IMPRIMANTE[$this->etat_imprimante] ?? $this->etat_imprimante) : null;
    }

    public static function hacher(string $jeton): string
    {
        return hash('sha256', $jeton);
    }
}
