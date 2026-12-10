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
    $menu = ['accueil', 'salles', 'services', 'avis', 'galerie', 'disponibilite'];
    $libellesLangues = ['fr' => 'FR', 'ar' => 'ع', 'en' => 'EN'];
    // titreSeo : titre plus parlant pour Google que le nom affiché (ex. la fiche d'une salle).
    $titreComplet = ($titreSeo ?: $titre) ? ($titreSeo ?: $titre).' · Queen Park' : 'Queen Park · '.__('vitrine.titre_accueil');
    $description = $description ?: __('vitrine.meta_description');
    $whatsapp = 'https://wa.me/'.$societe['whatsapp'];
    $image = $image ?: asset('images/logo.png');

    $cx = \App\Services\Vitrine\Connecteurs::valeurs();
    $avecFaq = app(SiteVitrine::class)->faq()->isNotEmpty();
    // Données structurées (schema.org) : l'établissement, le site, le fil d'Ariane et ce que la page ajoute.
    $seo = config('queenpark.vitrine');
    $accueil = route('vitrine.accueil', ['langue' => $langue]);
    $idLieu = route('vitrine.accueil', ['langue' => 'fr']).'#queen-park';
    $graphe = [
        [
            '@type' => ['EventVenue', 'LocalBusiness'], '@id' => $idLieu, 'name' => 'Queen Park',
            'description' => __('vitrine.meta_description'), 'url' => $accueil,
            'logo' => asset('images/logo.png'), 'image' => $image,
            'telephone' => $societe['telephones'][0] ?? null, 'email' => $societe['email'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $seo['adresse']['rue'], 'addressLocality' => $seo['adresse']['ville'],
                'addressRegion' => $seo['adresse']['region'], 'postalCode' => $seo['adresse']['code_postal'], 'addressCountry' => $seo['adresse']['pays']],
            'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $seo['geo']['lat'], 'longitude' => $seo['geo']['lng']],
            'hasMap' => $cx['fiche_google'] ?: $seo['fiche_maps'],
            'areaServed' => ['Ben Arous', 'Tunis', 'Mornag', 'Tunisie'],
            'knowsLanguage' => ['fr', 'ar', 'en'],
            'sameAs' => array_values(array_filter([$cx['fiche_google'], $societe['facebook'] ?? null, $societe['instagram'] ?? null, $societe['tiktok'] ?? null])),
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
<body x-data="{ menu: false, haut: {{ $transparent ? 'true' : 'false' }} }" @scroll.window="haut = {{ $transparent ? 'window.scrollY < 40' : 'false' }}" :class="menu && 'overflow-hidden lg:overflow-auto'">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:text-marque-800">{{ $rtl ? 'إلى المحتوى' : ($langue === 'en' ? 'Skip to content' : 'Aller au contenu') }}</a>

    {{-- En-tête --}}
    <header class="fixed inset-x-0 top-0 z-50 transition-all duration-500"
        :class="haut && ! menu ? 'bg-transparent py-5' : 'bg-white/95 py-3 shadow-[0_6px_30px_-12px_rgb(75_31_92/0.25)] backdrop-blur'">
        <div class="v-conteneur flex items-center justify-between gap-3 xl:gap-6">
            <a href="{{ route('vitrine.accueil') }}" class="flex shrink-0 items-center" aria-label="Queen Park — {{ __('vitrine.menu.accueil') }}">
                <img src="{{ asset('images/logo.png') }}" alt="Queen Park" class="h-12 w-auto transition-all duration-500 sm:h-14" :class="haut && ! menu ? 'drop-shadow-[0_2px_8px_rgb(0_0_0/0.35)]' : ''">
            </a>

            <nav class="hidden items-center lg:flex xl:gap-1" aria-label="Menu">
                @foreach ($menu as $cle)
                    @php $actif = $nomRoute === "vitrine.$cle" || ($cle === 'salles' && $nomRoute === 'vitrine.salle'); @endphp
                    <a href="{{ route("vitrine.$cle") }}" @if ($actif) aria-current="page" @endif
                        class="relative rounded-full px-2.5 py-2 text-sm font-medium whitespace-nowrap transition xl:px-3.5 after:absolute after:inset-x-4 after:bottom-1 after:h-px after:origin-center after:scale-x-0 after:bg-or-500 after:transition hover:after:scale-x-100 {{ $actif ? 'after:scale-x-100' : '' }}"
                        :class="haut && ! menu ? 'text-white hover:text-or-300' : '{{ $actif ? 'text-marque-800' : 'text-slate-600 hover:text-marque-800' }}'">{{ __("vitrine.menu.$cle") }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <div class="hidden items-center rounded-full border p-0.5 text-xs font-semibold sm:flex" :class="haut && ! menu ? 'border-white/30' : 'border-marque-100'">
                    @foreach ($libellesLangues as $l => $lib)
                        <a href="{{ $lienLangue($l) }}" hreflang="{{ $l }}" lang="{{ $l }}" @if ($l === $langue) aria-current="true" @endif
                            class="rounded-full px-2.5 py-1 transition {{ $l === $langue ? 'bg-or-500 text-marque-950' : '' }}"
                            @if ($l !== $langue) :class="haut && ! menu ? 'text-white/80 hover:text-white' : 'text-slate-500 hover:text-marque-800'" @endif>{{ $lib }}</a>
                    @endforeach
                </div>
                <a href="{{ route('client.connexion') }}" title="{{ __('vitrine.menu.espace_maries') }}" class="hidden items-center gap-2 rounded-full border px-3 py-2.5 text-sm font-semibold whitespace-nowrap transition lg:inline-flex xl:px-4"
                    :class="haut && ! menu ? 'border-white/40 text-white hover:bg-white/10' : 'border-marque-200 text-marque-800 hover:bg-marque-50'"><i class="bi bi-heart-fill text-or-500" aria-hidden="true"></i> <span class="sr-only xl:not-sr-only">{{ __('vitrine.menu.espace_maries') }}</span></a>
                <a href="{{ route('vitrine.devis') }}" class="v-bouton-or hidden !px-5 !py-2.5 whitespace-nowrap md:inline-flex"><i class="bi bi-envelope-paper-heart"></i> {{ __('vitrine.menu.devis') }}</a>
                <button type="button" class="flex size-11 items-center justify-center rounded-full text-2xl transition lg:hidden" @click="menu = ! menu"
                    :class="haut && ! menu ? 'text-white' : 'text-marque-800 hover:bg-marque-50'" :aria-expanded="menu" aria-controls="menu-mobile" aria-label="{{ __('vitrine.menu.ouvrir_menu') }}">
                    <i class="bi" :class="menu ? 'bi-x-lg' : 'bi-list'"></i>
                </button>
            </div>
        </div>

        {{-- Menu mobile --}}
        <div id="menu-mobile" x-show="menu" x-cloak x-transition.opacity class="lg:hidden">
            <nav class="v-conteneur mt-3 flex max-h-[calc(100dvh-5rem)] flex-col gap-1 overflow-y-auto border-t border-marque-100 pt-4 pb-6" aria-label="Menu">
                @foreach ($menu as $cle)
                    <a href="{{ route("vitrine.$cle") }}" class="rounded-2xl px-4 py-3 text-lg font-medium {{ $nomRoute === "vitrine.$cle" ? 'bg-marque-50 text-marque-800' : 'text-slate-700' }}">{{ __("vitrine.menu.$cle") }}</a>
                @endforeach
                <a href="{{ route('client.connexion') }}" class="mt-3 inline-flex items-center justify-center gap-2 rounded-full border border-marque-200 px-5 py-3 font-semibold text-marque-800"><i class="bi bi-heart-fill text-or-500"></i> {{ __('vitrine.menu.espace_maries') }}</a>
                <a href="{{ route('vitrine.devis') }}" class="v-bouton-or mt-2"><i class="bi bi-envelope-paper-heart"></i> {{ __('vitrine.menu.devis') }}</a>
                <div class="mt-4 flex justify-center gap-2">
                    @foreach ($libellesLangues as $l => $lib)
                        <a href="{{ $lienLangue($l) }}" lang="{{ $l }}" class="rounded-full border px-4 py-2 text-sm font-semibold {{ $l === $langue ? 'border-or-500 bg-or-500 text-marque-950' : 'border-marque-100 text-slate-600' }}">{{ __('vitrine.langue', [], $l) }}</a>
                    @endforeach
                </div>
            </nav>
        </div>
    </header>

    <main id="contenu">
        {{ $slot }}
    </main>

    {{-- Pied de page --}}
    <footer class="relative overflow-hidden bg-marque-950 text-marque-100">
        <div class="pointer-events-none absolute -top-40 left-1/2 size-[36rem] -translate-x-1/2 rounded-full bg-marque-700/30 blur-3xl"></div>
        <div class="v-conteneur relative grid gap-12 py-16 md:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <img src="{{ asset('images/logo.png') }}" alt="Queen Park" class="h-16 w-auto">
                <p class="mt-5 max-w-md text-sm leading-relaxed text-marque-200">{{ app(SiteVitrine::class)->texte('apropos_texte', $langue) }}</p>
                <div class="mt-6 flex gap-3">
                    @foreach (['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'tiktok' => 'bi-tiktok'] as $reseau => $icone)
                        @if (! empty($societe[$reseau]))
                            <a href="{{ $societe[$reseau] }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($reseau) }}"
                                class="flex size-11 items-center justify-center rounded-full border border-white/15 text-lg text-white transition hover:-translate-y-0.5 hover:border-or-400 hover:text-or-300"><i class="bi {{ $icone }}"></i></a>
                        @endif
                    @endforeach
                </div>
            </div>
            <div>
                <h2 class="font-titre text-lg text-white">{{ __('vitrine.pied.liens') }}</h2>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach (array_merge($menu, $avecFaq ? ['faq', 'devis'] : ['devis']) as $cle)
                        <li><a href="{{ route("vitrine.$cle") }}" class="text-marque-200 transition hover:text-or-300">{{ __("vitrine.menu.$cle") }}</a></li>
                    @endforeach
                    <li><a href="{{ route('client.connexion') }}" class="text-marque-200 transition hover:text-or-300"><i class="bi bi-heart"></i> {{ __('vitrine.menu.espace_maries') }}</a></li>
                </ul>
            </div>
            <div>
                <h2 class="font-titre text-lg text-white">{{ __('vitrine.contact.titre') }}</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    <li class="flex gap-3"><i class="bi bi-geo-alt-fill text-or-400"></i>
                        <a href="{{ config('queenpark.limousine.lien_queen_park') }}" target="_blank" rel="noopener" class="text-marque-200 hover:text-or-300">{{ $societe['adresse'] }}</a></li>
                    @foreach ($societe['telephones'] as $tel)
                        <li class="flex gap-3"><i class="bi bi-telephone-fill text-or-400"></i> <a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" dir="ltr" class="text-marque-200 hover:text-or-300">{{ $tel }}</a></li>
                    @endforeach
                    <li class="flex gap-3"><i class="bi bi-envelope-fill text-or-400"></i> <a href="mailto:{{ $societe['email'] }}" class="break-all text-marque-200 hover:text-or-300">{{ $societe['email'] }}</a></li>
                </ul>
            </div>
        </div>
        <div class="relative border-t border-white/10">
            <p class="v-conteneur py-6 text-center text-xs text-marque-300">© {{ date('Y') }} Queen Park — {{ __('vitrine.pied.droits') }}</p>
        </div>
    </footer>

    {{-- WhatsApp --}}
    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" aria-label="{{ __('vitrine.contact.whatsapp') }}"
        class="group fixed bottom-5 z-40 flex size-14 items-center justify-center rounded-full bg-[#25d366] text-3xl text-white shadow-xl shadow-emerald-900/30 transition hover:scale-110 {{ $rtl ? 'left-5' : 'right-5' }}">
        <span class="absolute inset-0 animate-ping rounded-full bg-[#25d366]/40 [animation-duration:2.5s]"></span>
        <i class="bi bi-whatsapp relative"></i>
    </a>

    @livewireScripts
</body>
</html>
