<?php

namespace App\Services\Meta;

use App\Services\WhatsApp\Reglages;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * 💬 Page Facebook et compte Instagram de Queen Park par l'API Graph de Meta : réponses aux messages (Messenger, Instagram)
 * et aux commentaires. Réglages chiffrés sur le serveur (fichier « meta »), jamais dans la base ni sur GitHub.
 */
class Graph
{
    public const VERSION = 'v23.0';

    /** Longueur maximale d'un message : 2000 caractères sur Messenger, 1000 sur Instagram */
    public const LONGUEUR = ['facebook' => 2000, 'instagram' => 1000];

    public static function reglages(): array
    {
        return Reglages::lire('meta', ['page_id' => '', 'instagram_id' => '', 'page_token' => '', 'app_secret' => '',
            'verify_token' => '', 'cle_ia' => '', 'actif' => false]);
    }

    public static function enregistrer(array $c): bool
    {
        return Reglages::ecrire('meta', $c);
    }

    /** Page, jeton et secret présents : on peut recevoir et répondre. */
    public static function pret(array $c): bool
    {
        return $c['page_id'] !== '' && $c['page_token'] !== '' && $c['app_secret'] !== '';
    }

    /** Appel à Meta. Retour : ok, data, code, erreur. */
    public function appel(string $chemin, ?array $corps = null, ?array $c = null): array
    {
        $c ??= self::reglages();
        $http = Http::withToken($c['page_token'])->acceptJson()->connectTimeout(8)->timeout(20);
        // Page suivante d'une liste : Meta donne l'adresse complète
        $url = str_starts_with($chemin, 'https://graph.facebook.com/') ? $chemin : 'https://graph.facebook.com/'.self::VERSION.'/'.ltrim($chemin, '/');
        try {
            $rep = $corps === null ? $http->get($url) : $http->post($url, $corps);
        } catch (ConnectionException) {
            return ['ok' => false, 'data' => [], 'code' => 0, 'erreur' => 'Connexion à Meta impossible.'];
        }
        $data = $rep->json() ?: [];
        $e = $data['error'] ?? [];
        $texte = trim(($e['error_user_msg'] ?? '') ?: ($e['message'] ?? 'Réponse HTTP '.$rep->status()));

        return ['ok' => $rep->successful(), 'data' => $data, 'code' => (int) ($e['code'] ?? 0),
            'erreur' => $rep->successful() ? '' : $texte.(isset($e['code']) ? " (code {$e['code']})" : '')];
    }

    /** Message privé à une personne (PSID Messenger ou IGSID Instagram), en réponse à son message. */
    public function envoyer(string $canal, string $idClient, string $texte): array
    {
        return $this->appel(self::reglages()['page_id'].'/messages', [
            'recipient' => ['id' => $idClient],
            'messaging_type' => 'RESPONSE',
            'message' => ['text' => self::couper($texte, $canal)],
        ]);
    }

    /** Message privé à l'auteur d'un commentaire (« réponse privée »). */
    public function reponsePrivee(string $canal, string $idCommentaire, string $texte): array
    {
        return $this->appel(self::reglages()['page_id'].'/messages', [
            'recipient' => ['comment_id' => $idCommentaire],
            'message' => ['text' => self::couper($texte, $canal)],
        ]);
    }

    /** Réponse publique sous un commentaire. */
    public function repondreCommentaire(string $canal, string $idCommentaire, string $texte): array
    {
        return $canal === 'instagram'
            ? $this->appel($idCommentaire.'/replies', ['message' => self::couper($texte, $canal)])
            : $this->appel($idCommentaire.'/comments', ['message' => self::couper($texte, $canal)]);
    }

    /** Nom affiché de la personne (ou null si Meta ne le donne pas). */
    public function nom(string $canal, string $idClient): ?string
    {
        $r = $this->appel($idClient.'?fields='.($canal === 'instagram' ? 'name,username' : 'first_name,last_name'));
        if (! $r['ok']) {
            return null;
        }
        $d = $r['data'];
        $nom = $canal === 'instagram' ? ($d['name'] ?? '') ?: ($d['username'] ?? '') : trim(($d['first_name'] ?? '').' '.($d['last_name'] ?? ''));

        return $nom !== '' ? mb_substr($nom, 0, 150) : null;
    }

    public static function couper(string $texte, string $canal): string
    {
        $max = self::LONGUEUR[$canal] ?? 1000;

        return mb_strlen($texte) <= $max ? $texte : rtrim(mb_substr($texte, 0, $max - 1)).'…';
    }
}
