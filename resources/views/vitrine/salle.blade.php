@php
    $l = app()->getLocale();
    $photos = $salle->photos;
    $description = $salle->traduit('description', $l);
    // Données structurées : la salle est un lieu de Queen Park (capacité, photos).
    $lieu = array_filter([
        '@type' => 'EventVenue', '@id' => url()->current().'#salle', 'name' => 'Queen Park · '.$salle->salle->nom, 'url' => url()->current(),
        'description' => strip_tags((string) ($description ?: $salle->traduit('accroche', $l))) ?: null,
        'maximumAttendeeCapacity' => $salle->capacite ?: null,
        'image' => $photos->take(6)->map(fn ($p) => $p->url())->values()->all() ?: null,
        'containedInPlace' => ['@id' => route('vitrine.accueil', ['langue' => 'fr']).'#queen-park'],
    ]);
@endphp
<x-vitrine.page :titre="$salle->salle->nom" :titre-seo="__('vitrine.salles.titre_page', ['nom' => $salle->salle->nom])" :description="$salle->traduit('accroche', $l)" :image="$photos->first()?->url()"
    :ariane="[[__('vitrine.salles.titre'), route('vitrine.salles')]]" :json-ld="[$lieu]">
    <x-vitrine.bandeau :surtitre="__('vitrine.salles.titre')" :titre="$salle->salle->nom" :intro="$salle->traduit('accroche', $l)" :image="$photos->first()?->url()">
        @if ($salle->capacite || $salle->espace)
            <dl class="mt-8 grid max-w-md grid-cols-2 border-t border-perle/20">
                @if ($salle->capacite)
                    <div class="border-b border-perle/20 py-4"><dt class="v-etiquette text-or-300">{{ __('vitrine.palace.capacite') }}</dt><dd class="mt-1.5 font-titre text-2xl">{{ $salle->capacite }} <span class="font-sans text-xs text-perle/60">{{ __('vitrine.programmer.invites.unite') }}</span></dd></div>
                @endif
                @if ($salle->espace)
                    <div class="border-b border-perle/20 py-4"><dt class="v-etiquette text-or-300">{{ __('vitrine.palace.espace') }}</dt><dd class="mt-1.5 font-titre text-2xl">{{ __('vitrine.luxe.espaces.'.$salle->espace) }}</dd></div>
                @endif
            </dl>
        @endif
        <div class="mt-8 flex flex-wrap items-center gap-x-7 gap-y-4">
            <a href="#devis" class="v-bouton-or">{{ __('vitrine.salles.devis') }}</a>
            <a href="{{ route('vitrine.disponibilite') }}" class="v-lien !text-perle">{{ __('vitrine.salles.disponibilite') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
        </div>
    </x-vitrine.bandeau>

    <section x-data="{ ouverte: null, photos: @js($photos->map(fn ($p) => ['url' => $p->url(), 'legende' => $p->legende($l)])->values()) }" @keydown.escape.window="ouverte = null"
        @keydown.arrow-right.window="ouverte !== null && (ouverte = (ouverte + 1) % photos.length)" @keydown.arrow-left.window="ouverte !== null && (ouverte = (ouverte - 1 + photos.length) % photos.length)">
        {{-- Le récit de la salle : texte en colonne étroite, photo en arche qui reste à l'écran --}}
        @if ($description)
            <div class="v-conteneur grid gap-14 py-24 lg:grid-cols-12 lg:py-36">
                <div class="lg:col-span-4">
                    @if ($photos->get(1))
                        <button type="button" @click="ouverte = 1" class="v-arche v-rideau block aspect-[3/4] w-full max-w-sm bg-ivoire lg:sticky lg:top-28">
                            <img src="{{ $photos->get(1)->url() }}" alt="{{ $photos->get(1)->legende($l) ?? $salle->salle->nom }}" loading="lazy" class="v-photo">
                        </button>
                    @endif
                </div>
                <div class="lg:col-span-7 lg:col-start-6">
                    <p class="v-surtitre v-revele">{{ __('vitrine.palace.la_salle') }} · {{ $salle->salle->nom }}</p>
                    <div class="v-chapeau v-revele mt-8 whitespace-pre-line first-letter:float-start first-letter:me-3 first-letter:font-titre first-letter:text-[5.2rem] first-letter:leading-[0.8] first-letter:text-marque-800" style="--d: 100ms">{{ $description }}</div>
                    <dl class="v-revele mt-14 grid grid-cols-2 border-t border-marque-950/12 sm:grid-cols-3" style="--d: 160ms">
                        <div class="border-b border-marque-950/12 py-5"><dt class="v-etiquette text-marque-950/45">{{ __('vitrine.palace.creneaux') }}</dt><dd class="mt-2 font-titre text-xl text-marque-950">{{ __('vitrine.palace.creneaux_val') }}</dd></div>
                        @if ($salle->capacite)
                            <div class="border-b border-marque-950/12 py-5"><dt class="v-etiquette text-marque-950/45">{{ __('vitrine.palace.capacite') }}</dt><dd class="mt-2 font-titre text-xl text-marque-950">{{ __('vitrine.salles.jusqu_a', ['n' => $salle->capacite]) }}</dd></div>
                        @endif
                        <div class="border-b border-marque-950/12 py-5"><dt class="v-etiquette text-marque-950/45">{{ __('vitrine.palace.photographies') }}</dt><dd class="mt-2 font-titre text-xl text-marque-950">{{ $photos->count() }}</dd></div>
                    </dl>
                </div>
            </div>
        @endif

        {{-- Les photos en planche contact éditoriale : une grande, deux moyennes décalées, puis on recommence --}}
        <div @class(['bg-ivoire py-24 lg:py-32', 'pt-24' => ! $description])>
            <div class="v-conteneur">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <h2 class="v-titre v-revele">{{ __('vitrine.palace.photographies') }}</h2>
                    @if ($photos->isNotEmpty())<p class="v-etiquette text-marque-950/45">{{ $photos->count() }} · {{ $salle->salle->nom }}</p>@endif
                </div>
                @if ($photos->isEmpty())
                    <div class="mt-12 aspect-video overflow-hidden"><x-vitrine.image :alt="$salle->salle->nom" /></div>
                    <p class="mt-4 text-sm text-marque-950/50">{{ __('vitrine.salles.aucune_photo') }}</p>
                @else
                    <div class="mt-14 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-12">
                        @foreach ($photos as $p)
                            @php
                                $rang = $loop->index % 5;
                                $forme = [0 => 'col-span-2 lg:col-span-8 aspect-[16/10]', 1 => 'col-span-1 lg:col-span-4 aspect-[3/4] lg:mt-24', 2 => 'col-span-1 lg:col-span-4 aspect-[3/4]', 3 => 'col-span-1 lg:col-span-4 aspect-square lg:-mt-16', 4 => 'col-span-1 lg:col-span-4 aspect-[3/4]'][$rang];
                            @endphp
                            <button type="button" @click="ouverte = {{ $loop->index }}" class="v-rideau group relative block overflow-hidden bg-nuit {{ $forme }}" style="--d: {{ ($loop->index % 3) * 90 }}ms">
                                <img src="{{ $p->url() }}" alt="{{ $p->legende($l) ?? $salle->salle->nom }}" loading="lazy" class="v-photo transition duration-[1.6s] ease-luxe group-hover:scale-[1.04]">
                                <span class="absolute bottom-0 p-4 font-titre text-sm text-perle opacity-0 transition duration-500 group-hover:opacity-100 ltr:left-0 rtl:right-0">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Visionneuse --}}
        <div x-show="ouverte !== null" x-cloak x-transition.opacity.duration.400ms class="fixed inset-0 z-[80] flex items-center justify-center bg-nuit/97 p-4" role="dialog" aria-modal="true" @click.self="ouverte = null">
            <p class="absolute top-6 font-titre text-lg text-perle/70 ltr:left-6 rtl:right-6" x-text="ouverte !== null ? (ouverte + 1) + ' / ' + photos.length : ''"></p>
            <button type="button" @click="ouverte = null" class="absolute top-5 text-2xl text-perle ltr:right-6 rtl:left-6" aria-label="×"><i class="bi bi-x-lg"></i></button>
            <button type="button" @click="ouverte = (ouverte - 1 + photos.length) % photos.length" class="absolute left-3 text-3xl text-perle/60 hover:text-perle sm:left-8" aria-label="←"><i class="bi bi-arrow-left"></i></button>
            <figure class="max-h-full max-w-6xl">
                <img :src="ouverte !== null ? photos[ouverte].url : ''" :alt="ouverte !== null ? (photos[ouverte].legende || '') : ''" class="max-h-[84vh] object-contain">
                <figcaption class="mt-4 text-center text-sm text-perle/70" x-text="ouverte !== null ? (photos[ouverte].legende || '') : ''"></figcaption>
            </figure>
            <button type="button" @click="ouverte = (ouverte + 1) % photos.length" class="absolute right-3 text-3xl text-perle/60 hover:text-perle sm:right-8" aria-label="→"><i class="bi bi-arrow-right"></i></button>
        </div>
    </section>

    <x-vitrine.section-devis :titre="__('vitrine.salles.devis')" sujet="salle" :cible="$salle->id_salle" :image="$photos->get(2)?->url() ?? $photos->first()?->url()" />

    {{-- Poursuivre la visite : les autres salles en deux grands pans --}}
    @if ($autres->isNotEmpty())
        <section class="bg-perle">
            <div class="v-conteneur flex items-end justify-between gap-6 pt-24 pb-12">
                <div>
                    <p class="v-surtitre v-revele">{{ __('vitrine.palace.autres_salles') }}</p>
                    <h2 class="v-titre v-revele mt-6">{{ __('vitrine.salles.autres') }}</h2>
                </div>
                <a href="{{ route('vitrine.salles') }}" class="v-lien hidden sm:inline-flex">{{ __('vitrine.salles.titre') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
            </div>
            <div @class(['grid', 'md:grid-cols-2' => $autres->count() > 1])>
                @foreach ($autres as $s)
                    <a href="{{ route('vitrine.salle', ['slug' => $s->slug]) }}" class="v-sombre group relative isolate block aspect-[4/3] overflow-hidden bg-nuit text-perle md:aspect-[16/11]">
                        <x-vitrine.image :src="$s->photos->first()?->url()" :alt="$s->salle->nom" classe="absolute inset-0 -z-20 opacity-75 transition duration-[2s] ease-luxe group-hover:scale-105 group-hover:opacity-90" />
                        <span class="absolute inset-0 -z-10 bg-gradient-to-t from-nuit via-nuit/20 to-transparent"></span>
                        <span class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-7 sm:p-10">
                            <span>
                                <span class="v-etiquette block text-or-300">{{ $s->capacite ? __('vitrine.salles.jusqu_a', ['n' => $s->capacite]) : __('vitrine.palace.la_salle') }}</span>
                                <span class="mt-3 block font-titre text-4xl font-light sm:text-5xl">{{ $s->salle->nom }}</span>
                            </span>
                            <i class="bi bi-arrow-right text-2xl text-or-300 transition group-hover:translate-x-2 rtl:rotate-180 rtl:group-hover:-translate-x-2"></i>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</x-vitrine.page>
