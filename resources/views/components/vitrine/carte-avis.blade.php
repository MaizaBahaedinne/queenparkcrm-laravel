@props(['avis'])
{{-- Avis d'un couple : photo ronde, prénoms, remarque, visages des notes. --}}
@php
    $visages = [1 => '😡', 2 => '😕', 3 => '😐', 4 => '🙂', 5 => '😍'];
    $notes = ['note_salle' => (int) $avis->note_salle, 'note_service' => (int) $avis->note_service];
@endphp
<figure {{ $attributes->merge(['class' => 'v-carte v-revele flex w-full flex-col md:w-[calc(50%-1rem)] lg:w-[calc(33.333%-1.34rem)] items-center p-8 text-center']) }}>
    <div class="rounded-full bg-gradient-to-br from-or-300 via-or-500 to-marque-700 p-1">
        <img src="{{ route('vitrine.avis.photo', $avis->id) }}" alt="{{ $avis->couple }}" loading="lazy" class="size-28 rounded-full border-4 border-white object-cover">
    </div>
    @if (filled($avis->remarque))
        <blockquote class="mt-4 flex-1 font-titre text-lg leading-relaxed text-slate-700 italic">
            <i class="bi bi-quote block text-4xl leading-none text-or-400/70" aria-hidden="true"></i>
            <p class="mt-1">{{ \Illuminate\Support\Str::limit($avis->remarque, 220) }}</p>
        </blockquote>
    @else
        <div class="flex-1"></div>
    @endif
    <figcaption class="mt-6">
        @if ($avis->couple)<p class="font-titre text-xl text-marque-900">{{ $avis->couple }}</p>@endif
        <p class="mt-1 text-xs text-slate-400">{{ collect([$avis->salle, $avis->date_reservation ? \Illuminate\Support\Carbon::parse($avis->date_reservation)->translatedFormat('F Y') : null])->filter()->join(' · ') }}</p>
        <div class="mt-4 flex justify-center gap-4">
            @foreach ($notes as $cle => $n)
                @if ($n >= 1 && $n <= 5)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-marque-50 px-3 py-1 text-xs font-semibold text-marque-800" title="{{ __('vitrine.avis.visages.'.$n) }}">
                        <span class="text-lg leading-none" aria-hidden="true">{{ $visages[$n] }}</span> {{ __('vitrine.avis.'.$cle) }} · {{ __('vitrine.avis.visages.'.$n) }}</span>
                @endif
            @endforeach
        </div>
    </figcaption>
</figure>
