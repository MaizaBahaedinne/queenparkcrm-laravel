<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\EspaceClient;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Accès direct à l'espace client, sans rien taper : lien (ou QR code imprimé sur le contrat) propre à un numéro.
 * La clé du lien dépend du code d'accès : un « Nouveau code » donné par l'équipe rend l'ancien lien inutilisable.
 */
class AccesDirectController extends Controller
{
    public function __invoke(Request $request, string $telephone, string $cle, ContratsClient $contrats)
    {
        $compte = EspaceClient::firstWhere('telephone', $telephone);
        // pas de blocage du compte sur un lien périmé (ancien QR après un nouveau code) : la clé ne se devine pas
        if (! $compte || ! $compte->verifierCleAcces($cle) || ! $contrats->existe($telephone)) {

            return redirect()->route('client.connexion')->with('acces_direct', "Ce lien d'accès n'est plus valable. Connectez-vous avec votre numéro et votre code d'accès.");
        }
        if ($compte->estBloque()) {
            return redirect()->route('client.connexion')->with('acces_direct', 'Trop de tentatives sur ce numéro. Réessayez dans quelques minutes, ou contactez Queen Park.');
        }

        $compte->enregistrerConnexion('lien');
        Auth::guard('client')->login($compte);
        $request->session()->regenerate();

        return redirect()->route('client.accueil');
    }
}
