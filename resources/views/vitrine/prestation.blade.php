@php
    // Page du photographe ou de la limousine : texte, photos et vidéos, demande de devis.
    $l = app()->getLocale();
    $site = app(\App\Services\Vitrine\SiteVitrine::class);
    $t = "vitrine.prestations.$page";
    $photo = $medias->firstWhere('type', 'photo')?->urlPhoto();
    $photoTexte = $medias->where('type', 'photo')->values()->get(1)?->urlPhoto() ?? $photo;
    $icone = $page === 'photographe' ? 'bi-camera' : 'bi-car-front';
@endphp
<x-vitrine.page :titre="__($t.'.titre')" :description="__($t.'.intro')" :image="$photo" :ariane="[[__('vitrine.services.titre'), route('vitrine.services')]]">
    <x-vitrine.bandeau :page="$page" :surtitre="__('vitrine.menu.prestations')" :titre="__($t.'.titre')" :intro="__($t.'.intro')" :image="$photo">
        <div class="mt-9 flex flex-wrap justify-center gap-3">
            <a href="#devis" class="v-bouton-or"><i class="bi bi-envelope-paper-heart"></i> {{ __($t.'.devis') }}</a>
            @if ($medias->isNotEmpty())<a href="#medias" class="v-bouton-verre"><i class="bi bi-images"></i> {{ __('vitrine.prestations.en_images') }}</a>@endif
        </div>
    </x-vitrine.bandeau>

    <section class="py-24">
        <div @class(['v-conteneur grid items-center gap-14', 'lg:grid-cols-2' => $photoTexte, 'max-w-3xl' => ! $photoTexte])>
            @if ($photoTexte)
                <div class="v-revele relative" data-effet="gauche">
                    <div class="v-rideau aspect-[4/5] overflow-hidden rounded-[2.5rem] shadow-2xl shadow-marque-900/25">
                        <x-vitrine.image :src="$photoTexte" :alt="__($t.'.titre')" />
                    </div>
                    <span class="absolute -bottom-6 flex size-24 animate-flotte items-center justify-center rounded-full bg-gradient-to-br from-or-300 to-or-600 text-4xl text-white shadow-xl shadow-or-600/30 ltr:-right-4 rtl:-left-4 sm:size-28"><i class="bi {{ $icone }}"></i></span>
                </div>
            @endif
            <div>
                <p class="v-surtitre v-revele">Queen Park</p>
                <h2 class="v-titre v-revele mt-3" style="--d: 80ms">{{ __($t.'.titre') }}</h2>
                <p class="v-revele mt-6 text-lg leading-relaxed text-slate-600" style="--d: 160ms">{{ $site->texte('service_'.$page, $l) }}</p>

                @if ($page === 'photographe' && $packs->isNotEmpty())
                    <h3 class="v-revele mt-10 text-sm font-semibold tracking-[0.2em] text-slate-400 uppercase rtl:tracking-normal" style="--d: 200ms">{{ __($t.'.packs') }}</h3>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($packs as $pack)
                            <li class="v-revele flex items-center gap-3 rounded-2xl border border-or-200 bg-white px-5 py-4 shadow-sm" style="--d: {{ 240 + $loop->index * 70 }}ms">
                                <span class="flex size-10 items-center justify-center rounded-full text-white" style="background: {{ $pack->couleur ?: '#c9a13b' }}"><i class="bi bi-gem"></i></span>
                                <span class="font-titre text-lg text-marque-900">{{ $pack->nom }}</span>
                            </li>
                        @endforeach
                    </ul>
                @elseif ($page === 'limousine')
                    <ul class="mt-8 space-y-3">
                        @foreach (__($t.'.atouts') as $atout)
                            <li class="v-revele flex items-center gap-3 text-slate-700" style="--d: {{ 200 + $loop->index * 80 }}ms"><span class="flex size-8 items-center justify-center rounded-full bg-or-100 text-or-700"><i class="bi bi-check2"></i></span> {{ $atout }}</li>
                        @endforeach
                    </ul>
                    <p class="v-revele mt-8 inline-flex items-center gap-3 rounded-full bg-nuit px-5 py-2.5 text-sm font-semibold text-white" style="--d: 450ms"><span class="text-marque-300">{{ __($t.'.voiture') }}</span> {{ config('queenpark.limousine.voiture') }}</p>
                @endif
                <p class="v-revele mt-8 text-sm text-slate-400" style="--d: 500ms">{{ __('vitrine.services.sur_devis') }}</p>
            </div>
        </div>
    </section>

    @if ($medias->isNotEmpty())
        <section id="medias" class="scroll-mt-24 bg-ivoire py-20">
            <div class="v-conteneur">
                <h2 class="v-titre v-revele mb-12 text-center">{{ __('vitrine.prestations.en_images') }}</h2>
                <x-vitrine.galerie-medias :medias="$medias" :fond="$photo" :alt="__($t.'.titre')" />
            </div>
        </section>
    @endif

    <x-vitrine.section-devis :titre="__($t.'.devis')" :sujet="$page" :image="$photo" />
</x-vitrine.page>
