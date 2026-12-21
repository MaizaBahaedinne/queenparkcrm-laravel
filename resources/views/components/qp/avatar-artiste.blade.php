@props(['nom' => '', 'type' => 'chanteur', 'taille' => 'size-8', 'fond' => null])
{{-- Photo ronde d'un chanteur / artiste (trouvée par son nom), sinon son initiale. --}}
@php $url = \App\Services\Tarifs\PhotoArtiste::parNom($type, $nom); @endphp
@if ($url)
    <img src="{{ $url }}" alt="" loading="lazy" {{ $attributes->merge(['class' => "$taille shrink-0 rounded-full object-cover ring-2 ring-white shadow-sm"]) }}>
@else
    <span aria-hidden="true" {{ $attributes->merge(['class' => "$taille inline-flex shrink-0 items-center justify-center rounded-full text-xs font-bold ring-2 ring-white ".($fond ?? ($type === 'chanteur' ? 'bg-pink-500 text-white' : 'bg-amber-500 text-white'))]) }}>{{ mb_strtoupper(mb_substr(trim((string) $nom) ?: '?', 0, 1)) }}</span>
@endif
