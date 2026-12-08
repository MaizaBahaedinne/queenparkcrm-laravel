<?php

namespace App\Http\Controllers\Salaires;

use App\Http\Controllers\Controller;
use App\Models\Serveur;

/** Reçu d'avance sur salaire, format ticket, à faire signer par le salarié (ancien imprimerRecu de comptabilite.php). */
class RecuAvanceController extends Controller
{
    public function __invoke(Serveur $serveur)
    {
        abort_unless($serveur->estPersonnelMensuel(), 404);
        if ((float) $serveur->avance <= 0) {
            return redirect()->route('salaires')->with('erreur', "Aucune avance n'est enregistrée ce mois-ci pour « {$serveur->nom} » : pas de reçu à imprimer.");
        }

        return view('salaires.recu', [
            'e' => $serveur,
            'reste' => round((float) $serveur->salaire - (float) $serveur->avance, 3),
            'societe' => config('queenpark.societe'),
        ]);
    }
}
