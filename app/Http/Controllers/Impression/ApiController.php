<?php

namespace App\Http\Controllers\Impression;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PreReservations\FicheController;
use App\Models\Impression;
use App\Models\ImpressionPoste;
use App\Services\Impression\ImpressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 🖨️ API du PC d'impression (script de la tâche planifiée Windows).
 *  - GET  /api/impression/a-imprimer?imprimante=ok → fiches à imprimer (prises par ce PC), chacune avec un lien signé.
 *    imprimante=hors_ligne|introuvable|erreur : le PC signale son imprimante, ne prend rien (les fiches attendent).
 *  - POST /api/impression/{impression}/resultat → { ok: true } ou { ok: false, erreur: "…" }
 * La fiche elle-même s'ouvre par le lien signé (Chrome en mode sans fenêtre ne peut pas envoyer la clé).
 */
class ApiController extends Controller
{
    public function aImprimer(Request $request, ImpressionService $impressions): JsonResponse
    {
        $poste = $this->poste($request);
        $etat = (string) $request->query('imprimante', 'ok');
        $etat = array_key_exists($etat, ImpressionPoste::ETATS_IMPRIMANTE) ? $etat : 'erreur';
        $poste->forceFill(['etat_imprimante' => $etat])->save();
        $fiches = $etat === 'ok' ? $impressions->prendre($poste)->map(fn (Impression $i) => $impressions->pourPoste($i, $poste))->values() : [];

        return response()->json(['poste' => $poste->nom, 'papier' => $poste->papier, 'fiches' => $fiches]);
    }

    public function resultat(Request $request, Impression $impression, ImpressionService $impressions): JsonResponse
    {
        $poste = $this->poste($request);
        $d = $request->validate(['ok' => ['required', 'boolean'], 'erreur' => ['nullable', 'string', 'max:2000']]);
        abort_unless($impression->etat === 'en_cours' && $impression->poste_id === $poste->id, 409, "Cette fiche n'est pas en cours d'impression sur ce poste.");
        $impressions->resultat($impression, $poste, (bool) $d['ok'], $d['erreur'] ?? null);

        return response()->json(['etat' => $impression->etat]);
    }

    /** Lien signé, valable quelques minutes, et seulement tant que la fiche est en cours d'impression. */
    public function fiche(Request $request, Impression $impression)
    {
        abort_unless($impression->etat === 'en_cours', 410, 'Cette fiche n\'est plus à imprimer.');

        $r = $impression->test ? Impression::reservationDeTest($impression->demandee_par) : $impression->reservation()->with('salle')->firstOrFail();

        return FicheController::vue($r, pourPoste: true, papier: $request->query('papier') === 'A7' ? 'A7' : 'A4', test: $impression->test);
    }

    private function poste(Request $request): ImpressionPoste
    {
        return $request->attributes->get('poste');
    }
}
