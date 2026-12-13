<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une fiche de pré-réservation à imprimer par le PC d'impression.
 * États : en_attente → en_cours (prise par le PC) → imprimee | erreur (après 3 essais) | ignoree (annulée / confirmée avant).
 */
class Impression extends Model
{
    protected $table = 'impressions';

    public $timestamps = true;

    public const ETATS = [
        'en_attente' => 'En attente',
        'en_cours' => "En cours d'impression",
        'imprimee' => 'Imprimée',
        'erreur' => 'Erreur',
        'ignoree' => 'Ignorée',
    ];

    protected function casts(): array
    {
        return ['prise_le' => 'datetime', 'imprimee_le' => 'datetime', 'essais' => 'integer', 'test' => 'boolean'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public function poste(): BelongsTo
    {
        return $this->belongsTo(ImpressionPoste::class, 'poste_id');
    }

    /** Fiche d'exemple d'une impression de test (rien n'est enregistré). */
    public static function reservationDeTest(?string $par = null): Reservation
    {
        $r = new Reservation([
            'type_service' => 'limousine', 'type_contrat' => 'pre_contrat', 'statut' => 'valide',
            'date_reservation' => today()->addDays(7), 'heure_debut' => '18:00:00', 'heure_fin' => '18:00:00',
            'nom_client' => 'Impression de test', 'telephone' => '00 000 000 (Essai)', 'prix_total' => 0,
            'date_limite' => today()->addDays(3), 'ajoute_par' => $par, 'date_creation' => now(),
            'options_choisies' => json_encode(['voiture' => 'Fiche de test', 'depart' => 'Queen Park', 'arrivee' => 'Imprimante']),
        ]);
        $r->numero = 'TEST';
        $r->setRelation('salle', null);

        return $r;
    }

    public function libelleEtat(): string
    {
        return self::ETATS[$this->etat] ?? $this->etat;
    }
}
