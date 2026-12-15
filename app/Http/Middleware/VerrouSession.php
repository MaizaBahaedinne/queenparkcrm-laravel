<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 🔒 Session verrouillée (PC resté 2 min sans activité, voir resources/js/verrou-session.js).
 * Tant qu'elle est verrouillée : aucune action acceptée (423), une page ouverte montre seulement l'écran de verrouillage.
 * Sans mot de passe dans le délai : déconnexion, y compris du « se souvenir de moi ».
 */
class VerrouSession
{
    public const CLE = 'verrouille_a';

    public const CONNECTE_A = 'connecte_a';

    /** Marge pour le décalage entre l'horloge du PC et celle du serveur. */
    public const MARGE = 5;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || ! Auth::guard('web')->check()) {
            return $next($request);
        }
        $verrou = $request->session()->get(self::CLE);
        if ($verrou === null || $request->routeIs('session.deverrouiller', 'session.verrouiller', 'deconnexion')) {
            if ($verrou !== null && self::expire((int) $verrou)) {
                return self::deconnecter($request);
            }

            return $next($request);
        }
        if (self::expire((int) $verrou)) {
            return self::deconnecter($request);
        }
        if ($request->isMethod('GET') && ! $request->expectsJson() && ! $request->hasHeader('X-Livewire')) {
            return response()->view('session.verrouillee', ['reste' => self::reste((int) $verrou)], 423);
        }

        return response()->json(['message' => 'Session verrouillée : retapez votre mot de passe.'], 423);
    }

    public static function reste(int $verrou): int
    {
        return max(0, (int) config('queenpark.verrou.delai') - (now()->timestamp - $verrou));
    }

    private static function expire(int $verrou): bool
    {
        return now()->timestamp - $verrou > (int) config('queenpark.verrou.delai') + self::MARGE;
    }

    public static function deconnecter(Request $request): Response
    {
        Auth::guard('web')->logout(); // oublie aussi le cookie « se souvenir de moi »
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson() || $request->hasHeader('X-Livewire') || ! $request->isMethod('GET')
            ? response()->json(['message' => 'Session fermée.', 'lien' => route('connexion')], 401)
            : redirect()->route('connexion');
    }
}
