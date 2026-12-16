@props(['surtitre' => null, 'titre' => '', 'intro' => null, 'image' => null, 'page' => null, 'numero' => null])
{{-- En-tête des pages intérieures, façon couverture de magazine : grande photo (ou aplat aubergine), titre posé en bas à gauche,
     introduction et actions (slot) dans la colonne opposée. numero : petit index éditorial facultatif (ex. « II »).
     page : en-tête personnalisé dans l'administration (Site vitrine → En-têtes des pages) ; les valeurs passées servent de défaut. --}}
@php
    $voile = 'moyen';
    if ($page) {
        $h = app(\App\Services\Vitrine\Heros::class)->pour($page, app()->getLocale(), $image);
        if ($h['personnalise']) {
            [$surtitre, $titre, $intro, $image, $voile] = [$h['surtitre'], $h['titre'], $h['intro'], $h['image'], $h['voile']];
        }
    }
    $opacite = ['leger' => 'opacity-80', 'moyen' => 'opacity-55', 'fort' => 'opacity-25'][$voile];
@endphp
<section @class(['v-grain v-sombre relative isolate flex flex-col justify-end overflow-hidden bg-nuit text-perle', 'min-h-[78svh] pt-40 pb-14 sm:pb-20' => $image, 'pt-44 pb-16 sm:pt-52 sm:pb-20' => ! $image])>
    @if ($image)
        <div class="absolute inset-0 -z-20 overflow-hidden"><img src="{{ $image }}" alt="" class="v-parallaxe animate-zoom-lent size-full object-cover {{ $opacite }}"></div>
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-nuit via-nuit/40 to-nuit/30"></div>
    @else
        {{-- sans photo : une grande arche en filet champagne, comme une porte du palais --}}
        <div class="pointer-events-none absolute -bottom-40 -z-10 hidden aspect-[3/4] w-[34rem] rounded-t-full border border-or-400/20 lg:block ltr:right-[6%] rtl:left-[6%]"></div>
        <div class="pointer-events-none absolute -bottom-40 -z-10 hidden aspect-[3/4] w-[28rem] rounded-t-full border border-or-400/10 lg:block ltr:right-[calc(6%+3rem)] rtl:left-[calc(6%+3rem)]"></div>
    @endif
    <div class="v-conteneur w-full">
        <div class="flex items-center gap-4 animate-monte">
            <span class="h-px w-10 bg-or-400"></span>
            <p class="v-etiquette text-or-300">@if ($numero)<span class="font-titre text-sm tracking-normal italic normal-case">{{ $numero }}</span> · @endif{{ $surtitre ?: 'Queen Park' }}</p>
        </div>
        <div class="mt-7 grid gap-10 lg:grid-cols-12 lg:items-end">
            <x-vitrine.titre-anime :texte="$titre" :delai="120" class="font-titre text-[2.9rem] leading-[1] font-light sm:text-7xl lg:col-span-8 lg:text-[6.2rem] rtl:leading-[1.3]" />
            @if ($intro || trim($slot) !== '')
                <div class="animate-monte [animation-delay:.35s] lg:col-span-4 lg:pb-3">
                    @if ($intro)<p class="max-w-md text-[0.98rem] leading-[1.8] text-perle/80">{{ $intro }}</p>@endif
                    {{ $slot }}
                </div>
            @endif
        </div>
    </div>
</section>
