<?php

use App\Http\Controllers\Vitrine\VitrineController;
use App\Http\Middleware\LangueVitrine;
use App\Livewire\Vitrine;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Support\Facades\Route;

/*
| 🌐 Site vitrine public (sans connexion), en français, arabe et anglais : /fr, /ar, /en.
| C'est la page par défaut : « / » ouvre le site (http://localhost:8000). Avec VITRINE_DOMAINE, il ne répond que sur ce domaine.
| Chargé avant les routes du personnel pour que « / » du sous-domaine vitrine soit bien le site.
*/
$domaine = config('queenpark.vitrine.domaine');

Route::group(array_filter(['domain' => $domaine, 'as' => 'vitrine.']), function () {
    Route::get('/', [VitrineController::class, 'racine'])->name('racine');
    Route::get('/sitemap.xml', [VitrineController::class, 'sitemap'])->name('sitemap');
    Route::get('/robots.txt', [VitrineController::class, 'robots'])->name('robots');
    Route::get('/llms.txt', [VitrineController::class, 'llms'])->name('llms');
    Route::get('/avis/{satisfaction}/photo', [VitrineController::class, 'photoAvis'])->whereNumber('satisfaction')->name('avis.photo');

    Route::prefix('{langue}')->whereIn('langue', SiteVitrine::LANGUES)->middleware(LangueVitrine::class)->group(function () {
        Route::get('/', [VitrineController::class, 'accueil'])->name('accueil');
        Route::get('/salles', [VitrineController::class, 'salles'])->name('salles');
        Route::get('/salles/{slug}', [VitrineController::class, 'salle'])->where('slug', '[a-z0-9\-]+')->name('salle');
        Route::get('/services', [VitrineController::class, 'services'])->name('services');
        Route::get('/artistes', [VitrineController::class, 'artistes'])->name('artistes');
        Route::get('/artistes/{slug}', [VitrineController::class, 'artiste'])->where('slug', '[a-z0-9\-]+')->name('artiste');
        Route::get('/photographe', [VitrineController::class, 'photographe'])->name('photographe');
        Route::get('/limousine', [VitrineController::class, 'limousine'])->name('limousine');
        Route::get('/a-propos', [VitrineController::class, 'apropos'])->name('apropos');
        Route::livewire('/programmer-mon-mariage', Vitrine\Programmer::class)->name('programmer');
        Route::get('/avis', [VitrineController::class, 'avis'])->name('avis');
        Route::get('/galerie', [VitrineController::class, 'galerie'])->name('galerie');
        Route::get('/faq', [VitrineController::class, 'faq'])->name('faq');
        Route::get('/blog', [VitrineController::class, 'blog'])->name('blog');
        Route::get('/blog/{slug}', [VitrineController::class, 'article'])->where('slug', '[a-z0-9\-]+')->name('article');
        // Pages légales (aussi demandées par Meta pour l'application Facebook / Instagram)
        Route::get('/confidentialite', [VitrineController::class, 'legal'])->defaults('page', 'confidentialite')->name('confidentialite');
        Route::get('/conditions', [VitrineController::class, 'legal'])->defaults('page', 'conditions')->name('conditions');
        Route::get('/suppression-donnees', [VitrineController::class, 'legal'])->defaults('page', 'suppression')->name('suppression');
        Route::livewire('/disponibilite', Vitrine\Disponibilite::class)->name('disponibilite');
        Route::livewire('/devis', Vitrine\Devis::class)->name('devis');
    });
});
