<?php

namespace App\Http\Controllers\Satisfaction;

use App\Http\Controllers\Controller;
use App\Services\Satisfaction\SatisfactionService;

/**
 * Écran TV (ancien diaporama.php) : en plein écran dans la salle, les photos et avis des mariés que
 * l'administration a choisi de montrer (page Satisfaction → « Montrer sur l'écran »).
 */
class DiaporamaController extends Controller
{
    public function __invoke(SatisfactionService $service)
    {
        return view('satisfaction.diaporama', ['evaluations' => $service->diaporamaListe()]);
    }
}
