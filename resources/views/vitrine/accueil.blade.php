@php
    $l = app()->getLocale();
    $site = app(\App\Services\Vitrine\SiteVitrine::class);
    // En-tête personnalisable (Site vitrine → En-têtes des pages) ; photo par défaut : la couverture du site.
    $hero = app(\App\Services\Vitrine\Heros::class)->pour('accueil', $l, $couverture?->url());
    $voile = ['leger' => 'from-nuit/80 via-nuit/15', 'moyen' => 'from-nuit/90 via-nuit/30', 'fort' => 'from-nuit via-nuit/55'][$hero['voile']];
    // Prestations : un sommaire, avec la photo de chacune (vraies photos du site, jamais d'image de banque)
    $photoMedia = fn (string $cible) => $site->medias($cible)->firstWhere('type', 'photo')?->urlPhoto();
    $prestations = collect([
        'troupe' => [route('vitrine.services').'#troupe', 'service_troupe', app(\App\Services\Vitrine\Heros::class)->pour('services', $l)['image'] ?? $hero['image']],
        'artistes' => [route('vitrine.artistes'), 'service_artistes', $artistes->first()?->portrait],
        'photographe' => [route('vitrine.photographe'), 'service_photographe', $photoMedia('photographe') ?? ($galerie[0] ?? null)?->url()],
        'limousine' => [route('vitrine.limousine'), 'service_limousine', $photoMedia('limousine') ?? app(\App\Services\Vitrine\Heros::class)->pour('limousine', $l)['image']],
    ]);
    $avisVedette = $avis->first(fn ($a) => filled($a->remarque)) ?? $avis->first();
    $photosManifeste = $site->photosSite(3);
@endphp
<x-vitrine.page :transparent="true" :image="$hero['image']">
    {{-- I. Ouverture : la grande photo, le titre posé en bas, l'index des salles --}}
    <section class="v-grain v-sombre relative isolate flex min-h-[100svh] flex-col justify-end overflow-hidden bg-nuit">
        @if ($hero['image'])
            <div class="absolute inset-0 -z-20 animate-zoom-lent"><img src="{{ $hero['image'] }}" alt="{{ __('vitrine.alt_accueil') }}" class="v-photo v-parallaxe" fetchpriority="high"></div>
        @endif
        <div class="absolute inset-0 -z-10 bg-gradient-to-t {{ $voile }} to-nuit/40"></div>
        <div class="absolute inset-y-0 -z-10 w-2/3 bg-gradient-to-r from-nuit/60 to-transparent ltr:left-0 rtl:right-0 rtl:bg-gradient-to-l"></div>

        {{-- Mention verticale, comme gravée sur un pilier --}}
        <p class="v-etiquette absolute top-1/2 hidden -translate-y-1/2 text-perle/50 [writing-mode:vertical-rl] lg:block ltr:right-10 rtl:left-10">{{ __('vitrine.palace.lieu') }}</p>

        <div class="v-conteneur pt-40 pb-14 lg:pb-16">
            <p class="v-surtitre animate-monte !text-or-300">{{ $hero['surtitre'] }}</p>
            <x-vitrine.titre-anime :texte="$hero['titre']" :delai="150" class="v-titre-geant mt-7 max-w-6xl text-perle" />
            <div class="mt-10 grid animate-monte gap-8 [animation-delay:.5s] lg:grid-cols-[minmax(0,34rem)_1fr] lg:items-end">
                <p class="v-texte max-w-xl !text-perle/80 sm:text-lg">{{ $hero['intro'] }}</p>
                <div class="flex flex-wrap items-center gap-x-8 gap-y-4 lg:justify-end">
                    <a href="{{ route('vitrine.programmer') }}" class="v-bouton-or v-clair">{{ __('vitrine.menu.programmer') }}</a>
                    <a href="{{ route('vitrine.disponibilite') }}" class="v-lien">{{ __('vitrine.accueil.verifier') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                </div>
            </div>
        </div>

        {{-- Index des salles, en pied d'image --}}
        @if ($salles->isNotEmpty())
            <nav class="relative animate-fondu border-t border-perle/15 [animation-delay:.8s]" aria-label="{{ __('vitrine.menu.salles') }}">
                <ol class="v-conteneur grid sm:grid-cols-3">
                    @foreach ($salles as $s)
                        <li class="border-perle/15 sm:border-s sm:first:border-s-0">
                            <a href="{{ route('vitrine.salle', ['slug' => $s->slug]) }}" class="group flex items-baseline gap-4 py-5 sm:px-6 sm:first:ps-0">
                                <span class="v-romain text-lg">{{ ['I', 'II', 'III', 'IV', 'V', 'VI'][$loop->index] ?? $loop->iteration }}</span>
                                <span class="font-titre text-xl text-perle transition duration-500 group-hover:text-or-300 sm:text-2xl">{{ $s->salle->nom }}</span>
                                <i class="bi bi-arrow-right ms-auto text-sm text-perle/40 transition duration-500 group-hover:translate-x-1 group-hover:text-or-300 rtl:rotate-180 rtl:group-hover:-translate-x-1"></i>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
    </section>

    {{-- II. La Maison : manifeste, chiffres, engagements --}}
    <section id="apropos" class="scroll-mt-20 py-28 lg:py-40">
        <div class="v-conteneur grid gap-16 lg:grid-cols-12 lg:gap-10">
            <div class="lg:col-span-5">
              <div class="relative lg:sticky lg:top-28">
                <div class="v-arche-fine mx-auto max-w-md lg:mx-0">
                    <div class="v-arche v-rideau aspect-[3/4] bg-ivoire">
                        <x-vitrine.image :src="$photosManifeste->get(0)?->url()" :alt="'Queen Park'" classe="v-photo" />
                    </div>
                </div>
                @if ($photosManifeste->get(1))
                    <div class="v-rideau absolute -bottom-10 hidden aspect-square w-[42%] border-[10px] border-perle lg:block ltr:-right-6 rtl:-left-6" style="--d: 300ms">
                        <img src="{{ $photosManifeste->get(1)->url() }}" alt="" loading="lazy" class="v-photo">
                    </div>
                @endif
              </div>
            </div>
            <div class="lg:col-span-6 lg:col-start-7 lg:pt-10">
                <p class="v-surtitre v-revele">{{ __('vitrine.palace.maison') }}</p>
                <h2 class="v-titre v-revele mt-8" style="--d: 80ms">{{ __('vitrine.palace.manifeste') }}</h2>
                <h3 class="v-revele mt-10 font-titre text-2xl text-marque-800 italic rtl:not-italic" style="--d: 140ms">{{ $site->texte('apropos_titre', $l) }}</h3>
                <p class="v-texte v-revele mt-4 max-w-xl" style="--d: 160ms">{{ $site->texte('apropos_texte', $l) }}</p>

                @if ($chiffres)
                    <dl class="v-revele mt-14 grid grid-cols-2 border-t border-marque-950/12 sm:grid-cols-{{ min(count($chiffres), 4) }}" style="--d: 220ms">
                        @foreach ($chiffres as $cle => $valeur)
                            <div class="flex flex-col-reverse border-b border-marque-950/12 py-6 sm:border-b-0 sm:border-s sm:px-6 sm:first:border-s-0 sm:first:ps-0">
                                <dt class="v-etiquette mt-2 text-marque-950/50">{{ __("vitrine.accueil.chiffres.$cle") }}</dt>
                                <dd class="font-titre text-5xl font-light text-marque-800 lg:text-6xl" dir="ltr" data-compteur>{{ $valeur }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                <ol class="mt-14 space-y-0">
                    @foreach (__('vitrine.apropos.engagements') as [$icone, $titre, $texte])
                        <li class="v-revele grid grid-cols-[3rem_1fr] gap-4 border-t border-marque-950/12 py-5 last:border-b" style="--d: {{ 260 + $loop->index * 60 }}ms">
                            <span class="font-titre text-lg text-or-500 italic">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span><span class="font-titre text-2xl text-marque-950">{{ $titre }}</span><span class="mt-1 block text-sm text-marque-950/60">{{ $texte }}</span></span>
                        </li>
                    @endforeach
                </ol>
                <a href="{{ route('vitrine.apropos') }}" class="v-lien v-revele mt-12">{{ __('vitrine.menu.apropos') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
            </div>
        </div>
    </section>

    {{-- III. Les salles : rangées éditoriales alternées --}}
    @if ($salles->isNotEmpty())
        <section id="salles" class="scroll-mt-20 bg-ivoire py-28 lg:py-40">
            <div class="v-conteneur">
                <div class="grid gap-8 lg:grid-cols-12 lg:items-end">
                    <div class="lg:col-span-7">
                        <p class="v-surtitre v-revele">{{ __('vitrine.menu.salles') }}</p>
                        <h2 class="v-titre v-revele mt-8" style="--d: 80ms">{{ __('vitrine.palace.salles_titre') }} <em>{{ __('vitrine.palace.salles_em') }}</em></h2>
                    </div>
                    <p class="v-texte v-revele lg:col-span-4 lg:col-start-9" style="--d: 160ms">{{ __('vitrine.salles.intro') }}</p>
                </div>
                <div class="mt-24 space-y-28 lg:space-y-40">
                    @foreach ($salles as $s)
                        <x-vitrine.salle-editoriale :salle="$s" :langue="$l" :index="$loop->index" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- IV. Prestations : un sommaire ; la photo suit la ligne survolée --}}
    <section class="py-28 lg:py-40" x-data="{ actif: 0 }">
        <div class="v-conteneur grid gap-16 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <p class="v-surtitre v-revele">{{ __('vitrine.palace.prestations_surtitre') }}</p>
                <h2 class="v-titre v-revele mt-8" style="--d: 80ms">{{ __('vitrine.palace.prestations_titre') }} <em>{{ __('vitrine.palace.prestations_em') }}</em></h2>
                <ol class="mt-16">
                    @foreach ($prestations as $cle => [$lien, $texte, $photo])
                        <li class="v-revele" style="--d: {{ $loop->index * 70 }}ms">
                            <a href="{{ $lien }}" class="group grid grid-cols-[3.5rem_1fr_auto] items-baseline gap-4 border-t border-marque-950/12 py-8 {{ $loop->last ? 'border-b' : '' }}"
                                @mouseenter="actif = {{ $loop->index }}" @focus="actif = {{ $loop->index }}">
                                <span class="font-titre text-lg text-or-500 italic">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span>
                                    <span class="block font-titre text-4xl leading-none font-light text-marque-950 transition duration-700 group-hover:text-marque-800 sm:text-5xl" :class="actif === {{ $loop->index }} && 'lg:text-marque-800'">{{ __("vitrine.services.$cle") }}</span>
                                    <span class="mt-3 block max-w-md text-sm text-marque-950/60">{{ $site->texte($texte, $l) }}</span>
                                </span>
                                <i class="bi bi-arrow-right text-marque-950/30 transition duration-700 group-hover:translate-x-2 group-hover:text-marque-800 rtl:rotate-180 rtl:group-hover:-translate-x-2"></i>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="relative hidden lg:col-span-4 lg:col-start-9 lg:block">
                <div class="v-arche sticky top-32 aspect-[3/4] bg-ivoire">
                    @foreach ($prestations as $cle => [$lien, $texte, $photo])
                        @if ($photo)
                            <img src="{{ $photo }}" alt="" loading="lazy" class="v-photo absolute inset-0 transition duration-1000 ease-luxe" :class="actif === {{ $loop->index }} ? 'opacity-100 scale-100' : 'opacity-0 scale-105'">
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- V. Artistes : portraits en arche, sur fond aubergine --}}
    @if ($artistes->isNotEmpty())
        <section class="v-grain v-sombre relative isolate overflow-hidden bg-nuit py-28 lg:py-36" x-data>
            <div class="v-conteneur flex flex-wrap items-end justify-between gap-8">
                <div>
                    <p class="v-surtitre v-revele !text-or-300">{{ __('vitrine.menu.artistes') }}</p>
                    <h2 class="v-titre v-revele mt-8" style="--d: 80ms">{{ __('vitrine.palace.artistes_titre') }} <em>{{ __('vitrine.palace.artistes_em') }}</em></h2>
                </div>
                <div class="flex items-center gap-8">
                    <div class="hidden gap-2 sm:flex">
                        <button type="button" class="flex size-12 items-center justify-center border border-perle/25 text-perle transition hover:border-or-300 hover:text-or-300" @click="$refs.bande.scrollBy({ left: (document.dir === 'rtl' ? 1 : -1) * 320, behavior: 'smooth' })" aria-label="←"><i class="bi bi-arrow-left rtl:rotate-180"></i></button>
                        <button type="button" class="flex size-12 items-center justify-center border border-perle/25 text-perle transition hover:border-or-300 hover:text-or-300" @click="$refs.bande.scrollBy({ left: (document.dir === 'rtl' ? -1 : 1) * 320, behavior: 'smooth' })" aria-label="→"><i class="bi bi-arrow-right rtl:rotate-180"></i></button>
                    </div>
                    <a href="{{ route('vitrine.artistes') }}" class="v-lien">{{ __('vitrine.artistes.tous') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                </div>
            </div>
            <div x-ref="bande" class="mt-20 flex snap-x snap-mandatory gap-8 overflow-x-auto pb-4 [scrollbar-width:none] ps-6 pe-6 sm:ps-10 lg:ps-[max(3.5rem,calc((100vw-86rem)/2+3.5rem))]">
                @foreach ($artistes as $a)
                    <a href="{{ route('vitrine.artiste', ['slug' => $a->slug]) }}" class="group w-60 shrink-0 snap-start sm:w-64">
                        <div class="v-arche aspect-[3/4] bg-marque-950">
                            <x-vitrine.image :src="$a->portrait" :alt="$a->nom()" classe="v-photo transition duration-[1.6s] ease-luxe group-hover:scale-105" />
                        </div>
                        <p class="mt-6 font-titre text-2xl text-perle transition group-hover:text-or-300">{{ $a->nom() }}</p>
                        @if ($style = $a->traduit('style', $l))<p class="v-etiquette mt-2 text-perle/45">{{ $style }}</p>@endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- VI. Un témoignage, en grand --}}
    @if ($avisVedette)
        <section class="bg-ivoire py-28 lg:py-40">
            <div class="v-conteneur grid gap-14 lg:grid-cols-12 lg:items-center">
                <div class="v-revele lg:col-span-3">
                    <div class="v-arche mx-auto aspect-[3/4] w-48 bg-perle lg:mx-0 lg:w-full">
                        <img src="{{ route('vitrine.avis.photo', $avisVedette->id) }}" alt="{{ $avisVedette->couple }}" loading="lazy" class="v-photo">
                    </div>
                </div>
                <figure class="lg:col-span-8 lg:col-start-5">
                    <p class="v-surtitre v-revele">{{ __('vitrine.palace.avis_titre') }} {{ __('vitrine.palace.avis_em') }}</p>
                    <blockquote class="v-revele mt-10 font-titre text-4xl leading-[1.15] font-light text-marque-950 sm:text-5xl" style="--d: 80ms">
                        <span class="text-or-400">“</span>{{ filled($avisVedette->remarque) ? \Illuminate\Support\Str::limit($avisVedette->remarque, 260) : __('vitrine.avis.visages.'.max(1, min(5, (int) $avisVedette->note_salle))) }}<span class="text-or-400">”</span>
                    </blockquote>
                    <figcaption class="v-revele mt-10 flex flex-wrap items-center gap-x-6 gap-y-2" style="--d: 160ms">
                        @if ($avisVedette->couple)<span class="font-titre text-2xl text-marque-800 italic">{{ $avisVedette->couple }}</span>@endif
                        <span class="v-etiquette text-marque-950/45">{{ collect([$avisVedette->salle, $avisVedette->date_reservation ? \Illuminate\Support\Carbon::parse($avisVedette->date_reservation)->translatedFormat('F Y') : null])->filter()->join(' · ') }}</span>
                        <a href="{{ route('vitrine.avis') }}" class="v-lien ms-auto">{{ __('vitrine.avis.titre') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                    </figcaption>
                </figure>
            </div>
        </section>
    @endif

    {{-- VII. Galerie : composition asymétrique --}}
    @if ($galerie->count() >= 4)
        <section class="py-28 lg:py-40">
            <div class="v-conteneur">
                <div class="flex flex-wrap items-end justify-between gap-8">
                    <h2 class="v-titre v-revele">{{ __('vitrine.palace.galerie_titre') }} <em>{{ __('vitrine.palace.galerie_em') }}</em></h2>
                    <a href="{{ route('vitrine.galerie') }}" class="v-lien v-revele">{{ __('vitrine.accueil.voir_galerie') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                </div>
                @php $g = $galerie->values(); @endphp
                <div class="mt-16 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-12">
                    <a href="{{ route('vitrine.galerie') }}" class="v-rideau group col-span-2 aspect-[16/10] overflow-hidden lg:col-span-7 lg:row-span-2 lg:aspect-auto"><img src="{{ $g[0]->url() }}" alt="{{ $g[0]->legende($l) ?? 'Queen Park' }}" loading="lazy" class="v-photo transition duration-[1.6s] group-hover:scale-105"></a>
                    <a href="{{ route('vitrine.galerie') }}" class="v-rideau group aspect-[4/5] overflow-hidden lg:col-span-3 lg:mt-24" style="--d: 120ms"><img src="{{ $g[1]->url() }}" alt="{{ $g[1]->legende($l) ?? 'Queen Park' }}" loading="lazy" class="v-photo transition duration-[1.6s] group-hover:scale-105"></a>
                    <a href="{{ route('vitrine.galerie') }}" class="v-rideau v-arche group aspect-[3/4] overflow-hidden lg:col-span-2" style="--d: 200ms"><img src="{{ $g[2]->url() }}" alt="{{ $g[2]->legende($l) ?? 'Queen Park' }}" loading="lazy" class="v-photo transition duration-[1.6s] group-hover:scale-105"></a>
                    <a href="{{ route('vitrine.galerie') }}" class="v-rideau group col-span-2 aspect-[16/9] overflow-hidden lg:col-span-5" style="--d: 260ms"><img src="{{ $g[3]->url() }}" alt="{{ $g[3]->legende($l) ?? 'Queen Park' }}" loading="lazy" class="v-photo transition duration-[1.6s] group-hover:scale-105"></a>
                </div>
            </div>
        </section>
    @endif
</x-vitrine.page>
