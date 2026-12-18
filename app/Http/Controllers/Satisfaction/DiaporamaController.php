<?php

namespace App\Http\Controllers\Satisfaction;

use App\Http\Controllers\Controller;
use App\Services\Satisfaction\Diaporama;

/**
 * 📺 Écran TV (bureaux, salle) : présentation des salles et des services, et avis des mariés, en boucle toute la journée.
 * Les avis sont ceux choisis sur la page Satisfaction (« Montrer sur l'écran »).
 */
class DiaporamaController extends Controller
{
    public function __invoke(Diaporama $diaporama)
    {
        return view('satisfaction.diaporama', ['scenes' => $diaporama->scenes()]);
    }
}
