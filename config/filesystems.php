<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // 🌐 Photos du site vitrine (salles et galerie), servies telles quelles par le serveur web.
        'vitrine' => [
            'driver' => 'local',
            'root' => env('QP_DOSSIER_PHOTOS_VITRINE', public_path('uploads/vitrine')),
            // Servi tel quel par le serveur web : dossiers 755, fichiers 644 (sinon 700 → 404).
            'visibility' => 'public',
            'directory_visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Photos des artistes et des chanteurs (même dossier que l'ancienne application : uploads/artistes).
        'artistes' => [
            'driver' => 'local',
            'root' => env('QP_DOSSIER_PHOTOS_ARTISTES', public_path('uploads/artistes')),
            // Servi tel quel par le serveur web : dossiers 755, fichiers 644 (sinon 700 → 404).
            'visibility' => 'public',
            'directory_visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Photos du personnel (même dossier que l'ancienne application : uploads/serveurs).
        // Photos de profil des comptes (barre du haut) : même dossier que l'ancienne application (uploads/avatars).
        'avatars' => [
            'driver' => 'local',
            'root' => env('QP_DOSSIER_AVATARS', public_path('uploads/avatars')),
            // Servi tel quel par le serveur web : dossiers 755, fichiers 644 (sinon 700 → 404).
            'visibility' => 'public',
            'directory_visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Photos prises à la fin de la soirée (évaluation de satisfaction) : même dossier que l'ancienne application.
        'satisfaction' => [
            'driver' => 'local',
            'root' => env('QP_DOSSIER_PHOTOS_SATISFACTION', public_path('uploads/satisfaction')),
            'throw' => false,
            'report' => false,
        ],

        // Photos et vidéos des clients (discussion) : dossier PRIVÉ, servi seulement par la route messages.fichier.
        // Reprise : copier ici le contenu de l'ancien dossier uploads/messages_clients.
        // Réglages de connexion (clé WhatsApp Meta, code du pack SMS) : chiffrés, jamais servis ni envoyés sur GitHub.
        'reglages' => [
            'driver' => 'local',
            'root' => env('QP_DOSSIER_REGLAGES', storage_path('app/reglages')),
            'throw' => false,
            'report' => false,
        ],

        'messages_clients' => [
            'driver' => 'local',
            'root' => env('QP_DOSSIER_MESSAGES_CLIENTS', storage_path('app/messages_clients')),
            'throw' => false,
            'report' => false,
        ],

        'serveurs' => [
            'driver' => 'local',
            'root' => env('QP_DOSSIER_PHOTOS_PERSONNEL', public_path('uploads/serveurs')),
            // Servi tel quel par le serveur web : dossiers 755, fichiers 644 (sinon 700 → 404).
            'visibility' => 'public',
            'directory_visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
