<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Demande de service après-vente ouverte par un client depuis son espace (table sav_demandes).
 * Statuts : ouverte → en_cours → resolue → fermee. lu_equipe / lu_client : dernier message vu par l'autre côté.
 */
class SavDemande extends Model
{
    public $timestamps = true;

    protected $table = 'sav_demandes';

    public const CATEGORIES = [
        'reclamation' => 'Réclamation',
        'objet_oublie' => 'Objet oublié',
        'caution' => 'Caution / remboursement',
        'photos_videos' => 'Photos & vidéos',
        'facture' => 'Facture / document',
        'autre' => 'Autre demande',
    ];

    public const STATUTS = [
        'ouverte' => ['Ouverte', 'bg-amber-100 text-amber-900'],
        'en_cours' => ['En cours', 'bg-sky-100 text-sky-900'],
        'resolue' => ['Résolue', 'bg-emerald-100 text-emerald-900'],
        'fermee' => ['Fermée', 'bg-gray-100 text-gray-700'],
    ];

    protected function casts(): array
    {
        return ['lu_equipe' => 'boolean', 'lu_client' => 'boolean', 'ferme_a' => 'datetime'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SavMessage::class, 'id_demande')->orderBy('id');
    }

    public function estClose(): bool
    {
        return in_array($this->statut, ['resolue', 'fermee'], true);
    }

    public function libelleCategorie(): string
    {
        return self::CATEGORIES[$this->categorie] ?? $this->categorie;
    }

    /** @return array{0: string, 1: string} */
    public function statut(): array
    {
        return self::STATUTS[$this->statut] ?? [$this->statut, 'bg-gray-100 text-gray-700'];
    }
}
