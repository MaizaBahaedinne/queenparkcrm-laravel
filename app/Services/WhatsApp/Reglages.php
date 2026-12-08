<?php

namespace App\Services\WhatsApp;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Réglages de connexion (ancien config/whatsapp.local.php et config/sms.local.php) :
 * un fichier par canal sur le disque « reglages » (storage/app/reglages), chiffré avec la clé de l'application.
 * Les clés ne sont jamais dans la base ni sur GitHub.
 */
class Reglages
{
    /** @var array<string, array> */
    private static array $cache = [];

    public static function lire(string $nom, array $parDefaut): array
    {
        if (! isset(self::$cache[$nom])) {
            $donnees = [];
            $brut = Storage::disk('reglages')->get("$nom.json");
            if ($brut) {
                try {
                    $donnees = json_decode(Crypt::decryptString($brut), true) ?: [];
                } catch (DecryptException) {
                    report(new \RuntimeException("Réglages « $nom » illisibles (clé de l'application changée ?)."));
                }
            }
            self::$cache[$nom] = $donnees;
        }

        return self::$cache[$nom] + $parDefaut;
    }

    public static function ecrire(string $nom, array $valeurs): bool
    {
        unset(self::$cache[$nom]);

        return Storage::disk('reglages')->put("$nom.json", Crypt::encryptString(json_encode($valeurs, JSON_UNESCAPED_UNICODE)));
    }

    /** Pour les tests : relire le fichier. */
    public static function oublier(): void
    {
        self::$cache = [];
    }
}
