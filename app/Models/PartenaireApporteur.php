<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Partenaire apporteur (hôtel, agence, organisateur…) qui réserve la limousine pour ses clients.
 * Connexion à son espace comme l'espace client : son numéro + un code fixe à 6 chiffres, gardé chiffré,
 * que l'équipe lit sur sa fiche et peut changer. Après 5 essais ratés, le compte est bloqué 15 minutes.
 */
class PartenaireApporteur extends Model implements AuthenticatableContract
{
    use Authenticatable;

    public const ESSAIS_MAX = 5;

    public const MINUTES_BLOCAGE = 15;

    public const TYPES = ['hotel' => 'Hôtel', 'agence' => 'Agence', 'organisateur' => 'Organisateur', 'autre' => 'Autre'];

    public $timestamps = true;

    protected $table = 'partenaires_apporteurs';

    /** Noms de personnes : première lettre de chaque mot en majuscule (Model::boot). */
    protected array $nomsPropres = ['nom', 'contact'];

    protected $hidden = ['code_acces'];

    protected function casts(): array
    {
        return [
            'code_acces' => 'encrypted', 'tentatives' => 'integer', 'actif' => 'boolean',
            'bloque_jusqu' => 'datetime', 'derniere_connexion' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $p) {
            if (blank($p->code_acces)) {
                $p->code_acces = self::genererCode();
            }
        });
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'id_apporteur');
    }

    public function demandes(): HasMany
    {
        return $this->hasMany(DemandeLimousine::class, 'id_apporteur');
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function getAuthPasswordName(): string
    {
        return 'code_acces';
    }

    public static function genererCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function verifierCode(string $saisi): bool
    {
        $saisi = (string) preg_replace('/\D+/', '', $saisi);

        return strlen($saisi) === 6 && hash_equals((string) $this->code_acces, $saisi);
    }

    /** Nouveau code (l'ancien ne marche plus) ; débloque le compte. */
    public function nouveauCode(): string
    {
        $code = self::genererCode();
        $this->forceFill(['code_acces' => $code, 'tentatives' => 0, 'bloque_jusqu' => null])->save();

        return $code;
    }

    /** « 123 456 » */
    public function codeLisible(): string
    {
        return substr((string) $this->code_acces, 0, 3).' '.substr((string) $this->code_acces, 3);
    }

    /** Clé du lien d'accès direct : liée au code, elle change avec lui. */
    public function cleAcces(): string
    {
        return substr(hash_hmac('sha256', 'apporteur|'.$this->telephone.'|'.$this->code_acces, (string) config('app.key')), 0, 32);
    }

    public function verifierCleAcces(string $cle): bool
    {
        return hash_equals($this->cleAcces(), $cle);
    }

    /** Lien qui ouvre l'espace partenaire sans taper le numéro ni le code. */
    public function lienDirect(): string
    {
        return route('apporteur.acces', ['telephone' => $this->telephone, 'cle' => $this->cleAcces()]);
    }

    public function estBloque(): bool
    {
        return $this->bloque_jusqu !== null && $this->bloque_jusqu->isFuture();
    }

    public function enregistrerEchec(): void
    {
        $essais = $this->tentatives + 1;
        $this->forceFill($essais >= self::ESSAIS_MAX
            ? ['tentatives' => 0, 'bloque_jusqu' => now()->addMinutes(self::MINUTES_BLOCAGE)]
            : ['tentatives' => $essais])->save();
    }

    public function enregistrerConnexion(): void
    {
        $this->forceFill(['tentatives' => 0, 'bloque_jusqu' => null, 'derniere_connexion' => now()])->save();
    }

    /** « 22 123 456 » */
    public function telephoneLisible(): string
    {
        $t = (string) $this->telephone;

        return substr($t, 0, 2).' '.substr($t, 2, 3).' '.substr($t, 5);
    }

    public function libelleType(): ?string
    {
        return self::TYPES[$this->type] ?? null;
    }
}
