@php
    $l = app()->getLocale();
    // Données structurées : la page du blog et la liste de ses articles
    $schema = [[
        '@type' => 'Blog', '@id' => url()->current().'#blog', 'name' => __('vitrine.blog.titre').' · Queen Park', 'inLanguage' => $l,
        'url' => url()->current(), 'publisher' => ['@id' => route('vitrine.accueil', ['langue' => 'fr']).'#queen-park'],
        'blogPost' => $articles->take(20)->map(fn ($a) => ['@type' => 'BlogPosting', 'headline' => $a->texte('titre', $l),
            'url' => route('vitrine.article', ['slug' => $a->slug]), 'datePublished' => $a->publie_le?->toAtomString()])->values()->all(),
    ]];
    $premier = $type ? null : $articles->first();
    $suite = $premier ? $articles->slice(1) : $articles;
@endphp
<x-vitrine.page :titre="__('vitrine.blog.titre')" :description="__('vitrine.blog.intro')" :json-ld="$schema">
    <x-vitrine.bandeau page="blog" :surtitre="__('vitrine.menu.blog')" :titre="__('vitrine.blog.titre')" :intro="__('vitrine.blog.intro')" />

    <section class="py-20 lg:py-28">
        <div class="v-conteneur">
            @if (count($types) > 1)
                <nav class="mb-14 flex flex-wrap gap-x-8 gap-y-3 border-b border-marque-950/10 pb-5" aria-label="{{ __('vitrine.blog.titre') }}">
                    <a href="{{ route('vitrine.blog') }}" @class(['v-etiquette transition', 'text-marque-800 underline underline-offset-8' => ! $type, 'text-marque-950/50 hover:text-marque-950' => $type])>{{ __('vitrine.blog.tous') }}</a>
                    @foreach ($types as $t)
                        <a href="{{ route('vitrine.blog', ['type' => $t]) }}" @class(['v-etiquette transition', 'text-marque-800 underline underline-offset-8' => $type === $t, 'text-marque-950/50 hover:text-marque-950' => $type !== $t])>{{ __("vitrine.blog.types.$t") }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($articles->isEmpty())
                <p class="v-chapeau">{{ __('vitrine.blog.vide') }}</p>
            @endif

            {{-- Le plus récent en grand --}}
            @if ($premier)
                <a href="{{ route('vitrine.article', ['slug' => $premier->slug]) }}" class="group mb-20 grid items-center gap-10 lg:grid-cols-12">
                    <div class="aspect-[4/3] overflow-hidden bg-marque-900 lg:col-span-7">
                        <x-vitrine.image :src="$premier->urlImage()" :alt="$premier->texte('titre', $l)" classe="transition duration-[1.6s] ease-luxe group-hover:scale-105" />
                    </div>
                    <div class="lg:col-span-5">
                        <p class="v-surtitre">{{ __('vitrine.blog.type.'.$premier->type) }} · {{ $premier->publie_le?->locale($l)->isoFormat('D MMMM YYYY') }}</p>
                        <h2 class="mt-6 font-titre text-4xl leading-tight font-light text-marque-950 transition group-hover:text-marque-800 sm:text-5xl">{{ $premier->texte('titre', $l) }}</h2>
                        <p class="v-texte mt-5">{{ $premier->resume($l) }}</p>
                        <p class="v-lien mt-7">{{ __('vitrine.blog.lire') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></p>
                    </div>
                </a>
            @endif

            @if ($suite->isNotEmpty())
                <div class="grid gap-x-8 gap-y-16 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($suite as $a)
                        @include('vitrine.partials.carte-article', ['a' => $a])
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-vitrine.page>
