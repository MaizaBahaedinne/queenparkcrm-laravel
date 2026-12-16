@php
    $l = app()->getLocale();
    // Rythme de la planche : une grande et une haute, trois en escalier, une moyenne et une panoramique, puis on recommence.
    $formes = [
        'col-span-2 lg:col-span-8 aspect-[16/10]',
        'col-span-2 sm:col-span-1 lg:col-span-4 aspect-[3/4] lg:mt-28',
        'col-span-1 lg:col-span-4 aspect-[3/4]',
        'col-span-1 lg:col-span-4 aspect-[3/4] lg:mt-20',
        'col-span-2 sm:col-span-1 lg:col-span-4 aspect-[3/4] lg:mt-40',
        'col-span-1 lg:col-span-5 aspect-square',
        'col-span-1 lg:col-span-7 aspect-[16/11] lg:mt-16',
    ];
@endphp
<x-vitrine.page :titre="__('vitrine.galerie.titre')">
    <x-vitrine.bandeau page="galerie" :surtitre="__('vitrine.menu.galerie')" :titre="__('vitrine.galerie.titre')" :intro="__('vitrine.galerie.intro')" :image="$photos->first()?->url()">
        @if ($photos->isNotEmpty())
            <p class="mt-8 flex items-baseline gap-4 border-t border-perle/20 pt-5"><span class="font-titre text-4xl font-light text-or-300">{{ $photos->count() }}</span> <span class="v-etiquette text-perle/70">{{ __('vitrine.palace.photographies') }}</span></p>
        @endif
    </x-vitrine.bandeau>

    <section class="py-24 lg:py-32" x-data="{ ouverte: null, photos: @js($photos->map(fn ($p) => ['url' => $p->url(), 'legende' => $p->legende($l)])->values()) }" @keydown.escape.window="ouverte = null"
        @keydown.arrow-right.window="ouverte !== null && (ouverte = (ouverte + 1) % photos.length)" @keydown.arrow-left.window="ouverte !== null && (ouverte = (ouverte - 1 + photos.length) % photos.length)">
        <div class="v-conteneur">
            @if ($photos->isEmpty())
                <p class="v-chapeau text-center">{{ __('vitrine.galerie.vide') }}</p>
            @else
                <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-12 lg:gap-6">
                    @foreach ($photos as $p)
                        <figure class="{{ $formes[$loop->index % count($formes)] }}">
                            <button type="button" @click="ouverte = {{ $loop->index }}" class="v-rideau group relative block size-full overflow-hidden bg-nuit" style="--d: {{ ($loop->index % 3) * 90 }}ms">
                                <img src="{{ $p->url() }}" alt="{{ $p->legende($l) ?? 'Queen Park' }}" loading="lazy" class="v-photo transition duration-[1.8s] ease-luxe group-hover:scale-[1.04]">
                            </button>
                            @if ($legende = $p->legende($l))
                                <figcaption class="mt-3 flex gap-3 text-xs text-marque-950/55"><span class="font-titre text-or-700 italic">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span> {{ $legende }}</figcaption>
                            @endif
                        </figure>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Visionneuse --}}
        <div x-show="ouverte !== null" x-cloak x-transition.opacity.duration.400ms class="fixed inset-0 z-[80] flex items-center justify-center bg-nuit/97 p-4" role="dialog" aria-modal="true" @click.self="ouverte = null">
            <p class="absolute top-6 font-titre text-lg text-perle/70 ltr:left-6 rtl:right-6" x-text="ouverte !== null ? (ouverte + 1) + ' / ' + photos.length : ''"></p>
            <button type="button" @click="ouverte = null" class="absolute top-5 text-2xl text-perle ltr:right-6 rtl:left-6" aria-label="×"><i class="bi bi-x-lg"></i></button>
            <button type="button" @click="ouverte = (ouverte - 1 + photos.length) % photos.length" class="absolute left-3 text-3xl text-perle/60 hover:text-perle sm:left-8" aria-label="←"><i class="bi bi-arrow-left"></i></button>
            <figure class="max-h-full max-w-6xl">
                <img :src="ouverte !== null ? photos[ouverte].url : ''" alt="" class="max-h-[84vh] object-contain">
                <figcaption class="mt-4 text-center text-sm text-perle/70" x-text="ouverte !== null ? (photos[ouverte].legende || '') : ''"></figcaption>
            </figure>
            <button type="button" @click="ouverte = (ouverte + 1) % photos.length" class="absolute right-3 text-3xl text-perle/60 hover:text-perle sm:right-8" aria-label="→"><i class="bi bi-arrow-right"></i></button>
        </div>
    </section>
</x-vitrine.page>
