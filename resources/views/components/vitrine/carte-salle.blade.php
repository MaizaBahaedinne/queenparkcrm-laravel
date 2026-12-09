@props(['salle', 'langue'])
{{-- Carte d'une salle : photo, nom, capacité, accroche. --}}
@php $photo = $salle->photos->first(); @endphp
<a href="{{ route('vitrine.salle', ['slug' => $salle->slug]) }}" {{ $attributes->merge(['class' => 'group v-carte v-revele flex flex-col transition duration-500 hover:-translate-y-1.5 hover:shadow-[0_24px_50px_-16px_rgb(75_31_92/0.35)]']) }}>
    <div class="relative aspect-[4/3] overflow-hidden">
        <x-vitrine.image :src="$photo?->url()" :alt="$salle->salle->nom" classe="transition duration-700 group-hover:scale-105" />
        <div class="absolute inset-0 bg-gradient-to-t from-marque-950/70 via-transparent to-transparent"></div>
        @if ($salle->capacite)
            <span class="absolute top-4 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-marque-800 backdrop-blur ltr:left-4 rtl:right-4"><i class="bi bi-people-fill text-or-500"></i> {{ __('vitrine.salles.jusqu_a', ['n' => $salle->capacite]) }}</span>
        @endif
        <h3 class="absolute bottom-4 font-titre text-2xl text-white ltr:left-5 rtl:right-5">{{ $salle->salle->nom }}</h3>
    </div>
    <div class="flex flex-1 flex-col p-6">
        <p class="flex-1 text-sm leading-relaxed text-slate-600">{{ $salle->traduit('accroche', $langue) ?: \Illuminate\Support\Str::limit((string) $salle->traduit('description', $langue), 140) }}</p>
        <span class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-marque-800">{{ __('vitrine.salles.decouvrir') }} <i class="bi bi-arrow-right transition group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1"></i></span>
    </div>
</a>
