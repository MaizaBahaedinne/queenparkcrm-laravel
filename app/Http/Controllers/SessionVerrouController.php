<?php

namespace App\Http\Controllers;

use App\Http\Middleware\VerrouSession;
use App\Models\Utilisateur;
use App\Support\MotDePasse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/** 🔒 Écran verrouillé d'un PC sans activité : verrouiller, puis déverrouiller avec le mot de passe. */
class SessionVerrouController extends Controller
{
    public function verrouiller(Request $request): JsonResponse
    {
        $verrou = $request->session()->get(VerrouSession::CLE);
        if ($verrou === null) {
            $verrou = now()->timestamp;
            $request->session()->put(VerrouSession::CLE, $verrou);
        }

        return response()->json(['reste' => VerrouSession::reste((int) $verrou)]);
    }

    public function deverrouiller(Request $request): Response
    {
        $request->validate(['mot_de_passe' => 'required|string|max:255']);
        /** @var Utilisateur $u */
        $u = Auth::guard('web')->user();
        $cle = 'deverrouiller:'.$u->id;

        if (! MotDePasse::verifier((string) $request->input('mot_de_passe'), (string) $u->mot_de_passe)) {
            RateLimiter::hit($cle, 900);
            $restants = (int) config('queenpark.verrou.essais') - RateLimiter::attempts($cle);
            if ($restants <= 0) {
                RateLimiter::clear($cle);

                return VerrouSession::deconnecter($request);
            }

            return response()->json(['message' => "Mot de passe incorrect ({$restants} essai(s) restant(s))."], 422);
        }

        RateLimiter::clear($cle);
        $request->session()->forget(VerrouSession::CLE);

        return response()->json(['ok' => true]);
    }
}
