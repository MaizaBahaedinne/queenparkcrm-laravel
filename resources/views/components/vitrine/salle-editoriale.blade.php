@props(['salle', 'langue', 'index' => 0, 'titre' => 'h3', 'fond' => 'ivoire'])
{{--
    🏛 Une salle en rangée éditoriale : grande photo d'un côté, chiffre romain, nom, accroche et caractéristiques de l'autre ;
    une seconde photo en arche chevauche la première (grands écrans). Les rangées alternent de côté.
--}}
@php
    $photos = $salle->photos;
    $accroche = $salle->traduit('accroche', $langue) ?: \Illuminate\Support\Str::limit((string) $salle->traduit('description', $langue), 220);
    $romain = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'][$index] ?? $index + 1;
    $inverse = $index % 2 === 1;
    $lien = route('vitrine.salle', ['slug' => $salle->slug]);
    $nom = $salle->salle->nom;
@endphp
<article {{ $attributes->merge(['class' => 'group relative grid items-center gap-10 lg:grid-cols-12 lg:gap-0']) }}>
    <a href="{{ $lien }}" @class(['v-rideau relative block aspect-[4/3] overflow-hidden bg-nuit lg:aspect-[16/11] lg:col-span-7', 'lg:col-start-6 lg:row-start-1' => $inverse]) aria-label="{{ $nom }}">
        <x-vitrine.image :src="$photos->first()?->url()" :alt="$nom" classe="v-photo transition duration-[2s] ease-luxe group-hover:scale-[1.04]" />
    </a>
    @if ($photos->count() > 1)
        <div @class(['v-arche v-rideau absolute top-[58%] hidden aspect-[3/4] w-[15%] ring-[10px] ring-current lg:block', 'text-ivoire' => $fond === 'ivoire', 'text-perle' => $fond !== 'ivoire', 'ltr:left-[49%] rtl:right-[49%]' => ! $inverse, 'ltr:left-[36%] rtl:right-[36%]' => $inverse]) style="--d: 250ms" aria-hidden="true">
            <img src="{{ $photos->get(1)->url() }}" alt="" loading="lazy" class="v-photo">
        </div>
    @endif
    <div @class(['v-revele lg:row-start-1', 'lg:col-span-4 lg:col-start-9' => ! $inverse, 'lg:col-span-4 lg:col-start-1' => $inverse])>
        <p class="flex items-baseline gap-5">
            <span class="v-romain text-6xl lg:text-7xl">{{ $romain }}</span>
            <span class="v-etiquette text-marque-950/45">{{ __('vitrine.palace.la_salle') }}</span>
        </p>
        <{{ $titre }} class="mt-6 font-titre text-5xl leading-[0.95] font-light text-marque-950 lg:text-[4.2rem]"><a href="{{ $lien }}">{{ $nom }}</a></{{ $titre }}>
        @if ($accroche)<p class="v-texte mt-6">{{ $accroche }}</p>@endif
        <dl class="mt-8 grid grid-cols-2 border-t border-marque-950/12 text-sm">
            @if ($salle->capacite)
                <div class="border-b border-marque-950/12 py-4 ltr:pr-4 rtl:pl-4"><dt class="v-etiquette text-marque-950/45">{{ __('vitrine.palace.capacite') }}</dt><dd class="mt-1.5 font-titre text-2xl text-marque-950">{{ $salle->capacite }} <span class="font-sans text-xs text-marque-950/55">{{ __('vitrine.programmer.invites.unite') }}</span></dd></div>
            @endif
            @if ($salle->espace)
                <div class="border-b border-marque-950/12 py-4"><dt class="v-etiquette text-marque-950/45">{{ __('vitrine.palace.espace') }}</dt><dd class="mt-1.5 font-titre text-2xl text-marque-950">{{ __('vitrine.luxe.espaces.'.$salle->espace) }}</dd></div>
            @endif
        </dl>
        <a href="{{ $lien }}" class="v-lien mt-9">{{ __('vitrine.palace.decouvrir_salle') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
    </div>
</article>
