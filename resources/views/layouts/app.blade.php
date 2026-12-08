@php
    use App\Support\Modules;
    $utilisateur = auth()->user();
    $menu = Modules::menu($utilisateur);
    // Groupe de la page en cours : le panneau s'ouvre dessus ('' = vue d'ensemble de tout le menu)
    $groupeActif = collect($menu)->first(fn ($g) => $g['label'] !== null && collect(array_keys($g['modules']))->contains(fn ($c) => Modules::actif($c)))['cle'] ?? '';
    $groupes = collect($menu)->where('label', '!==', null);
    $seuls = collect($menu)->firstWhere('label', null)['modules'] ?? [];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Queen Park</title>
    <link rel="icon" href="{{ asset('images/q-menu.png') }}">
    @include('layouts.partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen antialiased"
    x-data="{ menuOuvert: false, panneau: $persist(true).as('qp-panneau'), groupe: @js($groupeActif), bulle: { texte: '', y: 0 } }"
    x-on:keydown.escape.window="menuOuvert = false">

    {{-- Écran de chargement : seulement à la première ouverture (pas entre deux pages) --}}
    @unless (request()->hasHeader('X-Livewire-Navigate'))
        <div class="qp-prechargement print:hidden" id="qp-prechargement" aria-hidden="true"><span></span></div>
        <script>
            window.addEventListener('load', () => setTimeout(() => document.getElementById('qp-prechargement')?.classList.add('qp-fini'), 150));
        </script>
    @endunless

    {{-- Fond sombre derrière le menu sur mobile --}}
    <div x-cloak x-show="menuOuvert" x-transition.opacity.duration.250ms @click="menuOuvert = false"
         class="fixed inset-0 z-40 bg-marque-950/40 backdrop-blur-[2px] lg:hidden"></div>

    {{-- Menu : barre d'icônes (rubriques) + panneau des pages de la rubrique --}}
    <div class="fixed inset-y-0 left-0 z-50 flex -translate-x-full transition-transform duration-300 ease-out lg:translate-x-0 print:hidden"
         :class="menuOuvert && 'translate-x-0'">
        {{-- 1. Barre d'icônes --}}
        <aside class="flex w-20 flex-col items-center bg-marque-800 py-4">
            <a href="{{ route('accueil') }}" class="mb-6 transition hover:scale-105" title="Queen Park">
                <img src="{{ asset('images/q-menu.png') }}" alt="Queen Park" class="h-11 w-auto">
            </a>
            <nav class="qp-defilement flex w-full flex-1 flex-col items-center gap-2 overflow-y-auto px-3" aria-label="Rubriques">
                @foreach ($seuls as $cle => $module)
                    @php $actif = Modules::actif($cle); @endphp
                    <a href="{{ Modules::url($cle) }}" wire:navigate @class([
                        'flex size-11 shrink-0 items-center justify-center rounded-xl text-xl transition duration-200',
                        'bg-surface text-qp-800 shadow-lg shadow-marque-950/30' => $actif,
                        'text-marque-200 hover:bg-white/10 hover:text-white' => ! $actif,
                    ]) @if ($actif) aria-current="page" @endif aria-label="{{ $module['label'] }}"
                        x-on:mouseenter="bulle = { texte: @js($module['label']), y: $el.getBoundingClientRect().top + $el.offsetHeight / 2 }" x-on:mouseleave="bulle.texte = ''">
                        <i class="bi {{ $module['icone'] }}"></i>
                    </a>
                @endforeach
                @if ($seuls && $groupes->isNotEmpty())<span class="my-1 h-px w-8 shrink-0 bg-white/15"></span>@endif
                @foreach ($groupes as $g)
                    <button type="button" x-on:click="groupe = @js($g['cle']); panneau = true"
                        class="relative flex size-11 shrink-0 items-center justify-center rounded-xl text-xl transition duration-200"
                        :class="groupe === @js($g['cle']) && panneau ? 'bg-surface text-qp-800 shadow-lg shadow-marque-950/30' : 'text-marque-200 hover:bg-white/10 hover:text-white'"
                        aria-label="{{ $g['label'] }}"
                        x-on:mouseenter="bulle = { texte: @js($g['label']), y: $el.getBoundingClientRect().top + $el.offsetHeight / 2 }" x-on:mouseleave="bulle.texte = ''">
                        <i class="bi {{ $g['icone'] }}"></i>
                        @if ($g['cle'] === $groupeActif)
                            <span class="absolute -right-3 h-5 w-1 rounded-l-full bg-surface" x-show="!(groupe === @js($g['cle']) && panneau)"></span>
                        @endif
                    </button>
                @endforeach
            </nav>
            <button type="button" x-on:click="groupe = ''; panneau = true" class="mt-3 flex size-11 items-center justify-center rounded-xl text-xl transition"
                :class="groupe === '' && panneau ? 'bg-white/15 text-white' : 'text-marque-300 hover:bg-white/10 hover:text-white'" aria-label="Tout le menu"
                x-on:mouseenter="bulle = { texte: 'Tout le menu', y: $el.getBoundingClientRect().top + $el.offsetHeight / 2 }" x-on:mouseleave="bulle.texte = ''">
                <i class="bi bi-grid-3x3-gap"></i>
            </button>
        </aside>

        {{-- 2. Panneau des pages --}}
        <aside class="flex flex-col overflow-hidden bg-surface shadow-douce transition-[width,opacity] duration-300 ease-out"
               :class="panneau || menuOuvert ? 'w-60 opacity-100' : 'w-0 opacity-0 lg:pointer-events-none'">
            <div class="flex h-[61px] min-w-60 shrink-0 items-center justify-between gap-2 px-5">
                <p class="truncate text-base font-semibold tracking-wide text-slate-800">
                    @foreach ($groupes as $g)<span x-show="groupe === @js($g['cle'])" @if ($g['cle'] !== $groupeActif) x-cloak @endif>{{ $g['label'] }}</span>@endforeach
                    <span x-show="groupe === ''" @if ($groupeActif !== '') x-cloak @endif>Queen Park</span>
                </p>
                <button type="button" x-on:click="menuOuvert = false; panneau = false" class="qp-bouton-icone size-8" aria-label="Fermer le panneau">
                    <i class="bi bi-chevron-left"></i>
                </button>
            </div>
            <nav class="qp-defilement min-w-60 flex-1 overflow-y-auto px-3 pb-4" aria-label="Menu principal">
                @if ($utilisateur?->estServeur())
                    <a href="{{ route('serveur.accueil') }}" wire:navigate class="mb-3 flex items-center gap-3 rounded-lg bg-emerald-50 px-3 py-2.5 font-medium text-emerald-700 transition hover:bg-emerald-100">
                        <i class="bi bi-person-badge text-base"></i> Mon espace serveur
                    </a>
                @endif
                @foreach ($groupes as $g)
                    <div x-show="groupe === @js($g['cle']) || groupe === ''" @if ($g['cle'] !== $groupeActif && $groupeActif !== '') x-cloak @endif
                        x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 -translate-x-2" x-transition:enter-end="opacity-100 translate-x-0"
                        class="space-y-0.5" :class="groupe === '' && 'mb-4'" wire:key="panneau-{{ $g['cle'] }}">
                        <p x-show="groupe === ''" @if ($groupeActif !== '') x-cloak @endif class="mb-1 mt-2 px-3 text-xs font-medium uppercase tracking-wider text-slate-400">{{ $g['label'] }}</p>
                        @foreach ($g['modules'] as $cle => $module)
                            @include('layouts.partials.lien-menu', ['cle' => $cle, 'module' => $module])
                        @endforeach
                    </div>
                @endforeach
            </nav>
            <p class="min-w-60 truncate border-t border-trait px-5 py-3 text-xs text-slate-400">Queen Park © {{ date('Y') }}</p>
        </aside>
    </div>

    {{-- Bulle du nom de la rubrique (survol de la barre d'icônes) --}}
    <div x-cloak x-show="bulle.texte" x-transition.opacity.duration.150ms :style="`top: ${bulle.y}px`"
         class="pointer-events-none fixed left-[88px] z-[60] -translate-y-1/2 rounded-md bg-slate-800 px-2.5 py-1 text-xs font-medium text-white shadow-lg max-lg:hidden"
         x-text="bulle.texte"></div>

    <div class="transition-[padding] duration-300 ease-out lg:pl-80 print:!pl-0" :class="panneau ? 'lg:pl-80' : 'lg:!pl-20'">
        {{-- Barre du haut : demandes du jour J, notifications, messages des clients, compte --}}
        <header class="sticky top-0 z-30 flex h-[61px] items-center gap-2 border-b border-trait bg-surface/80 px-4 backdrop-blur-md sm:gap-3 sm:px-6 lg:px-8 print:hidden">
            <button type="button" x-on:click="window.innerWidth < 1024 ? menuOuvert = !menuOuvert : panneau = !panneau"
                class="qp-burger qp-bouton-icone size-10 flex-col !items-start justify-center px-2.5 text-qp-800"
                :class="(window.innerWidth < 1024 ? menuOuvert : panneau) && 'ouvert'" aria-label="Menu"><span></span><span></span><span></span></button>
            <span class="min-w-0 flex-1 truncate text-base font-medium text-slate-700">{{ $title ?? 'Queen Park' }}</span>
            @if (auth()->user()?->estLectureSeule())
                <span class="qp-badge hidden shrink-0 bg-teal-50 text-teal-700 sm:inline-flex" title="Ce compte peut tout consulter mais ne peut rien modifier"><i class="bi bi-eye-fill"></i> Lecture seule</span>
            @endif
            @if (\App\Livewire\AlerteJourJ::visible($utilisateur))
                <livewire:alerte-jour-j :key="'alerte'" />
            @endif
            @if (\App\Livewire\Barre\Notifications::visible($utilisateur))
                <livewire:barre.notifications :key="'notifications'" />
            @endif
            @if (\App\Livewire\Barre\MessagesClients::visible($utilisateur))
                <livewire:barre.messages-clients :key="'messages-clients'" />
            @endif
            @include('layouts.partials.choix-theme')
            <livewire:barre.profil :key="'profil'" />
        </header>

        <main class="w-full p-4 sm:p-6 lg:p-8 print:p-0">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
