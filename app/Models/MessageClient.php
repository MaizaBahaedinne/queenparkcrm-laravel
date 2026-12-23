<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;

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

    /** Services à qui une demande importante peut être rappelée : clé => [libellé, icône]. */
    public const SERVICES = [
        'salle' => ['Salle (serveurs)', 'bi-cup-straw'],
        'troupe' => ['Troupe', 'bi-music-note-beamed'],
        'limousine' => ['Limousine', 'bi-car-front'],
        'photographe' => ['Photographe', 'bi-camera'],
        'prestation' => ['Artistes', 'bi-mic'],
    ];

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

    /** Services concernés par la demande importante (vide = la salle seulement). @return list<string> */
    public function listeServices(): array
    {
        return self::services($this->services);
    }

    /** @return list<string> */
    public static function services(?string $valeur): array
    {
        $liste = array_values(array_intersect(array_filter(explode(',', (string) $valeur)), array_keys(self::SERVICES)));

        return $liste ?: ['salle'];
    }

    /** Ne garder que les services connus, dans l'ordre de self::SERVICES ; aucun = la salle. */
    public static function normaliserServices(array $services): string
    {
        $liste = array_values(array_intersect(array_keys(self::SERVICES), array_map('strval', $services)));

        return implode(',', $liste ?: ['salle']);
    }

    /** Condition SQL : demande qui concerne ce service (colonne $colonne, vide = salle). */
    public static function conditionService(Builder|QueryBuilder $q, string $service, string $colonne = 'services'): void
    {
        $q->where(function ($q) use ($service, $colonne) {
            $q->whereRaw("FIND_IN_SET(?, {$colonne})", [$service]);
            if ($service === 'salle') {
                $q->orWhereNull($colonne)->orWhere($colonne, '');
            }
        });
    }
}
