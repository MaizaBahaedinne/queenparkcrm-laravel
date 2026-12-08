<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Envoi automatique par l'API WhatsApp Cloud de Meta (ancien config/whatsapp_api.php).
 *
 * Règle de Meta : un message commencé par l'entreprise suit un modèle approuvé. Chaque texte de whatsapp_modeles
 * est donc envoyé à Meta ({client} → {{1}}…). Tant qu'un texte n'est pas approuvé, ses messages s'envoient à la main.
 * L'état des modèles est gardé dans `parametres` (clés tpl_<code>), comme avant : l'ancienne application le voit aussi.
 */
class CloudApi
{
    public const VERSION = 'v23.0';

    /** Textes qui ne passent pas par la file d'envoi automatique */
    public const SANS_MODELE = ['acces_client', 'client_reponse', 'admin_message_client', 'admin_rappel_demande'];

    /** La clé, le compte ou la limite est en cause (pas ce message) : on arrête et on réessaiera */
    public const ERREURS_COMPTE = [0, 1, 2, 3, 4, 10, 190, 200, 368, 80007, 130429, 131000, 131016, 131031, 131042, 131048, 131057, 133010];

    private const VERROU = 'qp_wa_envoi';

    public static function reglages(): array
    {
        return Reglages::lire('whatsapp', ['token' => '', 'phone_number_id' => '', 'waba_id' => '', 'actif' => false]);
    }

    public static function enregistrer(array $c): bool
    {
        return Reglages::ecrire('whatsapp', $c);
    }

    public static function pret(array $c): bool
    {
        return $c['token'] !== '' && $c['phone_number_id'] !== '' && $c['waba_id'] !== '';
    }

    /** Réglages si l'envoi automatique est allumé, sinon null (mode manuel). */
    public static function config(): ?array
    {
        $c = self::reglages();

        return $c['actif'] && $c['token'] !== '' && $c['phone_number_id'] !== '' ? $c : null;
    }

    /** Appel à Meta. Retour : ok, data, code, erreur, incertain. */
    public function appel(array $cfg, string $chemin, ?array $corps = null): array
    {
        $http = Http::withToken($cfg['token'])->acceptJson()->connectTimeout(8)->timeout(20);
        $url = 'https://graph.facebook.com/'.self::VERSION.'/'.$chemin;
        try {
            $rep = $corps === null ? $http->get($url) : $http->post($url, $corps);
        } catch (ConnectionException $e) {
            // connexion coupée après l'envoi : le message est peut-être parti, on ne le renvoie pas tout seul
            $avant = (bool) preg_match('/cURL error (3|6|7)\b|Could not resolve|Failed to connect/i', $e->getMessage());

            return ['ok' => false, 'data' => [], 'code' => 0, 'erreur' => 'Connexion à Meta impossible.', 'incertain' => ! $avant];
        }
        $data = $rep->json() ?: [];
        $e = $data['error'] ?? [];
        $texte = trim(($e['error_user_msg'] ?? '') ?: ($e['error_data']['details'] ?? '') ?: ($e['message'] ?? 'Réponse HTTP '.$rep->status()));

        return ['ok' => $rep->successful(), 'data' => $data, 'code' => (int) ($e['code'] ?? 0),
            'erreur' => $rep->successful() ? '' : $texte.(isset($e['code']) ? " (code {$e['code']})" : ''), 'incertain' => false];
    }

    // ─────────────────────────────── Modèles ───────────────────────────────

    public static function normaliser(string $t): string
    {
        return trim(str_replace("\r\n", "\n", $t));
    }

    /** Texte → [corps pour Meta, noms des variables dans l'ordre]. Meta refuse une variable au début ou à la fin. */
    public static function corps(string $texte): array
    {
        $vars = [];
        $corps = preg_replace_callback('/\{(\w+)\}/', function ($m) use (&$vars) {
            $vars[] = $m[1];

            return '{{'.count($vars).'}}';
        }, self::normaliser($texte));
        if (str_starts_with($corps, '{{')) {
            $corps = "Queen Park :\n".$corps;
        }
        if (str_ends_with($corps, '}}')) {
            $corps .= "\nQueen Park";
        }

        return [$corps, $vars];
    }

    /** Valeurs des variables retrouvées dans un message déjà rédigé ; null si le texte ne correspond plus. */
    public static function valeurs(string $texte, string $message): ?array
    {
        $morceaux = preg_split('/\{\w+\}/', self::normaliser($texte));
        $re = '~^'.implode('(.*?)', array_map(fn ($p) => preg_quote($p, '~'), $morceaux)).'$~su';
        if (! preg_match($re, self::normaliser($message), $m)) {
            return null;
        }

        return array_map(function ($v) {
            $v = trim(preg_replace(['/\s*\n\s*/u', '/[ \t]{2,}/u'], [' · ', ' '], $v)); // pas de retour à la ligne dans une variable

            return $v === '' ? '-' : $v;
        }, array_slice($m, 1));
    }

    /** Modèles envoyés à Meta pour le compte actuel : [code => [nom, waba, texte, statut, raison]]. */
    public static function modelesMeta(array $cfg): array
    {
        $liste = [];
        foreach (DB::table('parametres')->where('cle', 'like', 'tpl\_%')->get(['cle', 'valeur']) as $r) {
            $t = json_decode((string) $r->valeur, true);
            if (is_array($t) && ($t['waba'] ?? '') === $cfg['waba_id']) {
                $liste[substr($r->cle, 4)] = $t;
            }
        }

        return $liste;
    }

    /** Codes dont le texte actuel est approuvé par Meta. */
    public static function approuves(array $cfg): array
    {
        $meta = self::modelesMeta($cfg);
        $ok = [];
        foreach (DB::table('whatsapp_modeles')->get(['code', 'texte']) as $m) {
            $t = $meta[$m->code] ?? null;
            if ($t && $t['statut'] === 'APPROVED' && $t['texte'] === self::normaliser($m->texte)) {
                $ok[$m->code] = $t;
            }
        }

        return $ok;
    }

    /** Envoie un texte à Meta pour approbation. Retour : message d'erreur ou null. */
    public function soumettre(array $cfg, object $modele): ?string
    {
        $exemples = ['client' => 'Ahmed Ben Ali', 'maries' => 'Ahmed et Sarra', 'date' => '12/06/2027', 'heure' => '20:00', 'service' => 'Salle Queen',
            'total' => '5 000,000', 'avance' => '2 000,000', 'reste' => '3 000,000', 'montant' => '500,000', 'jours' => '15',
            'presta' => 'Karim', 'lieu' => 'Salle Queen', 'admin' => 'Moez', 'par' => 'Moez', 'date_operation' => '01/06/2027 10:00'];
        [$corps, $vars] = self::corps($modele->texte);
        $body = ['type' => 'BODY', 'text' => $corps];
        if ($vars) {
            $body['example'] = ['body_text' => [array_map(fn ($v) => $exemples[$v] ?? 'Exemple de détail', $vars)]];
        }
        $nom = 'qp_'.$modele->code.'_'.now()->format('ymdHis');
        $r = $this->appel($cfg, $cfg['waba_id'].'/message_templates', [
            'name' => $nom, 'language' => 'fr', 'category' => str_starts_with($modele->code, 'fete_') ? 'MARKETING' : 'UTILITY', 'components' => [$body]]);
        if (! $r['ok']) {
            return $r['erreur'];
        }
        Parametres::ecrire('tpl_'.$modele->code, json_encode(['nom' => $nom, 'waba' => $cfg['waba_id'], 'texte' => self::normaliser($modele->texte),
            'statut' => $r['data']['status'] ?? 'PENDING', 'raison' => ''], JSON_UNESCAPED_UNICODE));

        return null;
    }

    /** Relit chez Meta l'état des modèles. Retour : message d'erreur ou null. */
    public function actualiser(array $cfg): ?string
    {
        foreach (self::modelesMeta($cfg) as $code => $t) {
            $r = $this->appel($cfg, $cfg['waba_id'].'/message_templates?fields=name,status,rejected_reason&name='.rawurlencode($t['nom']));
            if (! $r['ok']) {
                return $r['erreur'];
            }
            foreach ($r['data']['data'] ?? [] as $d) {
                if (($d['name'] ?? '') !== $t['nom']) {
                    continue;
                }
                $t['statut'] = $d['status'];
                $t['raison'] = ($d['rejected_reason'] ?? 'NONE') === 'NONE' ? '' : $d['rejected_reason'];
                Parametres::ecrire('tpl_'.$code, json_encode($t, JSON_UNESCAPED_UNICODE));
            }
        }

        return null;
    }

    // ─────────────────────────────── Envoi ───────────────────────────────

    /** Messages en attente qui partiraient tout de suite (texte approuvé). */
    public static function nombreEnvoyables(array $cfg): int
    {
        $approuves = array_keys(self::approuves($cfg));

        return $approuves ? DB::table('whatsapp_messages')->whereIn('statut', ['en_attente', 'erreur'])->whereNotNull('telephone')
            ->where('tentatives', '<', 3)->whereIn('type', $approuves)->count() : 0;
    }

    /**
     * Envoie les messages en attente dont le texte est approuvé (les vœux des fêtes en dernier).
     * Retour : envoyes, restants, erreur (si l'envoi s'est arrêté).
     */
    public function envoyerEnAttente(int $max = 30): array
    {
        $bilan = ['envoyes' => 0, 'restants' => 0, 'erreur' => ''];
        $cfg = self::config();
        $tpl = $cfg ? self::approuves($cfg) : [];
        if (! $tpl) {
            return $bilan;
        }
        // Un seul envoi à la fois (même verrou que l'ancienne application)
        if ((int) DB::scalar("SELECT GET_LOCK('".self::VERROU."', 0)") !== 1) {
            return ['erreur' => 'Un envoi est déjà en cours.'] + $bilan;
        }
        try {
            $file = fn () => DB::table('whatsapp_messages')->whereIn('statut', ['en_attente', 'erreur'])->whereNotNull('telephone')
                ->where('tentatives', '<', 3)->whereIn('type', array_keys($tpl));
            $maj = fn (int $id, string $statut, ?string $erreur, int $tentatives) => DB::table('whatsapp_messages')->where('id', $id)
                ->update(['statut' => $statut, 'erreur' => $erreur, 'tentatives' => $tentatives, 'envoye_par' => 'API'] + ($statut === 'envoye' ? ['date_envoi' => now()] : []));

            foreach ($file()->orderByRaw("type LIKE 'fete\\_%'")->orderBy('tentatives')->orderBy('id')->limit($max)->get(['id', 'type', 'telephone', 'message', 'tentatives']) as $m) {
                $t = $tpl[$m->type];
                $valeurs = self::valeurs($t['texte'], $m->message);
                if ($valeurs === null) {
                    $maj($m->id, 'erreur', 'Message écrit avec un ancien texte : à envoyer à la main.', 3);

                    continue;
                }
                $modele = ['name' => $t['nom'], 'language' => ['code' => 'fr']];
                if ($valeurs) {
                    $modele['components'] = [['type' => 'body', 'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => $v], $valeurs)]];
                }
                $r = $this->appel($cfg, $cfg['phone_number_id'].'/messages', ['messaging_product' => 'whatsapp', 'to' => $m->telephone, 'type' => 'template', 'template' => $modele]);
                if ($r['ok']) {
                    $maj($m->id, 'envoye', null, $m->tentatives + 1);
                    $bilan['envoyes']++;
                } elseif ($r['incertain']) {
                    $maj($m->id, 'erreur', 'Réponse de Meta perdue : vérifiez si le client a reçu le message avant de renvoyer.', 3);
                } elseif (in_array($r['code'], self::ERREURS_COMPTE, true)) {
                    $bilan['erreur'] = $r['erreur'];
                    break;
                } else {
                    $maj($m->id, 'erreur', $r['erreur'], $m->tentatives + 1);
                }
            }
            $bilan['restants'] = $file()->count();
            FileMessages::masquerMotDePasse();
        } finally {
            DB::scalar("SELECT RELEASE_LOCK('".self::VERROU."')");
        }

        return $bilan;
    }
}
