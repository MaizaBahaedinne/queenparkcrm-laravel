<?php

use App\Http\Controllers\Impression\ApiController;
use App\Http\Controllers\Meta\WebhookController;
use App\Http\Middleware\AuthentifierPosteImpression;
use Illuminate\Support\Facades\Route;

/*
 * API (préfixe /api, sans session ni cookie).
 * 🖨️ Impression automatique : le PC d'impression s'identifie avec la clé de son poste (Bearer).
 */
Route::prefix('impression')->name('impression.')->group(function () {
    Route::middleware([AuthentifierPosteImpression::class, 'throttle:30,1'])->group(function () {
        Route::get('/a-imprimer', [ApiController::class, 'aImprimer'])->name('a-imprimer');
        Route::post('/{impression}/resultat', [ApiController::class, 'resultat'])->whereNumber('impression')->name('resultat');
    });
    Route::get('/{impression}/fiche', [ApiController::class, 'fiche'])->whereNumber('impression')
        ->middleware(['signed', 'throttle:30,1'])->name('fiche');
});

// 💬 Webhook Meta : messages et commentaires Facebook / Instagram (signés par Meta avec le secret de l'application)
Route::prefix('meta')->name('meta.')->middleware('throttle:600,1')->group(function () {
    Route::get('/webhook', [WebhookController::class, 'verifier'])->name('webhook.verifier');
    Route::post('/webhook', [WebhookController::class, 'recevoir'])->name('webhook');
});
