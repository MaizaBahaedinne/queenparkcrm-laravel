<?php

namespace App\Http\Middleware;

use App\Models\EspaceClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace client : le compte doit avoir un mot de passe et au moins un contrat ouvert
 * (l'équipe peut fermer l'espace d'un contrat) ; sinon le client est déconnecté.
 */
class ExigerNouveauMotDePasse
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var EspaceClient|null $compte */
        $compte = Auth::guard('client')->user();

        if ($compte && (! $compte->aUnMotDePasse() || $compte->contrats()->isEmpty())) {
            Auth::guard('client')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('client.connexion');
        }

        return $next($request);
    }
}
