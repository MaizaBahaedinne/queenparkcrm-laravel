@props(['artiste', 'langue'])
{{-- Un artiste : portrait en arche, type et style en petites capitales, nom en grand ; lien vers sa page. --}}
<a href="{{ route('vitrine.artiste', ['slug' => $artiste->slug]) }}" {{ $attributes->merge(['class' => 'group v-revele block']) }}>
    <div class="v-arche relative aspect-[3/4] bg-nuit">
        <x-vitrine.image :src="$artiste->portrait" :alt="$artiste->nom()" classe="v-photo transition duration-[1.8s] ease-luxe group-hover:scale-[1.05]" />
        @if ($artiste->medias->contains('type', 'video'))
            <span class="absolute bottom-5 flex size-11 items-center justify-center rounded-full text-perle ring-1 ring-perle/60 transition duration-500 group-hover:bg-perle group-hover:text-nuit ltr:right-5 rtl:left-5" title="{{ __('vitrine.artistes.videos') }}"><i class="bi bi-play-fill text-lg"></i></span>
        @endif
    </div>
    <div class="mt-6">
        @php $etiquette = collect([$artiste->type() ? __('vitrine.artistes.type.'.$artiste->type()) : null, $artiste->traduit('style', $langue)])->filter()->join(' · '); @endphp
        @if ($etiquette !== '')<span class="v-etiquette block text-or-700">{{ $etiquette }}</span>@endif
        <div class="mt-2 flex items-baseline justify-between gap-4">
            <h3 class="font-titre text-2xl leading-tight sm:text-3xl font-light text-marque-950 transition group-hover:text-marque-800">{{ $artiste->nom() }}</h3>
            <i class="bi bi-arrow-right text-marque-950/40 transition duration-500 group-hover:translate-x-1.5 group-hover:text-marque-800 rtl:rotate-180 rtl:group-hover:-translate-x-1.5" aria-hidden="true"></i>
        </div>
    </div>
</a>
