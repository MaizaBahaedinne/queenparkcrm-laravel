@php
    $l = app()->getLocale();
    $site = app(\App\Services\Vitrine\SiteVitrine::class);
    $troupe = config('queenpark.services_lies.troupe');
    $photoMedia = fn (string $page, int $rang = 0) => $site->medias($page)->where('type', 'photo')->values()->get($rang)?->urlPhoto();
    $photoServices = app(\App\Services\Vitrine\Heros::class)->pour('services', $l)['image'];
    $photoTroupe = $photoServices ?? $chanteurs->firstWhere('photo')['photo'] ?? null;
    $portraits = $artistes->filter(fn ($a) => $a['photo'])->take(5)->values();
    $photoPhotographe = $photoMedia('photographe') ?? $site->photosSite(1)->first()?->url();
    $photoLimousine = $photoMedia('limousine') ?? app(\App\Services\Vitrine\Heros::class)->pour('limousine', $l)['image'];
    $initiales = fn (string $nom) => collect(explode(' ', $nom))->filter()->take(2)->map(fn ($m) => mb_substr($m, 0, 1))->join('');
@endphp
<x-vitrine.page :titre="__('vitrine.services.titre')">
    <x-vitrine.bandeau page="services" surtitre="Queen Park" :titre="__('vitrine.services.titre')" :intro="__('vitrine.services.intro')" :image="$photoServices">
        <ol class="mt-8 grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
            @foreach (['troupe', 'artistes', 'photographe', 'limousine'] as $ancre)
                <li><a href="#{{ $ancre }}" class="group flex items-baseline gap-3 text-perle/80 transition hover:text-perle"><span class="font-titre text-or-300 italic">0{{ $loop->iteration }}</span> <span class="border-b border-transparent pb-0.5 transition group-hover:border-or-300">{{ __('vitrine.services.'.$ancre) }}</span></a></li>
            @endforeach
        </ol>
    </x-vitrine.bandeau>

    {{-- 01 · La troupe : le texte et l'effectif, puis la distribution comme au générique --}}
    <section id="troupe" class="scroll-mt-20 py-24 lg:py-36">
        <div class="v-conteneur grid gap-14 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <p class="v-revele flex items-baseline gap-5"><span class="v-romain text-7xl">01</span><span class="v-etiquette text-marque-950/45">{{ __('vitrine.menu.prestations') }}</span></p>
                <h2 class="v-titre v-revele mt-8" style="--d: 80ms">{{ __('vitrine.services.troupe') }}</h2>
                <p class="v-revele mt-3 font-titre text-2xl text-or-700 italic" style="--d: 120ms">{{ $troupe['nom_troupe'] }}</p>
                <p class="v-texte v-revele mt-7 max-w-md" style="--d: 160ms">{{ $site->texte('service_troupe', $l) }}</p>
                <p class="v-revele mt-10 flex items-baseline gap-4 border-t border-marque-950/12 pt-6" style="--d: 200ms">
                    <i class="bi bi-music-note-beamed text-or-500"></i>
                    <span class="font-titre text-3xl font-light text-marque-800">{{ __('vitrine.services.musiciens', ['min' => $troupe['musiciens_min'], 'max' => $troupe['musiciens_max']]) }}</span>
                </p>
            </div>
            @if ($photoTroupe)
                <div class="lg:col-span-6 lg:col-start-7">
                    <div class="v-rideau aspect-[4/5] overflow-hidden bg-nuit sm:aspect-[5/4] lg:aspect-[4/5]"><img src="{{ $photoTroupe }}" alt="{{ __('vitrine.services.troupe') }}" loading="lazy" class="v-photo"></div>
                </div>
            @endif
        </div>

        @if ($chanteurs->isNotEmpty())
            <div class="v-conteneur mt-24">
                <h3 class="v-etiquette v-revele flex items-center gap-4 text-marque-950/50"><span class="h-px w-10 bg-or-400"></span>{{ __('vitrine.services.chanteurs') }}</h3>
                {{-- La distribution : des noms en grand, la photo apparaît au survol --}}
                <ul class="v-revele mt-10 flex flex-wrap items-center gap-x-4 gap-y-3 font-titre text-3xl leading-tight font-light text-marque-950 sm:text-5xl" x-data="{ photo: null }">
                    @foreach ($chanteurs as $c)
                        <li class="group relative inline-flex items-center gap-4" @mouseenter="photo = {{ $loop->index }}" @mouseleave="photo = null">
                            @if ($c['photo'])
                                <span class="inline-block size-10 shrink-0 overflow-hidden rounded-full bg-ivoire sm:size-14"><img src="{{ $c['photo'] }}" alt="" loading="lazy" class="v-photo grayscale transition duration-700 group-hover:grayscale-0"></span>
                            @else
                                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-ivoire font-titre text-base text-marque-800 sm:size-14 sm:text-xl" aria-hidden="true">{{ $initiales($c['nom']) }}</span>
                            @endif
                            <span class="transition duration-500 group-hover:text-marque-800 group-hover:italic">{{ $c['nom'] }}</span>
                            @unless ($loop->last)<span class="text-or-400" aria-hidden="true">·</span>@endunless
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>

    {{-- 02 · Artistes & DJ : un mur de portraits en arches sur l'aubergine --}}
    <section id="artistes" class="v-sombre v-grain scroll-mt-20 bg-nuit py-24 text-perle lg:py-36">
        <div class="v-conteneur grid gap-14 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-5">
                <p class="v-revele flex items-baseline gap-5"><span class="v-romain text-7xl">02</span><span class="v-etiquette text-perle/50">{{ __('vitrine.menu.prestations') }}</span></p>
                <h2 class="v-titre v-revele mt-8" style="--d: 80ms">{{ __('vitrine.services.artistes') }}</h2>
                <p class="v-texte v-revele mt-7 max-w-md" style="--d: 160ms">{{ $site->texte('service_artistes', $l) }}</p>
                <a href="{{ route('vitrine.artistes') }}" class="v-bouton-or v-clair v-revele mt-10" style="--d: 220ms">{{ __('vitrine.artistes.titre') }}</a>
            </div>
            @if ($portraits->isNotEmpty())
                <div class="grid grid-cols-3 gap-3 sm:gap-4 lg:col-span-7">
                    @foreach ($portraits->take(3) as $a)
                        <figure @class(['v-rideau', 'lg:-mb-16' => $loop->index === 1, 'lg:mb-10' => $loop->index !== 1]) style="--d: {{ $loop->index * 120 }}ms">
                            <div class="v-arche aspect-[3/4] bg-marque-900"><img src="{{ $a['photo'] }}" alt="{{ $a['nom'] }}" loading="lazy" class="v-photo"></div>
                            <figcaption class="mt-4 font-titre text-lg text-perle/85">{{ $a['nom'] }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($artistes->count() > 3)
            <div class="v-conteneur mt-24">
                <ul class="v-revele flex flex-wrap gap-x-8 gap-y-3 border-t border-perle/15 pt-8 text-sm text-perle/70">
                    @foreach ($artistes as $a)<li>{{ $a['nom'] }}</li>@endforeach
                </ul>
            </div>
        @endif
    </section>

    {{-- 03 · Photographe : photo panoramique, puis les formules en liste numérotée --}}
    <section id="photographe" class="scroll-mt-20 py-24 lg:py-36">
        <div class="v-conteneur grid gap-14 lg:grid-cols-12">
            <div class="order-2 lg:order-1 lg:col-span-7">
                <div class="v-rideau aspect-[4/3] overflow-hidden bg-nuit"><x-vitrine.image :src="$photoPhotographe" :alt="__('vitrine.services.photographe')" classe="v-photo" /></div>
            </div>
            <div class="order-1 lg:order-2 lg:col-span-4 lg:col-start-9 lg:self-center">
                <p class="v-revele flex items-baseline gap-5"><span class="v-romain text-7xl">03</span><span class="v-etiquette text-marque-950/45">{{ __('vitrine.menu.prestations') }}</span></p>
                <h2 class="v-titre v-revele mt-8" style="--d: 80ms">{{ __('vitrine.services.photographe') }}</h2>
                <p class="v-texte v-revele mt-7" style="--d: 160ms">{{ $site->texte('service_photographe', $l) }}</p>
                @if ($packs->isNotEmpty())
                    <ol class="v-revele mt-10 border-t border-marque-950/12" style="--d: 200ms">
                        @foreach ($packs as $pack)
                            <li class="flex items-baseline gap-5 border-b border-marque-950/12 py-4"><span class="font-titre text-sm text-or-700 italic">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span class="font-titre text-2xl text-marque-950">{{ $pack }}</span></li>
                        @endforeach
                    </ol>
                @endif
                <a href="{{ route('vitrine.photographe') }}" class="v-lien v-revele mt-9">{{ __('vitrine.accueil.voir_photographe') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
            </div>
        </div>
    </section>

    {{-- 04 · Limousine : la voiture en plein cadre, le texte posé dessus --}}
    <section id="limousine" class="v-sombre relative isolate flex min-h-[80svh] scroll-mt-20 items-end overflow-hidden bg-nuit py-20 text-perle">
        @if ($photoLimousine)
            <img src="{{ $photoLimousine }}" alt="" loading="lazy" class="v-parallaxe absolute inset-0 -z-20 size-full object-cover opacity-70">
        @endif
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-nuit via-nuit/50 to-transparent ltr:lg:bg-gradient-to-r rtl:lg:bg-gradient-to-l"></div>
        <div class="v-conteneur w-full">
            <div class="max-w-xl">
                <p class="v-revele flex items-baseline gap-5"><span class="v-romain text-7xl">04</span><span class="v-etiquette text-perle/55">{{ __('vitrine.menu.prestations') }}</span></p>
                <h2 class="v-titre v-revele mt-8" style="--d: 80ms">{{ __('vitrine.services.limousine') }}</h2>
                <p class="v-texte v-revele mt-7" style="--d: 160ms">{{ $site->texte('service_limousine', $l) }}</p>
                <p class="v-revele mt-8 flex items-baseline gap-4 border-t border-perle/20 pt-5" style="--d: 200ms"><span class="v-etiquette text-or-300">{{ __('vitrine.services.voiture') }}</span> <span class="font-titre text-2xl">{{ config('queenpark.limousine.voiture') }}</span></p>
                <a href="{{ route('vitrine.limousine') }}" class="v-lien v-revele mt-9 !text-perle" style="--d: 240ms">{{ __('vitrine.accueil.voir_limousine') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
            </div>
        </div>
    </section>

    {{-- Tout réunir --}}
    <section class="bg-ivoire py-20">
        <div class="v-conteneur flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
            <p class="v-titre v-revele max-w-2xl">{{ __('vitrine.services.sur_devis') }}</p>
            <div class="v-revele flex flex-wrap items-center gap-x-8 gap-y-4">
                <a href="{{ route('vitrine.programmer') }}" class="v-bouton">{{ __('vitrine.menu.programmer') }}</a>
                <a href="{{ route('vitrine.devis') }}" class="v-lien">{{ __('vitrine.menu.devis') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
            </div>
        </div>
    </section>
</x-vitrine.page>
