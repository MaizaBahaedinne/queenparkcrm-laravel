@php
    $l = app()->getLocale();
    $site = app(\App\Services\Vitrine\SiteVitrine::class);
    $images = $galerie->map->url()->values();
    $societe = config('queenpark.societe');
@endphp
<x-vitrine.page :titre="__('vitrine.apropos.titre')" :description="__('vitrine.apropos.intro')" :image="$couverture?->url()">
    <x-vitrine.bandeau page="apropos" surtitre="Queen Park" :titre="__('vitrine.apropos.titre')" :intro="__('vitrine.apropos.intro')" :image="$couverture?->url()" />

    {{-- Notre histoire --}}
    <section class="py-24">
        <div @class(['v-conteneur grid items-center gap-16', 'lg:grid-cols-2' => $images->isNotEmpty(), 'max-w-3xl' => $images->isEmpty()])>
            @if ($images->isNotEmpty())
            <div class="relative h-[28rem] sm:h-[34rem]">
                <div class="v-rideau absolute top-0 h-[78%] w-[72%] overflow-hidden rounded-[2.5rem] shadow-2xl shadow-marque-900/25 ltr:left-0 rtl:right-0">
                    <x-vitrine.image :src="$images->get(0)" alt="Queen Park" />
                </div>
                <div class="v-rideau absolute bottom-0 h-[55%] w-[55%] overflow-hidden rounded-[2rem] border-8 border-creme shadow-2xl shadow-marque-900/25 ltr:right-0 rtl:left-0" style="--d: 250ms">
                    <x-vitrine.image :src="$images->get(1) ?? $images->get(0)" alt="Queen Park" />
                </div>
                <span class="absolute top-6 flex size-24 animate-flotte items-center justify-center rounded-full bg-white p-4 shadow-xl ltr:right-6 rtl:left-6"><img src="{{ asset('images/q-menu.png') }}" alt="" class="w-full"></span>
            </div>
            @endif
            <div>
                <p class="v-surtitre v-revele">{{ __('vitrine.apropos.histoire') }}</p>
                <h2 class="v-titre v-revele mt-3" style="--d: 80ms">{{ $site->texte('apropos_titre', $l) }}</h2>
                <p class="v-revele mt-6 text-lg leading-relaxed whitespace-pre-line text-slate-600" style="--d: 160ms">{{ $site->texte('apropos_texte', $l) }}</p>
                @if ($chiffres)
                    <dl class="mt-10 grid grid-cols-2 gap-6">
                        @foreach ($chiffres as $cle => $valeur)
                            <div class="v-revele border-or-300 ltr:border-l-2 ltr:pl-5 rtl:border-r-2 rtl:pr-5" style="--d: {{ 200 + $loop->index * 80 }}ms">
                                <dd class="v-or font-titre text-4xl" dir="ltr" data-compteur>{{ $valeur }}</dd>
                                <dt class="mt-1 text-xs font-medium tracking-wide text-slate-500 uppercase">{{ __("vitrine.accueil.chiffres.$cle") }}</dt>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>
    </section>

    {{-- Nos engagements --}}
    <section class="v-grain relative isolate overflow-hidden bg-nuit py-24 text-white">
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_80%_0%,rgb(135_82_157/0.5),transparent_50%),radial-gradient(circle_at_0%_100%,rgb(201_161_59/0.2),transparent_45%)]"></div>
        <div class="v-conteneur">
            <div class="text-center">
                <p class="v-surtitre v-revele !text-or-300">Queen Park</p>
                <h2 class="v-revele mt-3 font-titre text-4xl sm:text-5xl">{{ __('vitrine.apropos.engagements_titre') }}</h2>
                <div class="v-filet"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
            </div>
            <div class="mt-16 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (__('vitrine.apropos.engagements') as [$icone, $titre, $texte])
                    <div class="v-revele group rounded-[2rem] border border-white/10 bg-white/[0.04] p-8 backdrop-blur transition duration-700 hover:-translate-y-2 hover:border-or-400/50 hover:bg-white/[0.08]" style="--d: {{ $loop->index * 110 }}ms">
                        <span class="flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-or-300 to-or-600 text-2xl text-marque-950 shadow-lg shadow-or-600/20 transition duration-700 group-hover:rotate-6"><i class="bi {{ $icone }}"></i></span>
                        <h3 class="mt-6 font-titre text-xl">{{ $titre }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-marque-200">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($images->count() >= 3)
        <section class="py-24">
            <div class="v-conteneur grid auto-rows-[160px] grid-cols-2 gap-4 sm:auto-rows-[220px] md:grid-cols-4">
                @foreach ($images->slice(2)->take(4)->values() as $i => $img)
                    <div class="v-rideau overflow-hidden rounded-[1.5rem] {{ $i === 0 ? 'col-span-2 row-span-2' : '' }}" style="--d: {{ $i * 90 }}ms"><img src="{{ $img }}" alt="Queen Park" loading="lazy" class="size-full object-cover"></div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($avis->isNotEmpty())
        <section class="bg-ivoire py-24">
            <div class="v-conteneur">
                <div class="text-center">
                    <p class="v-surtitre v-revele">{{ __('vitrine.menu.avis') }}</p>
                    <h2 class="v-titre v-revele mt-3">{{ __('vitrine.accueil.avis_titre') }}</h2>
                    <div class="v-filet"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
                </div>
                <div class="mt-14 flex flex-wrap items-stretch justify-center gap-8">
                    @foreach ($avis as $a)<x-vitrine.carte-avis :avis="$a" />@endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Nous rendre visite --}}
    <section class="py-24">
        <div class="v-conteneur grid items-center gap-10 lg:grid-cols-2">
            <div>
                <p class="v-surtitre v-revele">{{ __('vitrine.contact.titre') }}</p>
                <h2 class="v-titre v-revele mt-3">{{ __('vitrine.apropos.lieu') }}</h2>
                <p class="v-revele mt-5 text-lg text-slate-600">{{ __('vitrine.apropos.lieu_texte') }}</p>
                <p class="v-revele mt-6 flex items-start gap-3 text-slate-700"><i class="bi bi-geo-alt-fill mt-0.5 text-or-500"></i> {{ $societe['adresse'] }}</p>
                <div class="v-revele mt-8 flex flex-wrap gap-3">
                    <a href="{{ config('queenpark.limousine.lien_queen_park') }}" target="_blank" rel="noopener" class="v-bouton"><i class="bi bi-signpost-2"></i> {{ __('vitrine.contact.itineraire') }}</a>
                    <a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="v-bouton-clair"><i class="bi bi-whatsapp text-[#25d366]"></i> {{ __('vitrine.contact.whatsapp') }}</a>
                </div>
            </div>
            <div class="v-revele overflow-hidden rounded-[2rem] shadow-2xl shadow-marque-900/20" data-effet="zoom">
                <iframe src="{{ config('queenpark.vitrine.carte') }}" title="Queen Park — {{ __('vitrine.contact.adresse') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="h-96 w-full border-0 grayscale-[30%]"></iframe>
            </div>
        </div>
    </section>
</x-vitrine.page>
