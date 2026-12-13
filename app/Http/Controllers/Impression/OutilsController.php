<?php

namespace App\Http\Controllers\Impression;

use App\Http\Controllers\Controller;

/** Scripts Windows du PC d'impression (resources/impression-windows), à télécharger depuis l'Administration. */
class OutilsController extends Controller
{
    public const FICHIERS = ['installer.ps1', 'imprimer.ps1', 'desinstaller.ps1'];

    public function __invoke(string $fichier)
    {
        abort_unless(in_array($fichier, self::FICHIERS, true), 404);

        return response()->download(resource_path('impression-windows/'.$fichier), $fichier, ['Content-Type' => 'text/plain; charset=us-ascii']);
    }
}
