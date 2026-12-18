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
    <header class="bg-marque-800 text-white print:hidden">
        <div class="flex items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('serveur.accueil') }}" wire:navigate class="flex flex-1 items-center gap-3">
                <img src="{{ asset('images/q-menu.png') }}" alt="" class="h-10 w-auto">
                <span>
                    <span class="block font-bold tracking-wide">Queen Park</span>
                    <span class="block text-xs text-marque-200">Espace serveur · {{ $utilisateur->nom }}</span>
                </span>
            </a>
            @if ($premierePage = \App\Support\Modules::premier($utilisateur))
                <a href="{{ \App\Support\Modules::url($premierePage) }}" wire:navigate class="rounded-lg px-3 py-2 text-sm text-marque-100 hover:bg-white/10">
                    <i class="bi bi-grid me-1.5"></i> Autres pages
                </a>
            @endif
            @if (\App\Livewire\Barre\Notifications::visible($utilisateur))
                <span class="rounded-lg bg-white/95"><livewire:barre.notifications :key="'notifications'" /></span>
            @endif
            @include('layouts.partials.changer-interface', ['style' => 'barre', 'classeBouton' => 'inline-flex size-10 items-center justify-center rounded-lg text-lg text-marque-100 transition hover:bg-white/10'])
            @include('layouts.partials.installer-app', ['classeBouton' => 'inline-flex size-10 items-center justify-center rounded-lg text-lg text-marque-100 transition hover:bg-white/10'])
            @include('layouts.partials.choix-theme', ['classeBouton' => 'inline-flex size-10 items-center justify-center rounded-lg text-lg text-marque-100 transition hover:bg-white/10'])
            <form method="POST" action="{{ route('deconnexion') }}">
                @csrf
                <button type="submit" class="rounded-lg px-3 py-2 text-sm text-marque-100 hover:bg-white/10">
                    <i class="bi bi-power me-1.5"></i> Déconnexion
                </button>
            </form>
        </div>
    </header>
    <main class="w-full p-4 sm:p-6 lg:p-8 print:p-0">
        {{ $slot }}
    </main>
    @if (\App\Livewire\Barre\PreparerTelephone::visible($utilisateur))
        <livewire:barre.preparer-telephone :key="'preparer-telephone'" />
    @endif
    @include('layouts.partials.verrou-session')
    @livewireScripts
</body>
</html>
