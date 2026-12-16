<?php

namespace App\Services\WhatsApp;

use App\Exceptions\RegleMetier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Messages téléphone (SMS), ancien config/sms_api.php : les mêmes messages que WhatsApp, envoyés par le fournisseur SMS.
 *
 *  - Les réglages (adresse du fournisseur, code, expéditeur…) sont chiffrés sur le disque « reglages » (page Connexion SMS).
 *  - Canal allumé : chaque nouveau message WhatsApp (même clé « cle ») est aussi préparé en SMS dans sms_messages,
 *    selon les destinataires choisis, puis envoyé par la tâche planifiée ou depuis la page SMS.
 *  - Le fournisseur est libre : son adresse modèle contient {cle} {to} {from} {message}.
 *  - Fournisseur retenu : TunisieSMS (réglages tout prêts dans TUNISIESMS, même appel que l'application QueenOnline).
 *    Il répond toujours HTTP 200, avec <status_code> dans un XML : 200 = accepté, sinon un code d'erreur (CODES_TUNISIESMS).
 */
class Sms
{
    public const CATEGORIES = [
        'client' => 'Clients (contrat, paiement, rappel du reste…)',
        'prestataire' => 'Prestataires (artistes, troupe, photographe, chauffeur)',
        'admin' => 'Administration',
        'fete' => 'Vœux des fêtes (beaucoup de messages : attention au pack)',
    ];

    public const METHODES = ['GET' => 'GET (tout dans l\'adresse)', 'POST' => 'POST formulaire', 'POST_JSON' => 'POST JSON'];

    public const FORMATS = ['international' => '216XXXXXXXX', 'plus' => '+216XXXXXXXX', '00' => '00216XXXXXXXX', 'local' => 'XXXXXXXX (8 chiffres)'];

    /**
     * Nom d'expéditeur validé chez TunisieSMS, écrit exactement comme dans l'ancienne application (QueenOnline) :
     * « Queen park », p minuscule. Écrit autrement (« Queen Park »), le fournisseur refuse le SMS (code 442).
     */
    public const EXPEDITEUR = 'Queen park';

    /** Réglages TunisieSMS (envoi d'un SMS en GET ; le code « key » va dans le champ Code). */
    public const TUNISIESMS = [
        'expediteur' => self::EXPEDITEUR,
        'url' => 'https://app.tunisiesms.tn/Api/Api.aspx?fct=sms&key={cle}&mobile={to}&sms={message}&sender={from}',
        'methode' => 'GET', 'corps' => '', 'entete' => '', 'format_tel' => 'international', 'succes' => '<status_code>200</status_code>',
    ];

    /** Codes d'erreur TunisieSMS (page « Documentation API » du fournisseur). */
    public const CODES_TUNISIESMS = [
        400 => 'code (clé API) absent',
        401 => 'code (clé API) refusé : vérifiez-le ou contactez TunisieSMS',
        402 => 'crédit SMS épuisé : rechargez le pack',
        420 => 'quota du jour dépassé',
        430 => 'message vide',
        431 => 'numéro absent',
        440 => 'message trop long',
        441 => 'numéro refusé',
        442 => "nom d'expéditeur non autorisé : il doit être validé chez TunisieSMS (écrit exactement pareil)",
    ];

    private const VERROU = 'qp_sms_envoi';

    /** Réglages enregistrés, même si le canal est éteint. */
    public static function reglages(): array
    {
        $c = Reglages::lire('sms', [
            'url' => '', 'methode' => 'GET', 'corps' => '', 'entete' => '', 'cle' => '', 'expediteur' => self::EXPEDITEUR,
            'format_tel' => 'international', 'succes' => '', 'sans_emoji' => true, 'actif' => false, 'categories' => [],
        ]);
        $c['categories'] = (array) $c['categories'] + ['client' => true, 'prestataire' => true, 'admin' => true, 'fete' => false];

        return $c;
    }

    public static function enregistrer(array $c): bool
    {
        return Reglages::ecrire('sms', $c);
    }

    /** Adresse et code présents : on peut envoyer (à la main, même canal éteint). */
    public static function pret(array $c): bool
    {
        return $c['url'] !== '' && $c['cle'] !== '';
    }

    /** Réglages si le canal est allumé, sinon null. */
    public static function config(): ?array
    {
        $c = self::reglages();

        return $c['actif'] && self::pret($c) ? $c : null;
    }

    public static function categorie(string $type, ?string $source): string
    {
        if (str_starts_with($type, 'fete_')) {
            return 'fete';
        }
        $t = explode(':', (string) $source, 2)[0];

        return in_array($t, ['client', 'admin'], true) ? $t : 'prestataire';
    }

    /** Texte WhatsApp → texte SMS : sans *gras* ni _italique_, sans émojis (un émoji rend le SMS 2× plus cher). */
    public static function texte(string $m, bool $sansEmoji = true): string
    {
        $m = preg_replace('/(?<![\w*])\*([^*\n]+)\*(?![\w*])/u', '$1', $m);
        $m = preg_replace('/(?<![\w_])_([^_\n]+)_(?![\w_])/u', '$1', $m);
        $m = preg_replace('/(?<![\w~])~([^~\n]+)~(?![\w~])/u', '$1', $m);
        if ($sansEmoji) {
            $m = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{2190}-\x{21FF}\x{2300}-\x{23FF}\x{FE0F}\x{200D}\x{20E3}]/u', '', $m);
            $m = preg_replace('/[ \t]+(\r?\n)/', '$1', $m);
            $m = preg_replace('/^[ \t]+/m', '', $m);
            $m = preg_replace('/[ \t]{2,}/', ' ', $m); // l'émoji enlevé laissait deux espaces
        }

        return trim(preg_replace("/\n{3,}/", "\n\n", $m));
    }

    /** Lettres d'un SMS « normal » (alphabet GSM) ; toute autre lettre (ê, ç, î, émoji, arabe…) fait passer le SMS à 70 caractères. */
    public const GSM = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,\-.\/0-9:;<=>?¡A-ZÄÖÑÜ§¿a-zäöñüà";

    /** Comptent pour deux dans un SMS normal. */
    public const GSM_DOUBLES = '\^{}\\\[~\]|€';

    /** Le texte tient dans l'alphabet GSM (SMS de 160 caractères). */
    public static function gsm(string $texte): bool
    {
        return ! preg_match('/[^'.self::GSM.self::GSM_DOUBLES.']/u', $texte);
    }

    /** Nombre de SMS facturés : 160 caractères (153 par SMS au-delà), ou 70 (67) dès qu'une lettre sort de l'alphabet GSM. */
    public static function parts(string $texte): int
    {
        if ($texte === '') {
            return 0;
        }
        if (self::gsm($texte)) {
            $n = mb_strlen($texte) + preg_match_all('/['.self::GSM_DOUBLES.']/u', $texte);
            [$un, $plusieurs] = [160, 153];
        } else {
            $n = mb_strlen($texte);
            [$un, $plusieurs] = [70, 67];
        }

        return $n <= $un ? 1 : (int) ceil($n / $plusieurs);
    }

    /** Numéro au format du fournisseur (la base garde 216XXXXXXXX). */
    public static function numero(string $tel, string $format): string
    {
        return match ($format) {
            'plus' => '+'.$tel,
            'local' => str_starts_with($tel, '216') ? substr($tel, 3) : $tel,
            '00' => '00'.$tel,
            default => $tel,
        };
    }

    /** Remplace {cle} {to} {from} {message} ; $enc : url, json ou brut. */
    public static function remplir(string $modele, array $v, string $enc): string
    {
        $r = [];
        foreach ($v as $k => $x) {
            $x = match ($enc) {
                'url' => rawurlencode($x),
                'json' => substr(json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1),
                default => $x,
            };
            $r['{'.$k.'}'] = $x;
        }

        return strtr($modele, $r);
    }

    /**
     * Envoi d'un SMS. Retour : ok, erreur, reponse, incertain.
     * incertain = le fournisseur a peut-être reçu la demande (réponse perdue) : on ne renvoie pas tout seul.
     */
    public function appel(array $cfg, string $tel, string $texte): array
    {
        $v = ['cle' => $cfg['cle'], 'to' => self::numero($tel, $cfg['format_tel']), 'from' => $cfg['expediteur'], 'message' => $texte];
        $entetes = [];
        foreach (preg_split('/\r?\n/', trim((string) $cfg['entete'])) as $l) {
            if (str_contains($l, ':')) {
                [$nom, $valeur] = explode(':', self::remplir(trim($l), $v, 'brut'), 2);
                $entetes[trim($nom)] = trim($valeur);
            }
        }
        $masquer = fn (string $s) => $cfg['cle'] !== '' ? str_replace([$cfg['cle'], rawurlencode($cfg['cle'])], '••••', $s) : $s;
        $http = Http::withHeaders($entetes)->connectTimeout(8)->timeout(20)->withoutRedirecting();

        try {
            $url = self::remplir($cfg['url'], $v, 'url');
            $rep = match ($cfg['methode']) {
                'POST_JSON' => $http->withBody(self::remplir($cfg['corps'], $v, 'json'), 'application/json')->post($url),
                'POST' => $http->withBody(self::remplir(str_replace(["\r", "\n"], ['', '&'], trim($cfg['corps'])), $v, 'url'), 'application/x-www-form-urlencoded')->post($url),
                default => $http->get($url),
            };
        } catch (ConnectionException $e) {
            $injoignable = (bool) preg_match('/cURL error (3|6|7|1)\b|Could not resolve|Failed to connect/i', $e->getMessage());

            return ['ok' => false, 'incertain' => ! $injoignable, 'reponse' => '',
                'erreur' => $injoignable ? 'Fournisseur SMS injoignable : vérifiez l\'adresse et Internet.' : 'Pas de réponse du fournisseur SMS (délai dépassé).'];
        }

        $texteRep = $masquer(mb_substr(trim($rep->body()), 0, 500));
        if (! $rep->successful()) {
            return ['ok' => false, 'incertain' => false, 'reponse' => $texteRep, 'erreur' => "Refusé par le fournisseur (HTTP {$rep->status()}) : $texteRep"];
        }
        // TunisieSMS (et réponses du même genre) : HTTP 200 même en cas de refus, le vrai résultat est dans <status_code>
        if (preg_match('#<status_code>\s*(\d+)\s*</status_code>#i', $texteRep, $code) && (int) $code[1] !== 200) {
            $raison = self::CODES_TUNISIESMS[(int) $code[1]] ?? 'refus';

            return ['ok' => false, 'incertain' => false, 'reponse' => $texteRep, 'erreur' => "Refusé par le fournisseur (code {$code[1]}) : $raison."];
        }
        if ($cfg['succes'] !== '' && stripos($texteRep, $cfg['succes']) === false) {
            return ['ok' => false, 'incertain' => false, 'reponse' => $texteRep, 'erreur' => 'Réponse du fournisseur : '.$texteRep];
        }

        return ['ok' => true, 'incertain' => false, 'reponse' => $texteRep, 'erreur' => ''];
    }

    /** Un nouveau message WhatsApp vient d'être ajouté : on prépare le même en SMS (canal allumé, destinataire choisi). */
    public function enfiler(string $cle, string $type, ?int $idReservation, string $destinataire, string $source, ?string $tel, ?string $telBrut, string $message): void
    {
        $cfg = self::config();
        if (! $cfg || empty($cfg['categories'][self::categorie($type, $source)])) {
            return;
        }
        DB::table('sms_messages')->insertOrIgnore([
            'cle' => $cle, 'type' => $type, 'id_reservation' => $idReservation, 'destinataire' => mb_substr($destinataire, 0, 255),
            'source' => $source, 'telephone' => $tel, 'telephone_brut' => $telBrut === null ? null : mb_substr($telBrut, 0, 100),
            'message' => self::texte($message, (bool) $cfg['sans_emoji']), 'statut' => $tel ? 'en_attente' : 'numero_invalide',
        ]);
    }

    /** Envoie un SMS de la file. Retour : null si envoyé, sinon le message d'erreur. */
    public function envoyerUn(array $cfg, object $m, string $par = 'API'): ?string
    {
        $r = $this->appel($cfg, $m->telephone, $m->message);
        $maj = fn (string $statut, ?string $erreur, int $tentatives) => DB::table('sms_messages')->where('id', $m->id)->update([
            'statut' => $statut, 'erreur' => $erreur, 'tentatives' => $tentatives, 'envoye_par' => mb_substr($par, 0, 100),
        ] + ($statut === 'envoye' ? ['date_envoi' => now()] : []));

        if ($r['ok']) {
            $maj('envoye', null, $m->tentatives + 1);
            FileMessages::masquerMotDePasse();

            return null;
        }
        $r['incertain']
            ? $maj('erreur', 'Réponse du fournisseur perdue : vérifiez si la personne a reçu le SMS avant de renvoyer.', 3)
            : $maj('erreur', $r['erreur'], $m->tentatives + 1);

        return $r['erreur'];
    }

    /** Envoi à la main d'un SMS de la file (même canal éteint, si le code est enregistré). */
    public function envoyerParId(int $id, string $par): string
    {
        $cfg = self::reglages();
        if (! self::pret($cfg)) {
            throw new RegleMetier('Mettez d\'abord le code du fournisseur SMS (page « Connexion SMS »).');
        }
        $m = DB::table('sms_messages')->where('id', $id)->whereNotNull('telephone')->whereIn('statut', ['en_attente', 'erreur'])->first();
        if (! $m) {
            throw new RegleMetier('Ce SMS est déjà envoyé ou n\'a pas de numéro.');
        }
        if ((int) DB::scalar("SELECT GET_LOCK('".self::VERROU."', 5)") !== 1) {
            throw new RegleMetier('Un envoi est déjà en cours, réessayez.');
        }
        try {
            $e = $this->envoyerUn($cfg, $m, $par);
        } finally {
            DB::scalar("SELECT RELEASE_LOCK('".self::VERROU."')");
        }
        if ($e !== null) {
            throw new RegleMetier($e);
        }

        return 'SMS envoyé.';
    }

    /** Envoie les SMS en attente (au plus $max). Retour : envoyes, restants, erreur. */
    public function envoyerEnAttente(int $max = 30): array
    {
        $bilan = ['envoyes' => 0, 'restants' => 0, 'erreur' => ''];
        $cfg = self::config();
        if (! $cfg) {
            return ['erreur' => 'Le canal SMS est éteint.'] + $bilan;
        }
        // Un seul envoi à la fois : deux pages ouvertes n'envoient pas deux fois le même SMS
        if ((int) DB::scalar("SELECT GET_LOCK('".self::VERROU."', 0)") !== 1) {
            return ['erreur' => 'Un envoi est déjà en cours.'] + $bilan;
        }
        try {
            $file = fn () => DB::table('sms_messages')->whereIn('statut', ['en_attente', 'erreur'])->whereNotNull('telephone')->where('tentatives', '<', 3);
            $echecs = 0;
            foreach ($file()->orderByRaw("type LIKE 'fete\\_%'")->orderBy('tentatives')->orderBy('id')->limit($max)->get(['id', 'telephone', 'message', 'tentatives']) as $m) {
                $e = $this->envoyerUn($cfg, $m);
                if ($e === null) {
                    $bilan['envoyes']++;
                    $echecs = 0;

                    continue;
                }
                // 3 refus de suite : sûrement le compte (code faux, pack fini…) → on s'arrête
                if (++$echecs >= 3) {
                    $bilan['erreur'] = $e;
                    break;
                }
            }
            $bilan['restants'] = $file()->count();
        } finally {
            DB::scalar("SELECT RELEASE_LOCK('".self::VERROU."')");
        }

        return $bilan;
    }
}
