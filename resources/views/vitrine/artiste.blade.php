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
    {{-- En-tête : portrait à côté du nom --}}
    <section class="v-grain relative isolate overflow-hidden bg-nuit pt-36 pb-20 text-white sm:pt-44">
        @if ($artiste->portrait)
            <img src="{{ $artiste->portrait }}" alt="" class="absolute inset-0 -z-20 size-full scale-125 object-cover opacity-25 blur-2xl">
        @endif
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_left,rgb(135_82_157/0.55),transparent_60%),radial-gradient(ellipse_at_bottom_right,rgb(201_161_59/0.25),transparent_55%)]"></div>
        <div class="v-conteneur grid items-center gap-12 lg:grid-cols-[1fr_1.1fr]">
            <div class="v-rideau visible relative mx-auto aspect-[4/5] w-full max-w-md overflow-hidden rounded-[2.5rem] shadow-2xl shadow-black/40 ring-1 ring-white/10">
                <x-vitrine.image :src="$artiste->portrait" :alt="$nom" />
            </div>
            <div class="text-center lg:text-start">
                <a href="{{ route('vitrine.artistes') }}" class="v-surtitre animate-monte !text-or-300 hover:!text-or-200">{{ __('vitrine.artistes.titre') }}</a>
                <x-vitrine.titre-anime :texte="$nom" :delai="120" class="mt-5 font-titre text-5xl leading-[1.05] sm:text-6xl lg:text-7xl" />
                @if ($style)<p class="mt-5 animate-monte font-titre text-xl text-or-300 italic [animation-delay:.4s] rtl:not-italic">{{ $style }}</p>@endif
                <div class="mt-7 flex animate-monte flex-wrap justify-center gap-2 [animation-delay:.5s] lg:justify-start">
                    @if ($medias->where('type', 'photo')->count())<span class="rounded-full bg-white/10 px-4 py-1.5 text-xs font-semibold ring-1 ring-white/15"><i class="bi bi-images text-or-300"></i> {{ trans_choice('vitrine.artistes.nb_photos', $medias->where('type', 'photo')->count()) }}</span>@endif
                    @if ($nbVideos)<span class="rounded-full bg-white/10 px-4 py-1.5 text-xs font-semibold ring-1 ring-white/15"><i class="bi bi-play-circle text-or-300"></i> {{ trans_choice('vitrine.artistes.nb_videos', $nbVideos) }}</span>@endif
                </div>
                <div class="mt-9 flex animate-monte flex-wrap justify-center gap-3 [animation-delay:.6s] lg:justify-start">
                    <a href="#devis" class="v-bouton-or"><i class="bi bi-envelope-paper-heart"></i> {{ __('vitrine.artistes.devis', ['nom' => $nom]) }}</a>
                    @if ($medias->isNotEmpty())<a href="#medias" class="v-bouton-verre"><i class="bi bi-play-circle"></i> {{ __('vitrine.artistes.photos') }} & {{ __('vitrine.artistes.videos') }}</a>@endif
                </div>
            </div>
        </div>
    </section>

    @if ($description)
        <section class="py-20">
            <div class="v-conteneur max-w-3xl text-center">
                <p class="v-surtitre v-revele">{{ $nom }}</p>
                <div class="v-revele mt-6 text-lg leading-relaxed whitespace-pre-line text-slate-600 sm:text-xl" style="--d: 100ms">{{ $description }}</div>
                <div class="v-filet"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
            </div>
        </section>
    @endif

    @if ($medias->isNotEmpty())
        <section id="medias" class="scroll-mt-24 bg-ivoire py-20">
            <div class="v-conteneur">
                <div class="mb-12 text-center">
                    <p class="v-surtitre v-revele">{{ $nom }}</p>
                    <h2 class="v-titre v-revele mt-3">{{ __('vitrine.prestations.en_images') }}</h2>
                </div>
                <x-vitrine.galerie-medias :medias="$medias" :fond="$artiste->portrait" :alt="$nom" />
            </div>
        </section>
    @endif

    <x-vitrine.section-devis :titre="__('vitrine.artistes.devis', ['nom' => $nom])" sujet="artiste" :cible="$artiste->id_artiste" :image="$artiste->portrait" />

    @if ($autres->isNotEmpty())
        <section class="pb-24">
            <div class="v-conteneur">
                <h2 class="v-titre v-revele text-center">{{ __('vitrine.artistes.autres') }}</h2>
                <div class="v-filet"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
                <div class="mt-12 grid gap-7 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($autres as $a)
                        <x-vitrine.carte-artiste :artiste="$a" :langue="$l" style="--d: {{ $loop->index * 100 }}ms" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-vitrine.page>
