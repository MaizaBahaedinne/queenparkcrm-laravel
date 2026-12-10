@props(['surtitre' => null, 'titre' => '', 'intro' => null, 'image' => null, 'page' => null])
{{-- En-tête des pages intérieures : fond violet (ou photo sous un voile), titre centré.
     page : en-tête personnalisé dans l'administration (Site vitrine → En-têtes des pages) ; les valeurs passées servent de défaut. --}}
@php
    $voile = 'moyen';
    if ($page) {
        $h = app(\App\Services\Vitrine\Heros::class)->pour($page, app()->getLocale(), $image);
        if ($h['personnalise']) {
            [$surtitre, $titre, $intro, $image, $voile] = [$h['surtitre'], $h['titre'], $h['intro'], $h['image'], $h['voile']];
        }
    }
    $opacite = ['leger' => 'opacity-60', 'moyen' => 'opacity-35', 'fort' => 'opacity-20'][$voile];
@endphp
<section class="relative isolate overflow-hidden bg-marque-950 pt-36 pb-20 text-center text-white sm:pt-40 sm:pb-24">
    @if ($image)
        <img src="{{ $image }}" alt="" class="absolute inset-0 -z-10 size-full animate-zoom-lent object-cover {{ $opacite }}">
    @endif
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,rgb(135_82_157/0.55),transparent_60%),radial-gradient(ellipse_at_bottom_right,rgb(201_161_59/0.25),transparent_55%)]"></div>
    <div class="v-conteneur animate-monte">
        @if ($surtitre)<p class="v-surtitre !text-or-300">{{ $surtitre }}</p>@endif
        <h1 class="mt-3 font-titre text-4xl leading-tight sm:text-5xl lg:text-6xl">{{ $titre }}</h1>
        <div class="v-filet"></div>
        @if ($intro)<p class="mx-auto mt-6 max-w-2xl text-base leading-relaxed text-marque-100 sm:text-lg">{{ $intro }}</p>@endif
        {{ $slot }}
    </div>
</section>
