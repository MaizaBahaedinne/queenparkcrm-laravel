@php
    use App\Support\Modules;
    $utilisateur = auth()->user();
    $menu = Modules::visibles($utilisateur);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Queen Park</title>
    <link rel="icon" href="{{ asset('images/q-menu.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-qp-50/40 text-gray-800 antialiased" x-data="{ menuOuvert: false }">

    {{-- Fond sombre derrière le menu sur mobile --}}
    <div x-cloak x-show="menuOuvert" x-transition.opacity @click="menuOuvert = false"
         class="fixed inset-0 z-30 bg-qp-950/50 lg:hidden"></div>

    {{-- Menu latéral --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-qp-800 text-white transition-transform lg:translate-x-0 print:hidden"
           :class="{ 'translate-x-0': menuOuvert }">
        <div class="flex items-center gap-2 border-b border-white/10 py-5 pe-3 ps-5">
            <a href="{{ route('accueil') }}" class="flex min-w-0 flex-1 items-center gap-3">
                <img src="{{ asset('images/q-menu.png') }}" alt="" class="h-11 w-auto">
                <span>
                    <span class="block text-lg font-bold tracking-wide">Queen Park</span>
                    <span class="block text-xs text-qp-200">Gestion des événements</span>
                </span>
            </a>
        </div>

        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-4" aria-label="Menu principal">
            @foreach ($menu as $cle => $module)
                @php
                    $url = Modules::url($cle);
                    $actif = ($module['route'] && request()->routeIs($module['route'])) || request()->route('module') === $cle;
                @endphp
                <a href="{{ $url }}" wire:navigate @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                    'bg-white text-qp-800 shadow-sm' => $actif,
                    'text-qp-100 hover:bg-white/10 hover:text-white' => ! $actif,
                ]) @if ($actif) aria-current="page" @endif>
                    <i class="bi {{ $module['icone'] }} text-base"></i>
                    <span class="flex-1">{{ $module['label'] }}</span>
                    @if ($cle === 'messages' && $module['route'] && ($nbMessages = \App\Services\Messages\MessagesClientsService::nombreNonLus()))
                        <span class="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-bold text-qp-900" title="Messages non lus">{{ $nbMessages }}</span>
                    @endif
                    @unless ($module['route'])
                        <span class="rounded bg-white/15 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide {{ $actif ? 'text-qp-700 bg-qp-100' : 'text-qp-100' }}" title="Pas encore migré">bientôt</span>
                    @endunless
                </a>
            @endforeach
        </nav>

    </aside>

    <div class="lg:pl-64 print:pl-0">
        {{-- Barre du haut : demandes du jour J, notifications, messages des clients, compte --}}
        <header class="sticky top-0 z-30 flex items-center gap-2 border-b border-qp-100 bg-white/95 px-4 py-2.5 backdrop-blur sm:gap-3 sm:px-6 lg:px-8 print:hidden">
            <button type="button" @click="menuOuvert = true" class="rounded-lg p-2 text-qp-800 hover:bg-qp-50 lg:hidden" aria-label="Ouvrir le menu">
                <i class="bi bi-list text-2xl"></i>
            </button>
            <span class="min-w-0 flex-1 truncate font-bold text-qp-800">{{ $title ?? 'Queen Park' }}</span>
            @if (\App\Livewire\AlerteJourJ::visible($utilisateur))
                <livewire:alerte-jour-j :key="'alerte'" />
            @endif
            @if (\App\Livewire\Barre\Notifications::visible($utilisateur))
                <livewire:barre.notifications :key="'notifications'" />
            @endif
            @if (\App\Livewire\Barre\MessagesClients::visible($utilisateur))
                <livewire:barre.messages-clients :key="'messages-clients'" />
            @endif
            <livewire:barre.profil :key="'profil'" />
        </header>

        <main class="w-full p-4 sm:p-6 lg:p-8 print:p-0">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
