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
    <div class="columns-1 gap-4 sm:columns-2 lg:columns-3 [&>*]:mb-4 [&>*]:break-inside-avoid">
        @foreach ($medias as $m)
            @if ($v = $m->video())
                @php [$nomReseau, $iconeReseau] = \App\Support\VideoSociale::RESEAUX[$v['reseau']]; @endphp
                <figure x-data="{ lu: false }" class="v-revele relative overflow-hidden bg-nuit {{ $v['vertical'] ? 'aspect-[9/16]' : 'aspect-video' }}" style="--d: {{ ($loop->index % 3) * 90 }}ms">
                    <template x-if="lu">
                        <iframe src="{{ $v['embed'] }}" class="absolute inset-0 size-full border-0" allow="autoplay; encrypted-media; picture-in-picture; fullscreen; clipboard-write" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" title="{{ $nomReseau }} — {{ $alt }}"></iframe>
                    </template>
                    <button type="button" x-show="! lu" @click="lu = true" class="group absolute inset-0 flex flex-col items-center justify-center gap-5 text-white" aria-label="{{ __('vitrine.artistes.lire') }} ({{ $nomReseau }})">
                        @if ($fond)
                            <img src="{{ $fond }}" alt="" loading="lazy" class="absolute inset-0 size-full scale-110 object-cover opacity-40 blur-sm transition duration-1000 group-hover:scale-125 group-hover:opacity-55">
                        @endif
                        <span class="absolute inset-0 bg-nuit/30"></span>
                        <span class="relative flex size-20 items-center justify-center rounded-full ring-1 ring-perle/60 transition duration-700 ease-luxe group-hover:scale-110 group-hover:bg-perle group-hover:text-nuit">
                            <i class="bi bi-play-fill text-4xl ltr:ms-1 rtl:me-1"></i>
                        </span>
                        <span class="v-etiquette relative inline-flex items-center gap-2 text-perle/85"><i class="bi {{ $iconeReseau }}"></i> {{ $nomReseau }}</span>
                    </button>
                    <a href="{{ $v['lien'] }}" target="_blank" rel="noopener" class="absolute bottom-3 z-10 px-3 py-1 text-[0.7rem] font-medium text-perle/80 transition hover:text-or-300 ltr:right-3 rtl:left-3" x-show="! lu">{{ __('vitrine.artistes.voir_sur', ['reseau' => $nomReseau]) }} <i class="bi bi-box-arrow-up-right"></i></a>
                </figure>
            @elseif ($m->urlPhoto())
                <button type="button" @click="ouverte = {{ $indexPhoto[$m->id] }}" class="v-rideau group relative block w-full overflow-hidden bg-nuit" style="--d: {{ ($loop->index % 3) * 90 }}ms">
                    <img src="{{ $m->urlPhoto() }}" alt="{{ $m->legende($l) ?? $alt }}" loading="lazy" class="w-full object-cover transition duration-[1.6s] ease-luxe group-hover:scale-[1.04]">
                    
                </button>
            @endif
        @endforeach
    </div>

    {{-- Visionneuse --}}
    <div x-show="ouverte !== null" x-cloak x-transition.opacity.duration.400ms class="fixed inset-0 z-[80] flex items-center justify-center bg-nuit/97 p-4" role="dialog" aria-modal="true" @click.self="ouverte = null">
        <button type="button" @click="ouverte = null" class="absolute top-5 text-3xl text-white ltr:right-5 rtl:left-5" aria-label="×"><i class="bi bi-x-lg"></i></button>
        <button type="button" x-show="photos.length > 1" @click="ouverte = (ouverte - 1 + photos.length) % photos.length" class="absolute left-3 text-4xl text-white/70 hover:text-white sm:left-8" aria-label="←"><i class="bi bi-arrow-left"></i></button>
        <figure class="max-h-full max-w-5xl">
            <img :src="ouverte !== null ? photos[ouverte].url : ''" :alt="ouverte !== null ? (photos[ouverte].legende || '') : ''" class="max-h-[84vh] object-contain">
            <figcaption class="mt-3 text-center text-sm text-marque-100" x-text="ouverte !== null ? (photos[ouverte].legende || '') : ''"></figcaption>
        </figure>
        <button type="button" x-show="photos.length > 1" @click="ouverte = (ouverte + 1) % photos.length" class="absolute right-3 text-4xl text-white/70 hover:text-white sm:right-8" aria-label="→"><i class="bi bi-arrow-right"></i></button>
    </div>
</div>
