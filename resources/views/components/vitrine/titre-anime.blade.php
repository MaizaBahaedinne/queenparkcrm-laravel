@props(['texte' => '', 'tag' => 'h1', 'delai' => 0])
{{-- Titre qui monte mot à mot. La phrase entière est dans aria-label (lecteurs d'écran, moteurs) ; les morceaux animés sont masqués pour eux. --}}
@php $mots = preg_split('/\s+/u', trim((string) $texte), -1, PREG_SPLIT_NO_EMPTY); @endphp
<{{ $tag }} {{ $attributes->merge(['class' => 'v-mots']) }} dir="auto" aria-label="{{ $texte }}" style="--d: {{ (int) $delai }}ms">@foreach ($mots as $i => $mot)<span aria-hidden="true"><span style="--i: {{ $i }}">{{ $mot }}</span></span>{{ $loop->last ? '' : ' ' }}@endforeach</{{ $tag }}>
