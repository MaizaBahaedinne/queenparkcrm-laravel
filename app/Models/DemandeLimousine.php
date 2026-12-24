<?php

namespace App\Models;

use App\Support\TrajetLimousine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Demande de limousine envoyée par un partenaire apporteur depuis son espace.
 * L'équipe l'accepte (elle devient une réservation express) ou la refuse avec un motif.
 * Tant qu'elle n'est pas acceptée, elle ne bloque pas la voiture.
 */
class DemandeLimousine extends Model
{
    public const STATUTS = [
        'en_attente' => 'En attente',
        'acceptee' => 'Acceptée',
        'refusee' => 'Refusée',
        'annulee' => 'Annulée',
    ];

    public $timestamps = true;

    protected $table = 'demandes_limousine';

    /** Noms de personnes : première lettre de chaque mot en majuscule (Model::boot). */
    protected array $nomsPropres = ['passager_nom'];

    protected function casts(): array
    {
        return ['date_course' => 'date', 'traite_le' => 'datetime'];
    }

    public function apporteur(): BelongsTo
    {
        return $this->belongsTo(PartenaireApporteur::class, 'id_apporteur');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public function scopeEnAttente(Builder $q): void
    {
        $q->where('statut', 'en_attente');
    }

    public function estEnAttente(): bool
    {
        return $this->statut === 'en_attente';
    }

    /** Le trajet demandé, lu comme celui d'une réservation. */
    public function trajetLimousine(): TrajetLimousine
    {
        return TrajetLimousine::depuis(new Reservation(['type_service' => 'limousine', 'options_choisies' => $this->trajet]));
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }
}
