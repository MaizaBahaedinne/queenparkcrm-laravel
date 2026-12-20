<?php

namespace App\Http\Controllers\Meta;

use App\Http\Controllers\Controller;
use App\Services\Meta\Graph;
use App\Services\Meta\Recepteur;
use App\Services\Meta\Traitement;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * 💬 Webhook Meta (page Facebook et compte Instagram) : GET pour la vérification de l'abonnement,
 * POST pour les messages et commentaires. On répond tout de suite à Meta, puis l'IA répond après un court délai
 * (le temps que le client finisse d'écrire : plusieurs messages de suite ne reçoivent qu'une réponse).
 */
class WebhookController extends Controller
{
    /** Secondes d'attente avant de répondre (0 dans les tests) */
    public static int $attente = 8;

    public function verifier(Request $request): Response
    {
        $c = Graph::reglages();
        $ok = $request->query('hub_mode') === 'subscribe' && $c['verify_token'] !== ''
            && hash_equals($c['verify_token'], (string) $request->query('hub_verify_token'));

        return $ok ? response((string) $request->query('hub_challenge'), 200) : response('Refusé', 403);
    }

    public function recevoir(Request $request, Recepteur $recepteur): Response
    {
        $c = Graph::reglages();
        if (! Recepteur::signatureValide($request->getContent(), $request->header('X-Hub-Signature-256'), $c['app_secret'])) {
            return response('Signature invalide', 403);
        }
        $ids = $recepteur->enregistrer((array) $request->json()->all());
        if ($ids) {
            dispatch(function () use ($ids) {
                sleep(self::$attente);
                app(Traitement::class)->traiter($ids);
            })->afterResponse();
        }

        return response('EVENT_RECEIVED', 200);
    }
}
