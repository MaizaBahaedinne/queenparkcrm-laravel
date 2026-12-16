@php
    // Page du photographe ou de la limousine : texte, photos et vidéos, demande de devis.
    $l = app()->getLocale();
    $site = app(\App\Services\Vitrine\SiteVitrine::class);
    $t = "vitrine.prestations.$page";
    $photo = $medias->firstWhere('type', 'photo')?->urlPhoto();
    $photoTexte = $medias->where('type', 'photo')->values()->get(1)?->urlPhoto() ?? $photo;
    $photoArche = $medias->where('type', 'photo')->values()->get(2)?->urlPhoto();
@endphp
<x-vitrine.page :titre="__($t.'.titre')" :description="__($t.'.intro')" :image="$photo" :ariane="[[__('vitrine.services.titre'), route('vitrine.services')]]">
    <x-vitrine.bandeau :page="$page" :surtitre="__('vitrine.menu.prestations')" :titre="__($t.'.titre')" :intro="__($t.'.intro')" :image="$photo">
        <div class="mt-8 flex flex-wrap items-center gap-x-7 gap-y-4">
            <a href="#devis" class="v-bouton-or">{{ __($t.'.devis') }}</a>
            @if ($medias->isNotEmpty())<a href="#medias" class="v-lien !text-perle">{{ __('vitrine.prestations.en_images') }} <i class="bi bi-arrow-down"></i></a>@endif
        </div>
    </x-vitrine.bandeau>

    {{-- Le récit : grande photo et arche d'un côté, le texte et la liste de l'autre --}}
    <section class="py-24 lg:py-36">
        <div @class(['v-conteneur grid gap-16 lg:grid-cols-12', 'max-w-3xl' => ! $photoTexte])>
            @if ($photoTexte)
                <div class="relative lg:col-span-6">
                    <div class="v-rideau aspect-[4/5] overflow-hidden bg-nuit"><x-vitrine.image :src="$photoTexte" :alt="__($t.'.titre')" classe="v-photo" /></div>
                    @if ($photoArche)
                        <div class="v-arche v-rideau absolute -bottom-12 hidden aspect-[3/4] w-[38%] ring-[10px] ring-perle sm:block ltr:-right-10 rtl:-left-10" style="--d: 250ms"><img src="{{ $photoArche }}" alt="" loading="lazy" class="v-photo"></div>
                    @endif
                </div>
            @endif
            <div @class(['lg:col-span-5 lg:col-start-8 lg:self-center' => $photoTexte])>
                <p class="v-surtitre v-revele">{{ __('vitrine.menu.prestations') }}</p>
                <h2 class="v-titre v-revele mt-8" style="--d: 80ms">{{ __($t.'.titre') }}</h2>
                <p class="v-chapeau v-revele mt-8" style="--d: 160ms">{{ $site->texte('service_'.$page, $l) }}</p>

                @if ($page === 'photographe' && $packs->isNotEmpty())
                    <h3 class="v-etiquette v-revele mt-14 text-marque-950/50" style="--d: 200ms">{{ __($t.'.packs') }}</h3>
                    <ol class="mt-5 border-t border-marque-950/12">
                        @foreach ($packs as $pack)
                            <li class="v-revele flex items-center gap-5 border-b border-marque-950/12 py-5" style="--d: {{ 240 + $loop->index * 70 }}ms">
                                <span class="font-titre text-sm text-or-700 italic">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="font-titre text-2xl text-marque-950">{{ $pack->nom }}</span>
                                <span class="ms-auto h-px w-8" style="background: {{ $pack->couleur ?: '#c3a477' }}" aria-hidden="true"></span>
                            </li>
                        @endforeach
                    </ol>
                @elseif ($page === 'limousine')
                    <ol class="mt-12 border-t border-marque-950/12">
                        @foreach (__($t.'.atouts') as $atout)
                            <li class="v-revele flex items-baseline gap-5 border-b border-marque-950/12 py-5" style="--d: {{ 200 + $loop->index * 80 }}ms"><span class="font-titre text-sm text-or-700 italic">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span class="font-titre text-2xl text-marque-950">{{ $atout }}</span></li>
                        @endforeach
                    </ol>
                    <p class="v-revele mt-8 flex items-baseline gap-4" style="--d: 450ms"><span class="v-etiquette text-marque-950/50">{{ __($t.'.voiture') }}</span> <span class="font-titre text-2xl text-marque-800">{{ config('queenpark.limousine.voiture') }}</span></p>
                @endif
                <p class="v-etiquette v-revele mt-10 text-or-700" style="--d: 500ms">{{ __('vitrine.services.sur_devis') }}</p>
            </div>
        </div>
    </section>

    @if ($medias->isNotEmpty())
        <section id="medias" class="scroll-mt-20 bg-ivoire py-24 lg:py-32">
            <div class="v-conteneur">
                <div class="mb-14 flex flex-wrap items-end justify-between gap-6">
                    <h2 class="v-titre v-revele">{{ __('vitrine.prestations.en_images') }}</h2>
                    <p class="v-etiquette text-marque-950/45">{{ $medias->count() }} · {{ __($t.'.titre') }}</p>
                </div>
                <x-vitrine.galerie-medias :medias="$medias" :fond="$photo" :alt="__($t.'.titre')" />
            </div>
        </section>
    @endif

    <x-vitrine.section-devis :titre="__($t.'.devis')" :sujet="$page" :image="$photo" />
</x-vitrine.page>
