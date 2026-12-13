<?php

namespace App\Http\Controllers\PreReservations;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Petite fiche (A5) d'une pré-réservation, à imprimer et à garder à l'accueil : client, service, date, prix convenu,
 * date limite de paiement. Tous les services. ?imprimer=1 lance l'impression à l'ouverture.
 */
class FicheController extends Controller
{
    public function __invoke(Request $request, Reservation $reservation)
    {
        $r = $reservation->load('salle');
        abort_unless(self::peutVoir(Auth::user(), $r), 403);
        abort_unless($r->estPreContrat(), 404, "Ce n'est pas une pré-réservation.");
        $details = $r->type_service === 'salle' ? [] : (json_decode((string) $r->options_choisies, true) ?: []);

        return view('pre-reservations.fiche', [
            'r' => $r,
            'details' => is_array($details) ? $details : [],
            'imprimer' => $request->boolean('imprimer'),
            'societe' => config('queenpark.societe'),
        ]);
    }

    public static function peutVoir(Utilisateur $u, Reservation $r): bool
    {
        return $r->type_service === 'salle'
            ? $u->peutVoir('pre_reservation') || $u->peutVoir('salle')
            : $u->peutVoir($r->type_service);
    }
}
