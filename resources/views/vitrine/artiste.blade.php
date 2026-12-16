@php
    $l = app()->getLocale();
    $nom = $artiste->nom();
    $style = $artiste->traduit('style', $l);
    $description = $artiste->traduit('description', $l);
    $medias = $artiste->medias;
    $nbVideos = $medias->where('type', 'video')->count();
    $personne = array_filter([
        '@type' => 'Person', '@id' => url()->current().'#artiste', 'name' => $nom, 'url' => url()->current(),
        'jobTitle' => $style ?: null, 'description' => $description ? \Illuminate\Support\Str::limit($description, 300) : null, 'image' => $artiste->portrait,
        'worksFor' => ['@id' => route('vitrine.accueil', ['langue' => 'fr']).'#queen-park'],
    ]);
@endphp
<x-vitrine.page :titre="$nom" :description="$description ? \Illuminate\Support\Str::limit($description, 155) : __('vitrine.artistes.intro')" :image="$artiste->portrait"
    :ariane="[[__('vitrine.artistes.titre'), route('vitrine.artistes')]]" :json-ld="[$personne]">
    {{-- En-tête : le portrait en arche, haut comme une affiche ; le nom en très grand à côté --}}
    @php $nbPhotos = $medias->where('type', 'photo')->count(); @endphp
    <section class="v-grain v-sombre relative isolate overflow-hidden bg-nuit pt-32 pb-20 text-perle sm:pt-40 lg:pb-28">
        @if ($artiste->portrait)
            <img src="{{ $artiste->portrait }}" alt="" class="absolute inset-0 -z-20 size-full scale-110 object-cover opacity-15 blur-3xl">
        @endif
        <div class="v-conteneur grid items-end gap-14 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <div class="v-arche-fine mx-auto max-w-sm lg:mx-0">
                    <div class="v-arche aspect-[3/4] bg-marque-900 animate-fondu"><x-vitrine.image :src="$artiste->portrait" :alt="$nom" classe="v-photo" /></div>
                </div>
            </div>
            <div class="lg:col-span-7 lg:pb-6">
                <a href="{{ route('vitrine.artistes') }}" class="v-surtitre animate-monte hover:!text-perle">{{ __('vitrine.artistes.titre') }}</a>
                <x-vitrine.titre-anime :texte="$nom" :delai="120" class="mt-7 font-titre text-[3.2rem] leading-[0.95] font-light sm:text-7xl lg:text-[6.5rem] rtl:leading-[1.25]" />
                @if ($style)<p class="mt-6 animate-monte font-titre text-2xl text-or-300 italic [animation-delay:.4s] rtl:not-italic">{{ $style }}</p>@endif
                @if ($nbPhotos || $nbVideos)
                    <dl class="mt-10 grid max-w-sm animate-monte grid-cols-2 border-t border-perle/20 [animation-delay:.5s]">
                        @if ($nbPhotos)<div class="border-b border-perle/20 py-4"><dt class="sr-only">{{ __('vitrine.artistes.photos') }}</dt><dd class="font-titre text-xl">{{ trans_choice('vitrine.artistes.nb_photos', $nbPhotos) }}</dd></div>@endif
                        @if ($nbVideos)<div class="border-b border-perle/20 py-4"><dt class="sr-only">{{ __('vitrine.artistes.videos') }}</dt><dd class="font-titre text-xl">{{ trans_choice('vitrine.artistes.nb_videos', $nbVideos) }}</dd></div>@endif
                    </dl>
                @endif
                <div class="mt-10 flex animate-monte flex-wrap items-center gap-x-8 gap-y-4 [animation-delay:.6s]">
                    <a href="#devis" class="v-bouton-or">{{ __('vitrine.artistes.devis', ['nom' => $nom]) }}</a>
                    @if ($medias->isNotEmpty())<a href="#medias" class="v-lien !text-perle">{{ __('vitrine.artistes.photos') }} & {{ __('vitrine.artistes.videos') }} <i class="bi bi-arrow-down"></i></a>@endif
                </div>
            </div>
        </div>
    </section>

    @if ($description)
        <section class="py-24 lg:py-32">
            <div class="v-conteneur grid gap-10 lg:grid-cols-12">
                <p class="v-surtitre v-revele lg:col-span-3">{{ $nom }}</p>
                <div class="v-chapeau v-revele whitespace-pre-line lg:col-span-8 lg:col-start-5" style="--d: 100ms">{{ $description }}</div>
            </div>
        </section>
    @endif

    @if ($medias->isNotEmpty())
        <section id="medias" class="scroll-mt-20 bg-ivoire py-24 lg:py-32">
            <div class="v-conteneur">
                <div class="mb-14 flex flex-wrap items-end justify-between gap-6">
                    <h2 class="v-titre v-revele">{{ __('vitrine.prestations.en_images') }}</h2>
                    <p class="v-etiquette text-marque-950/45">{{ $nom }}</p>
                </div>
                <x-vitrine.galerie-medias :medias="$medias" :fond="$artiste->portrait" :alt="$nom" />
            </div>
        </section>
    @endif

    <x-vitrine.section-devis :titre="__('vitrine.artistes.devis', ['nom' => $nom])" sujet="artiste" :cible="$artiste->id_artiste" :image="$artiste->portrait" />

    @if ($autres->isNotEmpty())
        <section class="py-24 lg:py-32">
            <div class="v-conteneur">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <h2 class="v-titre v-revele">{{ __('vitrine.artistes.autres') }}</h2>
                    <a href="{{ route('vitrine.artistes') }}" class="v-lien">{{ __('vitrine.artistes.titre') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                </div>
                <div class="mt-14 grid grid-cols-2 gap-x-5 gap-y-12 lg:grid-cols-4 lg:gap-x-8 [&>*:nth-child(2n)]:mt-12">
                    @foreach ($autres as $a)
                        <x-vitrine.carte-artiste :artiste="$a" :langue="$l" style="--d: {{ $loop->index * 100 }}ms" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-vitrine.page>
