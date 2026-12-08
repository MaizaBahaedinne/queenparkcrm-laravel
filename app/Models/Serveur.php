<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Membre du personnel (serveur, chef d'équipe, personnel mensuel). */
class Serveur extends Model
{
    protected $table = 'serveurs';

    protected function casts(): array
    {
        return ['salaire' => 'decimal:3', 'avance' => 'decimal:3', 'date_ajout' => 'datetime'];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_utilisateur');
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
