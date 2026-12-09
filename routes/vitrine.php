<?php

use App\Http\Controllers\Vitrine\VitrineController;
use App\Http\Middleware\LangueVitrine;
use App\Livewire\Vitrine;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Support\Facades\Route;

/*
| 🌐 Site vitrine public (sans connexion), en français, arabe et anglais : /fr, /ar, /en.
| En local : sous /site (http://localhost:8000/site). En ligne : sur son sous-domaine (VITRINE_DOMAINE).
| Chargé avant les routes du personnel pour que « / » du sous-domaine vitrine soit bien le site.
*/
$domaine = config('queenpark.vitrine.domaine');

Route::group(array_filter(['domain' => $domaine, 'prefix' => $domaine ? null : 'site', 'as' => 'vitrine.']), function () {
    Route::get('/', [VitrineController::class, 'racine'])->name('racine');
    Route::get('/sitemap.xml', [VitrineController::class, 'sitemap'])->name('sitemap');
    Route::get('/avis/{satisfaction}/photo', [VitrineController::class, 'photoAvis'])->whereNumber('satisfaction')->name('avis.photo');

    Route::prefix('{langue}')->whereIn('langue', SiteVitrine::LANGUES)->middleware(LangueVitrine::class)->group(function () {
        Route::get('/', [VitrineController::class, 'accueil'])->name('accueil');
        Route::get('/salles', [VitrineController::class, 'salles'])->name('salles');
        Route::get('/salles/{slug}', [VitrineController::class, 'salle'])->where('slug', '[a-z0-9\-]+')->name('salle');
        Route::get('/services', [VitrineController::class, 'services'])->name('services');
        Route::get('/avis', [VitrineController::class, 'avis'])->name('avis');
        Route::get('/galerie', [VitrineController::class, 'galerie'])->name('galerie');
        Route::livewire('/disponibilite', Vitrine\Disponibilite::class)->name('disponibilite');
        Route::livewire('/devis', Vitrine\Devis::class)->name('devis');
    });
});
