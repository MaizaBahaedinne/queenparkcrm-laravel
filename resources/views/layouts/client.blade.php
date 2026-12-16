@php
    $compte = auth('client')->user();
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    @include('layouts.partials.pwa', ['manifeste' => 'espace-client.webmanifest'])
    @include('layouts.partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="qp-ecran min-h-screen bg-qp-50/50 text-gray-800 antialiased">
    {{-- Page de connexion : pas de barre en haut, seulement la carte de connexion --}}
    @unless (request()->routeIs('client.connexion'))
    <header class="bg-marque-800 text-white">
        <div class="mx-auto flex max-w-4xl items-center gap-3 px-4 py-4">
            <img src="{{ asset('images/q-menu.png') }}" alt="" class="h-10 w-auto">
            <div class="flex-1">
                <p class="font-bold tracking-wide">Queen Park</p>
                <p class="text-xs text-marque-200">Espace client</p>
            </div>
            @include('layouts.partials.installer-app', ['classeBouton' => 'inline-flex size-10 items-center justify-center rounded-lg text-lg text-marque-100 transition hover:bg-white/10'])
            @include('layouts.partials.choix-theme', ['classeBouton' => 'inline-flex size-10 items-center justify-center rounded-lg text-lg text-marque-100 transition hover:bg-white/10'])
            @if ($compte)
                <span class="hidden text-sm text-marque-200 md:inline"><i class="bi bi-phone"></i> {{ $compte->telephoneLisible() }}</span>
                <form method="POST" action="{{ route('client.deconnexion') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 text-sm text-marque-100 hover:bg-white/10" aria-label="Déconnexion">
                        <i class="bi bi-box-arrow-right sm:me-1.5"></i> <span class="hidden sm:inline">Déconnexion</span>
                    </button>
                </form>
            @endif
        </div>
        @if ($compte)
            @php
                $liens = [
                    'client.accueil' => ['Accueil', 'bi-house-heart'],
                    'client.messagerie' => ['Messagerie', 'bi-chat-heart'],
                    'client.documents' => ['Documents', 'bi-file-earmark-text'],
                    'client.preparation' => ['Préparation', 'bi-clipboard-heart'],
                    'client.invitations' => ['Invitations', 'bi-envelope-heart'],
                    'client.sav' => ['Après-vente', 'bi-life-preserver'],
                    'client.avis' => ['Avis', 'bi-star'],
                ];
            @endphp
            <nav class="border-t border-white/10" aria-label="Espace client">
                <ul class="mx-auto flex max-w-4xl gap-1 overflow-x-auto px-2 py-1.5 text-sm [scrollbar-width:none]">
                    @foreach ($liens as $route => [$libelle, $icone])
                        @php $actif = request()->routeIs($route) || ($route === 'client.accueil' && request()->routeIs('client.contrat')); @endphp
                        <li class="shrink-0">
                            <a href="{{ route($route) }}" wire:navigate @class(['flex items-center gap-1.5 rounded-lg px-3 py-1.5 whitespace-nowrap transition', 'bg-white font-semibold text-qp-800' => $actif, 'text-marque-100 hover:bg-white/10' => ! $actif])
                               @if ($actif) aria-current="page" @endif><i class="bi {{ $icone }}"></i> {{ $libelle }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </header>
    @endunless
    <main @class(["mx-auto max-w-4xl px-4", "py-8" => ! request()->routeIs("client.connexion"), "flex min-h-screen flex-col justify-center py-10" => request()->routeIs("client.connexion")])>
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
