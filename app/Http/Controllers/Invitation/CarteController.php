<?php

namespace App\Http\Controllers\Invitation;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\EspaceClient\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Page publique de la carte d'invitation : /invitation/{jeton}?invite=Prénom */
class CarteController extends Controller
{
    public function __invoke(Request $request, string $jeton)
    {
        $invitation = Invitation::with('reservation.salle')->where('jeton', $jeton)->first();
        abort_unless($invitation && $invitation->visible(), 404);

        // Une vue par visiteur et par jour (pas à chaque rechargement)
        $cle = 'invitation_vue_'.$invitation->id;
        if (! $request->cookie($cle)) {
            $invitation->increment('vues');
            Journal::carteOuverte((int) $invitation->id_reservation, trim((string) $request->query('invite')) !== '');
            cookie()->queue($cle, '1', 60 * 24);
        }

        return response()->view('invitation.carte', [
            'invitation' => $invitation,
            'carte' => $invitation->carte(),
            'invite' => Str::limit(trim((string) $request->query('invite')), 60, ''),
            'societe' => config('queenpark.societe'),
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
