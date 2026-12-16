@props(['avis'])
{{-- Avis d'un couple, en citation : la remarque en serif, puis la photo ronde, les prénoms et les visages des notes. --}}
@php
    $visages = [1 => '😡', 2 => '😕', 3 => '😐', 4 => '🙂', 5 => '😍'];
    $notes = ['note_salle' => (int) $avis->note_salle, 'note_service' => (int) $avis->note_service];
@endphp
<figure {{ $attributes->merge(['class' => 'v-revele flex flex-col border-t border-marque-950/15 pt-8']) }}>
    @if (filled($avis->remarque))
        <blockquote class="flex-1 font-titre text-2xl leading-snug font-light text-marque-950">
            <span class="block font-titre text-6xl leading-none text-or-400" aria-hidden="true">“</span>
            <p class="-mt-4">{{ \Illuminate\Support\Str::limit($avis->remarque, 220) }}</p>
        </blockquote>
    @else
        <div class="flex-1"></div>
    @endif
    <figcaption class="mt-8 flex items-center gap-4">
        <img src="{{ route('vitrine.avis.photo', $avis->id) }}" alt="{{ $avis->couple }}" loading="lazy" class="size-14 shrink-0 rounded-full object-cover">
        <div>
            @if ($avis->couple)<p class="font-titre text-xl text-marque-950 italic rtl:not-italic">{{ $avis->couple }}</p>@endif
            <p class="v-etiquette mt-1 text-marque-950/45">{{ collect([$avis->salle, $avis->date_reservation ? \Illuminate\Support\Carbon::parse($avis->date_reservation)->translatedFormat('F Y') : null])->filter()->join(' · ') }}</p>
        </div>
    </figcaption>
    @if (collect($notes)->contains(fn ($n) => $n >= 1 && $n <= 5))
        <dl class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-xs text-marque-950/65">
            @foreach ($notes as $cle => $n)
                @if ($n >= 1 && $n <= 5)
                    <div class="flex items-center gap-2" title="{{ __('vitrine.avis.visages.'.$n) }}"><dt>{{ __('vitrine.avis.'.$cle) }}</dt><dd class="flex items-center gap-1.5"><span class="text-base leading-none" aria-hidden="true">{{ $visages[$n] }}</span> {{ __('vitrine.avis.visages.'.$n) }}</dd></div>
                @endif
            @endforeach
        </dl>
    @endif
</figure>
