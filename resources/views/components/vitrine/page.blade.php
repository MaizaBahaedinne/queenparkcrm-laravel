@props(['titre' => null, 'description' => null, 'transparent' => false, 'image' => null, 'jsonLd' => [], 'ariane' => [], 'titreSeo' => null])
{{--
    🌐 Mise en page du site vitrine : en-tête (menu, langues, devis), contenu, pied de page, bouton WhatsApp.
    transparent : l'en-tête est posé sur la grande photo de l'accueil, puis devient blanc au défilement.
--}}
@php
    use App\Services\Vitrine\SiteVitrine;
    $langue = app()->getLocale();
    $rtl = $langue === 'ar';
    $societe = config('queenpark.societe');
    $route = request()->route();
    $nomRoute = $route?->getName();
    $lienLangue = fn (string $l) => $nomRoute && str_starts_with($nomRoute, 'vitrine.') && $nomRoute !== 'vitrine.racine'
        ? route($nomRoute, array_merge($route->parameters(), ['langue' => $l]))
        : route('vitrine.accueil', ['langue' => $l]);
    // Galerie sans photo : retirée du menu, du menu mobile et du pied de page
    $avecGalerie = app(SiteVitrine::class)->galerie(1)->isNotEmpty();
    // Menu : clé => routes qui l'allument. « prestations » ouvre un sous-menu.
    $menu = [
        'salles' => ['vitrine.salles', 'vitrine.salle'],
        'artistes' => ['vitrine.artistes', 'vitrine.artiste'],
        'prestations' => ['vitrine.services', 'vitrine.photographe', 'vitrine.limousine'],
        ...($avecGalerie ? ['galerie' => ['vitrine.galerie']] : []),
        'avis' => ['vitrine.avis'],
        'apropos' => ['vitrine.apropos'],
    ];
    $prestations = [
        ['vitrine.services', 'bi-music-note-beamed', __('vitrine.menu.troupe'), '#troupe'],
        ['vitrine.photographe', 'bi-camera-fill', __('vitrine.menu.photographe'), ''],
        ['vitrine.limousine', 'bi-car-front-fill', __('vitrine.menu.limousine'), ''],
        ['vitrine.services', 'bi-stars', __('vitrine.services.titre'), ''],
    ];
    $liensMobile = [['vitrine.accueil', 'accueil'], ['vitrine.salles', 'salles'], ['vitrine.artistes', 'artistes'], ['vitrine.photographe', 'photographe'], ['vitrine.limousine', 'limousine'],
        ['vitrine.services', 'services'], ...($avecGalerie ? [['vitrine.galerie', 'galerie']] : []), ['vitrine.avis', 'avis'], ['vitrine.apropos', 'apropos'], ['vitrine.disponibilite', 'disponibilite']];
    $libellesLangues = ['fr' => 'FR', 'ar' => 'ع', 'en' => 'EN'];
    // titreSeo : titre plus parlant pour Google que le nom affiché (ex. la fiche d'une salle).
    $titreComplet = ($titreSeo ?: $titre) ? ($titreSeo ?: $titre).' · Queen Park' : 'Queen Park · '.__('vitrine.titre_accueil');
    $description = $description ?: __('vitrine.meta_description');
    $whatsapp = 'https://wa.me/'.$societe['whatsapp'];
    $image = $image ?: asset('images/logo.png');

    $cx = \App\Services\Vitrine\Connecteurs::valeurs();
    $avecFaq = app(SiteVitrine::class)->faq()->isNotEmpty();
    $colonnesPied = [
        __('vitrine.pied.liens') => array_values(array_filter([['vitrine.salles', 'salles'], ['vitrine.artistes', 'artistes'], $avecGalerie ? ['vitrine.galerie', 'galerie'] : null, ['vitrine.avis', 'avis'], ['vitrine.apropos', 'apropos'], $avecFaq ? ['vitrine.faq', 'faq'] : null])),
        __('vitrine.menu.prestations') => [['vitrine.services', 'troupe'], ['vitrine.photographe', 'photographe'], ['vitrine.limousine', 'limousine'], ['vitrine.disponibilite', 'disponibilite'], ['vitrine.devis', 'devis'], ['vitrine.programmer', 'programmer']],
    ];
    // Données structurées (schema.org) : l'établissement, le site, le fil d'Ariane et ce que la page ajoute.
    $seo = config('queenpark.vitrine');
    $accueil = route('vitrine.accueil', ['langue' => $langue]);
    $idLieu = route('vitrine.accueil', ['langue' => 'fr']).'#queen-park';
    $graphe = [
        [
            '@type' => ['EventVenue', 'LocalBusiness'], '@id' => $idLieu, 'name' => 'Queen Park',
            'description' => __('vitrine.meta_description'), 'url' => $accueil,
            'logo' => asset('images/logo.png'), 'image' => $image,
            'telephone' => $societe['telephones'][0] ?? null,
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $seo['adresse']['rue'], 'addressLocality' => $seo['adresse']['ville'],
                'addressRegion' => $seo['adresse']['region'], 'postalCode' => $seo['adresse']['code_postal'], 'addressCountry' => $seo['adresse']['pays']],
            'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $seo['geo']['lat'], 'longitude' => $seo['geo']['lng']],
            'hasMap' => $cx['fiche_google'] ?: $seo['fiche_maps'],
            'areaServed' => ['Ben Arous', 'Tunis', 'Mornag', 'Tunisie'],
            'knowsLanguage' => ['fr', 'ar', 'en'],
            'sameAs' => array_values(array_filter([$cx['fiche_google'], $societe['facebook'] ?? null, $societe['instagram'] ?? null, $societe['tiktok'] ?? null, $societe['youtube'] ?? null, $societe['linkedin'] ?? null])),
        ],
        ['@type' => 'WebSite', '@id' => url('/').'#site', 'url' => $accueil, 'name' => 'Queen Park', 'inLanguage' => $langue, 'publisher' => ['@id' => $idLieu]],
    ];
    if ($titre) {
        $etapes = array_merge([[__('vitrine.menu.accueil'), $accueil]], $ariane, [[$titre, url()->current()]]);
        $graphe[] = ['@type' => 'BreadcrumbList', 'itemListElement' => collect($etapes)->values()
            ->map(fn ($e, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $e[0], 'item' => $e[1]])->all()];
    }
    $graphe = array_merge($graphe, $jsonLd);
    // Encodé ici : écrit dans {!! !!}, « @context » serait pris pour une directive Blade.
    $schema = json_encode(['@context' => 'https://schema.org', '@graph' => $graphe], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
@endphp
<!DOCTYPE html>
<html lang="{{ $langue }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" class="no-js">
<head>
    <script>document.documentElement.classList.replace('no-js', 'js');</script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titreComplet }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ config('queenpark.vitrine.noindex') ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1' }}">
    <link rel="icon" href="{{ asset('images/q-menu.png') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @foreach (SiteVitrine::LANGUES as $l)
        <link rel="alternate" hreflang="{{ $l }}" href="{{ $lienLangue($l) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $lienLangue('fr') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Queen Park">
    <meta property="og:title" content="{{ $titreComplet }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:locale" content="{{ ['fr' => 'fr_TN', 'ar' => 'ar_TN', 'en' => 'en_US'][$langue] }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $image }}">
    @foreach (array_diff(SiteVitrine::LANGUES, [$langue]) as $l)
        <meta property="og:locale:alternate" content="{{ ['fr' => 'fr_TN', 'ar' => 'ar_TN', 'en' => 'en_US'][$l] }}">
    @endforeach
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $titreComplet }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $image }}">
    <meta name="geo.region" content="TN-13">
    <meta name="geo.placename" content="{{ $seo['adresse']['ville'] }}, {{ $seo['adresse']['region'] }}">
    <meta name="geo.position" content="{{ $seo['geo']['lat'] }};{{ $seo['geo']['lng'] }}">
    <meta name="ICBM" content="{{ $seo['geo']['lat'] }}, {{ $seo['geo']['lng'] }}">
    <meta name="theme-color" content="#4b1f5c">
    {{-- Connecteurs réglés dans l'administration (Site vitrine → Connecteurs & SEO) --}}
    @if ($cx['google_verification'])<meta name="google-site-verification" content="{{ $cx['google_verification'] }}">@endif
    @if ($cx['bing_verification'])<meta name="msvalidate.01" content="{{ $cx['bing_verification'] }}">@endif
    @if ($cx['ga4'] && ! config('queenpark.vitrine.noindex'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $cx['ga4'] }}"></script>
        <script>window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', @js($cx['ga4']));</script>
    @endif
    @vite(['resources/css/vitrine.css', 'resources/js/vitrine.js'])
    @livewireStyles
    <script type="application/ld+json">{!! $schema !!}</script>
</head>
<body x-data="{ menu: false, haut: {{ $transparent ? 'true' : 'false' }} }" @scroll.window="haut = {{ $transparent ? 'window.scrollY < 40' : 'false' }}" @keydown.escape.window="menu = false" :class="menu && 'overflow-hidden'">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[90] focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:text-marque-800">{{ $rtl ? 'إلى المحتوى' : ($langue === 'en' ? 'Skip to content' : 'Aller au contenu') }}</a>

    {{-- Fil doré : avancement de la lecture --}}
    <div class="v-barre-lecture pointer-events-none fixed inset-x-0 top-0 z-[70] h-0.5 origin-left bg-gradient-to-r from-or-600 via-or-300 to-or-600 rtl:origin-right" aria-hidden="true"></div>

    {{-- En-tête --}}
    <header class="fixed inset-x-0 top-0 z-50 transition-all duration-700 ease-luxe"
        :class="haut && ! menu ? 'bg-transparent py-5' : (menu ? 'bg-transparent py-3' : 'bg-creme/85 py-2.5 shadow-[0_10px_40px_-20px_rgb(38_13_48/0.35)] backdrop-blur-xl')">
        <div class="v-conteneur flex items-center justify-between gap-3 xl:gap-6">
            <a href="{{ route('vitrine.accueil') }}" class="relative z-10 flex shrink-0 items-center" aria-label="Queen Park — {{ __('vitrine.menu.accueil') }}">
                <img src="{{ asset('images/logo.png') }}" alt="Queen Park" class="h-12 w-auto transition-all duration-700 ease-luxe sm:h-14" :class="haut || menu ? 'drop-shadow-[0_2px_10px_rgb(0_0_0/0.4)] sm:h-16' : ''">
            </a>

            <nav class="hidden items-center lg:flex" aria-label="Menu">
                @foreach ($menu as $cle => $routes)
                    @php $actif = in_array($nomRoute, $routes, true); @endphp
                    @if ($cle === 'prestations')
                        <div class="relative" x-data="{ o: false }" @mouseenter="o = true" @mouseleave="o = false" @keydown.escape.stop="o = false">
                            <button type="button" @click="o = ! o" :aria-expanded="o" aria-controls="sous-menu-prestations"
                                class="relative flex items-center gap-1 rounded-full px-3 py-2 text-sm font-medium whitespace-nowrap transition xl:px-4 after:absolute after:inset-x-4 after:bottom-1 after:h-px after:origin-center after:scale-x-0 after:bg-or-500 after:transition after:duration-500 hover:after:scale-x-100 {{ $actif ? 'after:scale-x-100' : '' }}"
                                :class="haut && ! menu ? 'text-white hover:text-or-200' : '{{ $actif ? 'text-marque-900' : 'text-slate-600 hover:text-marque-900' }}'">
                                {{ __('vitrine.menu.prestations') }} <i class="bi bi-chevron-down text-[0.6rem] transition duration-300" :class="o && 'rotate-180'"></i>
                            </button>
                            <div id="sous-menu-prestations" x-show="o" x-cloak x-transition:enter="transition duration-500 ease-luxe" x-transition:enter-start="opacity-0 translate-y-2" x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0"
                                class="absolute top-full w-80 pt-3 ltr:left-1/2 ltr:-translate-x-1/2 rtl:right-1/2 rtl:translate-x-1/2">
                                <div class="overflow-hidden rounded-3xl bg-white p-2 shadow-2xl shadow-marque-950/20 ring-1 ring-marque-900/5">
                                    @foreach ($prestations as [$route, $icone, $libelle, $ancre])
                                        <a href="{{ route($route).$ancre }}" class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 transition hover:bg-marque-50">
                                            <span class="flex size-10 items-center justify-center rounded-xl bg-marque-50 text-marque-700 transition duration-500 group-hover:bg-or-500 group-hover:text-white"><i class="bi {{ $icone }}"></i></span>
                                            <span class="text-sm font-semibold text-marque-900">{{ $libelle }}</span>
                                            <i class="bi bi-arrow-right ms-auto text-or-500 opacity-0 transition duration-500 group-hover:opacity-100 rtl:rotate-180"></i>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ route($routes[0]) }}" @if ($actif) aria-current="page" @endif
                            class="relative rounded-full px-3 py-2 text-sm font-medium whitespace-nowrap transition xl:px-4 after:absolute after:inset-x-4 after:bottom-1 after:h-px after:origin-center after:scale-x-0 after:bg-or-500 after:transition after:duration-500 hover:after:scale-x-100 {{ $actif ? 'after:scale-x-100' : '' }}"
                            :class="haut && ! menu ? 'text-white hover:text-or-200' : '{{ $actif ? 'text-marque-900' : 'text-slate-600 hover:text-marque-900' }}'">{{ __("vitrine.menu.$cle") }}</a>
                    @endif
                @endforeach
            </nav>

            <div class="relative z-10 flex items-center gap-2">
                <div class="hidden items-center rounded-full border p-0.5 text-xs font-semibold sm:flex" :class="haut || menu ? 'border-white/25' : 'border-marque-100'">
                    @foreach ($libellesLangues as $l => $lib)
                        <a href="{{ $lienLangue($l) }}" hreflang="{{ $l }}" lang="{{ $l }}" @if ($l === $langue) aria-current="true" @endif
                            class="rounded-full px-2.5 py-1 transition {{ $l === $langue ? 'bg-or-500 text-marque-950' : '' }}"
                            @if ($l !== $langue) :class="haut || menu ? 'text-white/75 hover:text-white' : 'text-slate-500 hover:text-marque-800'" @endif>{{ $lib }}</a>
                    @endforeach
                </div>
                <a href="{{ route('vitrine.disponibilite') }}" title="{{ __('vitrine.menu.disponibilite') }}" class="hidden size-10 items-center justify-center rounded-full border text-base transition xl:flex"
                    :class="haut ? 'border-white/30 text-white hover:bg-white/10' : 'border-marque-100 text-marque-800 hover:border-or-400'"><i class="bi bi-calendar-heart"></i><span class="sr-only">{{ __('vitrine.menu.disponibilite') }}</span></a>
                <a href="{{ route('client.connexion') }}" title="{{ __('vitrine.menu.espace_maries') }}" class="hidden size-10 items-center justify-center rounded-full border text-base transition lg:flex"
                    :class="haut ? 'border-white/30 text-white hover:bg-white/10' : 'border-marque-100 text-marque-800 hover:border-or-400'"><i class="bi bi-heart-fill text-or-500"></i><span class="sr-only">{{ __('vitrine.menu.espace_maries') }}</span></a>
                <a href="{{ route('vitrine.programmer') }}" class="v-bouton-or hidden !px-5 !py-2.5 whitespace-nowrap md:inline-flex"><i class="bi bi-stars"></i> {{ __('vitrine.menu.programmer') }}</a>
                <button type="button" class="flex size-11 items-center justify-center rounded-full text-2xl transition lg:hidden" @click="menu = ! menu"
                    :class="haut || menu ? 'text-white' : 'text-marque-800 hover:bg-marque-50'" :aria-expanded="menu" aria-controls="menu-mobile" aria-label="{{ __('vitrine.menu.ouvrir_menu') }}">
                    <i class="bi" :class="menu ? 'bi-x-lg' : 'bi-list'"></i>
                </button>
            </div>
        </div>
    </header>

    {{-- Menu mobile : plein écran, liens qui montent un à un --}}
    <div id="menu-mobile" x-show="menu" x-cloak x-transition:enter="transition duration-500 ease-luxe" x-transition:enter-start="opacity-0" x-transition:leave="transition duration-300" x-transition:leave-end="opacity-0"
        class="v-grain fixed inset-0 z-40 overflow-y-auto bg-nuit lg:hidden">
        <div class="pointer-events-none absolute -top-32 size-96 rounded-full bg-marque-700/40 blur-3xl ltr:-right-24 rtl:-left-24"></div>
        <div class="pointer-events-none absolute -bottom-40 size-96 rounded-full bg-or-600/20 blur-3xl ltr:-left-24 rtl:-right-24"></div>
        <nav class="v-conteneur relative flex min-h-full flex-col pt-28 pb-10" aria-label="Menu">
            @foreach ($liensMobile as [$route, $cle])
                <a href="{{ route($route) }}" class="animate-monte border-b border-white/10 py-3.5 font-titre text-3xl text-white transition hover:text-or-300 {{ $nomRoute === $route ? '!text-or-300' : '' }}" style="animation-delay: {{ 60 + $loop->index * 55 }}ms">{{ __("vitrine.menu.$cle") }}</a>
            @endforeach
            <a href="{{ route('vitrine.programmer') }}" class="v-bouton-or mt-8 animate-monte" style="animation-delay: 650ms"><i class="bi bi-stars"></i> {{ __('vitrine.menu.programmer') }}</a>
            <a href="{{ route('client.connexion') }}" class="v-bouton-verre mt-3 animate-monte" style="animation-delay: 700ms"><i class="bi bi-heart-fill text-or-400"></i> {{ __('vitrine.menu.espace_maries') }}</a>
            <div class="mt-8 flex justify-center gap-2">
                @foreach ($libellesLangues as $l => $lib)
                    <a href="{{ $lienLangue($l) }}" lang="{{ $l }}" class="rounded-full border px-4 py-2 text-sm font-semibold {{ $l === $langue ? 'border-or-500 bg-or-500 text-marque-950' : 'border-white/20 text-white/80' }}">{{ __('vitrine.langue', [], $l) }}</a>
                @endforeach
            </div>
        </nav>
    </div>

    <main id="contenu">
        {{ $slot }}
    </main>

    {{-- Pied de page --}}
    <footer class="v-grain relative isolate overflow-hidden bg-nuit text-marque-100">
        <div class="pointer-events-none absolute -top-48 left-1/2 -z-10 size-[40rem] -translate-x-1/2 rounded-full bg-marque-700/30 blur-3xl"></div>

        @unless ($nomRoute === 'vitrine.programmer')
            {{-- Invitation au simulateur --}}
            <div class="v-conteneur relative pt-20 text-center">
                <p class="v-surtitre v-revele !text-or-300">{{ __('vitrine.luxe.programmer_surtitre') }}</p>
                <h2 class="v-revele mx-auto mt-4 max-w-3xl font-titre text-4xl leading-tight text-white sm:text-5xl" style="--d: 100ms">{{ __('vitrine.luxe.programmer_titre') }}</h2>
                <p class="v-revele mx-auto mt-5 max-w-2xl text-marque-200" style="--d: 180ms">{{ __('vitrine.luxe.programmer_texte') }}</p>
                <div class="v-revele mt-9 flex flex-wrap justify-center gap-3" style="--d: 260ms">
                    <a href="{{ route('vitrine.programmer') }}" class="v-bouton-or"><i class="bi bi-stars"></i> {{ __('vitrine.menu.programmer') }}</a>
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="v-bouton-verre"><i class="bi bi-whatsapp"></i> {{ __('vitrine.contact.whatsapp') }}</a>
                </div>
            </div>
        @endunless

        {{-- Mots qui défilent --}}
        <div class="v-defile relative mt-20 overflow-hidden border-y border-white/10 py-6" aria-hidden="true">
            <div class="flex w-max animate-defile gap-12 font-titre text-3xl whitespace-nowrap text-white/80 italic sm:text-4xl">
                @foreach ([1, 2] as $_)
                    @foreach (__('vitrine.luxe.marquee') as $mot)
                        <span class="flex items-center gap-12">{{ $mot }} <i class="bi bi-suit-diamond-fill text-sm text-or-500 not-italic"></i></span>
                    @endforeach
                @endforeach
            </div>
        </div>

        <div class="v-conteneur relative grid gap-12 py-16 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr]">
            <div>
                <img src="{{ asset('images/logo.png') }}" alt="Queen Park" class="h-16 w-auto">
                <p class="mt-5 max-w-sm text-sm leading-relaxed text-marque-200">{{ app(SiteVitrine::class)->texte('apropos_texte', $langue) }}</p>
                <div class="mt-6 flex gap-3">
                    @foreach (['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'tiktok' => 'bi-tiktok', 'youtube' => 'bi-youtube', 'linkedin' => 'bi-linkedin'] as $reseau => $icone)
                        @if (! empty($societe[$reseau]))
                            <a href="{{ $societe[$reseau] }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($reseau) }}"
                                class="flex size-11 items-center justify-center rounded-full border border-white/15 text-lg text-white transition duration-500 hover:-translate-y-1 hover:border-or-400 hover:bg-or-500 hover:text-marque-950"><i class="bi {{ $icone }}"></i></a>
                        @endif
                    @endforeach
                </div>
            </div>
            @foreach ($colonnesPied as $titreColonne => $liens)
                <div>
                    <h2 class="font-titre text-lg text-white">{{ $titreColonne }}</h2>
                    <ul class="mt-5 space-y-2.5 text-sm">
                        @foreach ($liens as [$route, $cle])
                            <li><a href="{{ route($route) }}" class="text-marque-200 transition hover:text-or-300">{{ __("vitrine.menu.$cle") }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
            <div>
                <h2 class="font-titre text-lg text-white">{{ __('vitrine.contact.titre') }}</h2>
                <ul class="mt-5 space-y-3 text-sm">
                    <li class="flex gap-3"><i class="bi bi-geo-alt-fill text-or-400"></i>
                        <a href="{{ config('queenpark.limousine.lien_queen_park') }}" target="_blank" rel="noopener" class="text-marque-200 hover:text-or-300">{{ $societe['adresse'] }}</a></li>
                    @foreach ($societe['telephones'] as $tel)
                        <li class="flex gap-3"><i class="bi bi-telephone-fill text-or-400"></i> <a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" dir="ltr" class="text-marque-200 hover:text-or-300">{{ $tel }}</a></li>
                    @endforeach
                    <li class="flex gap-3"><i class="bi bi-envelope-fill text-or-400"></i> {{-- adresse écrite par le navigateur (à l'envers dans la page) : invisible pour les robots qui ramassent les e-mails --}}
                        <a href="{{ route('vitrine.devis', ['langue' => $langue]) }}" data-m="{{ strrev((string) $societe['email']) }}" x-data
                            x-init="const m = $el.dataset.m.split('').reverse().join(''); $el.href = 'mailto:' + m; $el.textContent = m"
                            class="break-all text-marque-200 hover:text-or-300">{{ __('vitrine.contact.ecrire') }}</a></li>
                    <li class="flex gap-3"><i class="bi bi-heart-fill text-or-400"></i> <a href="{{ route('client.connexion') }}" class="text-marque-200 hover:text-or-300">{{ __('vitrine.menu.espace_maries') }}</a></li>
                </ul>
            </div>
        </div>
        <div class="relative border-t border-white/10">
            <p class="v-conteneur py-6 text-center text-xs text-marque-300">© {{ date('Y') }} Queen Park — {{ __('vitrine.pied.droits') }}</p>
        </div>
    </footer>

    {{-- 📱 Mobile : barre d'action en bas (appeler, WhatsApp, devis) ; elle remplace le bouton flottant qui cachait le haut des pages --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-3 border-t border-marque-100 bg-white/95 pb-[env(safe-area-inset-bottom)] text-xs font-semibold shadow-[0_-8px_24px_-12px_rgb(38_13_48/0.35)] backdrop-blur sm:hidden" aria-label="{{ __('vitrine.contact.actions') }}">
        @if ($telAppel = $societe['telephones'][0] ?? null)
            <a href="tel:{{ preg_replace('/[^\d+]/', '', $telAppel) }}" class="flex flex-col items-center gap-0.5 py-2.5 text-marque-800"><i class="bi bi-telephone-fill text-lg"></i> {{ __('vitrine.contact.appeler') }}</a>
        @endif
        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="flex flex-col items-center gap-0.5 py-2.5 text-[#128c4a]"><i class="bi bi-whatsapp text-lg"></i> WhatsApp</a>
        <a href="{{ route('vitrine.devis', ['langue' => $langue]) }}" class="m-1.5 flex flex-col items-center justify-center gap-0.5 rounded-xl bg-marque-800 py-1.5 text-white"><i class="bi bi-envelope-paper-heart text-lg"></i> {{ __('vitrine.contact.devis_court') }}</a>
    </nav>
    <div class="h-16 sm:hidden" aria-hidden="true"></div>

    {{-- WhatsApp (ordinateur et tablette) --}}
    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" aria-label="{{ __('vitrine.contact.whatsapp') }}"
        class="group fixed bottom-5 z-30 hidden size-14 sm:flex items-center justify-center rounded-full bg-[#25d366] text-3xl text-white shadow-xl shadow-emerald-900/30 transition duration-500 hover:scale-110 {{ $rtl ? 'left-5' : 'right-5' }}">
        <span class="absolute inset-0 animate-ping rounded-full bg-[#25d366]/40 [animation-duration:2.8s]"></span>
        <i class="bi bi-whatsapp relative"></i>
    </a>

    @livewireScripts
</body>
</html>
