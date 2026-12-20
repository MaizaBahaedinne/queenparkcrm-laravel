@php
    $l = app()->getLocale();
    $titre = $article->texte('titre', $l);
    $resume = $article->resume($l);
    $image = $article->urlImage() ?? $article->photos->first()?->url();
    $idLieu = route('vitrine.accueil', ['langue' => 'fr']).'#queen-park';
    $schema = [array_filter([
        '@type' => 'BlogPosting', '@id' => url()->current().'#article', 'headline' => $titre, 'description' => $resume,
        'inLanguage' => $l, 'mainEntityOfPage' => url()->current(), 'image' => $image,
        'datePublished' => $article->publie_le?->toAtomString(), 'dateModified' => $article->updated_at?->toAtomString(),
        'author' => $article->auteur ? ['@type' => 'Person', 'name' => $article->auteur] : ['@id' => $idLieu],
        'publisher' => ['@id' => $idLieu],
        'about' => $fiche ? ['@type' => 'Place', 'name' => $fiche->salle?->nom, 'url' => route('vitrine.salle', ['slug' => $fiche->slug])] : null,
        'wordCount' => str_word_count(strip_tags($article->texte('contenu', $l))) ?: null,
    ])];
@endphp
<x-vitrine.page :titre="$titre" :description="\Illuminate\Support\Str::limit($resume, 155)" :image="$image" og-type="article"
    :langues="$article->langues()" :ariane="[[__('vitrine.blog.titre'), route('vitrine.blog')]]" :json-ld="$schema">
    @if ($apercu)
        <div class="fixed inset-x-0 bottom-0 z-[60] bg-or-400 px-4 py-2 text-center text-sm font-semibold text-nuit">{{ __('vitrine.blog.apercu') }}</div>
    @endif

    <x-vitrine.bandeau :surtitre="__('vitrine.blog.type.'.$article->type)" :titre="$titre" :image="$image">
        <p class="v-etiquette text-perle/70">{{ $article->publie_le?->locale($l)->isoFormat('D MMMM YYYY') ?? now()->locale($l)->isoFormat('D MMMM YYYY') }} · {{ __('vitrine.blog.minutes', ['n' => $article->minutes($l)]) }}</p>
    </x-vitrine.bandeau>

    <article class="py-20 lg:py-28">
        <div class="v-conteneur grid gap-14 lg:grid-cols-12">
            <aside class="lg:col-span-3">
                <div class="space-y-6 lg:sticky lg:top-28">
                    <a href="{{ route('vitrine.blog') }}" class="v-lien"><i class="bi bi-arrow-left rtl:rotate-180"></i> {{ __('vitrine.blog.titre') }}</a>
                    @if ($article->auteur)<p class="v-etiquette text-marque-950/50">{{ $article->auteur }}</p>@endif
                    @if ($fiche)
                        <div class="border-t border-marque-950/10 pt-6">
                            <p class="v-etiquette text-marque-950/50">{{ __('vitrine.blog.salle') }}</p>
                            <a href="{{ route('vitrine.salle', ['slug' => $fiche->slug]) }}" class="mt-2 block font-titre text-2xl text-marque-900 hover:text-marque-700">{{ $fiche->salle?->nom }}</a>
                        </div>
                    @endif
                </div>
            </aside>
            <div class="lg:col-span-8 lg:col-start-5">
                <p class="v-chapeau">{{ $resume }}</p>
                <div class="v-texte mt-10 space-y-6 text-[1.05rem] leading-[1.9] [&_a]:text-marque-800 [&_a]:underline [&_blockquote]:border-s-2 [&_blockquote]:border-or-400 [&_blockquote]:ps-6 [&_blockquote]:font-titre [&_blockquote]:text-2xl [&_blockquote]:italic [&_h2]:mt-14 [&_h2]:font-titre [&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:text-marque-950 sm:[&_h2]:text-4xl [&_h3]:mt-10 [&_h3]:font-titre [&_h3]:text-2xl [&_h3]:text-marque-950 [&_li]:ms-6 [&_ol>li]:list-decimal [&_strong]:font-semibold [&_strong]:text-marque-950 [&_ul>li]:list-disc">
                    {!! $article->html($l) !!}
                </div>
            </div>
        </div>
    </article>

    @if ($article->photos->isNotEmpty())
        <section class="bg-ivoire py-20 lg:py-28">
            <div class="v-conteneur">
                <h2 class="v-titre mb-12">{{ __('vitrine.blog.photos') }}</h2>
                <div class="columns-1 gap-5 sm:columns-2 lg:columns-3 [&>*]:mb-5">
                    @foreach ($article->photos as $p)
                        <img src="{{ $p->url() }}" alt="{{ $titre }}" loading="lazy" decoding="async" class="w-full break-inside-avoid">
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($autres->isNotEmpty())
        <section class="py-20 lg:py-28">
            <div class="v-conteneur">
                <h2 class="v-titre mb-12">{{ __('vitrine.blog.autres') }}</h2>
                <div class="grid gap-x-8 gap-y-16 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($autres as $a)
                        @include('vitrine.partials.carte-article', ['a' => $a])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-vitrine.page>
