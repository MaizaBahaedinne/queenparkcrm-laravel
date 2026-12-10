@php
    $l = app()->getLocale();
    $site = app(\App\Services\Vitrine\SiteVitrine::class);
    $services = [
        'troupe' => ['bi-music-note-beamed', 'service_troupe'], 'artistes' => ['bi-mic-fill', 'service_artistes'],
        'photographe' => ['bi-camera-fill', 'service_photographe'], 'limousine' => ['bi-car-front-fill', 'service_limousine'],
    ];
    // En-tête personnalisable (Site vitrine → En-têtes des pages) ; photo par défaut : la couverture du site.
    $hero = app(\App\Services\Vitrine\Heros::class)->pour('accueil', $l, $couverture?->url());
    $degrade = ['leger' => 'from-marque-950/50 via-marque-950/25 to-marque-950/75', 'moyen' => 'from-marque-950/70 via-marque-950/45 to-marque-950/85', 'fort' => 'from-marque-950/85 via-marque-950/65 to-marque-950/92'][$hero['voile']];
@endphp
<x-vitrine.page :transparent="true" :image="$hero['image']">
    {{-- Grande photo d'accueil --}}
    <section class="relative isolate flex min-h-[100svh] items-center overflow-hidden bg-marque-950 text-white">
        @if ($hero['image'])
            <img src="{{ $hero['image'] }}" alt="" class="absolute inset-0 -z-20 size-full animate-zoom-lent object-cover" fetchpriority="high">
        @endif
        <div class="absolute inset-0 -z-10 bg-gradient-to-b {{ $degrade }}"></div>
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_left,rgb(135_82_157/0.55),transparent_55%),radial-gradient(ellipse_at_bottom_right,rgb(201_161_59/0.3),transparent_50%)]"></div>

        <div class="v-conteneur pt-28 pb-20 text-center">
            <p class="v-surtitre animate-monte !text-or-300">{{ $hero['surtitre'] }}</p>
            <h1 class="mx-auto mt-5 max-w-4xl animate-monte font-titre text-4xl leading-[1.1] [animation-delay:.1s] sm:text-6xl lg:text-7xl">{{ $hero['titre'] }}</h1>
            <div class="v-filet animate-monte [animation-delay:.2s]"></div>
            <p class="mx-auto mt-6 max-w-2xl animate-monte text-base leading-relaxed text-marque-100 [animation-delay:.25s] sm:text-lg">{{ $hero['intro'] }}</p>

            {{-- Vérifier une date tout de suite --}}
            <form action="{{ route('vitrine.disponibilite') }}" method="get" class="mx-auto mt-10 flex max-w-xl animate-monte flex-col gap-2 rounded-3xl bg-white/10 p-2 ring-1 ring-white/20 backdrop-blur-md [animation-delay:.35s] sm:flex-row sm:rounded-full">
                <label for="date-accueil" class="sr-only">{{ __('vitrine.dispo.date') }}</label>
                <div class="flex flex-1 items-center gap-3 rounded-full bg-white px-5 text-slate-700">
                    <i class="bi bi-calendar-heart text-lg text-or-500"></i>
                    <input id="date-accueil" type="date" name="date" min="{{ today()->toDateString() }}" required class="w-full bg-transparent py-3.5 text-sm focus:outline-none">
                </div>
                <button type="submit" class="v-bouton-or">{{ __('vitrine.accueil.verifier') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></button>
            </form>
            <a href="#salles" class="mt-6 inline-flex animate-monte items-center gap-2 text-sm font-medium text-white/80 [animation-delay:.45s] hover:text-white">{{ __('vitrine.accueil.voir_salles') }} <i class="bi bi-chevron-down animate-bounce"></i></a>
        </div>
    </section>

    {{-- Chiffres --}}
    @if ($chiffres)
        <section class="relative z-10 -mt-14">
            <div class="v-conteneur">
                <dl class="v-carte grid divide-y divide-marque-50 sm:divide-y-0 sm:divide-x rtl:sm:divide-x-reverse" style="grid-template-columns: repeat({{ count($chiffres) }}, minmax(0, 1fr))">
                    @foreach ($chiffres as $cle => $valeur)
                        <div class="flex flex-col-reverse px-4 py-7 text-center">
                            <dt class="mt-1 text-xs font-medium tracking-wide text-slate-500 uppercase">{{ __("vitrine.accueil.chiffres.$cle") }}</dt>
                            <dd class="font-titre text-3xl text-marque-800 sm:text-4xl" dir="ltr">{{ $valeur }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
    @endif

    {{-- À propos --}}
    <section class="py-24">
        <div class="v-conteneur grid items-center gap-14 lg:grid-cols-2">
            <div class="v-revele relative">
                <div class="aspect-[4/5] overflow-hidden rounded-[2.5rem] shadow-2xl shadow-marque-900/20">
                    <x-vitrine.image :src="($galerie[1] ?? $couverture)?->url()" alt="Queen Park" />
                </div>
                <div class="absolute -bottom-6 hidden rounded-3xl bg-white p-6 shadow-xl sm:block ltr:-right-6 rtl:-left-6">
                    <img src="{{ asset('images/logo.png') }}" alt="" class="h-16 w-auto">
                </div>
            </div>
            <div class="v-revele">
                <p class="v-surtitre">{{ __('vitrine.pied.apropos') }}</p>
                <h2 class="v-titre mt-3">{{ $site->texte('apropos_titre', $l) }}</h2>
                <p class="mt-6 text-lg leading-relaxed text-slate-600">{{ $site->texte('apropos_texte', $l) }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('vitrine.salles') }}" class="v-bouton">{{ __('vitrine.accueil.voir_salles') }}</a>
                    <a href="{{ route('vitrine.devis') }}" class="v-bouton-clair">{{ __('vitrine.menu.devis') }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Salles --}}
    @if ($salles->isNotEmpty())
        <section id="salles" class="scroll-mt-20 bg-white py-24">
            <div class="v-conteneur">
                <div class="v-revele text-center">
                    <p class="v-surtitre">{{ __('vitrine.menu.salles') }}</p>
                    <h2 class="v-titre mt-3">{{ __('vitrine.accueil.salles_titre') }}</h2>
                    <p class="mt-4 text-slate-500">{{ __('vitrine.accueil.salles_sous_titre') }}</p>
                    <div class="v-filet"></div>
                </div>
                <div class="mt-14 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($salles as $s)
                        <x-vitrine.carte-salle :salle="$s" :langue="$l" style="transition-delay: {{ $loop->index * 90 }}ms" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Services --}}
    <section class="py-24">
        <div class="v-conteneur">
            <div class="v-revele text-center">
                <p class="v-surtitre">{{ __('vitrine.menu.services') }}</p>
                <h2 class="v-titre mt-3">{{ __('vitrine.accueil.services_titre') }}</h2>
                <div class="v-filet"></div>
            </div>
            <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($services as $cle => [$icone, $texte])
                    <a href="{{ route('vitrine.services') }}#{{ $cle }}" class="group v-carte v-revele p-8 transition duration-500 hover:-translate-y-1.5 hover:bg-marque-900" style="transition-delay: {{ $loop->index * 80 }}ms">
                        <span class="flex size-14 items-center justify-center rounded-2xl bg-marque-50 text-2xl text-marque-700 transition group-hover:bg-or-500 group-hover:text-marque-950"><i class="bi {{ $icone }}"></i></span>
                        <h3 class="mt-6 font-titre text-xl text-marque-900 transition group-hover:text-white">{{ __("vitrine.services.$cle") }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-slate-500 transition group-hover:text-marque-200">{{ $site->texte($texte, $l) }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Avis --}}
    @if ($avis->isNotEmpty())
        <section class="bg-gradient-to-b from-marque-50 to-creme py-24">
            <div class="v-conteneur">
                <div class="v-revele text-center">
                    <p class="v-surtitre">{{ __('vitrine.menu.avis') }}</p>
                    <h2 class="v-titre mt-3">{{ __('vitrine.accueil.avis_titre') }}</h2>
                    <div class="v-filet"></div>
                </div>
                <div class="mt-14 flex flex-wrap items-stretch justify-center gap-8">
                    @foreach ($avis->take(3) as $a)
                        <x-vitrine.carte-avis :avis="$a" />
                    @endforeach
                </div>
                @if ($avis->count() > 3)
                    <p class="mt-12 text-center"><a href="{{ route('vitrine.avis') }}" class="v-bouton-clair">{{ __('vitrine.avis.titre') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a></p>
                @endif
            </div>
        </section>
    @endif

    {{-- Galerie --}}
    @if ($galerie->count() >= 4)
        <section class="py-24">
            <div class="v-conteneur">
                <div class="v-revele text-center">
                    <p class="v-surtitre">{{ __('vitrine.menu.galerie') }}</p>
                    <h2 class="v-titre mt-3">{{ __('vitrine.accueil.galerie_titre') }}</h2>
                    <div class="v-filet"></div>
                </div>
                <div class="mt-14 grid auto-rows-[180px] grid-cols-2 gap-4 sm:auto-rows-[220px] lg:grid-cols-4">
                    @foreach ($galerie as $p)
                        <a href="{{ route('vitrine.galerie') }}" class="v-revele group overflow-hidden rounded-3xl {{ in_array($loop->index, [0, 5], true) ? 'row-span-2' : '' }}">
                            <img src="{{ $p->url() }}" alt="{{ $p->legende($l) ?? 'Queen Park' }}" loading="lazy" class="size-full object-cover transition duration-700 group-hover:scale-105">
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Appel à l'action --}}
    <section class="px-5 pb-24">
        <div class="v-revele relative isolate mx-auto max-w-6xl overflow-hidden rounded-[2.5rem] bg-marque-900 px-8 py-16 text-center text-white sm:px-16">
            <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_20%_0%,rgb(135_82_157/0.7),transparent_50%),radial-gradient(circle_at_90%_100%,rgb(201_161_59/0.45),transparent_45%)]"></div>
            <h2 class="font-titre text-3xl sm:text-4xl">{{ __('vitrine.accueil.cta_titre') }}</h2>
            <p class="mx-auto mt-4 max-w-xl text-marque-100">{{ __('vitrine.accueil.cta_texte') }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('vitrine.disponibilite') }}" class="v-bouton-or"><i class="bi bi-calendar-check"></i> {{ __('vitrine.menu.disponibilite') }}</a>
                <a href="{{ route('vitrine.devis') }}" class="inline-flex items-center gap-2 rounded-full border border-white/30 px-7 py-3.5 text-sm font-semibold text-white transition hover:bg-white/10"><i class="bi bi-envelope-paper-heart"></i> {{ __('vitrine.menu.devis') }}</a>
            </div>
        </div>
    </section>
</x-vitrine.page>
