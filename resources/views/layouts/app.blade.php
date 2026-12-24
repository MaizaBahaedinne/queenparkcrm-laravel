@php
    use App\Support\Modules;
    $utilisateur = auth()->user();
    $menu = Modules::menu($utilisateur);
    // Rubrique de la page en cours : elle est dépliée dans le menu
    $groupeActif = collect($menu)->first(fn ($g) => $g['label'] !== null && collect(array_keys($g['modules']))->contains(fn ($c) => Modules::actif($c)))['cle'] ?? '';
    $groupes = collect($menu)->where('label', '!==', null);
    $seuls = collect($menu)->firstWhere('label', null)['modules'] ?? [];
    $libelleGroupe = $groupes->firstWhere('cle', $groupeActif)['label'] ?? null;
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
<body class="qp-ecran min-h-screen antialiased lg:bg-[#EDE5DC] dark:lg:bg-[#0d0a11] print:!bg-white"
    x-data="{
        menuOuvert: false, panneau: $persist(true).as('qp-panneau'), ouverts: $persist({}).as('qp-menu-ouverts'), bulle: { texte: '', y: 0 }, filtre: '',
        sansAccent(t) { return String(t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase() },
        correspond(t) { return this.filtre.trim() === '' || this.sansAccent(t).includes(this.sansAccent(this.filtre.trim())) },
        chercher() { if (window.innerWidth < 1024) { this.menuOuvert = true } else { this.panneau = true } this.$nextTick(() => this.$refs.filtre?.focus()) },
        allerPremier() { [...this.$refs.nav.querySelectorAll('a[href]')].find(a => a.offsetParent !== null)?.click() },
    }"
    x-init="if (@js($groupeActif) !== '') ouverts[@js($groupeActif)] = true"
    x-on:keydown.escape.window="menuOuvert = false"
    x-on:keydown.ctrl.k.window.prevent="chercher()" x-on:keydown.meta.k.window.prevent="chercher()">

    {{-- Écran de chargement : seulement à la première ouverture (pas entre deux pages) --}}
    @unless (request()->hasHeader('X-Livewire-Navigate'))
        <div class="qp-prechargement print:hidden" id="qp-prechargement" aria-hidden="true"><span></span></div>
        <script>
            window.addEventListener('load', () => setTimeout(() => document.getElementById('qp-prechargement')?.classList.add('qp-fini'), 150));
        </script>
    @endunless

    {{-- Fond sombre derrière le menu sur mobile --}}
    <div x-cloak x-show="menuOuvert" x-transition.opacity.duration.250ms @click="menuOuvert = false"
         class="fixed inset-0 z-40 bg-[#211527]/45 backdrop-blur-[2px] lg:hidden"></div>

    {{-- Bande ivoire au-dessus du panneau de contenu : le contenu qui défile passe dessous (grand écran) --}}
    <div class="fixed inset-x-0 top-0 z-30 hidden h-4 bg-[#EDE5DC] lg:block dark:bg-[#0d0a11] print:!hidden" aria-hidden="true"></div>

    {{-- Menu flottant : une carte aubergine détachée du bord. Ouvert : rubriques dépliables ; réduit (bouton ☰) : les icônes seules. --}}
    <aside class="group/menu fixed top-3 bottom-3 left-3 z-50 flex w-64 -translate-x-[110%] flex-col rounded-[22px] bg-[#211527] text-[#d6cbd9] shadow-2xl shadow-[#211527]/40 transition-[width,transform] duration-300 ease-out lg:top-4 lg:bottom-4 lg:left-4 lg:translate-x-0 print:hidden"
        :class="[! (panneau || menuOuvert) && 'lg:!w-20', menuOuvert && '!translate-x-0']" :data-etroit="(panneau || menuOuvert) ? 'false' : 'true'">
        <div class="flex h-16 shrink-0 items-center gap-2.5 px-4 group-data-[etroit=true]/menu:justify-center group-data-[etroit=true]/menu:px-0">
            <a href="{{ route('accueil') }}" wire:navigate class="flex min-w-0 items-center gap-2.5 transition hover:opacity-90" title="Queen Park">
                <x-qp.logo taille="size-10" />
                <span class="truncate font-serif text-lg font-bold tracking-wide text-[#F8F5F0] group-data-[etroit=true]/menu:hidden">Queen Park</span>
            </a>
            <button type="button" x-on:click="menuOuvert = false; panneau = false" class="ms-auto flex size-8 shrink-0 items-center justify-center rounded-lg text-[#a898ad] transition hover:bg-white/10 hover:text-white group-data-[etroit=true]/menu:hidden" aria-label="Réduire le menu">
                <i class="bi bi-chevron-double-left"></i>
            </button>
        </div>

        {{-- Recherche dans le menu (Ctrl K) : filtre les pages, Entrée ouvre la première --}}
        <div class="px-3 pb-3">
            <label class="flex h-10 items-center gap-2 rounded-xl bg-white/[0.06] px-3 text-[#a898ad] ring-[#C3A477]/50 transition focus-within:ring-1 group-data-[etroit=true]/menu:hidden">
                <i class="bi bi-search text-sm"></i>
                <input type="search" x-ref="filtre" x-model="filtre" placeholder="Rechercher" aria-label="Rechercher une page du menu"
                    x-on:keydown.enter.prevent="allerPremier()" x-on:keydown.escape.stop="filtre = ''; $el.blur()"
                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-[#F8F5F0] placeholder:text-[#a898ad] focus:ring-0 focus:outline-none">
                <kbd class="hidden rounded-md border border-white/15 px-1.5 font-sans text-[10px] lg:inline">Ctrl K</kbd>
            </label>
            <button type="button" x-on:click="chercher()" class="hidden h-10 w-full items-center justify-center rounded-xl text-lg text-[#a898ad] transition hover:bg-white/10 hover:text-white group-data-[etroit=true]/menu:flex" aria-label="Rechercher une page">
                <i class="bi bi-search"></i>
            </button>
        </div>

        <nav x-ref="nav" class="qp-defilement flex-1 space-y-0.5 overflow-y-auto overflow-x-hidden px-3 pb-3 text-sm" aria-label="Menu principal">
            @if ($utilisateur?->estServeur())
                <a href="{{ route('serveur.accueil') }}" wire:navigate x-show="correspond('Mon espace serveur')" class="mb-2 flex items-center gap-3 rounded-xl bg-emerald-500/15 px-3 py-2.5 font-medium text-[#d1fae5] ring-1 ring-emerald-300/25 transition hover:bg-emerald-500/25 group-data-[etroit=true]/menu:justify-center" aria-label="Mon espace serveur">
                    <i class="bi bi-person-badge text-base"></i> <span class="group-data-[etroit=true]/menu:hidden">Mon espace serveur</span>
                </a>
            @endif
            @foreach ($seuls as $cle => $module)
                @include('layouts.partials.lien-menu', ['cle' => $cle, 'module' => $module, 'sous' => false, 'recherche' => $module['label']])
            @endforeach

            @foreach ($groupes as $g)
                @php
                    $cleJs = \Illuminate\Support\Js::from($g['cle']);
                    $recherche = \Illuminate\Support\Js::from($g['label'].' '.collect($g['modules'])->pluck('label')->implode(' '));
                    $estActif = $g['cle'] === $groupeActif;
                @endphp
                <div wire:key="menu-{{ $g['cle'] }}" x-show="correspond({{ $recherche }})">
                    <button type="button"
                        x-on:click="if (! (panneau || menuOuvert)) { panneau = true; ouverts[{{ $cleJs }}] = true } else { ouverts[{{ $cleJs }}] = ! ouverts[{{ $cleJs }}] }"
                        x-on:mouseenter="if (! (panneau || menuOuvert)) bulle = { texte: {{ \Illuminate\Support\Js::from($g['label']) }}, y: $el.getBoundingClientRect().top + $el.offsetHeight / 2 }" x-on:mouseleave="bulle.texte = ''"
                        @class([
                            'relative flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition duration-200',
                            'group-data-[etroit=true]/menu:justify-center group-data-[etroit=true]/menu:px-0',
                            'bg-[#F8F5F0] font-semibold text-[#211527] shadow-sm' => $estActif,
                            'hover:bg-white/[0.06] hover:text-white' => ! $estActif,
                        ])
                        :aria-expanded="(ouverts[{{ $cleJs }}] ?? false).toString()" aria-label="{{ $g['label'] }}">
                        <i @class(['bi text-base group-data-[etroit=true]/menu:text-lg', $g['icone'], 'text-[#4B1F5C]' => $estActif])></i>
                        <span class="flex-1 truncate group-data-[etroit=true]/menu:hidden">{{ $g['label'] }}</span>
                        @if ($nbGroupe = \App\Support\AlertesMenu::groupe(array_keys($g['modules'])))
                            @php $urgentGroupe = \App\Support\AlertesMenu::groupeUrgent(array_keys($g['modules'])); @endphp
                            <span x-show="! ouverts[{{ $cleJs }}] || ! (panneau || menuOuvert)" @class(['size-2 shrink-0 rounded-full group-data-[etroit=true]/menu:absolute group-data-[etroit=true]/menu:top-1.5 group-data-[etroit=true]/menu:right-2', $urgentGroupe ? 'bg-red-500' : 'bg-[#C3A477]']) title="{{ $nbGroupe }} en attente"></span>
                        @endif
                        <i class="bi bi-chevron-down text-[0.65rem] opacity-70 transition-transform duration-200 group-data-[etroit=true]/menu:hidden" :class="(ouverts[{{ $cleJs }}] || filtre) && 'rotate-180'"></i>
                    </button>
                    <div x-show="(ouverts[{{ $cleJs }}] || filtre.trim() !== '') && (panneau || menuOuvert)" x-collapse @if (! $estActif) x-cloak @endif class="my-1 ms-[1.3rem] flex flex-col border-s border-[#C3A477]/30 ps-3">
                        @foreach ($g['modules'] as $cle => $module)
                            @include('layouts.partials.lien-menu', ['cle' => $cle, 'module' => $module, 'sous' => true, 'recherche' => $module['label'].' '.$g['label']])
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        @if ($utilisateur)
            <div class="m-3 mt-0 flex items-center gap-2.5 rounded-2xl bg-white/[0.06] p-2.5 group-data-[etroit=true]/menu:justify-center group-data-[etroit=true]/menu:bg-transparent">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#C3A477] text-xs font-semibold text-[#211527]" aria-hidden="true">{{ $utilisateur->initiales }}</span>
                <div class="min-w-0 group-data-[etroit=true]/menu:hidden">
                    <p class="truncate text-[13px] font-medium text-[#F8F5F0]">{{ $utilisateur->nom }}</p>
                    <p class="truncate text-[11px] text-[#a898ad]">{{ $utilisateur->libelleRole() }}</p>
                </div>
            </div>
        @endif
    </aside>

    {{-- Bulle du nom (survol du menu réduit) --}}
    <div x-cloak x-show="bulle.texte" x-transition.opacity.duration.150ms :style="`top: ${bulle.y}px`"
         class="pointer-events-none fixed left-[108px] z-[60] -translate-y-1/2 rounded-md bg-[#211527] px-2.5 py-1 text-xs font-medium text-white shadow-lg max-lg:hidden"
         x-text="bulle.texte"></div>

    {{-- Panneau de contenu : carte perle arrondie à droite du menu (grand écran) --}}
    <div class="transition-[padding] duration-300 ease-out lg:py-4 lg:pr-4 lg:pl-[18rem] print:!p-0" :class="panneau ? 'lg:pl-[18rem]' : 'lg:!pl-[7.5rem]'">
        <div class="min-h-screen bg-fond lg:min-h-[calc(100vh-2rem)] lg:rounded-[22px] lg:shadow-sm print:!min-h-0 print:!rounded-none print:!shadow-none">
        {{-- Barre du haut : chemin de la page, demandes du jour J, notifications, messages des clients, compte --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-2 border-b border-trait bg-fond/85 px-4 backdrop-blur-md sm:gap-3 sm:px-6 lg:top-4 lg:rounded-t-[22px] lg:px-8 print:hidden">
            <button type="button" x-on:click="window.innerWidth < 1024 ? menuOuvert = !menuOuvert : panneau = !panneau"
                class="qp-burger qp-bouton-icone size-10 flex-col !items-start justify-center px-2.5 text-qp-800"
                :class="(window.innerWidth < 1024 ? menuOuvert : panneau) && 'ouvert'" aria-label="Menu"><span></span><span></span><span></span></button>
            <p class="min-w-0 flex-1 truncate text-base">
                @if ($libelleGroupe)
                    <span class="hidden text-slate-400 sm:inline">{{ $libelleGroupe }} <span class="px-1 text-slate-300">/</span></span>
                @endif
                <span class="font-medium text-slate-700">{{ $title ?? 'Queen Park' }}</span>
            </p>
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
    </div>

    @if (\App\Livewire\Barre\PreparerTelephone::visible($utilisateur))
        <livewire:barre.preparer-telephone :key="'preparer-telephone'" />
    @endif
    @include('layouts.partials.fenetre-document')

    @include('layouts.partials.verrou-session')
    @livewireScripts
</body>
</html>
