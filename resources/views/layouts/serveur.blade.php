@php($utilisateur = auth()->user())
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    @include('layouts.partials.pwa')
    @include('layouts.partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="qp-ecran min-h-screen bg-qp-50/40 text-gray-800 antialiased">
    {{-- Espace des serveurs : pas de menu, seulement leurs soirées --}}
    @php($premierePage = \App\Support\Modules::premier($utilisateur))
    @include('layouts.partials.barre-service', [
        'accueil' => route('serveur.accueil'),
        'sousTitre' => 'Espace serveur',
        'autresPages' => $premierePage ? \App\Support\Modules::url($premierePage) : null,
    ])
    <main class="mx-auto w-full max-w-6xl px-4 pt-6 pb-12 sm:px-6 print:p-0">
        {{ $slot }}
        @include('layouts.partials.signature')
    </main>
    @if (\App\Livewire\Barre\PreparerTelephone::visible($utilisateur))
        <livewire:barre.preparer-telephone :key="'preparer-telephone'" />
    @endif
    @include('layouts.partials.verrou-session')
    @livewireScripts
</body>
</html>
