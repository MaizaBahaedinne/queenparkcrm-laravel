@props(['medias', 'fond' => null, 'alt' => 'Queen Park'])
{{--
    Photos et vidéos d'une page, en mosaïque. Photo : s'ouvre en grand (flèches, Échap).
    Vidéo (Instagram, TikTok, Facebook, YouTube) : le lecteur du réseau ne se charge qu'au clic (page légère, rien n'est envoyé au réseau avant).
--}}
@php
    $l = app()->getLocale();
    $photos = $medias->where('type', 'photo')->values();
    $indexPhoto = $photos->pluck('id')->flip();
@endphp
<div x-data="{ ouverte: null, photos: @js($photos->map(fn ($p) => ['url' => $p->urlPhoto(), 'legende' => $p->legende($l)])->all()) }"
    @keydown.escape.window="ouverte = null" @keydown.arrow-right.window="ouverte !== null && (ouverte = (ouverte + 1) % photos.length)" @keydown.arrow-left.window="ouverte !== null && (ouverte = (ouverte - 1 + photos.length) % photos.length)">
    <div class="columns-1 gap-5 sm:columns-2 lg:columns-3 [&>*]:mb-5 [&>*]:break-inside-avoid">
        @foreach ($medias as $m)
            @if ($v = $m->video())
                @php [$nomReseau, $iconeReseau] = \App\Support\VideoSociale::RESEAUX[$v['reseau']]; @endphp
                <figure x-data="{ lu: false }" class="v-revele relative overflow-hidden rounded-[1.75rem] bg-nuit shadow-xl shadow-marque-950/20 {{ $v['vertical'] ? 'aspect-[9/16]' : 'aspect-video' }}" style="--d: {{ ($loop->index % 3) * 90 }}ms">
                    <template x-if="lu">
                        <iframe src="{{ $v['embed'] }}" class="absolute inset-0 size-full border-0" allow="autoplay; encrypted-media; picture-in-picture; fullscreen; clipboard-write" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" title="{{ $nomReseau }} — {{ $alt }}"></iframe>
                    </template>
                    <button type="button" x-show="! lu" @click="lu = true" class="group absolute inset-0 flex flex-col items-center justify-center gap-5 text-white" aria-label="{{ __('vitrine.artistes.lire') }} ({{ $nomReseau }})">
                        @if ($fond)
                            <img src="{{ $fond }}" alt="" loading="lazy" class="absolute inset-0 size-full scale-110 object-cover opacity-40 blur-sm transition duration-1000 group-hover:scale-125 group-hover:opacity-55">
                        @endif
                        <span class="absolute inset-0 bg-[radial-gradient(circle_at_50%_40%,rgb(135_82_157/0.55),transparent_65%)]"></span>
                        <span class="relative flex size-20 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/40 backdrop-blur-md transition duration-500 group-hover:scale-110 group-hover:bg-or-500 group-hover:ring-or-300">
                            <span class="absolute inset-0 animate-ping rounded-full ring-1 ring-white/40 [animation-duration:2.6s]"></span>
                            <i class="bi bi-play-fill text-4xl ltr:ms-1 rtl:me-1"></i>
                        </span>
                        <span class="relative inline-flex items-center gap-2 rounded-full bg-nuit/50 px-4 py-1.5 text-xs font-semibold tracking-wide ring-1 ring-white/20 backdrop-blur"><i class="bi {{ $iconeReseau }}"></i> {{ $nomReseau }}</span>
                    </button>
                    <a href="{{ $v['lien'] }}" target="_blank" rel="noopener" class="absolute bottom-3 z-10 rounded-full bg-nuit/60 px-3 py-1 text-[0.7rem] font-semibold text-white/85 backdrop-blur transition hover:text-or-300 ltr:right-3 rtl:left-3" x-show="! lu">{{ __('vitrine.artistes.voir_sur', ['reseau' => $nomReseau]) }} <i class="bi bi-box-arrow-up-right"></i></a>
                </figure>
            @elseif ($m->urlPhoto())
                <button type="button" @click="ouverte = {{ $indexPhoto[$m->id] }}" class="v-rideau group relative block w-full overflow-hidden rounded-[1.75rem]" style="--d: {{ ($loop->index % 3) * 90 }}ms">
                    <img src="{{ $m->urlPhoto() }}" alt="{{ $m->legende($l) ?? $alt }}" loading="lazy" class="w-full object-cover transition duration-[1.4s] ease-luxe group-hover:scale-105">
                    <span class="absolute inset-0 flex items-center justify-center bg-nuit/0 text-3xl text-white opacity-0 transition duration-500 group-hover:bg-nuit/30 group-hover:opacity-100"><i class="bi bi-arrows-angle-expand"></i></span>
                </button>
            @endif
        @endforeach
    </div>

    {{-- Visionneuse --}}
    <div x-show="ouverte !== null" x-cloak x-transition.opacity.duration.400ms class="fixed inset-0 z-[80] flex items-center justify-center bg-nuit/95 p-4 backdrop-blur" role="dialog" aria-modal="true" @click.self="ouverte = null">
        <button type="button" @click="ouverte = null" class="absolute top-5 text-3xl text-white ltr:right-5 rtl:left-5" aria-label="×"><i class="bi bi-x-lg"></i></button>
        <button type="button" x-show="photos.length > 1" @click="ouverte = (ouverte - 1 + photos.length) % photos.length" class="absolute left-3 text-4xl text-white/70 hover:text-white sm:left-8" aria-label="←"><i class="bi bi-chevron-left"></i></button>
        <figure class="max-h-full max-w-5xl">
            <img :src="ouverte !== null ? photos[ouverte].url : ''" :alt="ouverte !== null ? (photos[ouverte].legende || '') : ''" class="max-h-[82vh] rounded-2xl object-contain shadow-2xl">
            <figcaption class="mt-3 text-center text-sm text-marque-100" x-text="ouverte !== null ? (photos[ouverte].legende || '') : ''"></figcaption>
        </figure>
        <button type="button" x-show="photos.length > 1" @click="ouverte = (ouverte + 1) % photos.length" class="absolute right-3 text-4xl text-white/70 hover:text-white sm:right-8" aria-label="→"><i class="bi bi-chevron-right"></i></button>
    </div>
</div>
