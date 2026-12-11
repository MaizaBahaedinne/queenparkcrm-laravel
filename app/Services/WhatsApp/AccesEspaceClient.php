<?php

namespace App\Services\WhatsApp;

use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Support\Collection;

/**
 * Accès à l'espace client : le client se connecte avec un des numéros du contrat (téléphone 1, 2, 3, WhatsApp).
 * À la première connexion il reçoit un code et choisit son mot de passe : aucun identifiant ni mot de passe à envoyer.
 */
class AccesEspaceClient
{
    /** Adresse de l'espace client mise dans les messages (réglable dans WhatsApp > Textes). */
    public static function url(): string
    {
        $u = trim((string) Parametres::lire('url_espace_client', ''));

        return $u !== '' ? rtrim($u, '/').'/' : route('client.connexion');
    }

    /** Texte {acces} des messages. */
    public static function bloc(): string
    {
        return "\n🔐 Votre espace client : ".self::url()
            ."\n📱 Connectez-vous avec votre numéro de téléphone : un code vous sera envoyé la première fois, puis vous choisirez votre mot de passe.";
    }

    /**
     * Numéros du contrat qui peuvent se connecter, avec leur compte s'il existe.
     *
     * @return Collection<int, array{telephone: string, champ: string, compte: ?EspaceClient}>
     */
    public function comptes(Reservation $r): Collection
    {
        $numeros = collect(['telephone' => 'Téléphone', 'telephone2' => 'Téléphone 2', 'telephone3' => 'Téléphone 3', 'whatsapp' => 'WhatsApp'])
            ->map(fn ($libelle, $champ) => ['telephone' => ContratsClient::normaliser($r->getAttribute($champ)), 'champ' => $libelle])
            ->filter(fn ($n) => $n['telephone'] !== null)
            ->groupBy('telephone')
            ->map(fn ($g, $tel) => ['telephone' => (string) $tel, 'champ' => $g->pluck('champ')->implode(', ')]);
        $comptes = EspaceClient::whereIn('telephone', $numeros->keys())->get()->keyBy('telephone');

        return $numeros->values()->map(fn ($n) => $n + ['compte' => $comptes[$n['telephone']] ?? null]);
    }

    /** Le client devra repasser par un code et choisir un nouveau mot de passe. */
    public function reinitialiser(string $telephone): bool
    {
        $compte = EspaceClient::firstWhere('telephone', $telephone);
        if (! $compte) {
            return false;
        }
        $compte->forceFill(['mot_de_passe' => null, 'tentatives' => 0, 'bloque_jusqu' => null])->save();

        return true;
    }
}
