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
 *  - GET  /api/impression/a-imprimer          → fiches à imprimer (prises par ce PC), chacune avec un lien signé
 *  - POST /api/impression/{impression}/resultat → { ok: true } ou { ok: false, erreur: "…" }
 * La fiche elle-même s'ouvre par le lien signé (Edge en mode sans fenêtre ne peut pas envoyer la clé).
 */
class ApiController extends Controller
{
    public function aImprimer(Request $request, ImpressionService $impressions): JsonResponse
    {
        $poste = $this->poste($request);

        return response()->json([
            'poste' => $poste->nom,
            'fiches' => $impressions->prendre($poste)->map(fn (Impression $i) => $impressions->pourPoste($i))->values(),
        ]);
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
    public function fiche(Impression $impression)
    {
        abort_unless($impression->etat === 'en_cours', 410, 'Cette fiche n\'est plus à imprimer.');

        return FicheController::vue($impression->reservation()->with('salle')->firstOrFail(), pourPoste: true);
    }

    private function poste(Request $request): ImpressionPoste
    {
        return $request->attributes->get('poste');
    }
}
