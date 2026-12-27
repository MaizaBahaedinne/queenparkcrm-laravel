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
<body class="qp-ecran min-h-screen bg-surface text-gray-800 antialiased">
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="relative hidden overflow-hidden bg-marque-800 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="absolute -right-24 -top-24 size-96 rounded-full bg-white/5"></div>
            <div class="absolute -bottom-32 -left-16 size-[28rem] rounded-full bg-white/5"></div>
            <div class="relative flex items-center gap-3 text-white">
                <x-qp.logo taille="size-16" />
                <span class="text-xl font-bold tracking-wide">Queen Park</span>
            </div>
            <div class="relative text-white">
                <p class="text-3xl font-semibold leading-snug">Salles, contrats, services<br>et équipe, au même endroit.</p>
                <p class="mt-3 text-marque-200">Espace réservé au personnel de Queen Park.</p>
            </div>
        </div>
        <div class="flex items-center justify-center p-6 sm:p-12">
            <div class="w-full max-w-sm">
                {{ $slot }}
                @include('layouts.partials.signature')
            </div>
        </div>
    </div>
    @livewireScripts
</body>
</html>
