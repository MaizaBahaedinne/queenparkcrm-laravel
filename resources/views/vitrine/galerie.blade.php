@php $l = app()->getLocale(); @endphp
<x-vitrine.page :titre="__('vitrine.galerie.titre')">
    <x-vitrine.bandeau page="galerie" :surtitre="__('vitrine.menu.galerie')" :titre="__('vitrine.galerie.titre')" :intro="__('vitrine.galerie.intro')" :image="$photos->first()?->url()" />

    <section class="py-20" x-data="{ ouverte: null, photos: @js($photos->map(fn ($p) => ['url' => $p->url(), 'legende' => $p->legende($l)])->values()) }" @keydown.escape.window="ouverte = null"
        @keydown.arrow-right.window="ouverte !== null && (ouverte = (ouverte + 1) % photos.length)" @keydown.arrow-left.window="ouverte !== null && (ouverte = (ouverte - 1 + photos.length) % photos.length)">
        <div class="v-conteneur">
            @if ($photos->isEmpty())
                <p class="text-center text-slate-500">{{ __('vitrine.galerie.vide') }}</p>
            @else
                <div class="columns-2 gap-4 sm:columns-3 lg:columns-4 [&>*]:mb-4">
                    @foreach ($photos as $p)
                        <button type="button" @click="ouverte = {{ $loop->index }}" class="v-revele group block w-full overflow-hidden rounded-2xl">
                            <img src="{{ $p->url() }}" alt="{{ $p->legende($l) ?? 'Queen Park' }}" loading="lazy" class="w-full transition duration-700 group-hover:scale-105">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div x-show="ouverte !== null" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-marque-950/95 p-4" role="dialog" aria-modal="true" @click.self="ouverte = null">
            <button type="button" @click="ouverte = null" class="absolute top-5 text-3xl text-white ltr:right-5 rtl:left-5" aria-label="×"><i class="bi bi-x-lg"></i></button>
            <button type="button" @click="ouverte = (ouverte - 1 + photos.length) % photos.length" class="absolute left-3 text-4xl text-white/80 hover:text-white sm:left-8" aria-label="←"><i class="bi bi-chevron-left"></i></button>
            <figure class="max-h-full max-w-5xl">
                <img :src="ouverte !== null ? photos[ouverte].url : ''" alt="" class="max-h-[80vh] rounded-2xl object-contain shadow-2xl">
                <figcaption class="mt-3 text-center text-sm text-marque-100" x-text="ouverte !== null ? (photos[ouverte].legende || '') : ''"></figcaption>
            </figure>
            <button type="button" @click="ouverte = (ouverte + 1) % photos.length" class="absolute right-3 text-4xl text-white/80 hover:text-white sm:right-8" aria-label="→"><i class="bi bi-chevron-right"></i></button>
        </div>
    </section>
</x-vitrine.page>
