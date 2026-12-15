@php
    $l = app()->getLocale();
    $site = app(\App\Services\Vitrine\SiteVitrine::class);
    $troupe = config('queenpark.services_lies.troupe');
@endphp
<x-vitrine.page :titre="__('vitrine.services.titre')">
    <x-vitrine.bandeau page="services" surtitre="Queen Park" :titre="__('vitrine.services.titre')" :intro="__('vitrine.services.intro')" />

    {{-- Troupe musicale --}}
    <section id="troupe" class="scroll-mt-24 py-20">
        <div class="v-conteneur grid items-center gap-12 lg:grid-cols-2">
            <div class="v-revele">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-marque-50 text-2xl text-marque-700"><i class="bi bi-music-note-beamed"></i></span>
                <h2 class="v-titre mt-5">{{ __('vitrine.services.troupe') }}</h2>
                <p class="mt-2 font-titre text-xl text-or-600 italic">{{ $troupe['nom_troupe'] }}</p>
                <p class="mt-5 text-lg leading-relaxed text-slate-600">{{ $site->texte('service_troupe', $l) }}</p>
                <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-marque-50 px-4 py-2 text-sm font-semibold text-marque-800"><i class="bi bi-people"></i> {{ __('vitrine.services.musiciens', ['min' => $troupe['musiciens_min'], 'max' => $troupe['musiciens_max']]) }}</p>
            </div>
            @if ($chanteurs->isNotEmpty())
                <div class="v-revele">
                    <h3 class="text-center text-sm font-semibold tracking-widest text-slate-400 uppercase">{{ __('vitrine.services.chanteurs') }}</h3>
                    <ul class="mt-6 grid grid-cols-2 gap-6 sm:grid-cols-3">
                        @foreach ($chanteurs as $c)
                            <li class="text-center">
                                <div class="mx-auto size-28 overflow-hidden rounded-full ring-4 ring-white shadow-lg">@if ($c['photo'])<x-vitrine.image :src="$c['photo']" :alt="$c['nom']" />@else<span class="flex size-full items-center justify-center bg-gradient-to-br from-marque-700 to-marque-900 font-titre text-3xl text-or-200" aria-hidden="true">{{ collect(explode(' ', $c['nom']))->filter()->take(2)->map(fn ($m) => mb_substr($m, 0, 1))->join('') }}</span>@endif</div>
                                <p class="mt-3 font-titre text-lg text-marque-900">{{ $c['nom'] }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>

    {{-- Artistes --}}
    <section id="artistes" class="scroll-mt-24 bg-white py-20">
        <div class="v-conteneur grid items-center gap-12 lg:grid-cols-2">
            @if ($artistes->isNotEmpty())
                <div class="v-revele order-2 lg:order-1">
                    <h3 class="text-center text-sm font-semibold tracking-widest text-slate-400 uppercase">{{ __('vitrine.services.nos_artistes') }}</h3>
                    <ul class="mt-6 grid grid-cols-2 gap-6 sm:grid-cols-3">
                        @foreach ($artistes as $a)
                            <li class="text-center">
                                <div class="mx-auto size-28 overflow-hidden rounded-full ring-4 ring-or-100 shadow-lg">@if ($a['photo'])<x-vitrine.image :src="$a['photo']" :alt="$a['nom']" />@else<span class="flex size-full items-center justify-center bg-gradient-to-br from-marque-700 to-marque-900 font-titre text-3xl text-or-200" aria-hidden="true">{{ collect(explode(' ', $a['nom']))->filter()->take(2)->map(fn ($m) => mb_substr($m, 0, 1))->join('') }}</span>@endif</div>
                                <p class="mt-3 font-titre text-lg text-marque-900">{{ $a['nom'] }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="v-revele order-1 lg:order-2">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-or-100 text-2xl text-or-600"><i class="bi bi-mic-fill"></i></span>
                <h2 class="v-titre mt-5">{{ __('vitrine.services.artistes') }}</h2>
                <p class="mt-5 text-lg leading-relaxed text-slate-600">{{ $site->texte('service_artistes', $l) }}</p>
                <a href="{{ route('vitrine.artistes') }}" class="v-bouton mt-8"><i class="bi bi-play-circle"></i> {{ __('vitrine.artistes.titre') }}</a>
            </div>
        </div>
    </section>

    {{-- Photographe et limousine --}}
    <section class="py-20">
        <div class="v-conteneur grid gap-8 lg:grid-cols-2">
            <article id="photographe" class="v-carte v-revele scroll-mt-24 p-10">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-marque-50 text-2xl text-marque-700"><i class="bi bi-camera-fill"></i></span>
                <h2 class="mt-6 font-titre text-3xl text-marque-900">{{ __('vitrine.services.photographe') }}</h2>
                <p class="mt-4 leading-relaxed text-slate-600">{{ $site->texte('service_photographe', $l) }}</p>
                <a href="{{ route('vitrine.photographe') }}" class="v-lien mt-6">{{ __('vitrine.accueil.voir_photographe') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                @if ($packs->isNotEmpty())
                    <ul class="mt-6 flex flex-wrap gap-2">
                        @foreach ($packs as $pack)
                            <li class="rounded-full border border-or-300 bg-or-100/60 px-4 py-1.5 text-sm font-semibold text-or-600"><i class="bi bi-gem"></i> {{ $pack }}</li>
                        @endforeach
                    </ul>
                @endif
            </article>
            <article id="limousine" class="v-carte v-revele relative scroll-mt-24 overflow-hidden bg-marque-900 p-10 text-white">
                <div class="absolute -top-20 size-64 rounded-full bg-or-500/20 blur-3xl ltr:-right-20 rtl:-left-20"></div>
                <span class="relative flex size-14 items-center justify-center rounded-2xl bg-white/10 text-2xl text-or-300"><i class="bi bi-car-front-fill"></i></span>
                <h2 class="relative mt-6 font-titre text-3xl">{{ __('vitrine.services.limousine') }}</h2>
                <p class="relative mt-4 leading-relaxed text-marque-100">{{ $site->texte('service_limousine', $l) }}</p>
                <p class="relative mt-6 inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-sm font-semibold"><span class="text-marque-200">{{ __('vitrine.services.voiture') }} :</span> {{ config('queenpark.limousine.voiture') }}</p>
                <a href="{{ route('vitrine.limousine') }}" class="relative mt-6 flex w-max items-center gap-2 text-sm font-semibold text-or-300 hover:text-or-200">{{ __('vitrine.accueil.voir_limousine') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
            </article>
        </div>
        <p class="mt-14 flex flex-wrap justify-center gap-3"><a href="{{ route('vitrine.programmer') }}" class="v-bouton-or"><i class="bi bi-stars"></i> {{ __('vitrine.menu.programmer') }}</a> <a href="{{ route('vitrine.devis') }}" class="v-bouton-clair"><i class="bi bi-envelope-paper-heart"></i> {{ __('vitrine.menu.devis') }}</a></p>
        <p class="mt-3 text-center text-sm text-slate-400">{{ __('vitrine.services.sur_devis') }}</p>
    </section>
</x-vitrine.page>
