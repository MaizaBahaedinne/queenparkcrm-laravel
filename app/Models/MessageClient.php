<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Message de la discussion avec le client (table clients_messages), écrit depuis l'espace client ou par l'équipe.
 *  - auteur 'client' : lu = 0 tant que l'équipe ne l'a pas traité ; vu_par = premier compte qui l'a vu ;
 *    important = rappel le jour de l'événement, réglé par « C'est bon » (regle_par, date_regle).
 *    auteur_nom rempli = demande dite au bureau, notée par ce compte.
 *  - auteur 'admin' : message de Queen Park (auteur_nom = qui l'a écrit, date_vu_client = vu par le client).
 *  - reponse / repondu_par : ancienne réponse (avant la discussion), affichée comme un message de Queen Park.
 */
class MessageClient extends Model
{
    protected $table = 'clients_messages';

    protected function casts(): array
    {
        return [
            'date_message' => 'datetime', 'date_vu' => 'datetime', 'date_reponse' => 'datetime', 'date_vu_client' => 'datetime', 'date_regle' => 'datetime',
            'lu' => 'boolean', 'important' => 'boolean',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public function fichiers(): HasMany
    {
        return $this->hasMany(FichierMessage::class, 'id_message')->where('statut', 'lie')->orderBy('id');
    }

    public function deClient(): bool
    {
        return $this->auteur === 'client';
    }
}
