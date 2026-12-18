<?php

namespace App\Services\WhatsApp;

use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Accès à l'espace client : le client se connecte avec un des numéros du contrat (téléphone 1, 2, 3, WhatsApp)
 * et le code d'accès à 6 chiffres de ce numéro. L'équipe voit les codes sur la fiche du contrat.
 */
class AccesEspaceClient
{
    /** Adresse de l'espace client mise dans les messages (réglable dans WhatsApp > Textes). */
    public static function url(): string
    {
        $u = trim((string) Parametres::lire('url_espace_client', ''));

        return $u !== '' ? rtrim($u, '/').'/' : route('client.connexion');
    }

    /** Texte {acces} des messages : l'adresse, le numéro et son code. */
    public static function bloc(?EspaceClient $compte = null): string
    {
        $t = "\n🔐 Votre espace client : ".self::url();
        if ($compte) {
            $t .= "\n📱 Numéro : ".$compte->telephoneLisible()."\n🔑 Code d'accès : ".$compte->code_acces
                ."\n👉 Accès direct, sans code : ".$compte->lienDirect();
        }

        return $t;
    }

    /** Le compte du numéro principal du contrat (celui des messages), créé s'il le faut. */
    public function comptePrincipal(Reservation $r, ?string $telephone = null): ?EspaceClient
    {
        $tel = ContratsClient::normaliser($telephone ?? $r->whatsapp ?: $r->telephone);

        return $tel ? EspaceClient::pourTelephone($tel) : null;
    }

    /**
     * Numéros du contrat qui peuvent se connecter, avec leur compte (créé avec son code s'il n'existe pas).
     *
     * @return Collection<int, array{telephone: string, champ: string, compte: EspaceClient}>
     */
    public function comptes(Reservation $r): Collection
    {
        $numeros = collect(['telephone' => 'Téléphone', 'telephone2' => 'Téléphone 2', 'telephone3' => 'Téléphone 3', 'whatsapp' => 'WhatsApp'])
            ->map(fn ($libelle, $champ) => ['telephone' => ContratsClient::normaliser($r->getAttribute($champ)), 'champ' => $libelle])
            ->filter(fn ($n) => $n['telephone'] !== null)
            ->groupBy('telephone')
            ->map(fn ($g, $tel) => ['telephone' => (string) $tel, 'champ' => $g->pluck('champ')->implode(', ')]);
        $comptes = EspaceClient::whereIn('telephone', $numeros->keys())->get()->keyBy('telephone');

        return $numeros->values()->map(fn ($n) => $n + ['compte' => $comptes[$n['telephone']] ?? EspaceClient::pourTelephone($n['telephone'])]);
    }

    public const CHAMPS = ['telephone', 'telephone2', 'telephone3', 'whatsapp'];

    /**
     * Numéros valides (8 chiffres) d'une réservation, ou d'une ligne lue en base.
     *
     * @return list<string>
     */
    public static function numeros(object $r): array
    {
        $valeurs = $r instanceof Reservation ? $r->getAttributes() : (array) $r;

        return array_values(array_unique(array_filter(array_map(fn ($champ) => ContratsClient::normaliser($valeurs[$champ] ?? null), self::CHAMPS))));
    }

    /** Crée le compte (avec son code) de chaque numéro du contrat qui n'en a pas encore. */
    public static function creerComptes(Reservation $r): int
    {
        $n = 0;
        foreach (self::numeros($r) as $tel) {
            $n += EspaceClient::pourTelephone($tel)->wasRecentlyCreated ? 1 : 0;
        }

        return $n;
    }

    /** Anciens clients : un compte et un code pour chaque numéro de contrat qui n'en a pas. Renvoie le nombre créé. */
    public static function creerPourTous(): int
    {
        $numeros = [];
        DB::table('reservations')->whereNull('id_contrat_salle')->select(array_merge(['id'], self::CHAMPS))->orderBy('id')
            ->chunk(1000, function ($lignes) use (&$numeros) {
                foreach ($lignes as $l) {
                    foreach (self::numeros($l) as $tel) {
                        $numeros[$tel] = true;
                    }
                }
            });
        $existants = array_flip(DB::table('clients_espaces')->pluck('telephone')->all());
        $n = 0;
        foreach (array_keys($numeros) as $tel) {
            if (! isset($existants[(string) $tel])) {
                EspaceClient::pourTelephone((string) $tel);
                $n++;
            }
        }

        return $n;
    }

    /** Nouveau code pour ce numéro (l'ancien ne marche plus). */
    public function nouveauCode(string $telephone): ?string
    {
        return EspaceClient::firstWhere('telephone', $telephone)?->nouveauCode();
    }
}
