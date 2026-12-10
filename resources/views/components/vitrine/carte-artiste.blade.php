@props(['artiste', 'langue'])
{{-- Carte d'un artiste : portrait, nom, style ; lien vers sa page. --}}
<a href="{{ route('vitrine.artiste', ['slug' => $artiste->slug]) }}" {{ $attributes->merge(['class' => 'group v-revele relative block aspect-[3/4] overflow-hidden rounded-[2rem] bg-nuit shadow-[0_24px_60px_-28px_rgb(38_13_48/0.6)]']) }}>
    <x-vitrine.image :src="$artiste->portrait" :alt="$artiste->artiste->nom" classe="transition duration-[1.6s] ease-luxe group-hover:scale-110" />
    <div class="absolute inset-0 bg-gradient-to-t from-nuit via-nuit/20 to-transparent"></div>
    @if ($artiste->medias->contains('type', 'video'))
        <span class="absolute top-4 flex size-10 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/30 backdrop-blur ltr:right-4 rtl:left-4" title="{{ __('vitrine.artistes.videos') }}"><i class="bi bi-play-fill text-lg"></i></span>
    @endif
    <div class="absolute inset-x-0 bottom-0 p-6 text-white">
        @if ($style = $artiste->traduit('style', $langue))<p class="text-xs font-semibold tracking-[0.2em] text-or-300 uppercase rtl:tracking-normal">{{ $style }}</p>@endif
        <h3 class="mt-1.5 font-titre text-2xl leading-tight">{{ $artiste->artiste->nom }}</h3>
        <span class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-white/80 transition group-hover:text-or-300">{{ __('vitrine.artistes.decouvrir') }} <i class="bi bi-arrow-right transition duration-500 group-hover:translate-x-1.5 rtl:rotate-180 rtl:group-hover:-translate-x-1.5"></i></span>
    </div>
</a>
