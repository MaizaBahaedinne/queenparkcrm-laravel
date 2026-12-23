@props(['src' => null, 'alt' => '', 'classe' => ''])
{{-- Photo, ou à défaut un fond violet et or avec la couronne de Queen Park (photos pas encore ajoutées). --}}
@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" decoding="async" {{ $attributes->merge(['class' => 'size-full object-cover '.$classe]) }}>
@else
    <div {{ $attributes->merge(['class' => 'flex size-full items-center justify-center bg-gradient-to-br from-marque-800 via-marque-900 to-marque-950 '.$classe]) }} role="img" aria-label="{{ $alt }}">
        <img src="{{ asset('images/q-couronne.png') }}" alt="" class="w-1/4 max-w-28 opacity-70">
    </div>
@endif
