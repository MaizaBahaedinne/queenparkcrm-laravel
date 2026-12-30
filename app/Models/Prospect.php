<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 🎯 Prospect du CRM : une personne intéressée, suivie jusqu'à la pré-réservation (devis) puis au contrat.
 * Statuts : config queenpark.crm.statuts (nouveau → contacte → visite → devis → gagne | perdu).
 */
class Prospect extends Model
{
    /** Noms de personnes : première lettre de chaque mot en majuscule (Model::boot). */
    protected array $nomsPropres = ['nom', 'prenom'];

    public const OUVERTS = ['nouveau', 'contacte', 'visite', 'devis'];

    public $timestamps = true;

    protected function casts(): array
    {
        return ['date_souhaitee' => 'date', 'date_relance' => 'date', 'budget' => 'decimal:3', 'nombre_invites' => 'integer', 'estimation' => 'array', 'date_visite' => 'datetime', 'devis_envoye_le' => 'date'];
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class, 'id_salle');
    }

    /** L'agent en charge (désigné par la direction). */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_agent');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public function echanges(): HasMany
    {
        return $this->hasMany(ProspectEchange::class, 'id_prospect')->orderByDesc('created_at')->orderByDesc('id');
    }

    /** Encore à suivre (ni gagné ni perdu). */
    public function scopeOuverts(Builder $q): void
    {
        $q->whereIn('statut', self::OUVERTS);
    }

    /** À relancer : date de relance aujourd'hui ou dépassée, prospect encore à suivre. */
    public function scopeARelancer(Builder $q): void
    {
        $q->ouverts()->whereNotNull('date_relance')->whereDate('date_relance', '<=', today());
    }

    public function estOuvert(): bool
    {
        return in_array($this->statut, self::OUVERTS, true);
    }

    public function nomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    /** @return array{label: string, classes: string, icone: string} */
    public function infosStatut(): array
    {
        return config("queenpark.crm.statuts.{$this->statut}") ?? config('queenpark.crm.statuts.nouveau');
    }
}
