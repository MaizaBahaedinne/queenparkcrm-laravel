<?php

namespace App\Http\Middleware;

use App\Models\EspaceClient;
use App\Models\Utilisateur;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * 📱 Démo de l'espace client pendant la remise du contrat : l'écran tourné vers le client montre, dans un cadre
 * d'iPhone, les vraies pages de l'espace du client. Cette requête est servie comme si le client était connecté,
 * sans le connecter (rien n'est gardé dans la session), et la base refuse toute écriture le temps de la requête.
 *
 * Conditions : l'employé connecté a ouvert l'écran client de ce contrat (cache, 3 h),
 * il a accès aux salles, et la page est chargée dans le cadre (?demo=1) ou par ses mises à jour Livewire.
 * Un employé qui ouvre /espace-client normalement n'est pas concerné.
 */
class DemoEspaceClient
{
    /** Clé du cache (par employé) : pas la session, que la checklist et l'écran client écrivent en même temps. */
    public static function cle(int $idUtilisateur): string
    {
        return "demo-espace-client:{$idUtilisateur}";
    }

    /** L'écran client ouvre la démo de l'espace de ce compte, pour ce contrat, pendant 3 h. */
    public static function ouvrir(Utilisateur $u, EspaceClient $compte, int $idContrat): void
    {
        Cache::put(self::cle($u->id), ['compte' => $compte->id, 'contrat' => $idContrat], now()->addHours(3));
    }

    public function handle(Request $request, Closure $next): Response
    {
        $u = Auth::guard('web')->user();
        $demo = $u instanceof Utilisateur ? Cache::get(self::cle($u->id)) : null;
        if (! is_array($demo) || Auth::guard('client')->check()
            || ! $u instanceof Utilisateur || ! $u->peutVoirUne(['salle', 'revenu']) || ! $this->depuisLeCadre($request)) {
            return $next($request);
        }
        $compte = EspaceClient::find($demo['compte'] ?? 0);
        if (! $compte || ! $compte->contrats()->contains('id', $demo['contrat'] ?? 0)) {
            return $next($request);
        }

        Auth::guard('client')->setUser($compte);
        $request->session()->put(EspaceClient::SESSION_CONTRAT, (int) $demo['contrat']);
        app()->instance('qp.demo-espace-client', true);

        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return $next($request);
        }
        DB::statement('SET SESSION TRANSACTION READ ONLY');
        try {
            return $next($request);
        } finally {
            DB::statement('SET SESSION TRANSACTION READ WRITE');
        }
    }

    /** La requête vient-elle d'une page de démo (affichée dans le cadre de l'écran client) ? */
    public static function actif(): bool
    {
        return app()->bound('qp.demo-espace-client');
    }

    private function depuisLeCadre(Request $request): bool
    {
        if ($request->query('demo') === '1') {
            // jamais en navigation directe (onglet du navigateur) : seulement dans le cadre du téléphone
            return $request->header('Sec-Fetch-Dest') !== 'document';
        }
        $origine = (string) $request->header('referer');

        return $request->hasHeader('X-Livewire') && str_contains($origine, 'demo=1') && str_starts_with($origine, url('/espace-client'));
    }
}
