<?php

namespace App\Models;

use App\Services\Impression\ImpressionService;
use App\Services\WhatsApp\AccesEspaceClient;
use App\Support\DetailsService;
use App\Support\Format;
use App\Support\NomsMaries;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Une réservation : contrat de salle ou service (limousine, troupe, prestation, photographe).
 * Un service lié à un contrat de salle porte son id dans `id_contrat_salle`.
 */
class Reservation extends Model
{
    protected $table = 'reservations';

    /** Noms de personnes : première lettre de chaque mot en majuscule (Model::boot). */
    protected array $nomsPropres = ['nom_client', 'prenom_client', 'noms_maries'];

    public const TYPES_SERVICE = ['salle', 'limousine', 'troupe', 'prestation', 'photographe'];

    /**
     * Espace client : chaque numéro d'un contrat reçoit son code d'accès dès l'enregistrement du contrat.
     * Impression automatique : une nouvelle pré-réservation part dans la file du PC d'impression.
     */
    protected static function booted(): void
    {
        // noms des mariés toujours « Prénom & Prénom » (jamais « Prénom - Prénom »)
        static::saving(function (Reservation $r) {
            if ($r->isDirty('noms_maries')) {
                $r->noms_maries = NomsMaries::normaliser($r->noms_maries);
            }
        });
        static::created(fn (Reservation $r) => app(ImpressionService::class)->nouvellePreReservation($r));
        static::saved(function (Reservation $r) {
            $champs = AccesEspaceClient::CHAMPS;
            if (($r->getAttributes()['id_contrat_salle'] ?? null) === null && ($r->wasRecentlyCreated || $r->wasChanged($champs))) {
                AccesEspaceClient::creerComptes($r);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'date_reservation' => 'date',
            'espace_client_ferme' => 'boolean',
            'express' => 'boolean',
            'date_delivrance' => 'date',
            'date_limite' => 'date',
            'date_creation' => 'datetime',
            'prix_total' => 'decimal:3',
            'avance' => 'decimal:3',
            'reste' => 'decimal:3',
            'nombre_invites' => 'integer',
        ];
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class, 'service_id');
    }

    /** Partenaire apporteur qui a commandé (hôtel, agence…), pour la limousine. */
    public function apporteur(): BelongsTo
    {
        return $this->belongsTo(PartenaireApporteur::class, 'id_apporteur');
    }

    /** Réservation express (dernière minute) : à compléter, pas de contrat tant qu'elle l'est. */
    public function estExpress(): bool
    {
        return (bool) ($this->getAttributes()['express'] ?? false);
    }

    public function contratSalle(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_contrat_salle');
    }

    public function services(): HasMany
    {
        return $this->hasMany(self::class, 'id_contrat_salle');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class, 'id_reservation');
    }

    public function historique(): HasMany
    {
        return $this->hasMany(HistoriqueModification::class, 'id_reservation');
    }

    public function serveurs(): BelongsToMany
    {
        return $this->belongsToMany(Serveur::class, 'reservation_serveurs', 'id_reservation', 'id_serveur');
    }

    public function compteClient(): HasOne
    {
        return $this->hasOne(CompteClient::class, 'id_reservation');
    }

    /** Annulée, quelle que soit l'orthographe historique (« annule », « annulé »…). */
    public function estAnnulee(): bool
    {
        return str_starts_with(mb_strtolower((string) $this->statut), 'annul');
    }

    /** Réservations actives : `statut IS NULL` compte comme active (règle de l'ancienne application). */
    public function scopeActives(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('statut')->orWhere('statut', 'not like', 'annul%'));
    }

    /** Contrats officiels (tout ce qui n'est pas un pré-contrat). */
    public function scopeContrats(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('type_contrat')->orWhere('type_contrat', '!=', 'pre_contrat'));
    }

    public function scopePreContrats(Builder $query): void
    {
        $query->where('type_contrat', 'pre_contrat');
    }

    public function estPreContrat(): bool
    {
        return $this->type_contrat === 'pre_contrat';
    }

    /**
     * Retire les pré-réservations dont la date limite est passée : la salle est libérée dès le lendemain,
     * même si la tâche qui les passe en « annule » n'a pas encore tourné.
     */
    public function scopeNonExpirees(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('type_contrat')
            ->orWhere('type_contrat', '!=', 'pre_contrat')
            ->orWhereNull('date_limite')
            ->orWhereDate('date_limite', '>=', today()));
    }

    /** Date limite d'une pré-réservation dépassée. */
    public function delaiDepasse(): bool
    {
        return $this->estPreContrat() && $this->date_limite !== null && $this->date_limite->lt(today());
    }

    /**
     * État d'une pré-réservation : en_cours | depasse | annule_manuel.
     * Une annulation sans auteur et dont la date limite est passée vient de l'expiration automatique.
     */
    public function etatPreReservation(): string
    {
        if (! $this->estAnnulee()) {
            return $this->delaiDepasse() ? 'depasse' : 'en_cours';
        }

        return blank($this->annule_par) && $this->delaiDepasse() ? 'depasse' : 'annule_manuel';
    }

    public function scopeDeType(Builder $query, string $type): void
    {
        $query->where('type_service', $type);
    }

    /**
     * Options d'une salle (texte « a,b,c »). L'ancienne page de modification y ajoutait « Type: Mariage » :
     * ces éléments ne sont pas des options et sont retirés ici.
     *
     * @return list<string>
     */
    public function optionsSalle(): array
    {
        if ($this->type_service !== 'salle') {
            return [];
        }
        $options = array_map('trim', explode(',', (string) $this->options_choisies));

        return array_values(array_filter($options, fn ($o) => $o !== '' && ! str_starts_with(mb_strtolower($o), 'type:')));
    }

    /** Type d'événement : la colonne, ou à défaut l'ancien « Type: … » des options. */
    public function typeEvenement(): ?string
    {
        if ($this->type_evenement) {
            return $this->type_evenement;
        }
        foreach (explode(',', (string) $this->options_choisies) as $o) {
            if (preg_match('/^\s*type:\s*(.+)$/iu', $o, $m)) {
                return trim($m[1]);
            }
        }

        return null;
    }

    /** Montant réellement encaissé : le plus grand entre `avance` et la somme des paiements (règle historique). */
    public function totalEncaisse(): float
    {
        return max((float) $this->avance, (float) $this->paiements()->sum('montant'));
    }

    /** Précision d'un service, lue dans le JSON des options : voiture, troupe, artiste ou pack. */
    public function precisionService(): ?string
    {
        if ($this->type_service === 'salle') {
            return null;
        }
        if (in_array($this->type_service, ['troupe', 'prestation', 'photographe'], true)) {
            return DetailsService::depuis($this)->resume();
        }
        $details = json_decode((string) $this->options_choisies, true);
        if (! is_array($details)) {
            return null;
        }
        foreach (['voiture', 'nom_troupe', 'artiste', 'pack'] as $cle) {
            if (is_string($details[$cle] ?? null) && trim($details[$cle]) !== '') {
                return trim($details[$cle]);
            }
        }

        return null;
    }

    /** « Limousine · Mercedes Classe S », « Salle Soltana »… */
    public function libelleService(): string
    {
        if ($this->type_service === 'salle') {
            return 'Salle '.($this->salle?->nom ?? '');
        }

        return trim(Format::service($this->type_service).($this->precisionService() ? ' · '.$this->precisionService() : ''));
    }

    public function getNomCompletAttribute(): string
    {
        return trim($this->prenom_client.' '.$this->nom_client);
    }
}
