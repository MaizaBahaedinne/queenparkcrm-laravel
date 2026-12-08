<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use App\Support\Modules;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Page d'accueil du personnel : chacun est envoyé vers son écran.
 *  - serveur              → ses soirées (espace serveur)
 *  - compte partenaire    → le planning de son service
 *  - permission dashboard → tableau de bord
 *  - sinon                → le premier module autorisé, ou « aucun accès »
 */
class AccueilController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $request->user();

        if ($utilisateur->estServeur()) {
            return redirect()->route('serveur.accueil');
        }
        if ($utilisateur->estPartenaire()) {
            // Son planning (limousine, troupe, artiste ou photographe), migré dans la nouvelle version.
            foreach (Permissions::SERVICES_PARTENAIRES as $service) {
                if ($utilisateur->peutVoir($service)) {
                    return redirect()->route($service);
                }
            }

            return redirect()->route('module', 'espace_partenaire');
        }

        $premier = array_key_first(Modules::visibles($utilisateur));

        return $premier
            ? redirect()->to(Modules::url($premier))
            : redirect()->route('aucun-acces');
    }
}
