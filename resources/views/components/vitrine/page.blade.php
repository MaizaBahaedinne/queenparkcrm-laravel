@props(['titre' => null, 'description' => null, 'transparent' => true, 'image' => null, 'jsonLd' => [], 'ariane' => [], 'titreSeo' => null, 'langues' => null, 'ogType' => 'website'])
{{--
    🌐 Mise en page du site vitrine : en-tête (menu, langues, devis), contenu, pied de page, bouton WhatsApp.
    transparent (par défaut) : l'en-tête est posé sur la grande photo sombre du haut de page, puis devient clair au défilement.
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
    // Blog : dans les menus seulement s'il a des articles dans cette langue
    $avecBlog = app(SiteVitrine::class)->articles($langue, null, 1)->isNotEmpty();
    // Menu du haut : clé => routes qui l'allument. « prestations » ouvre un sous-menu.
    $menu = [
        'apropos' => ['vitrine.apropos'],
        'salles' => ['vitrine.salles', 'vitrine.salle'],
        'prestations' => ['vitrine.limousine', 'vitrine.services', 'vitrine.artistes', 'vitrine.artiste', 'vitrine.photographe'],
        'avis' => ['vitrine.avis'],
        ...($avecBlog ? ['blog' => ['vitrine.blog', 'vitrine.article']] : []),
    ];
    // Sous-menu « Prestations » : [route, icône, libellé, ancre]
    $prestations = [
        ['vitrine.limousine', 'bi-car-front-fill', __('vitrine.menu.limousine'), ''],
        ['vitrine.services', 'bi-music-note-beamed', __('vitrine.menu.troupe'), '#troupe'],
        ['vitrine.artistes', 'bi-mic-fill', __('vitrine.menu.artistes'), ''],
        ['vitrine.photographe', 'bi-camera-fill', __('vitrine.menu.photographe'), ''],
    ];
    // Langues de la page (un article n'existe que dans celles où il est écrit)
    $languesPage = $langues ?: SiteVitrine::LANGUES;
    $liensMobile = [['vitrine.accueil', 'accueil'], ['vitrine.apropos', 'apropos'], ['vitrine.salles', 'salles'], ['vitrine.limousine', 'limousine'], ['vitrine.services', 'troupe'],
        ['vitrine.artistes', 'artistes'], ['vitrine.photographe', 'photographe'], ...($avecGalerie ? [['vitrine.galerie', 'galerie']] : []), ['vitrine.avis', 'avis'], ...($avecBlog ? [['vitrine.blog', 'blog']] : []), ['vitrine.disponibilite', 'disponibilite']];
    $libellesLangues = ['fr' => 'FR', 'ar' => 'ع', 'en' => 'EN'];
    // titreSeo : titre plus parlant pour Google que le nom affiché (ex. la fiche d'une salle).
    $titreComplet = ($titreSeo ?: $titre) ? ($titreSeo ?: $titre).' · Queen Park' : 'Queen Park · '.__('vitrine.titre_accueil');
    $description = $description ?: __('vitrine.meta_description');
    $whatsapp = 'https://wa.me/'.$societe['whatsapp'];
    $image = $image ?: asset('images/logo.png');
    // Aperçu de partage (Facebook, WhatsApp…) : copie JPEG 1200×630 des photos du site, ces services lisant mal le WebP.
    $imagePartage = \App\Services\Vitrine\PhotosVitrine::urlPartage($image);
    $partageCadre = $imagePartage !== $image || str_contains($imagePartage, '/partage_');

    $cx = \App\Services\Vitrine\Connecteurs::valeurs();
    $avecFaq = app(SiteVitrine::class)->faq()->isNotEmpty();
    $colonnesPied = [
        __('vitrine.pied.liens') => array_values(array_filter([['vitrine.salles', 'salles'], ['vitrine.artistes', 'artistes'], $avecGalerie ? ['vitrine.galerie', 'galerie'] : null, ['vitrine.avis', 'avis'], ['vitrine.apropos', 'apropos'], $avecFaq ? ['vitrine.faq', 'faq'] : null, $avecBlog ? ['vitrine.blog', 'blog'] : null])),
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
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    <link rel="canonical" href="{{ url()->current() }}">
    @foreach ($languesPage as $l)
        <link rel="alternate" hreflang="{{ $l }}" href="{{ $lienLangue($l) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $lienLangue(in_array('fr', $languesPage, true) ? 'fr' : $languesPage[0]) }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="Queen Park">
    <meta property="og:title" content="{{ $titreComplet }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:locale" content="{{ ['fr' => 'fr_TN', 'ar' => 'ar_TN', 'en' => 'en_US'][$langue] }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $imagePartage }}">
    <meta property="og:image:secure_url" content="{{ $imagePartage }}">
    @if ($partageCadre)
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="{{ \App\Services\Vitrine\PhotosVitrine::PARTAGE_LARGEUR }}">
        <meta property="og:image:height" content="{{ \App\Services\Vitrine\PhotosVitrine::PARTAGE_HAUTEUR }}">
    @endif
    <meta property="og:image:alt" content="{{ $titre ?: 'Queen Park' }}">
    @foreach (array_diff(SiteVitrine::LANGUES, [$langue]) as $l)
        <meta property="og:locale:alternate" content="{{ ['fr' => 'fr_TN', 'ar' => 'ar_TN', 'en' => 'en_US'][$l] }}">
    @endforeach
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $titreComplet }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $imagePartage }}">
    <meta name="geo.region" content="TN-13">
    <meta name="geo.placename" content="{{ $seo['adresse']['ville'] }}, {{ $seo['adresse']['region'] }}">
    <meta name="geo.position" content="{{ $seo['geo']['lat'] }};{{ $seo['geo']['lng'] }}">
    <meta name="ICBM" content="{{ $seo['geo']['lat'] }}, {{ $seo['geo']['lng'] }}">
    <meta name="theme-color" content="#211527">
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
<body x-data="{ menu: false, haut: {{ $transparent ? 'true' : 'false' }} }" @scroll.window="haut = {{ $transparent ? 'window.scrollY < 60' : 'false' }}" @keydown.escape.window="menu = false" :class="menu && 'overflow-hidden'">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[90] focus:bg-perle focus:px-4 focus:py-2 focus:text-marque-800">{{ $rtl ? 'إلى المحتوى' : ($langue === 'en' ? 'Skip to content' : 'Aller au contenu') }}</a>

    {{-- Filet champagne : avancement de la lecture --}}
    <div class="v-barre-lecture pointer-events-none fixed inset-x-0 top-0 z-[70] h-px origin-left bg-or-400 rtl:origin-right" aria-hidden="true"></div>

    @php
        $lienNav = 'relative py-2 text-[0.7rem] font-medium tracking-[0.22em] uppercase whitespace-nowrap transition duration-500 after:absolute after:inset-x-0 after:-bottom-0.5 after:h-px after:origin-left after:scale-x-0 after:bg-or-400 after:transition after:duration-700 hover:after:scale-x-100 rtl:text-sm rtl:tracking-normal rtl:after:origin-right';
    @endphp

    {{-- En-tête : logo à gauche, navigation au centre, langues + espace mariés + « Programmer mon mariage » à droite.
         Transparent sur la grande photo du haut de page, clair au défilement. --}}
    <header class="fixed inset-x-0 top-0 z-50 transition-[background-color,padding,border-color] duration-700 ease-luxe"
        :class="haut && ! menu ? 'border-b border-transparent bg-transparent py-5' : (menu ? 'border-b border-transparent bg-transparent py-4' : 'border-b border-marque-950/8 bg-perle/92 py-2.5 backdrop-blur-md')">
        <div class="v-conteneur flex items-center justify-between gap-8">
            {{-- Logo (sans le slogan) --}}
            <a href="{{ route('vitrine.accueil') }}" class="relative z-10 shrink-0" aria-label="Queen Park — {{ __('vitrine.menu.accueil') }}">
                <img src="{{ asset('images/logo-queen-park.png') }}" alt="Queen Park" class="w-auto transition-all duration-700 ease-luxe" :class="haut || menu ? 'h-16 sm:h-[4.5rem] brightness-0 invert' : 'h-12 sm:h-14'">
            </a>

            {{-- Navigation (grands écrans) --}}
            <nav class="hidden flex-1 items-center justify-center gap-10 xl:flex 2xl:gap-12" aria-label="Menu">
                @foreach ($menu as $cle => $routes)
                    @include('components.vitrine.partials.lien-nav')
                @endforeach
            </nav>

            <div class="flex items-center justify-end gap-5 xl:gap-7">
                {{-- Langues : une petite liste déroulante --}}
                <div class="relative hidden sm:block" x-data="{ o: false }" @click.outside="o = false" @keydown.escape.stop="o = false">
                    <button type="button" @click="o = ! o" :aria-expanded="o" aria-haspopup="true" aria-controls="liste-langues" aria-label="{{ __('vitrine.langue') }}"
                        class="flex items-center gap-1.5 py-2 text-[0.7rem] font-medium tracking-[0.2em] uppercase transition rtl:tracking-normal"
                        :class="haut || menu ? 'text-perle/85 hover:text-perle' : 'text-marque-950/70 hover:text-marque-950'">
                        <i class="bi bi-globe2 text-sm"></i> {{ $libellesLangues[$langue] }} <i class="bi bi-chevron-down text-[0.55rem] transition duration-300" :class="o && 'rotate-180'"></i>
                    </button>
                    <ul id="liste-langues" x-show="o" x-cloak x-transition:enter="transition duration-300 ease-luxe" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0"
                        class="absolute top-full mt-3 w-40 border border-marque-950/10 bg-perle py-2 shadow-[0_30px_60px_-30px_rgb(33_21_39/0.45)] ltr:right-0 rtl:left-0">
                        @foreach ($libellesLangues as $l => $lib)
                            <li>
                                <a href="{{ $lienLangue($l) }}" hreflang="{{ $l }}" lang="{{ $l }}" @if ($l === $langue) aria-current="true" @endif
                                    class="flex items-center justify-between px-5 py-2.5 text-sm transition {{ $l === $langue ? 'text-marque-800' : 'text-marque-950/70 hover:bg-ivoire hover:text-marque-950' }}">
                                    {{ __('vitrine.langue', [], $l) }}
                                    @if ($l === $langue)<i class="bi bi-check2 text-or-600"></i>@endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <a href="{{ route('client.connexion') }}" title="{{ __('vitrine.menu.espace_maries') }}" class="hidden text-lg transition lg:block" :class="haut || menu ? 'text-perle/80 hover:text-perle' : 'text-marque-950/60 hover:text-marque-800'">
                    <i class="bi bi-person"></i><span class="sr-only">{{ __('vitrine.menu.espace_maries') }}</span></a>
                <a href="{{ route('vitrine.programmer') }}" class="hidden border px-5 py-3 text-[0.66rem] font-semibold tracking-[0.2em] whitespace-nowrap uppercase transition duration-500 md:inline-flex rtl:text-xs rtl:tracking-normal"
                    :class="haut || menu ? 'border-perle/50 text-perle hover:bg-perle hover:text-nuit' : 'border-marque-800 bg-marque-800 text-perle hover:bg-nuit hover:border-nuit'">{{ __('vitrine.menu.programmer') }}</a>
                {{-- Menu plein écran (mobile et tablette) --}}
                <button type="button" class="relative z-10 flex items-center gap-3 xl:hidden" @click="menu = ! menu" :aria-expanded="menu" aria-controls="menu-mobile" aria-label="{{ __('vitrine.menu.ouvrir_menu') }}"
                    :class="haut || menu ? 'text-perle' : 'text-marque-950'">
                    <span class="v-etiquette hidden sm:inline" x-text="menu ? @js(__('vitrine.palace.fermer')) : @js(__('vitrine.palace.menu'))"></span>
                    <span class="relative block h-3 w-7" aria-hidden="true">
                        <span class="absolute inset-x-0 top-0 h-px bg-current transition duration-500" :class="menu && 'translate-y-1.5 rotate-45'"></span>
                        <span class="absolute inset-x-0 bottom-0 h-px bg-current transition duration-500" :class="menu && '-translate-y-1.5 -rotate-45'"></span>
                    </span>
                </button>
            </div>
        </div>
    </header>

    {{-- Menu plein écran : sommaire numéroté sur fond aubergine --}}
    <div id="menu-mobile" x-show="menu" x-cloak x-transition:enter="transition duration-700 ease-luxe" x-transition:enter-start="opacity-0" x-transition:leave="transition duration-300" x-transition:leave-end="opacity-0"
        class="v-grain v-sombre fixed inset-0 z-40 overflow-y-auto bg-nuit xl:hidden">
        <nav class="v-conteneur relative grid min-h-full gap-12 pt-32 pb-28 lg:grid-cols-[1.4fr_1fr]" aria-label="Menu">
            <ol>
                @foreach ($liensMobile as [$route, $cle])
                    <li class="animate-monte border-b border-perle/10" style="animation-delay: {{ 80 + $loop->index * 45 }}ms">
                        <a href="{{ route($route) }}" class="group flex items-baseline gap-5 py-3.5 {{ $nomRoute === $route ? 'text-or-300' : 'text-perle' }}">
                            <span class="w-7 font-titre text-sm text-or-400 italic">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="font-titre text-[2rem] leading-none font-light transition duration-500 group-hover:translate-x-2 group-hover:text-or-300 sm:text-5xl rtl:group-hover:-translate-x-2">{{ __("vitrine.menu.$cle") }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
            <div class="flex animate-fondu flex-col justify-end gap-6 [animation-delay:.4s]">
                <p class="v-etiquette text-or-300">{{ __('vitrine.palace.signature') }}</p>
                <p class="font-titre text-2xl leading-snug font-light text-perle/85">{{ __('vitrine.palace.manifeste') }}</p>
                <div class="flex flex-col gap-3">
                    <a href="{{ route('vitrine.programmer') }}" class="v-bouton-or">{{ __('vitrine.menu.programmer') }}</a>
                    <a href="{{ route('client.connexion') }}" class="v-bouton-verre">{{ __('vitrine.menu.espace_maries') }}</a>
                </div>
                <div class="flex gap-6 pt-2 text-sm">
                    @foreach ($libellesLangues as $l => $lib)
                        <a href="{{ $lienLangue($l) }}" lang="{{ $l }}" class="{{ $l === $langue ? 'text-or-300 underline underline-offset-8' : 'text-perle/60 hover:text-perle' }}">{{ __('vitrine.langue', [], $l) }}</a>
                    @endforeach
                </div>
            </div>
        </nav>
    </div>

    <main id="contenu">
        {{ $slot }}
    </main>

    {{-- Pied de page --}}
    <footer class="v-grain v-sombre relative isolate overflow-hidden bg-nuit">
        @unless (in_array($nomRoute, ['vitrine.programmer', 'vitrine.devis', 'vitrine.disponibilite'], true))
            {{-- Invitation : vérifier une date, composer sa soirée --}}
            <div class="v-conteneur grid gap-14 border-b border-perle/10 pt-28 pb-24 lg:grid-cols-[1.2fr_1fr] lg:items-end">
                <div>
                    <p class="v-surtitre v-revele !text-or-300">{{ __('vitrine.palace.invitation_surtitre') }}</p>
                    <h2 class="v-titre-geant v-revele mt-8 text-perle" style="--d: 80ms">{{ __('vitrine.palace.invitation_titre') }} <em class="text-or-300">{{ __('vitrine.palace.invitation_em') }}</em></h2>
                </div>
                <div class="v-revele" style="--d: 160ms">
                    <p class="v-texte max-w-md">{{ __('vitrine.palace.invitation_texte') }}</p>
                    <form action="{{ route('vitrine.disponibilite') }}" method="get" class="mt-10 flex items-end gap-4 border-b border-perle/30 pb-3 focus-within:border-or-400">
                        <label class="min-w-0 flex-1">
                            <span class="v-etiquette block text-perle/50">{{ __('vitrine.dispo.date') }}</span>
                            <input type="date" name="date" min="{{ today()->toDateString() }}" required class="mt-2 w-full bg-transparent font-titre text-2xl text-perle [color-scheme:dark] focus:outline-none">
                        </label>
                        <button type="submit" class="v-lien shrink-0 !text-or-300">{{ __('vitrine.accueil.verifier') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></button>
                    </form>
                    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm">
                        <span class="text-perle/45">{{ __('vitrine.palace.ou') }}</span>
                        <a href="{{ route('vitrine.programmer') }}" class="v-lien">{{ __('vitrine.menu.programmer') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="v-lien"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                    </div>
                </div>
            </div>
        @endunless

        <div class="v-conteneur grid gap-14 py-20 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1.3fr]">
            <div>
                <img src="{{ asset('images/logo-queen-park.png') }}" alt="Queen Park" class="h-16 w-auto brightness-0 invert">
                <p class="v-etiquette mt-6 text-or-300">{{ __('vitrine.palace.signature') }}</p>
                <p class="mt-4 max-w-xs text-sm leading-relaxed text-perle/55">{{ __('vitrine.palace.manifeste') }}</p>
                <div class="mt-8 flex gap-5">
                    @foreach (['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'tiktok' => 'bi-tiktok', 'youtube' => 'bi-youtube', 'linkedin' => 'bi-linkedin'] as $reseau => $icone)
                        @if (! empty($societe[$reseau]))
                            <a href="{{ $societe[$reseau] }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($reseau) }}" class="text-lg text-perle/60 transition hover:text-or-300"><i class="bi {{ $icone }}"></i></a>
                        @endif
                    @endforeach
                </div>
            </div>
            @foreach ($colonnesPied as $titreColonne => $liens)
                <div>
                    <h2 class="v-etiquette text-or-300">{{ $titreColonne }}</h2>
                    <ul class="mt-6 space-y-3 text-sm">
                        @foreach ($liens as [$route, $cle])
                            <li><a href="{{ route($route) }}" class="text-perle/65 transition hover:text-perle">{{ __("vitrine.menu.$cle") }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
            <div>
                <h2 class="v-etiquette text-or-300">{{ __('vitrine.contact.titre') }}</h2>
                <ul class="mt-6 space-y-3 text-sm text-perle/65">
                    <li><a href="{{ config('queenpark.limousine.lien_queen_park') }}" target="_blank" rel="noopener" class="hover:text-perle">{{ $societe['adresse'] }}</a></li>
                    @foreach ($societe['telephones'] as $tel)
                        <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" dir="ltr" class="hover:text-perle">{{ $tel }}</a></li>
                    @endforeach
                    {{-- adresse écrite par le navigateur (à l'envers dans la page) : invisible pour les robots qui ramassent les e-mails --}}
                    <li><a href="{{ route('vitrine.devis', ['langue' => $langue]) }}" data-m="{{ strrev((string) $societe['email']) }}" x-data
                            x-init="const m = $el.dataset.m.split('').reverse().join(''); $el.href = 'mailto:' + m; $el.textContent = m"
                            class="break-all hover:text-perle">{{ __('vitrine.contact.ecrire') }}</a></li>
                    <li class="pt-2"><a href="{{ route('client.connexion') }}" class="v-lien">{{ __('vitrine.menu.espace_maries') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a></li>
                </ul>
            </div>
        </div>

        {{-- Grand logotype --}}
        <div class="v-conteneur overflow-hidden" aria-hidden="true">
            <p class="text-center font-titre text-[19vw] leading-[0.8] font-light whitespace-nowrap text-perle/[0.06] lg:text-[15rem]" dir="ltr">Queen Park</p>
        </div>
        <div class="border-t border-perle/10">
            <p class="v-conteneur flex flex-wrap justify-between gap-3 py-6 text-xs text-perle/40">
                <span>© {{ date('Y') }} Queen Park — {{ __('vitrine.pied.droits') }}</span>
                <span class="flex flex-wrap gap-x-4 gap-y-1">
                    <a href="{{ route('vitrine.confidentialite') }}" class="hover:text-perle/70">Confidentialité</a>
                    <a href="{{ route('vitrine.conditions') }}" class="hover:text-perle/70">Conditions</a>
                    <a href="{{ route('vitrine.suppression') }}" class="hover:text-perle/70">Suppression des données</a>
                </span>
                <span>{{ __('vitrine.palace.lieu') }}</span>
                <span dir="ltr" lang="en">Made with love <i class="bi bi-heart-fill text-or-300" aria-hidden="true"></i> <a href="https://persomy.com" target="_blank" rel="noopener" class="hover:text-perle/70">Persomy.com</a></span>
            </p>
        </div>
    </footer>

    {{-- 📱 Mobile : barre d'action en bas (appeler, WhatsApp, devis) --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-3 border-t border-marque-950/10 bg-perle/95 pb-[env(safe-area-inset-bottom)] text-[0.62rem] font-semibold tracking-[0.16em] uppercase backdrop-blur sm:hidden rtl:text-xs rtl:tracking-normal" aria-label="{{ __('vitrine.contact.actions') }}">
        @if ($telAppel = $societe['telephones'][0] ?? null)
            <a href="tel:{{ preg_replace('/[^\d+]/', '', $telAppel) }}" class="flex flex-col items-center gap-1 py-3 text-marque-950"><i class="bi bi-telephone text-base"></i> {{ __('vitrine.contact.appeler') }}</a>
        @endif
        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="flex flex-col items-center gap-1 border-x border-marque-950/10 py-3 text-marque-950"><i class="bi bi-whatsapp text-base"></i> WhatsApp</a>
        <a href="{{ route('vitrine.devis', ['langue' => $langue]) }}" class="flex flex-col items-center justify-center gap-1 bg-marque-800 py-3 text-perle"><i class="bi bi-envelope text-base"></i> {{ __('vitrine.contact.devis_court') }}</a>
    </nav>
    <div class="h-16 sm:hidden" aria-hidden="true"></div>

    {{-- WhatsApp (ordinateur et tablette) : discret --}}
    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" aria-label="{{ __('vitrine.contact.whatsapp') }}"
        class="fixed bottom-6 z-30 hidden size-12 items-center justify-center border border-perle/20 bg-nuit text-xl text-perle shadow-lg shadow-nuit/30 transition duration-500 hover:bg-marque-800 sm:flex {{ $rtl ? 'left-6' : 'right-6' }}">
        <i class="bi bi-whatsapp"></i>
    </a>

    @livewireScripts
</body>
</html>
