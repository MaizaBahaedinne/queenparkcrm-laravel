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
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @if ($salle->capacite)
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-5 py-2 text-sm font-semibold ring-1 ring-white/20 backdrop-blur"><i class="bi bi-people-fill text-or-300"></i> {{ __('vitrine.salles.jusqu_a', ['n' => $salle->capacite]) }}</span>
            @endif
            @if ($salle->espace)
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-5 py-2 text-sm font-semibold ring-1 ring-white/20 backdrop-blur"><i class="bi {{ $salle->espace === 'interieur' ? 'bi-stars' : 'bi-tree' }} text-or-300"></i> {{ __('vitrine.luxe.espaces.'.$salle->espace) }}</span>
            @endif
        </div>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="#devis" class="v-bouton-or"><i class="bi bi-envelope-paper-heart"></i> {{ __('vitrine.salles.devis') }}</a>
            <a href="{{ route('vitrine.disponibilite') }}" class="v-bouton-verre"><i class="bi bi-calendar-check"></i> {{ __('vitrine.salles.disponibilite') }}</a>
        </div>
    </x-vitrine.bandeau>

    <section class="py-20" x-data="{ ouverte: null, photos: @js($photos->map(fn ($p) => ['url' => $p->url(), 'legende' => $p->legende($l)])->values()) }" @keydown.escape.window="ouverte = null"
        @keydown.arrow-right.window="ouverte !== null && (ouverte = (ouverte + 1) % photos.length)" @keydown.arrow-left.window="ouverte !== null && (ouverte = (ouverte - 1 + photos.length) % photos.length)">
        <div class="v-conteneur">
            @if ($description)
                <div class="mx-auto max-w-3xl text-center">
                    <p class="v-surtitre v-revele">{{ $salle->salle->nom }}</p>
                    <div class="v-revele mt-6 text-lg leading-relaxed whitespace-pre-line text-slate-600 sm:text-xl" style="--d: 100ms">{{ $description }}</div>
                    <div class="v-filet"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
                </div>
            @endif

            <h2 class="sr-only">{{ __('vitrine.salles.photos') }}</h2>
            @if ($photos->isEmpty())
                <div class="mx-auto mt-12 aspect-video max-w-4xl overflow-hidden rounded-[2rem]"><x-vitrine.image :alt="$salle->salle->nom" /></div>
                <p class="mt-3 text-center text-sm text-slate-400">{{ __('vitrine.salles.aucune_photo') }}</p>
            @else
                <div class="mt-14 grid auto-rows-[160px] grid-cols-2 gap-4 sm:auto-rows-[220px] md:grid-cols-4">
                    @foreach ($photos as $p)
                        @php $grand = $loop->index % 7 === 0; @endphp
                        <button type="button" @click="ouverte = {{ $loop->index }}" class="v-rideau group relative overflow-hidden rounded-[1.5rem] {{ $grand ? 'col-span-2 row-span-2' : '' }}" style="--d: {{ ($loop->index % 4) * 80 }}ms">
                            <img src="{{ $p->url() }}" alt="{{ $p->legende($l) ?? $salle->salle->nom }}" loading="lazy" class="size-full object-cover transition duration-[1.4s] ease-luxe group-hover:scale-105">
                            <span class="absolute inset-0 flex items-center justify-center bg-nuit/0 text-3xl text-white opacity-0 transition duration-500 group-hover:bg-nuit/30 group-hover:opacity-100"><i class="bi bi-arrows-angle-expand"></i></span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Visionneuse --}}
        <div x-show="ouverte !== null" x-cloak x-transition.opacity.duration.400ms class="fixed inset-0 z-[80] flex items-center justify-center bg-nuit/95 p-4 backdrop-blur" role="dialog" aria-modal="true" @click.self="ouverte = null">
            <button type="button" @click="ouverte = null" class="absolute top-5 text-3xl text-white ltr:right-5 rtl:left-5" aria-label="×"><i class="bi bi-x-lg"></i></button>
            <button type="button" @click="ouverte = (ouverte - 1 + photos.length) % photos.length" class="absolute left-3 text-4xl text-white/70 hover:text-white sm:left-8" aria-label="←"><i class="bi bi-chevron-left"></i></button>
            <figure class="max-h-full max-w-5xl">
                <img :src="ouverte !== null ? photos[ouverte].url : ''" :alt="ouverte !== null ? (photos[ouverte].legende || '') : ''" class="max-h-[82vh] rounded-2xl object-contain shadow-2xl">
                <figcaption class="mt-3 text-center text-sm text-marque-100" x-text="ouverte !== null ? (photos[ouverte].legende || '') : ''"></figcaption>
            </figure>
            <button type="button" @click="ouverte = (ouverte + 1) % photos.length" class="absolute right-3 text-4xl text-white/70 hover:text-white sm:right-8" aria-label="→"><i class="bi bi-chevron-right"></i></button>
        </div>
    </section>

    <x-vitrine.section-devis :titre="__('vitrine.salles.devis')" sujet="salle" :cible="$salle->id_salle" :image="$photos->get(1)?->url() ?? $photos->first()?->url()" />

    @if ($autres->isNotEmpty())
        <section class="bg-ivoire py-24">
            <div class="v-conteneur">
                <div class="text-center">
                    <p class="v-surtitre v-revele">Queen Park</p>
                    <h2 class="v-titre v-revele mt-3">{{ __('vitrine.salles.autres') }}</h2>
                    <div class="v-filet"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
                </div>
                {{-- 2 salles ou moins : centrées, sans trou dans une grille de 3 --}}
                <div @class(['mt-14 grid gap-8 md:grid-cols-2', 'lg:grid-cols-3' => $autres->count() >= 3, 'mx-auto max-w-4xl' => $autres->count() < 3])>
                    @foreach ($autres as $s)
                        <x-vitrine.carte-salle :salle="$s" :langue="$l" style="--d: {{ $loop->index * 100 }}ms" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-vitrine.page>
