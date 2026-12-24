<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Membre du personnel (serveur, chef d'équipe, personnel mensuel). */
class Serveur extends Model
{
    protected $table = 'serveurs';

    /** Noms de personnes : première lettre de chaque mot en majuscule (Model::boot). */
    protected array $nomsPropres = ['nom', 'urgence_nom'];

    /** Types de contrat (Tunisie). */
    public const CONTRATS = [
        'cdi' => 'CDI',
        'cdd' => 'CDD',
        'sivp' => 'SIVP (stage d\'initiation)',
        'saisonnier' => 'Saisonnier',
        'extra' => 'Extra / occasionnel',
        'stage' => 'Stage',
    ];

    /** Informations RH de la fiche (toutes facultatives). */
    public const CHAMPS_RH = ['telephone', 'cin', 'date_naissance', 'adresse', 'date_embauche', 'date_fin_contrat', 'contrat', 'cnss', 'rib', 'urgence_nom', 'urgence_telephone', 'notes_rh'];

    protected function casts(): array
    {
        return [
            'salaire' => 'decimal:3', 'avance' => 'decimal:3', 'date_ajout' => 'datetime',
            'date_naissance' => 'date', 'date_embauche' => 'date', 'date_fin_contrat' => 'date',
        ];
    }

    /** Fiche RH à compléter : il manque le téléphone, la CIN ou la date d'embauche. */
    public function rhIncomplet(): bool
    {
        return blank($this->telephone) || blank($this->cin) || $this->date_embauche === null;
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur');
    }

    /** Son manager : n'importe quelle autre fiche (DG, directeur, chef de salle…). */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_manager');
    }

    /** L'équipe d'un manager : les fiches qui l'ont pour manager. */
    public function equipe(): HasMany
    {
        return $this->hasMany(self::class, 'id_manager');
    }

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class, 'id_departement');
    }

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class, 'reservation_serveurs', 'id_serveur', 'id_reservation');
    }

    /** Chef d'équipe = type_acces « permanent » (choisi dans la page Services). */
    public function estChef(): bool
    {
        return $this->type_acces === 'permanent';
    }

    public function estPersonnelMensuel(): bool
    {
        return $this->type_employe === 'personnel';
    }
}
