<?php

namespace App\Models;

use App\Services\EspaceClient\ContratsClient;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Support\Collection;

/**
 * Compte de l'espace client (table `clients_espaces`) : un compte par numéro de téléphone, qui voit tous ses contrats.
 * Sans mot de passe tant que le client n'a pas fait sa première connexion (code reçu par WhatsApp / SMS).
 * Après 5 essais ratés, le compte est bloqué 15 minutes.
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

    protected $hidden = ['mot_de_passe'];

    protected function casts(): array
    {
        return ['tentatives' => 'integer', 'bloque_jusqu' => 'datetime', 'derniere_connexion' => 'datetime'];
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function getAuthPasswordName(): string
    {
        return 'mot_de_passe';
    }

    public function aUnMotDePasse(): bool
    {
        return filled($this->mot_de_passe);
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
