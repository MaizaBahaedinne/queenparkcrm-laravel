<?php

namespace App\Http\Middleware;

use App\Services\Impression\ImpressionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API du PC d'impression : « Authorization: Bearer <clé du poste> ». La clé ne donne accès qu'à la file d'impression.
 * Chaque appel note que le PC est en ligne (heure, adresse IP, version du script).
 */
class AuthentifierPosteImpression
{
    public function handle(Request $request, Closure $next): Response
    {
        $poste = ImpressionService::posteDuJeton($request->bearerToken());
        if (! $poste) {
            return response()->json(['message' => 'Clé du poste invalide ou désactivée.'], 401);
        }
        $poste->forceFill([
            'vu_le' => now(),
            'ip' => $request->ip(),
            'version' => substr((string) $request->header('X-Version-Script', $poste->version), 0, 30) ?: null,
        ])->save();
        $request->attributes->set('poste', $poste);

        return $next($request);
    }
}
