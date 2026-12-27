@props(['date', 'passe' => false])
{{-- Date d'un événement en petite page de calendrier : mois en bandeau, jour, jour de la semaine.
     Bandeau doré aujourd'hui, violet à venir, gris passé ; l'année n'apparaît que si ce n'est pas l'année en cours. --}}
@php
    $d = \Illuminate\Support\Carbon::parse($date)->locale(\App\Support\Format::langueDates());
    $aujourdhui = $d->isToday();
    $bandeau = $aujourdhui ? 'bg-[#C3A477] text-[#211527]' : ($passe ? 'bg-slate-400 text-white' : 'bg-marque-800 text-white');
    $mois = rtrim($d->translatedFormat('M'), '.');
@endphp
<div {{ $attributes->merge(['class' => 'w-16 shrink-0 overflow-hidden rounded-xl border border-trait bg-surface text-center shadow-sm']) }}
     aria-label="{{ $d->translatedFormat('l j F Y') }}">
    <div class="py-1 text-[10px] font-semibold uppercase tracking-[0.16em] {{ $bandeau }}">
        {{ $mois }}@if (! $d->isCurrentYear()) {{ $d->format('y') }}@endif
    </div>
    <div @class(['pt-1.5 text-[26px] leading-none font-semibold tabular-nums', 'text-gray-900' => ! $passe, 'text-slate-400' => $passe])>{{ $d->format('j') }}</div>
    <div class="pt-1 pb-1.5 text-[11px] font-medium text-slate-500">{{ $aujourdhui ? __('auj.') : $d->translatedFormat('D') }}</div>
</div>
