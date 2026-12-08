<?php

namespace App\Http\Controllers\Satisfaction;

use App\Http\Controllers\Controller;
use App\Models\Satisfaction;
use App\Services\Satisfaction\SatisfactionService;
use Illuminate\Support\Facades\Gate;

/** Photo d'une évaluation de fin de soirée (stockée en fichier ou en base64 dans l'ancienne table). */
class PhotoController extends Controller
{
    public function __invoke(Satisfaction $satisfaction, SatisfactionService $service)
    {
        // Page Satisfaction, ou fiche du contrat (bloc « Jour J »)
        abort_unless(Gate::any(['satisfaction', 'salle']), 403);
        [$contenu, $mime] = $service->photo($satisfaction) ?? abort(404);

        return response($contenu, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
