@props(['salle', 'langue'])
{{-- Carte d'une salle : grande photo, nom, capacité et type d'espace ; l'accroche se dévoile au survol. --}}
@php
    $photo = $salle->photos->first();
    $accroche = $salle->traduit('accroche', $langue) ?: \Illuminate\Support\Str::limit((string) $salle->traduit('description', $langue), 140);
@endphp
<a href="{{ route('vitrine.salle', ['slug' => $salle->slug]) }}" {{ $attributes->merge(['class' => 'group v-revele relative block aspect-[4/5] overflow-hidden rounded-[2rem] bg-nuit shadow-[0_24px_60px_-28px_rgb(38_13_48/0.6)]']) }}>
    <x-vitrine.image :src="$photo?->url()" :alt="$salle->salle->nom" classe="transition duration-[1.6s] ease-luxe group-hover:scale-110" />
    <div class="absolute inset-0 bg-gradient-to-t from-nuit via-nuit/30 to-transparent transition duration-700 group-hover:via-nuit/50"></div>
    <div class="absolute inset-x-0 top-0 flex flex-wrap gap-2 p-5">
        @if ($salle->capacite)
            <span class="rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-marque-800 backdrop-blur"><i class="bi bi-people-fill text-or-500"></i> {{ __('vitrine.salles.jusqu_a', ['n' => $salle->capacite]) }}</span>
        @endif
        @if ($salle->espace)
            <span class="rounded-full bg-nuit/50 px-3 py-1 text-xs font-semibold text-white ring-1 ring-white/25 backdrop-blur"><i class="bi {{ $salle->espace === 'interieur' ? 'bi-stars' : 'bi-tree' }} text-or-300"></i> {{ __('vitrine.luxe.espaces.'.$salle->espace) }}</span>
        @endif
    </div>
    <div class="absolute inset-x-0 bottom-0 p-7 text-white">
        <h3 class="font-titre text-3xl leading-tight">{{ $salle->salle->nom }}</h3>
        <div class="grid grid-rows-[0fr] transition-all duration-700 ease-luxe group-hover:grid-rows-[1fr] group-focus-visible:grid-rows-[1fr]">
            <p class="overflow-hidden text-sm leading-relaxed text-marque-100"><span class="block pt-3">{{ $accroche }}</span></p>
        </div>
        <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-or-300">{{ __('vitrine.salles.decouvrir') }} <i class="bi bi-arrow-right transition duration-500 group-hover:translate-x-1.5 rtl:rotate-180 rtl:group-hover:-translate-x-1.5"></i></span>
    </div>
</a>
