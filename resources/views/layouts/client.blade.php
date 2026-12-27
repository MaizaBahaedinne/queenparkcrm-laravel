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
<body class="qp-ecran min-h-screen bg-qp-50/40 text-gray-800 antialiased">
    {{-- Page de connexion : pas de barre en haut, seulement la carte de connexion.
         Ailleurs : même barre que les espaces de service (logo, thème, déconnexion), puis le menu des modules. --}}
    @unless (request()->routeIs('client.connexion'))
    <header class="sticky top-0 z-30 border-b border-trait bg-surface/85 backdrop-blur-md print:hidden">
        <div class="mx-auto flex h-16 w-full max-w-5xl items-center gap-2 px-4 sm:gap-3 sm:px-6">
            <a href="{{ route('client.accueil') }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3">
                <x-qp.logo taille="size-11" />
                <span class="min-w-0 leading-tight">
                    <span class="block text-[15px] font-bold tracking-wide text-marque-900">Queen Park</span>
                    <span class="block truncate text-xs font-medium text-slate-500">Espace client{{ $compte ? ' · +216 '.$compte->telephoneLisible() : '' }}</span>
                </span>
            </a>
            @include('layouts.partials.installer-app', ['classeBouton' => 'qp-bouton-icone size-10 text-lg text-slate-500'])
            @include('layouts.partials.choix-theme', ['classeBouton' => 'qp-bouton-icone size-10 text-lg text-slate-500'])
            @if ($compte)
                <form method="POST" action="{{ route('client.deconnexion') }}">
                    @csrf
                    <button type="submit" class="qp-bouton-icone h-10 gap-1.5 px-3 text-sm text-slate-600" aria-label="Déconnexion" title="Déconnexion">
                        <i class="bi bi-box-arrow-right text-lg"></i> <span class="hidden sm:inline">Déconnexion</span>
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
            <nav aria-label="Espace client">
                <ul class="mx-auto flex w-full max-w-5xl gap-1 overflow-x-auto px-3 pb-2 text-sm [scrollbar-width:none] sm:px-5">
                    @foreach ($liens as $route => [$libelle, $icone])
                        @php $actif = request()->routeIs($route) || ($route === 'client.accueil' && request()->routeIs('client.contrat', 'client.soiree', 'client.limousine')); @endphp
                        <li class="shrink-0">
                            <a href="{{ route($route) }}" wire:navigate @class(['flex items-center gap-1.5 rounded-lg px-3 py-1.5 whitespace-nowrap font-semibold transition', 'bg-marque-800 text-white shadow-sm' => $actif, 'text-slate-600 hover:bg-marque-50' => ! $actif])
                               @if ($actif) aria-current="page" @endif><i class="bi {{ $icone }}"></i> {{ $libelle }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </header>
    @endunless
    <main @class(["mx-auto w-full px-4 sm:px-6", "max-w-5xl pt-6 pb-12" => ! request()->routeIs("client.connexion"), "flex min-h-screen max-w-4xl flex-col justify-center py-10" => request()->routeIs("client.connexion")])>
        {{ $slot }}
        @include('layouts.partials.signature')
    </main>
    @livewireScripts
</body>
</html>
