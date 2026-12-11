<?php

namespace App\Http\Controllers\JourJ;

use App\Http\Controllers\Controller;
use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\EspaceServeur\EspaceServeurService;
use App\Services\JourJ\JourJService;
use App\Services\Satisfaction\SatisfactionService;
use Illuminate\Support\Facades\Auth;

/**
 * Évaluation & Décharge de Responsabilité à imprimer (A4) : pour l'équipe (fiche du contrat)
 * et pour le couple (espace client, seulement son propre contrat). La photo est servie à part.
 */
class DechargeController extends Controller
{
    /** Équipe : /contrats/{reservation}/decharge */
    public function equipe(Reservation $reservation, JourJService $jourJ)
    {
        abort_unless($reservation->type_service === 'salle', 404);
        $e = $jourJ->evaluation($reservation) ?? abort(404);

        return $this->page($reservation, $jourJ, $e->photo_client ? route('satisfaction.photo', $e) : null, route('contrats.fiche', $reservation));
    }

    /** Couple : /espace-client/soiree/decharge */
    public function client(JourJService $jourJ)
    {
        /** @var EspaceClient $compte */
        $compte = Auth::guard('client')->user();
        $r = Reservation::findOrFail($compte->id_reservation);
        $e = $jourJ->evaluation($r) ?? abort(404);

        return $this->page($r, $jourJ, $e->photo_client ? route('client.soiree.photo') : null, route('client.soiree'));
    }

    /** Couple, depuis « Documents » : /espace-client/documents/{reservation}/decharge (contrat déjà vérifié). */
    public function clientContrat(Reservation $r, JourJService $jourJ)
    {
        $e = $jourJ->evaluation($r) ?? abort(404);

        return $this->page($r, $jourJ, $e->photo_client ? route('client.document.photo', $r) : null, route('client.documents'));
    }

    /** Photo de la décharge d'un contrat du couple (contrat déjà vérifié). */
    public function photoContrat(Reservation $r, JourJService $jourJ, SatisfactionService $satisfaction)
    {
        $e = $jourJ->evaluation($r) ?? abort(404);
        [$contenu, $mime] = $satisfaction->photo($e) ?? abort(404);

        return response($contenu, 200, ['Content-Type' => $mime, 'Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** Photo de la décharge, pour le couple (jamais celle d'un autre contrat). */
    public function photoClient(JourJService $jourJ, SatisfactionService $satisfaction)
    {
        $compte = Auth::guard('client')->user();
        $e = $jourJ->evaluation(Reservation::findOrFail($compte->id_reservation)) ?? abort(404);
        [$contenu, $mime] = $satisfaction->photo($e) ?? abort(404);

        return response($contenu, 200, ['Content-Type' => $mime, 'Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** Serveur : /serveur/soirees/{reservation}/decharge (seulement une soirée qu'il peut ouvrir) */
    public function serveur(Reservation $reservation, JourJService $jourJ, EspaceServeurService $espace)
    {
        $this->exigerServeur($reservation, $espace);
        $e = $jourJ->evaluation($reservation) ?? abort(404);

        return $this->page($reservation, $jourJ, $e->photo_client ? route('serveur.soiree.photo', $reservation) : null, route('serveur.soiree', $reservation));
    }

    public function photoServeur(Reservation $reservation, JourJService $jourJ, SatisfactionService $satisfaction, EspaceServeurService $espace)
    {
        $this->exigerServeur($reservation, $espace);
        $e = $jourJ->evaluation($reservation) ?? abort(404);
        [$contenu, $mime] = $satisfaction->photo($e) ?? abort(404);

        return response($contenu, 200, ['Content-Type' => $mime, 'Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function exigerServeur(Reservation $r, EspaceServeurService $espace): void
    {
        abort_unless($espace->peutOuvrir($espace->fiche(Auth::user()), $r), 403);
    }

    private function page(Reservation $r, JourJService $jourJ, ?string $photoUrl, string $retour)
    {
        return view('jour-j.decharge', [
            'contrat' => $r->load('salle'), 'evaluation' => $jourJ->evaluation($r), 'entrees' => $jourJ->entrees($r),
            'photoUrl' => $photoUrl, 'retour' => $retour,
        ]);
    }
}
