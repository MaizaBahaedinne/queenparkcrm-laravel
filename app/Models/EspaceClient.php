<?php

namespace App\Models;

use App\Services\EspaceClient\Journal;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Support\Collection;

/**
 * Compte de l'espace client (table `clients_espaces`) : un compte par numéro de téléphone, qui voit tous ses contrats.
 * Connexion avec le numéro et un code d'accès à 6 chiffres tiré au hasard, gardé chiffré : l'équipe le lit sur la fiche
 * du contrat et peut en donner un nouveau. Après 5 essais ratés, le compte est bloqué 15 minutes.
 *
 * `id_reservation` = le contrat ouvert en ce moment (choisi dans la session), pour les pages d'un contrat.
 */
class EspaceClient extends Model implements AuthenticatableContract
{
    use Authenticatable;

    public const ESSAIS_MAX = 5;

    public const MINUTES_BLOCAGE = 15;

    public const SESSION_CONTRAT = 'espace_client.contrat';

    public $timestamps = true;

    protected $table = 'clients_espaces';

    protected $hidden = ['code_acces'];

    protected function casts(): array
    {
        return ['code_acces' => 'encrypted', 'tentatives' => 'integer', 'bloque_jusqu' => 'datetime', 'derniere_connexion' => 'datetime'];
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function getAuthPasswordName(): string
    {
        return 'code_acces';
    }

    /** Code d'accès à 6 chiffres, au hasard. */
    public static function genererCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /** Le compte d'un numéro, créé avec son code s'il n'existe pas encore. */
    public static function pourTelephone(string $telephone): self
    {
        return self::firstOrCreate(['telephone' => $telephone], ['code_acces' => self::genererCode()]);
    }

    public function verifierCode(string $saisi): bool
    {
        $saisi = preg_replace('/\D+/', '', $saisi);

        return strlen((string) $saisi) === 6 && hash_equals((string) $this->code_acces, (string) $saisi);
    }

    /** Nouveau code (l'ancien ne marche plus) ; débloque le compte. */
    public function nouveauCode(): string
    {
        $code = self::genererCode();
        $this->forceFill(['code_acces' => $code, 'tentatives' => 0, 'bloque_jusqu' => null])->save();

        return $code;
    }

    /** Clé du lien d'accès direct : liée au code, elle change avec lui. */
    public function cleAcces(): string
    {
        return substr(hash_hmac('sha256', $this->telephone.'|'.$this->code_acces, (string) config('app.key')), 0, 32);
    }

    public function verifierCleAcces(string $cle): bool
    {
        return hash_equals($this->cleAcces(), $cle);
    }

    /** Lien (et QR code) qui ouvre l'espace client sans taper le numéro ni le code. */
    public function lienDirect(): string
    {
        return route('client.acces', ['telephone' => $this->telephone, 'cle' => $this->cleAcces()]);
    }

    /** « 123 456 » */
    public function codeLisible(): string
    {
        return substr((string) $this->code_acces, 0, 3).' '.substr((string) $this->code_acces, 3);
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

    /** @param  string  $moyen  code | lien (lien ou QR code du contrat) */
    public function enregistrerConnexion(string $moyen = 'code'): void
    {
        $this->forceFill(['tentatives' => 0, 'bloque_jusqu' => null, 'derniere_connexion' => now()])->save();
        Journal::action('connexion', $moyen, null, $this);
    }

    /** « 22 123 456 » */
    public function telephoneLisible(): string
    {
        $t = (string) $this->telephone;

        return substr($t, 0, 2).' '.substr($t, 2, 3).' '.substr($t, 5);
    }

    /** @return Collection<int, Reservation> */
    public function contrats(): Collection
    {
        return app(ContratsClient::class)->contrats((string) $this->telephone);
    }

    /** Contrat ouvert : celui choisi (s'il est bien à ce numéro), sinon le prochain événement. */
    public function getIdReservationAttribute(): ?int
    {
        $choisi = (int) session(self::SESSION_CONTRAT);
        $contrats = $this->contrats();
        if ($choisi && $contrats->contains('id', $choisi)) {
            return $choisi;
        }

        return $contrats->first()?->id;
    }

    public function ouvrirContrat(int $id): bool
    {
        if (! $this->contrats()->contains('id', $id)) {
            return false;
        }
        session([self::SESSION_CONTRAT => $id]);

        return true;
    }
}
