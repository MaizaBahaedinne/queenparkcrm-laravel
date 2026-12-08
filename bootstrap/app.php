<?php

use App\Http\Middleware\ExigerNouveauMotDePasse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Un visiteur non connecté va vers la page de connexion de son espace.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('espace-client', 'espace-client/*')
            ? route('client.connexion')
            : route('connexion'));

        // Une personne déjà connectée qui ouvre la page de connexion revient à l'accueil de son espace.
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('espace-client', 'espace-client/*')
            ? route('client.accueil')
            : route('accueil'));

        $middleware->alias([
            'client.mot-de-passe' => ExigerNouveauMotDePasse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
