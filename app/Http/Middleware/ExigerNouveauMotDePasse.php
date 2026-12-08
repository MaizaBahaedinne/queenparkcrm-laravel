<?php

namespace App\Http\Middleware;

use App\Models\CompteClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace client : tant que le mot de passe provisoire n'est pas changé, seule la page
 * « Mot de passe » est accessible. Un compte désactivé est déconnecté.
 */
class ExigerNouveauMotDePasse
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var CompteClient|null $compte */
        $compte = Auth::guard('client')->user();

        if ($compte && ! $compte->actif) {
            Auth::guard('client')->logout();
            $request->session()->invalidate();

            return redirect()->route('client.connexion');
        }

        if ($compte && $compte->doit_changer && ! $request->routeIs('client.mot-de-passe')) {
            return redirect()->route('client.mot-de-passe');
        }

        return $next($request);
    }
}
