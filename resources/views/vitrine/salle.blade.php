@php
    $l = app()->getLocale();
    $photos = $salle->photos;
    $description = $salle->traduit('description', $l);
    // Données structurées : la salle est un lieu de Queen Park (capacité, photos).
    $lieu = array_filter([
        '@type' => 'EventVenue', '@id' => url()->current().'#salle', 'name' => 'Queen Park · '.$salle->salle->nom, 'url' => url()->current(),
        'description' => strip_tags((string) ($description ?: $salle->traduit('accroche', $l))) ?: null,
        'maximumAttendeeCapacity' => $salle->capacite ?: null,
        'image' => $photos->take(6)->map(fn ($p) => $p->url())->values()->all() ?: null,
        'containedInPlace' => ['@id' => route('vitrine.accueil', ['langue' => 'fr']).'#queen-park'],
    ]);
@endphp
<x-vitrine.page :titre="$salle->salle->nom" :titre-seo="__('vitrine.salles.titre_page', ['nom' => $salle->salle->nom])" :description="$salle->traduit('accroche', $l)" :image="$photos->first()?->url()"
    :ariane="[[__('vitrine.salles.titre'), route('vitrine.salles')]]" :json-ld="[$lieu]">
    <x-vitrine.bandeau :surtitre="__('vitrine.salles.titre')" :titre="$salle->salle->nom" :intro="$salle->traduit('accroche', $l)" :image="$photos->first()?->url()">
        @if ($salle->capacite)
            <p class="mt-6 inline-flex items-center gap-2 rounded-full bg-white/10 px-5 py-2 text-sm font-semibold ring-1 ring-white/20"><i class="bi bi-people-fill text-or-300"></i> {{ __('vitrine.salles.jusqu_a', ['n' => $salle->capacite]) }}</p>
        @endif
    </x-vitrine.bandeau>

    <section class="py-20" x-data="{ ouverte: null, photos: @js($photos->map(fn ($p) => ['url' => $p->url(), 'legende' => $p->legende($l)])->values()) }" @keydown.escape.window="ouverte = null"
        @keydown.arrow-right.window="ouverte !== null && (ouverte = (ouverte + 1) % photos.length)" @keydown.arrow-left.window="ouverte !== null && (ouverte = (ouverte - 1 + photos.length) % photos.length)">
        <div class="v-conteneur grid gap-14 lg:grid-cols-[1fr_380px]">
            <div>
                @if ($description)
                    <div class="v-revele text-lg leading-relaxed whitespace-pre-line text-slate-600">{{ $description }}</div>
                @endif

                <h2 class="mt-12 font-titre text-2xl text-marque-900">{{ __('vitrine.salles.photos') }}</h2>
                @if ($photos->isEmpty())
                    <div class="mt-6 aspect-video overflow-hidden rounded-3xl"><x-vitrine.image :alt="$salle->salle->nom" /></div>
                    <p class="mt-3 text-sm text-slate-400">{{ __('vitrine.salles.aucune_photo') }}</p>
                @else
                    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3">
                        @foreach ($photos as $p)
                            <button type="button" @click="ouverte = {{ $loop->index }}" class="v-revele group relative overflow-hidden rounded-2xl {{ $loop->first ? 'col-span-2 row-span-2' : '' }}">
                                <img src="{{ $p->url() }}" alt="{{ $p->legende($l) ?? $salle->salle->nom }}" loading="lazy" class="aspect-square size-full object-cover transition duration-700 group-hover:scale-105">
                                <span class="absolute inset-0 flex items-center justify-center bg-marque-950/0 text-3xl text-white opacity-0 transition group-hover:bg-marque-950/30 group-hover:opacity-100"><i class="bi bi-arrows-fullscreen"></i></span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="v-carte v-revele p-8">
                    <img src="{{ asset('images/logo.png') }}" alt="" class="mx-auto h-14 w-auto">
                    <h2 class="mt-5 text-center font-titre text-2xl text-marque-900">{{ $salle->salle->nom }}</h2>
                    @if ($salle->capacite)<p class="mt-2 text-center text-sm text-slate-500"><i class="bi bi-people-fill text-or-500"></i> {{ __('vitrine.salles.jusqu_a', ['n' => $salle->capacite]) }}</p>@endif
                    <div class="mt-7 grid gap-3">
                        <a href="{{ route('vitrine.disponibilite') }}" class="v-bouton"><i class="bi bi-calendar-check"></i> {{ __('vitrine.salles.disponibilite') }}</a>
                        <a href="{{ route('vitrine.devis', ['salle' => $salle->id_salle]) }}" class="v-bouton-or"><i class="bi bi-envelope-paper-heart"></i> {{ __('vitrine.salles.devis') }}</a>
                    </div>
                    <p class="mt-6 text-center text-xs text-slate-400">{{ __('vitrine.services.sur_devis') }}</p>
                </div>
            </aside>
        </div>

        {{-- Visionneuse --}}
        <div x-show="ouverte !== null" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-marque-950/95 p-4" role="dialog" aria-modal="true" @click.self="ouverte = null">
            <button type="button" @click="ouverte = null" class="absolute top-5 text-3xl text-white ltr:right-5 rtl:left-5" aria-label="×"><i class="bi bi-x-lg"></i></button>
            <button type="button" @click="ouverte = (ouverte - 1 + photos.length) % photos.length" class="absolute left-3 text-4xl text-white/80 hover:text-white sm:left-8" aria-label="←"><i class="bi bi-chevron-left"></i></button>
            <figure class="max-h-full max-w-5xl">
                <img :src="ouverte !== null ? photos[ouverte].url : ''" :alt="ouverte !== null ? (photos[ouverte].legende || '') : ''" class="max-h-[80vh] rounded-2xl object-contain shadow-2xl">
                <figcaption class="mt-3 text-center text-sm text-marque-100" x-text="ouverte !== null ? (photos[ouverte].legende || '') : ''"></figcaption>
            </figure>
            <button type="button" @click="ouverte = (ouverte + 1) % photos.length" class="absolute right-3 text-4xl text-white/80 hover:text-white sm:right-8" aria-label="→"><i class="bi bi-chevron-right"></i></button>
        </div>
    </section>

    @if ($autres->isNotEmpty())
        <section class="bg-white py-20">
            <div class="v-conteneur">
                <h2 class="v-revele text-center font-titre text-3xl text-marque-900">{{ __('vitrine.salles.autres') }}</h2>
                <div class="v-filet"></div>
                <div class="mt-12 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($autres as $s)
                        <x-vitrine.carte-salle :salle="$s" :langue="$l" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-vitrine.page>
