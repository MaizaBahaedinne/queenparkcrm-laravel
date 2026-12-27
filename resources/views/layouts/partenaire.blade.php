<!DOCTYPE html>
{{-- Espace limousine : en arabe, de droite à gauche (langue choisie par Partenaire\Espace) --}}
<html lang="{{ app()->getLocale() === 'ar' ? 'ar' : 'fr' }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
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
    {{-- Espace des partenaires (troupe, limousine, photographe, artiste) : pas de menu, seulement leur planning --}}
    @include('layouts.partials.barre-service', [
        'accueil' => request()->routeIs('partenaire.catalogue') ? route('partenaire.espace', 'troupe') : url()->current(),
        'sousTitre' => $title ?? 'Espace partenaire',
        'largeur' => 'max-w-5xl',
    ])
    <main class="mx-auto w-full max-w-5xl px-4 pt-6 pb-12 sm:px-6">
        {{ $slot }}
        @include('layouts.partials.signature')
    </main>
    @include('layouts.partials.verrou-session')
    @livewireScripts
</body>
</html>
