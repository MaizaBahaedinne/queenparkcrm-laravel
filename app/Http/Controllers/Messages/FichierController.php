<?php

namespace App\Http\Controllers\Messages;

use App\Http\Controllers\Controller;
use App\Models\FichierMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Photo ou vidéo envoyée par un client (ancien fichier_message.php) :
 * affichage (la vidéo peut être avancée : réponse par morceaux), ?apercu=1 petite image, ?dl=1 téléchargement de l'original.
 */
class FichierController extends Controller
{
    public function __invoke(Request $request, FichierMessage $fichier)
    {
        abort_unless($fichier->statut === 'lie', 404);
        $apercu = $request->boolean('apercu') && $fichier->apercu;
        $nom = basename((string) ($apercu ? $fichier->apercu : $fichier->fichier));
        $disque = Storage::disk('messages_clients');
        abort_unless($nom !== '' && $disque->exists($nom), 404);
        $chemin = $disque->path($nom);

        if ($request->boolean('dl')) {
            return response()->download($chemin, $fichier->nom_original ?: $nom, ['X-Content-Type-Options' => 'nosniff']);
        }

        // Seulement des types image / vidéo : un fichier ne doit jamais s'ouvrir comme une page.
        $mime = $apercu ? 'image/jpeg' : (preg_match('#^(image|video)/[a-z0-9.+-]+$#i', (string) $fichier->mime) && ! str_contains($fichier->mime, 'svg') ? $fichier->mime : 'application/octet-stream');

        return response()->file($chemin, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
