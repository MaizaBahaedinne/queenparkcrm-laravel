@php
    use App\Support\Modules;
    $utilisateur = auth()->user();
    $menu = Modules::menu($utilisateur);
    // Rubrique de la page en cours : elle est dépliée dans le menu
    $groupeActif = collect($menu)->first(fn ($g) => $g['label'] !== null && collect(array_keys($g['modules']))->contains(fn ($c) => Modules::actif($c)))['cle'] ?? '';
    $groupes = collect($menu)->where('label', '!==', null);
    $seuls = collect($menu)->firstWhere('label', null)['modules'] ?? [];
@endphp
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
<body class="qp-ecran min-h-screen antialiased"
    x-data="{ menuOuvert: false, panneau: $persist(true).as('qp-panneau'), ouverts: $persist({}).as('qp-menu-ouverts'), bulle: { texte: '', y: 0 } }"
    x-init="if (@js($groupeActif) !== '') ouverts[@js($groupeActif)] = true"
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

    {{-- Menu latéral : un seul bloc. Ouvert : les rubriques se déplient ; réduit (bouton ☰) : les icônes seules. --}}
    <aside class="group/menu fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-marque-800 text-white shadow-xl shadow-marque-950/20 transition-[width,transform] duration-300 ease-out lg:translate-x-0 print:hidden"
        :class="[! (panneau || menuOuvert) && 'lg:!w-20', menuOuvert && 'translate-x-0']" :data-etroit="(panneau || menuOuvert) ? 'false' : 'true'">
        <div class="flex h-[61px] shrink-0 items-center gap-3 border-b border-white/10 px-4 group-data-[etroit=true]/menu:justify-center group-data-[etroit=true]/menu:px-0">
            <a href="{{ route('accueil') }}" wire:navigate class="flex min-w-0 items-center gap-2.5 transition hover:opacity-90" title="Queen Park">
                <img src="{{ asset('images/q-menu.png') }}" alt="" class="h-9 w-auto shrink-0">
                <span class="truncate font-serif text-lg font-bold tracking-wide group-data-[etroit=true]/menu:hidden">Queen Park</span>
            </a>
            <button type="button" x-on:click="menuOuvert = false; panneau = false" class="ms-auto flex size-8 shrink-0 items-center justify-center rounded-lg text-marque-200 transition hover:bg-white/10 hover:text-white group-data-[etroit=true]/menu:hidden" aria-label="Réduire le menu">
                <i class="bi bi-chevron-double-left"></i>
            </button>
        </div>

        <nav class="qp-defilement flex-1 space-y-1 overflow-y-auto overflow-x-hidden px-3 py-4 text-sm" aria-label="Menu principal">
            @if ($utilisateur?->estServeur())
                <a href="{{ route('serveur.accueil') }}" wire:navigate class="mb-2 flex items-center gap-3 rounded-lg bg-emerald-500/20 px-3 py-2 font-medium text-[#d1fae5] ring-1 ring-emerald-300/30 transition hover:bg-emerald-500/30 group-data-[etroit=true]/menu:justify-center" aria-label="Mon espace serveur">
                    <i class="bi bi-person-badge text-base"></i> <span class="group-data-[etroit=true]/menu:hidden">Mon espace serveur</span>
                </a>
            @endif
            @foreach ($seuls as $cle => $module)
                @include('layouts.partials.lien-menu', ['cle' => $cle, 'module' => $module])
            @endforeach

            @foreach ($groupes as $g)
                @php $cleJs = \Illuminate\Support\Js::from($g['cle']); @endphp
                <div class="pt-2" wire:key="menu-{{ $g['cle'] }}">
                    <button type="button"
                        x-on:click="if (! (panneau || menuOuvert)) { panneau = true; ouverts[{{ $cleJs }}] = true } else { ouverts[{{ $cleJs }}] = ! ouverts[{{ $cleJs }}] }"
                        x-on:mouseenter="if (! (panneau || menuOuvert)) bulle = { texte: {{ \Illuminate\Support\Js::from($g['label']) }}, y: $el.getBoundingClientRect().top + $el.offsetHeight / 2 }" x-on:mouseleave="bulle.texte = ''"
                        @class([
                            'relative flex w-full items-center gap-2.5 rounded-lg px-3 py-1.5 text-left text-[0.7rem] font-semibold tracking-wider uppercase transition hover:text-white',
                            'group-data-[etroit=true]/menu:justify-center group-data-[etroit=true]/menu:py-2.5 group-data-[etroit=true]/menu:text-xl group-data-[etroit=true]/menu:hover:bg-white/10',
                            'text-white group-data-[etroit=true]/menu:bg-white/15' => $g['cle'] === $groupeActif,
                            'text-marque-300' => $g['cle'] !== $groupeActif,
                        ])
                        :aria-expanded="(ouverts[{{ $cleJs }}] ?? false).toString()" aria-label="{{ $g['label'] }}">
                        <i class="bi {{ $g['icone'] }} text-sm group-data-[etroit=true]/menu:text-xl"></i>
                        <span class="flex-1 truncate group-data-[etroit=true]/menu:hidden">{{ $g['label'] }}</span>
                        @if ($nbGroupe = \App\Support\AlertesMenu::groupe(array_keys($g['modules'])))
                            @php $urgentGroupe = \App\Support\AlertesMenu::groupeUrgent(array_keys($g['modules'])); @endphp
                            <span x-show="! ouverts[{{ $cleJs }}] || ! (panneau || menuOuvert)" @class(['size-2 shrink-0 rounded-full group-data-[etroit=true]/menu:absolute group-data-[etroit=true]/menu:top-1 group-data-[etroit=true]/menu:right-1', $urgentGroupe ? 'bg-red-500' : 'bg-amber-400']) title="{{ $nbGroupe }} en attente"></span>
                        @endif
                        <i class="bi bi-chevron-down text-[0.65rem] transition-transform duration-200 group-data-[etroit=true]/menu:hidden" :class="ouverts[{{ $cleJs }}] && 'rotate-180'"></i>
                    </button>
                    <div x-show="ouverts[{{ $cleJs }}] && (panneau || menuOuvert)" x-collapse @if ($g['cle'] !== $groupeActif) x-cloak @endif class="ms-3 space-y-0.5 border-s border-white/10 ps-2 pt-0.5">
                        @foreach ($g['modules'] as $cle => $module)
                            @include('layouts.partials.lien-menu', ['cle' => $cle, 'module' => $module])
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
        <p class="truncate border-t border-white/10 px-5 py-3 text-xs text-marque-300 group-data-[etroit=true]/menu:hidden">Queen Park © {{ date('Y') }}</p>
    </aside>

    {{-- Bulle du nom (survol du menu réduit) --}}
    <div x-cloak x-show="bulle.texte" x-transition.opacity.duration.150ms :style="`top: ${bulle.y}px`"
         class="pointer-events-none fixed left-[88px] z-[60] -translate-y-1/2 rounded-md bg-slate-800 px-2.5 py-1 text-xs font-medium text-white shadow-lg max-lg:hidden"
         x-text="bulle.texte"></div>

    <div class="transition-[padding] duration-300 ease-out lg:pl-72 print:!pl-0" :class="panneau ? 'lg:pl-72' : 'lg:!pl-20'">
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
            @include('layouts.partials.installer-app')
            <livewire:barre.profil :key="'profil'" />
        </header>

        <main class="w-full p-4 sm:p-6 lg:p-8 print:p-0">
            {{ $slot }}
        </main>
    </div>

    @if (\App\Livewire\Barre\PreparerTelephone::visible($utilisateur))
        <livewire:barre.preparer-telephone :key="'preparer-telephone'" />
    @endif
    @include('layouts.partials.fenetre-document')

    @include('layouts.partials.verrou-session')
    @livewireScripts
</body>
</html>
