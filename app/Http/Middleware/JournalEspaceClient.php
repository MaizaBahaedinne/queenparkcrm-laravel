<?php

namespace App\Http\Middleware;

use App\Services\EspaceClient\Journal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** 📊 Note chaque page de l'espace client ouverte (et chaque document téléchargé) pour les statistiques d'usage. */
class JournalEspaceClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);
        if (! $request->isMethod('GET') || $reponse->getStatusCode() !== 200) {
            return $reponse;
        }
        $route = (string) $request->route()?->getName();
        $contrat = $request->route('contrat');
        $idContrat = is_object($contrat) ? (int) $contrat->getKey() : (is_numeric($contrat) ? (int) $contrat : null);
        $page = substr($route, strlen('client.'));
        match (true) {
            isset(Journal::PAGES[$page]) => Journal::page($page, $idContrat),
            $route === 'client.document' => Journal::action('document', (string) $request->route('document'), self::id($request->route('reservation'))),
            $route === 'client.soiree.decharge' => Journal::action('document', 'décharge'),
            default => null,
        };

        return $reponse;
    }

    private static function id(mixed $v): ?int
    {
        return is_object($v) ? (int) $v->getKey() : (is_numeric($v) ? (int) $v : null);
    }
}
