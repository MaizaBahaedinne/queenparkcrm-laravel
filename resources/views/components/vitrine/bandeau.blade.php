@props(['surtitre' => null, 'titre' => '', 'intro' => null, 'image' => null, 'page' => null])
{{-- En-tête des pages intérieures : fond nuit (ou photo en parallaxe sous un voile), titre qui monte mot à mot.
     page : en-tête personnalisé dans l'administration (Site vitrine → En-têtes des pages) ; les valeurs passées servent de défaut. --}}
@php
    $voile = 'moyen';
    if ($page) {
        $h = app(\App\Services\Vitrine\Heros::class)->pour($page, app()->getLocale(), $image);
        if ($h['personnalise']) {
            [$surtitre, $titre, $intro, $image, $voile] = [$h['surtitre'], $h['titre'], $h['intro'], $h['image'], $h['voile']];
        }
    }
    $opacite = ['leger' => 'opacity-70', 'moyen' => 'opacity-45', 'fort' => 'opacity-25'][$voile];
@endphp
<section class="v-grain relative isolate overflow-hidden bg-nuit pt-40 pb-24 text-center text-white sm:pt-48 sm:pb-28">
    @if ($image)
        <div class="absolute inset-0 -z-20 overflow-hidden"><img src="{{ $image }}" alt="" class="v-parallaxe size-full object-cover {{ $opacite }}"></div>
    @endif
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,rgb(135_82_157/0.5),transparent_60%),radial-gradient(ellipse_at_bottom_right,rgb(201_161_59/0.22),transparent_55%)]"></div>
    <div class="absolute inset-x-0 bottom-0 -z-10 h-40 bg-gradient-to-t from-nuit/80 to-transparent"></div>
    <div class="v-conteneur">
        @if ($surtitre)<p class="v-surtitre animate-monte !text-or-300">{{ $surtitre }}</p>@endif
        <x-vitrine.titre-anime :texte="$titre" :delai="120" class="mx-auto mt-5 max-w-4xl font-titre text-4xl leading-[1.1] sm:text-6xl lg:text-7xl" />
        <div class="v-filet animate-fondu [animation-delay:.3s]"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
        @if ($intro)<p class="mx-auto mt-6 max-w-2xl animate-monte text-base leading-relaxed text-white [text-shadow:0_1px_12px_rgb(20_6_26/0.85)] [animation-delay:.3s] sm:text-lg">{{ $intro }}</p>@endif
        <div class="animate-monte [animation-delay:.4s]">{{ $slot }}</div>
    </div>
</section>
