<?php

namespace App\Services\Activite;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

use function Illuminate\Support\defer;

/**
 * 📱 Notifications push sur le téléphone (Web Push, application installée ou navigateur).
 * Clés VAPID dans .env (QP_PUSH_PUBLIQUE, QP_PUSH_PRIVEE) : php artisan queenpark:cles-push les crée.
 * L'envoi part après la réponse à l'utilisateur : il n'attend pas les serveurs de Google / Apple / Mozilla.
 */
class Push
{
    /** Client HTTP remplaçable dans les tests (aucun appel réseau). */
    public const CLIENT_HTTP = 'queenpark.push.client';

    /** @var list<string> */
    private array $erreurs = [];

    public static function actif(): bool
    {
        return filled(config('queenpark.push.publique')) && filled(config('queenpark.push.privee'));
    }

    /**
     * @param  list<int>  $idsUtilisateurs
     * @param  array{titre: string, texte: ?string, lien: ?string, tag: string}  $message
     */
    public function envoyer(array $idsUtilisateurs, array $message): void
    {
        if (! self::actif() || ! $idsUtilisateurs) {
            return;
        }
        defer(fn () => $this->envoyerMaintenant($idsUtilisateurs, $message));
    }

    /**
     * @param  list<int>  $idsUtilisateurs
     * @param  array<string, mixed>  $message
     * @return int nombre de téléphones atteints
     */
    public function envoyerMaintenant(array $idsUtilisateurs, array $message): int
    {
        $this->erreurs = [];
        $abonnements = DB::table('push_abonnements')->whereIn('id_utilisateur', $idsUtilisateurs)->get();
        if ($abonnements->isEmpty() || ! self::actif()) {
            return 0;
        }
        try {
            $webPush = new WebPush(['VAPID' => [
                'subject' => self::sujet(),
                'publicKey' => config('queenpark.push.publique'),
                'privateKey' => config('queenpark.push.privee'),
            ]], ['TTL' => 86400, 'urgency' => 'normal'], app()->bound(self::CLIENT_HTTP) ? app(self::CLIENT_HTTP) : new Client(['timeout' => 10]));
            $contenu = json_encode($message, JSON_UNESCAPED_UNICODE);
            foreach ($abonnements as $a) {
                $webPush->queueNotification(Subscription::create([
                    'endpoint' => $a->endpoint, 'publicKey' => $a->p256dh, 'authToken' => $a->auth, 'contentEncoding' => 'aes128gcm',
                ]), $contenu);
            }
            $ok = 0;
            foreach ($webPush->flush() as $rapport) {
                if ($rapport->isSuccess()) {
                    $ok++;
                } else {
                    $code = $rapport->getResponse()?->getStatusCode();
                    $this->erreurs[] = parse_url($rapport->getEndpoint(), PHP_URL_HOST).' : '.($code ? "HTTP $code · " : '').mb_substr($rapport->getReason(), 0, 300);
                    if ($rapport->isSubscriptionExpired()) {
                        // téléphone désabonné ou application désinstallée : on l'oublie
                        DB::table('push_abonnements')->where('cle', hash('sha256', $rapport->getEndpoint()))->delete();
                    }
                }
            }

            return $ok;
        } catch (Throwable $e) {
            report($e);
            $this->erreurs[] = class_basename($e).' : '.mb_substr($e->getMessage(), 0, 300);

            return 0;
        }
    }

    /** @return list<string> raisons des échecs du dernier envoi (affichées pour l'essai) */
    public function erreurs(): array
    {
        return $this->erreurs;
    }

    /** Contact donné à Google / Apple / Mozilla : « mailto: » ou adresse https (Apple refuse http et localhost). */
    public static function sujet(): string
    {
        $sujet = (string) config('queenpark.push.sujet');

        return str_starts_with($sujet, 'mailto:') || (str_starts_with($sujet, 'https://') && ! str_contains($sujet, 'localhost'))
            ? $sujet : 'https://queenpark.tn';
    }

    /** @param  array{endpoint?: mixed, keys?: array{p256dh?: mixed, auth?: mixed}}  $abonnement */
    public static function abonner(int $idUtilisateur, array $abonnement, ?string $appareil): bool
    {
        $endpoint = (string) ($abonnement['endpoint'] ?? '');
        $p256dh = (string) ($abonnement['keys']['p256dh'] ?? '');
        $auth = (string) ($abonnement['keys']['auth'] ?? '');
        if (! str_starts_with($endpoint, 'https://') || strlen($endpoint) > 2000 || $p256dh === '' || $auth === '' || strlen($p256dh) > 255 || strlen($auth) > 255) {
            return false;
        }
        DB::table('push_abonnements')->updateOrInsert(['cle' => hash('sha256', $endpoint)], [
            'id_utilisateur' => $idUtilisateur, 'endpoint' => $endpoint, 'p256dh' => $p256dh, 'auth' => $auth,
            'appareil' => $appareil === null ? null : mb_substr($appareil, 0, 255), 'cree_le' => now(),
        ]);

        return true;
    }
}
