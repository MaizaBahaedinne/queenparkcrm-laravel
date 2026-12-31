<?php

use App\Http\Middleware\DemoEspaceClient;
use App\Http\Middleware\ExigerNouveauMotDePasse;
use App\Http\Middleware\LectureSeule;
use App\Http\Middleware\VerrouSession;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Un visiteur non connecté va vers la page de connexion de son espace.
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->is('espace-client', 'espace-client/*') => route('client.connexion'),
            $request->is('espace-partenaire', 'espace-partenaire/*') => route('apporteur.connexion'),
            default => route('connexion'),
        });

        // Une personne déjà connectée qui ouvre la page de connexion revient à l'accueil de son espace.
        $middleware->redirectUsersTo(fn (Request $request) => match (true) {
            $request->is('espace-client', 'espace-client/*') => route('client.accueil'),
            $request->is('espace-partenaire', 'espace-partenaire/*') => route('apporteur.accueil'),
            default => route('accueil'),
        });

        // Directeur : la base refuse les écritures pendant ses requêtes
        $middleware->web(append: [LectureSeule::class, VerrouSession::class]);

        // La démo de l'espace client (écran de la remise du contrat) passe avant la vérification de connexion du client
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: DemoEspaceClient::class);

        $middleware->alias([
            'client.mot-de-passe' => ExigerNouveauMotDePasse::class,
            'client.demo' => DemoEspaceClient::class,
            'client.journal' => \App\Http\Middleware\JournalEspaceClient::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Écriture tentée par un compte en lecture seule
        $exceptions->map(fn (QueryException $e) => ($e->errorInfo[1] ?? null) === LectureSeule::ERREUR_MYSQL
            ? new AccessDeniedHttpException('Compte en lecture seule : vous pouvez consulter, pas modifier.', $e)
            : $e);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
