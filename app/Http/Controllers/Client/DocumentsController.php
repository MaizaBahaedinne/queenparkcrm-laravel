<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Controllers\JourJ\DechargeController;
use App\Http\Controllers\Limousine\ImpressionController as ImpressionLimousine;
use App\Http\Controllers\Salles\ContratLocationController;
use App\Http\Controllers\Salles\DocumentsSalleController;
use App\Http\Controllers\ServicesLies\ImpressionController as ImpressionService;
use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\EspaceClient\ContratsClient;
use App\Services\JourJ\JourJService;
use App\Services\Satisfaction\SatisfactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

/**
 * Documents imprimables pour le client (contrat de location, reçus, devis, facture, Évaluation & Décharge, contrats des services) :
 * les mêmes pages que pour l'équipe, seulement pour un contrat à son numéro (ou un service de ce contrat).
 */
class DocumentsController extends Controller
{
    /** Documents proposés : type de service → documents. */
    public const DOCUMENTS = [
        'salle' => ['location', 'recu', 'devis', 'facture', 'decharge'],
        'limousine' => ['contrat', 'recu'],
        'troupe' => ['contrat', 'recu'],
        'prestation' => ['contrat', 'recu'],
        'photographe' => ['contrat', 'recu'],
    ];

    /** Photo de l'Évaluation & Décharge d'un contrat du client. */
    public function photo(Reservation $reservation, ContratsClient $contrats)
    {
        /** @var EspaceClient $compte */
        $compte = Auth::guard('client')->user();
        abort_unless($reservation->type_service === 'salle' && $contrats->peutVoir((string) $compte->telephone, $reservation), 404);

        return app(DechargeController::class)->photoContrat($reservation, app(JourJService::class), app(SatisfactionService::class));
    }

    public function __invoke(Request $request, Reservation $reservation, string $document, ContratsClient $contrats)
    {
        /** @var EspaceClient $compte */
        $compte = Auth::guard('client')->user();
        abort_unless($contrats->peutVoir((string) $compte->telephone, $reservation), 404);
        abort_unless(in_array($document, self::DOCUMENTS[$reservation->type_service] ?? [], true), 404);

        $request->attributes->set('espace_client', true);
        View::share('espaceClient', true);

        if ($document === 'decharge') {
            return app(DechargeController::class)->clientContrat($reservation, app(JourJService::class));
        }

        return match ($reservation->type_service) {
            'salle' => $document === 'location'
                ? app(ContratLocationController::class)($request, $reservation)
                : app(DocumentsSalleController::class)($request, $reservation, $document),
            'limousine' => app(ImpressionLimousine::class)->{$document}($request, $reservation),
            default => app(ImpressionService::class)->{$document}($request, $reservation),
        };
    }
}
