<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\RegleMetier;
use App\Http\Controllers\Controller;
use App\Models\CompteClient;
use App\Models\FichierMessage;
use App\Services\Messages\EnvoiFichiers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Espace client : envoi d'une photo / vidéo en morceaux (ancien televerser.php, réponses JSON),
 * et affichage des fichiers de SA discussion (ancien espace_client/fichier.php).
 *   action=debut   (nom, taille, duree)      → { ok, jeton, morceau }
 *   action=morceau (jeton, debut, morceau)   → { ok, recu }
 *   action=fin     (jeton)                   → { ok, id, type, duree }
 */
class FichiersController extends Controller
{
    private function idReservation(): int
    {
        /** @var CompteClient $compte */
        $compte = Auth::guard('client')->user();

        return (int) $compte->id_reservation;
    }

    public function televerser(Request $request, EnvoiFichiers $envoi): JsonResponse
    {
        $id = $this->idReservation();
        try {
            return match ((string) $request->input('action')) {
                'debut' => (function () use ($request, $envoi, $id) {
                    [$jeton, $morceau] = $envoi->debut($id, (string) $request->input('nom'), (int) $request->input('taille'),
                        $request->filled('duree') ? (float) $request->input('duree') : null);

                    return response()->json(['ok' => true, 'jeton' => $jeton, 'morceau' => $morceau]);
                })(),
                'morceau' => (function () use ($request, $envoi, $id) {
                    $fichier = $request->file('morceau');
                    if (! $fichier || ! $fichier->isValid()) {
                        return response()->json(['ok' => false, 'erreur' => 'Morceau non reçu, nouvel essai…', 'reessayer' => true]);
                    }

                    return response()->json(['ok' => true, 'recu' => $envoi->morceau($id, (string) $request->input('jeton'), (int) $request->input('debut', -1), $fichier)]);
                })(),
                'fin' => (function () use ($request, $envoi, $id) {
                    $f = $envoi->fin($id, (string) $request->input('jeton'));

                    return response()->json(['ok' => true, 'id' => $f->id, 'type' => $f->type, 'duree' => $f->duree]);
                })(),
                default => response()->json(['ok' => false, 'erreur' => 'Action inconnue.'], 400),
            };
        } catch (RegleMetier $e) {
            return response()->json(['ok' => false, 'erreur' => $e->getMessage()]);
        }
    }

    /** ?apercu=1 petite image ; ?dl=1 téléchargement de l'original. Jamais le fichier d'un autre contrat. */
    public function voir(Request $request, FichierMessage $fichier)
    {
        abort_unless($fichier->statut === 'lie' && (int) $fichier->id_reservation === $this->idReservation(), 404);
        $apercu = $request->boolean('apercu') && $fichier->apercu;
        $nom = basename((string) ($apercu ? $fichier->apercu : $fichier->fichier));
        $disque = Storage::disk('messages_clients');
        abort_unless($nom !== '' && $disque->exists($nom), 404);
        if ($request->boolean('dl')) {
            return response()->download($disque->path($nom), $fichier->nom_original ?: $nom, ['X-Content-Type-Options' => 'nosniff']);
        }
        $mime = $apercu ? 'image/jpeg' : (preg_match('#^(image|video)/[a-z0-9.+-]+$#i', (string) $fichier->mime) && ! str_contains($fichier->mime, 'svg') ? $fichier->mime : 'application/octet-stream');

        return response()->file($disque->path($nom), ['Content-Type' => $mime, 'Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }
}
