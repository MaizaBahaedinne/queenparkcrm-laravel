<?php

use App\Models\CompteClient;
use App\Models\Utilisateur;

/*
| Deux espaces de connexion séparés, comme dans l'ancienne application :
|  - `web`    : le personnel (table `utilisateurs`), pages /...
|  - `client` : l'espace client (table `clients_comptes`), pages /espace-client/...
| Pas de réinitialisation de mot de passe par e-mail : un administrateur
| réinitialise le mot de passe (comme avant).
*/
return [

    'defaults' => [
        'guard' => 'web',
        'passwords' => null,
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'utilisateurs',
        ],
        'client' => [
            'driver' => 'session',
            'provider' => 'clients',
        ],
    ],

    'providers' => [
        'utilisateurs' => [
            'driver' => 'eloquent',
            'model' => Utilisateur::class,
        ],
        'clients' => [
            'driver' => 'eloquent',
            'model' => CompteClient::class,
        ],
    ],

    'passwords' => [],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
