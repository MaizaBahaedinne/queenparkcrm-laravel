<?php

namespace App\Http\Controllers\Apporteur;

use App\Http\Controllers\Controller;
use App\Models\PartenaireApporteur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Accès direct à l'espace partenaire, sans rien taper : lien envoyé par l'équipe (WhatsApp).
 * La clé dépend du code d'accès : un « Nouveau code » rend l'ancien lien inutilisable.
 */
class AccesDirectController extends Controller
{
    public function __invoke(Request $request, string $telephone, string $cle)
    {
        $p = PartenaireApporteur::firstWhere('telephone', $telephone);
        if (! $p || ! $p->actif || ! $p->verifierCleAcces($cle)) {
            return redirect()->route('apporteur.connexion')->with('acces_direct', "Ce lien d'accès n'est plus valable. Connectez-vous avec votre numéro et votre code d'accès.");
        }
        if ($p->estBloque()) {
            return redirect()->route('apporteur.connexion')->with('acces_direct', 'Trop de tentatives sur ce numéro. Réessayez dans quelques minutes, ou contactez Queen Park.');
        }

        $p->enregistrerConnexion();
        Auth::guard('apporteur')->login($p);
        $request->session()->regenerate();

        return redirect()->route('apporteur.accueil');
    }
}
