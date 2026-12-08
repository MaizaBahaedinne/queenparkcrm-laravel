<?php

namespace App\Http\Middleware;

use App\Models\Utilisateur;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * 👁️ Compte en lecture seule (type marqué « lecture_seule ») : pendant sa requête, la base refuse toute écriture
 * (SET SESSION TRANSACTION READ ONLY). Une écriture tentée devient « 403 : lecture seule » (bootstrap/app.php).
 * Restent permis : se déconnecter, et son propre profil (nom, photo, mot de passe) dans la barre du haut.
 */
class LectureSeule
{
    public const ERREUR_MYSQL = 1792; // « Cannot execute statement in a READ ONLY transaction »

    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if (! $u instanceof Utilisateur || ! $u->estLectureSeule() || $this->permis($request)
            || ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return $next($request);
        }

        DB::statement('SET SESSION TRANSACTION READ ONLY');
        try {
            return $next($request);
        } finally {
            DB::statement('SET SESSION TRANSACTION READ WRITE');
        }
    }

    private function permis(Request $request): bool
    {
        if ($request->routeIs('deconnexion')) {
            return true;
        }
        // Requête Livewire qui ne touche que le menu du compte (profil, mot de passe)
        $composants = $request->input('components');
        if (is_array($composants) && $composants) {
            foreach ($composants as $c) {
                $nom = json_decode((string) ($c['snapshot'] ?? ''), true)['memo']['name'] ?? null;
                if ($nom !== 'barre.profil') {
                    return false;
                }
            }

            return true;
        }

        return false;
    }
}
