<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Compte de l'espace client (table `clients_comptes`) : un compte par contrat de salle.
 * Après 5 essais ratés, le compte est bloqué 15 minutes.
 */
class CompteClient extends Model implements AuthenticatableContract
{
    use Authenticatable;

    public const ESSAIS_MAX = 5;

    public const MINUTES_BLOCAGE = 15;

    protected $table = 'clients_comptes';

    protected $hidden = ['mot_de_passe'];

    protected function casts(): array
    {
        return [
            'doit_changer' => 'boolean',
            'actif' => 'boolean',
            'tentatives' => 'integer',
            'bloque_jusqu' => 'datetime',
            'derniere_connexion' => 'datetime',
            'date_creation' => 'datetime',
        ];
    }

    /** La table n'a pas de colonne remember_token : « Se souvenir de moi » est désactivé. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function getAuthPasswordName(): string
    {
        return 'mot_de_passe';
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public function estBloque(): bool
    {
        return $this->bloque_jusqu !== null && $this->bloque_jusqu->isFuture();
    }

    public function enregistrerEchec(): void
    {
        $essais = $this->tentatives + 1;
        if ($essais >= self::ESSAIS_MAX) {
            $this->forceFill(['tentatives' => 0, 'bloque_jusqu' => now()->addMinutes(self::MINUTES_BLOCAGE)])->save();
        } else {
            $this->forceFill(['tentatives' => $essais])->save();
        }
    }

    public function enregistrerConnexion(): void
    {
        $this->forceFill(['tentatives' => 0, 'bloque_jusqu' => null, 'derniere_connexion' => now()])->save();
    }
}
