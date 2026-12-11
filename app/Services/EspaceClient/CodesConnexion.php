<?php

namespace App\Services\EspaceClient;

use App\Exceptions\RegleMetier;
use App\Services\WhatsApp\CloudApi;
use App\Services\WhatsApp\FileMessages;
use App\Services\WhatsApp\Sms;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Codes à 6 chiffres de l'espace client (première connexion, mot de passe oublié).
 *  - envoyé tout de suite : WhatsApp (modèle « code_connexion » approuvé par Meta), sinon SMS ;
 *  - gardé haché, valable 10 minutes, 5 essais ; 3 codes au plus par numéro en 15 minutes ;
 *  - jamais écrit dans les files de messages (whatsapp_messages / sms_messages).
 */
class CodesConnexion
{
    public const MINUTES_VALIDITE = 10;

    public const ESSAIS_MAX = 5;

    public const CODES_MAX = 3;

    public const FENETRE_MINUTES = 15;

    /**
     * Crée et envoie un code. Retour : le canal utilisé (whatsapp, sms, journal en développement).
     *
     * @throws RegleMetier trop de codes demandés, ou envoi impossible
     */
    public function envoyer(string $telephone, ?string $ip): string
    {
        $recents = DB::table('clients_codes')->where('telephone', $telephone)
            ->where('created_at', '>', now()->subMinutes(self::FENETRE_MINUTES))->count();
        if ($recents >= self::CODES_MAX) {
            throw new RegleMetier('Trop de codes demandés. Réessayez dans '.self::FENETRE_MINUTES.' minutes.', 'telephone');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $canal = $this->transmettre($telephone, $code);
        if ($canal === null) {
            throw new RegleMetier("Nous n'arrivons pas à vous envoyer le code pour le moment. Contactez Queen Park.", 'telephone');
        }

        // Les anciens codes de ce numéro ne marchent plus
        DB::table('clients_codes')->where('telephone', $telephone)->whereNull('utilise_a')->update(['utilise_a' => now()]);
        DB::table('clients_codes')->insert([
            'telephone' => $telephone, 'code' => Hash::make($code), 'canal' => $canal, 'expire_a' => now()->addMinutes(self::MINUTES_VALIDITE),
            'ip' => $ip ? mb_substr($ip, 0, 45) : null, 'created_at' => now(),
        ]);

        return $canal;
    }

    /**
     * Vérifie le code (il ne sert qu'une fois).
     *
     * @throws RegleMetier code faux, expiré ou trop d'essais
     */
    public function verifier(string $telephone, string $saisi): void
    {
        $c = DB::table('clients_codes')->where('telephone', $telephone)->whereNull('utilise_a')->orderByDesc('id')->first();
        if (! $c || now()->gt($c->expire_a)) {
            throw new RegleMetier('Ce code a expiré. Demandez-en un nouveau.', 'code');
        }
        if ($c->essais >= self::ESSAIS_MAX) {
            throw new RegleMetier('Trop d\'essais. Demandez un nouveau code.', 'code');
        }
        if (! preg_match('/^\d{6}$/', trim($saisi)) || ! Hash::check(trim($saisi), $c->code)) {
            DB::table('clients_codes')->where('id', $c->id)->increment('essais');

            throw new RegleMetier('Code incorrect.', 'code');
        }
        DB::table('clients_codes')->where('id', $c->id)->update(['utilise_a' => now()]);
    }

    /** Envoi tout de suite, par le premier canal qui marche. */
    protected function transmettre(string $telephone, string $code): ?string
    {
        $file = app(FileMessages::class);
        $texte = $file->texte('code_connexion', ['code' => $code])
            ?? "Queen Park : votre code de connexion est $code. Il expire dans ".self::MINUTES_VALIDITE.' minutes. Ne le communiquez à personne.';

        // 1) WhatsApp : seulement par un modèle approuvé par Meta (règle des messages commencés par l'entreprise)
        if (($cfg = CloudApi::config()) && ($modele = CloudApi::approuves($cfg)['code_connexion'] ?? null)) {
            $r = app(CloudApi::class)->appel($cfg, $cfg['phone_number_id'].'/messages', [
                'messaging_product' => 'whatsapp', 'to' => '216'.$telephone, 'type' => 'template',
                'template' => ['name' => $modele['nom'], 'language' => ['code' => 'fr'],
                    'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]]]],
            ]);
            if ($r['ok']) {
                return 'whatsapp';
            }
        }

        // 2) SMS (adresse et code du fournisseur enregistrés, même si l'envoi automatique est éteint)
        $sms = Sms::reglages();
        if (Sms::pret($sms) && app(Sms::class)->appel($sms, '216'.$telephone, Sms::texte($texte))['ok']) {
            return 'sms';
        }

        // 3) En développement seulement : le code est écrit dans le journal
        if (app()->environment('local', 'testing')) {
            Log::info("Code de connexion espace client pour {$telephone} : {$code}");

            return 'journal';
        }

        return null;
    }
}
