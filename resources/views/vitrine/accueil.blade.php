@php
    $l = app()->getLocale();
    $site = app(\App\Services\Vitrine\SiteVitrine::class);
    $services = [
        'troupe' => ['bi-music-note-beamed', 'service_troupe', route('vitrine.services').'#troupe'],
        'artistes' => ['bi-mic-fill', 'service_artistes', route('vitrine.artistes')],
        'photographe' => ['bi-camera-fill', 'service_photographe', route('vitrine.photographe')],
        'limousine' => ['bi-car-front-fill', 'service_limousine', route('vitrine.limousine')],
    ];
    // En-tête personnalisable (Site vitrine → En-têtes des pages) ; photo par défaut : la couverture du site.
    $hero = app(\App\Services\Vitrine\Heros::class)->pour('accueil', $l, $couverture?->url());
    $degrade = ['leger' => 'from-nuit/50 via-nuit/20 to-nuit/80', 'moyen' => 'from-nuit/70 via-nuit/40 to-nuit/90', 'fort' => 'from-nuit/85 via-nuit/65 to-nuit/95'][$hero['voile']];
    $etapes = [['bi-calendar-heart', 'quand'], ['bi-building', 'lieu'], ['bi-cup-straw', 'moments'], ['bi-music-note-beamed', 'animation'], ['bi-camera', 'extras']];
@endphp
<x-vitrine.page :transparent="true" :image="$hero['image']">
    {{-- Grande photo d'accueil --}}
    <section class="v-grain relative isolate flex min-h-[100svh] items-center overflow-hidden bg-nuit text-white">
        @if ($hero['image'])
            <div class="absolute inset-0 -z-20 animate-zoom-lent"><img src="{{ $hero['image'] }}" alt="{{ __('vitrine.alt_accueil') }}" class="v-parallaxe size-full object-cover" fetchpriority="high"></div>
        @endif
        <div class="absolute inset-0 -z-10 bg-gradient-to-b {{ $degrade }}"></div>
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_left,rgb(135_82_157/0.5),transparent_55%),radial-gradient(ellipse_at_bottom_right,rgb(201_161_59/0.28),transparent_50%)]"></div>

        <div class="v-conteneur pt-32 pb-28 text-center">
            <p class="v-surtitre animate-monte !text-or-300">{{ $hero['surtitre'] }}</p>
            <x-vitrine.titre-anime :texte="$hero['titre']" :delai="150" class="mx-auto mt-6 max-w-5xl font-titre text-5xl leading-[1.05] sm:text-7xl lg:text-8xl" />
            <div class="v-filet animate-fondu [animation-delay:.7s]"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
            <p class="mx-auto mt-6 max-w-2xl animate-monte text-base leading-relaxed text-marque-100 [animation-delay:.75s] sm:text-lg">{{ $hero['intro'] }}</p>

            <div class="mt-10 flex animate-monte flex-wrap justify-center gap-3 [animation-delay:.9s]">
                <a href="{{ route('vitrine.programmer') }}" class="v-bouton-or !px-8 !py-4"><i class="bi bi-stars"></i> {{ __('vitrine.menu.programmer') }}</a>
                <a href="#salles" class="v-bouton-verre !px-8 !py-4">{{ __('vitrine.accueil.voir_salles') }}</a>
            </div>

            {{-- Vérifier une date tout de suite --}}
            <form action="{{ route('vitrine.disponibilite') }}" method="get" class="mx-auto mt-8 flex max-w-md animate-monte items-center gap-2 rounded-full bg-white/10 p-1.5 ring-1 ring-white/20 backdrop-blur-md [animation-delay:1.05s]">
                <label for="date-accueil" class="sr-only">{{ __('vitrine.dispo.date') }}</label>
                <i class="bi bi-calendar-heart ps-4 text-or-300"></i>
                <input id="date-accueil" type="date" name="date" min="{{ today()->toDateString() }}" required class="min-w-0 flex-1 bg-transparent py-2 text-sm text-white [color-scheme:dark] focus:outline-none">
                <button type="submit" class="rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-marque-900 transition hover:bg-or-300">{{ __('vitrine.accueil.verifier') }}</button>
            </form>
        </div>

        <a href="#apropos" class="absolute bottom-8 left-1/2 flex -translate-x-1/2 animate-fondu flex-col items-center gap-3 text-[0.65rem] font-semibold tracking-[0.3em] text-white/70 uppercase [animation-delay:1.4s] hover:text-white">
            {{ __('vitrine.luxe.defiler') }}
            <span class="v-ligne-defile relative h-12 w-px overflow-hidden bg-white/20 text-or-300"></span>
        </a>
    </section>

    {{-- Chiffres --}}
    @if ($chiffres)
        <section class="relative z-10 -mt-16">
            <div class="v-conteneur">
                <dl class="v-carte v-revele grid grid-cols-2 divide-marque-50 sm:flex sm:divide-x rtl:sm:divide-x-reverse" data-effet="zoom">
                    @foreach ($chiffres as $cle => $valeur)
                        <div class="flex flex-1 flex-col-reverse px-4 py-8 text-center">
                            <dt class="mt-2 text-[0.7rem] font-medium tracking-[0.15em] text-slate-500 uppercase rtl:tracking-normal">{{ __("vitrine.accueil.chiffres.$cle") }}</dt>
                            <dd class="v-or font-titre text-4xl sm:text-5xl" dir="ltr" data-compteur>{{ $valeur }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
    @endif

    {{-- À propos --}}
    <section id="apropos" class="scroll-mt-20 py-28">
        <div class="v-conteneur grid items-center gap-16 lg:grid-cols-2">
            <div class="relative h-[30rem] sm:h-[36rem]">
                <div class="v-rideau absolute top-0 h-[80%] w-[74%] overflow-hidden rounded-[2.5rem] shadow-2xl shadow-marque-900/25 ltr:left-0 rtl:right-0">
                    <x-vitrine.image :src="($galerie[1] ?? $couverture)?->url()" alt="Queen Park" />
                </div>
                <div class="v-rideau absolute bottom-0 h-[52%] w-[52%] overflow-hidden rounded-[2rem] border-8 border-creme shadow-2xl shadow-marque-900/25 ltr:right-0 rtl:left-0" style="--d: 250ms">
                    <x-vitrine.image :src="($galerie[2] ?? $galerie[0] ?? $couverture)?->url()" alt="Queen Park" />
                </div>
                <div class="absolute bottom-10 flex animate-flotte items-center gap-3 rounded-2xl bg-white px-5 py-4 shadow-xl ltr:left-4 rtl:right-4">
                    <img src="{{ asset('images/q-menu.png') }}" alt="Queen Park" class="h-10 w-auto">
                    <span class="font-titre text-lg leading-tight text-marque-900">Queen Park<br><span class="text-xs font-sans text-slate-500">Mornag · Ben Arous</span></span>
                </div>
            </div>
            <div>
                <p class="v-surtitre v-revele">{{ __('vitrine.pied.apropos') }}</p>
                <h2 class="v-titre v-revele mt-4" style="--d: 80ms">{{ $site->texte('apropos_titre', $l) }}</h2>
                <p class="v-revele mt-6 text-lg leading-relaxed text-slate-600" style="--d: 160ms">{{ $site->texte('apropos_texte', $l) }}</p>
                <ul class="mt-8 grid gap-4 sm:grid-cols-2">
                    @foreach (array_slice(__('vitrine.apropos.engagements'), 0, 4) as [$icone, $titre])
                        <li class="v-revele flex items-center gap-3 text-sm font-semibold text-marque-900" style="--d: {{ 220 + $loop->index * 70 }}ms"><span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-or-50 text-or-600 ring-1 ring-or-200"><i class="bi {{ $icone }}"></i></span> {{ $titre }}</li>
                    @endforeach
                </ul>
                <div class="v-revele mt-10 flex flex-wrap items-center gap-6" style="--d: 500ms">
                    <a href="{{ route('vitrine.apropos') }}" class="v-bouton">{{ __('vitrine.menu.apropos') }}</a>
                    <a href="{{ route('vitrine.devis') }}" class="v-lien">{{ __('vitrine.menu.devis') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                </div>
            </div>
        </div>
    </section>

    {{-- Salles --}}
    @if ($salles->isNotEmpty())
        <section id="salles" class="scroll-mt-20 bg-ivoire py-28">
            <div class="v-conteneur">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div>
                        <p class="v-surtitre v-revele">{{ __('vitrine.menu.salles') }}</p>
                        <h2 class="v-titre v-revele mt-4" style="--d: 80ms">{{ __('vitrine.accueil.salles_titre') }}</h2>
                        <p class="v-revele mt-4 max-w-xl text-slate-500" style="--d: 140ms">{{ __('vitrine.accueil.salles_sous_titre') }}</p>
                    </div>
                    <a href="{{ route('vitrine.salles') }}" class="v-lien v-revele">{{ __('vitrine.accueil.voir_salles') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                </div>
                <div class="mt-14 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($salles as $s)
                        <x-vitrine.carte-salle :salle="$s" :langue="$l" style="--d: {{ ($loop->index % 3) * 110 }}ms" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Programmer mon mariage --}}
    <section class="px-4 py-24 sm:px-6">
        <div class="v-grain v-revele relative isolate mx-auto max-w-6xl overflow-hidden rounded-[2.5rem] bg-nuit px-6 py-16 text-center text-white shadow-2xl shadow-marque-950/30 sm:px-16" data-effet="zoom">
            <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_15%_0%,rgb(135_82_157/0.7),transparent_50%),radial-gradient(circle_at_90%_100%,rgb(201_161_59/0.4),transparent_45%)]"></div>
            <p class="v-surtitre !text-or-300">{{ __('vitrine.luxe.programmer_surtitre') }}</p>
            <h2 class="mx-auto mt-4 max-w-3xl font-titre text-4xl leading-tight sm:text-5xl">{{ __('vitrine.programmer.titre') }}</h2>
            <p class="mx-auto mt-5 max-w-2xl text-marque-200">{{ __('vitrine.luxe.programmer_texte') }}</p>
            <ol class="mx-auto mt-12 flex max-w-3xl flex-wrap items-start justify-center gap-x-2 gap-y-6">
                @foreach ($etapes as [$icone, $cle])
                    <li class="flex items-center gap-2">
                        <span class="flex w-24 flex-col items-center gap-2 text-xs text-marque-200">
                            <span class="flex size-14 items-center justify-center rounded-full bg-white/10 text-xl text-or-300 ring-1 ring-white/15 transition duration-500 hover:scale-110 hover:bg-or-500 hover:text-marque-950">
                                <i class="bi {{ $icone }}"></i>
                            </span>
                            {{ __('vitrine.programmer.recap.'.['quand' => 'date', 'lieu' => 'lieu', 'moments' => 'moments', 'animation' => 'animation', 'extras' => 'extras'][$cle]) }}
                        </span>
                        @unless ($loop->last)<span class="mb-6 hidden h-px w-8 bg-gradient-to-r from-or-500/60 to-transparent sm:block rtl:bg-gradient-to-l"></span>@endunless
                    </li>
                @endforeach
            </ol>
            <a href="{{ route('vitrine.programmer') }}" class="v-bouton-or mt-12 !px-9 !py-4"><i class="bi bi-stars"></i> {{ __('vitrine.programmer.commencer') }}</a>
            <p class="mt-4 text-xs text-marque-300">{{ __('vitrine.programmer.duree') }}</p>
        </div>
    </section>

    {{-- Artistes --}}
    @if ($artistes->isNotEmpty())
        <section class="overflow-hidden py-24">
            <div class="v-conteneur">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div>
                        <p class="v-surtitre v-revele">{{ __('vitrine.menu.artistes') }}</p>
                        <h2 class="v-titre v-revele mt-4 max-w-2xl" style="--d: 80ms">{{ __('vitrine.luxe.artistes_titre') }}</h2>
                    </div>
                    <a href="{{ route('vitrine.artistes') }}" class="v-lien v-revele">{{ __('vitrine.artistes.tous') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                </div>
            </div>
            <div class="mt-12 flex snap-x snap-mandatory gap-6 overflow-x-auto px-5 pb-6 [scrollbar-width:none] sm:px-[max(2rem,calc((100vw-80rem)/2+2rem))]">
                @foreach ($artistes as $a)
                    <x-vitrine.carte-artiste :artiste="$a" :langue="$l" class="w-64 shrink-0 snap-start sm:w-72" style="--d: {{ min($loop->index, 4) * 90 }}ms" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Services --}}
    <section class="bg-ivoire py-24">
        <div class="v-conteneur">
            <div class="text-center">
                <p class="v-surtitre v-revele">{{ __('vitrine.menu.services') }}</p>
                <h2 class="v-titre v-revele mt-4" style="--d: 80ms">{{ __('vitrine.accueil.services_titre') }}</h2>
                <div class="v-filet"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
            </div>
            <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($services as $cle => [$icone, $texte, $lien])
                    <a href="{{ $lien }}" class="group v-carte v-carte-vivante v-revele relative flex flex-col p-8" style="--d: {{ $loop->index * 90 }}ms">
                        <span class="absolute inset-x-0 top-0 h-1 origin-left scale-x-0 bg-gradient-to-r from-or-600 via-or-300 to-or-600 transition duration-700 group-hover:scale-x-100 rtl:origin-right"></span>
                        <span class="flex size-14 items-center justify-center rounded-2xl bg-marque-50 text-2xl text-marque-700 transition duration-700 group-hover:rotate-6 group-hover:bg-gradient-to-br group-hover:from-or-300 group-hover:to-or-600 group-hover:text-white"><i class="bi {{ $icone }}"></i></span>
                        <h3 class="mt-6 font-titre text-xl text-marque-900">{{ __("vitrine.services.$cle") }}</h3>
                        <p class="mt-3 flex-1 text-sm leading-relaxed text-slate-500">{{ $site->texte($texte, $l) }}</p>
                        <span class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-or-600">{{ __('vitrine.luxe.decouvrir') }} <i class="bi bi-arrow-right transition duration-500 group-hover:translate-x-1.5 rtl:rotate-180 rtl:group-hover:-translate-x-1.5"></i></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Avis --}}
    @if ($avis->isNotEmpty())
        <section class="py-24">
            <div class="v-conteneur">
                <div class="text-center">
                    <p class="v-surtitre v-revele">{{ __('vitrine.menu.avis') }}</p>
                    <h2 class="v-titre v-revele mt-4" style="--d: 80ms">{{ __('vitrine.accueil.avis_titre') }}</h2>
                    <div class="v-filet"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
                </div>
                <div class="mt-14 flex flex-wrap items-stretch justify-center gap-8">
                    @foreach ($avis->take(3) as $a)
                        <x-vitrine.carte-avis :avis="$a" style="--d: {{ $loop->index * 110 }}ms" />
                    @endforeach
                </div>
                @if ($avis->count() > 3)
                    <p class="mt-12 text-center"><a href="{{ route('vitrine.avis') }}" class="v-bouton-clair">{{ __('vitrine.avis.titre') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a></p>
                @endif
            </div>
        </section>
    @endif

    {{-- Galerie --}}
    @if ($galerie->count() >= 4)
        <section class="pb-24">
            <div class="v-conteneur">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div>
                        <p class="v-surtitre v-revele">{{ __('vitrine.menu.galerie') }}</p>
                        <h2 class="v-titre v-revele mt-4" style="--d: 80ms">{{ __('vitrine.accueil.galerie_titre') }}</h2>
                    </div>
                    <a href="{{ route('vitrine.galerie') }}" class="v-lien v-revele">{{ __('vitrine.accueil.voir_galerie') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                </div>
                <div class="mt-12 grid auto-rows-[170px] grid-cols-2 gap-4 sm:auto-rows-[230px] lg:grid-cols-4">
                    @foreach ($galerie as $p)
                        <a href="{{ route('vitrine.galerie') }}" class="v-rideau group overflow-hidden rounded-[1.75rem] {{ in_array($loop->index, [0, 5], true) ? 'row-span-2' : '' }}" style="--d: {{ ($loop->index % 4) * 80 }}ms">
                            <img src="{{ $p->url() }}" alt="{{ $p->legende($l) ?? 'Queen Park' }}" loading="lazy" class="size-full object-cover transition duration-[1.4s] ease-luxe group-hover:scale-105">
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Disponibilité --}}
    <section class="px-4 pb-24 sm:px-6">
        <div class="v-revele mx-auto flex max-w-6xl flex-col items-center justify-between gap-6 rounded-[2.5rem] border border-or-200 bg-gradient-to-r from-or-50 via-white to-marque-50 px-8 py-10 text-center sm:flex-row sm:text-start">
            <div>
                <h2 class="font-titre text-3xl text-marque-900">{{ __('vitrine.accueil.cta_titre') }}</h2>
                <p class="mt-2 text-slate-600">{{ __('vitrine.accueil.cta_texte') }}</p>
            </div>
            <a href="{{ route('vitrine.disponibilite') }}" class="v-bouton shrink-0"><i class="bi bi-calendar-check"></i> {{ __('vitrine.menu.disponibilite') }}</a>
        </div>
    </section>
</x-vitrine.page>
