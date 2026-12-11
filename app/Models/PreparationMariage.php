<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** « Préparer mon mariage » : ce que le couple prépare dans son espace client (une fiche par contrat de salle). */
class PreparationMariage extends Model
{
    public $timestamps = true;

    protected $table = 'preparations_mariage';

    /** Points de la checklist du couple : clé => libellé. */
    public const CHECKLIST = [
        'tenues' => 'Robe et costume prêts',
        'coiffure' => 'Coiffure et maquillage réservés',
        'alliances' => 'Alliances',
        'faire_part' => 'Faire-part envoyés',
        'invites' => 'Liste des invités terminée',
        'tables' => 'Plan des tables prêt',
        'musique' => 'Musiques choisies',
        'gateau' => 'Gâteau commandé',
        'photos' => 'Photographe / vidéaste confirmé',
        'transport' => 'Transport des mariés prévu',
    ];

    /** Champs de la fiche : clé => [libellé, type]. */
    public const CHAMPS = [
        'invites_confirmes' => ['Nombre d\'invités confirmés', 'nombre'],
        'arrivee_maries' => ['Arrivée des mariés', 'heure'],
        'entree' => ['Entrée dans la salle', 'heure'],
        'gateau' => ['Coupe du gâteau', 'heure'],
        'musique_entree' => ['Musique d\'entrée', 'texte'],
        'musique_gateau' => ['Musique du gâteau', 'texte'],
        'musiques' => ['Autres musiques souhaitées / interdites', 'long'],
        'tables' => ['Plan des tables, places réservées', 'long'],
        'regimes' => ['Allergies, régimes particuliers', 'long'],
        'contact_nom' => ['Personne à contacter le jour J', 'texte'],
        'contact_tel' => ['Son téléphone', 'tel'],
        'demandes' => ['Demandes particulières pour l\'équipe', 'long'],
    ];

    protected function casts(): array
    {
        return ['donnees' => 'array', 'vu_equipe_a' => 'datetime'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    /** Part de la checklist cochée (0–100). */
    public function avancement(): int
    {
        $cochees = count(array_intersect((array) ($this->donnees['checklist'] ?? []), array_keys(self::CHECKLIST)));

        return (int) round($cochees * 100 / count(self::CHECKLIST));
    }
}
