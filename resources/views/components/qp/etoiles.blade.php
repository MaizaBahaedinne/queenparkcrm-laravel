@props(['note' => 0])
@php $n = max(0, min(5, (int) $note)); @endphp
@if ($n === 0)
    <span class="text-xs text-gray-400 italic">Pas notée</span>
@else
    <span {{ $attributes->merge(['class' => 'whitespace-nowrap text-base tracking-tight']) }} role="img" aria-label="{{ $n }} sur 5"><span class="text-amber-400">{{ str_repeat('★', $n) }}</span><span class="text-gray-300">{{ str_repeat('★', 5 - $n) }}</span></span>
@endif
