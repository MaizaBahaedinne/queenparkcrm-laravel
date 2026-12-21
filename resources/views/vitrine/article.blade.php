@php
    $l = app()->getLocale();
    $titre = $article->texte('titre', $l);
    $resume = $article->resume($l);
    $image = $article->urlImage() ?? $article->photos->first()?->url();
    $idLieu = route('vitrine.accueil', ['langue' => 'fr']).'#queen-park';
    $lien = route('vitrine.article', ['langue' => $l, 'slug' => $article->slug]);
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
                    @include('vitrine.partials.partage', ['url' => $lien, 'titre' => $titre, 'classe' => 'hidden border-t border-marque-950/10 pt-6 lg:block'])
                </div>
            </aside>
            {{-- 🔊 Écouter l'article (voix du navigateur ; caché si aucune voix pour cette langue).
                 Pas en arabe : les voix arabes des navigateurs sont de trop mauvaise qualité. --}}
            <div class="lg:col-span-8 lg:col-start-5" @if ($l !== 'ar') x-data="lecteurArticle(@js($l))" @endif>
                @if ($l !== 'ar')
                <div x-show="disponible" x-cloak class="mb-10 flex flex-wrap items-center gap-3 border-y border-marque-950/10 py-4">
                    <button type="button" @click="basculer()" class="inline-flex items-center gap-2 rounded-full bg-marque-900 px-5 py-2.5 text-sm font-semibold text-perle transition hover:bg-marque-800"
                        :aria-pressed="etat === 'lecture'">
                        <i class="bi" :class="etat === 'lecture' ? 'bi-pause-fill' : (etat === 'pause' ? 'bi-play-fill' : 'bi-volume-up')"></i>
                        <span x-text="etat === 'lecture' ? @js(__('vitrine.blog.pause')) : (etat === 'pause' ? @js(__('vitrine.blog.reprendre')) : @js(__('vitrine.blog.ecouter')))">{{ __('vitrine.blog.ecouter') }}</span>
                    </button>
                    <button type="button" x-show="etat !== 'arret'" @click="arreter()" class="inline-flex size-10 items-center justify-center rounded-full border border-marque-950/15 text-marque-900 transition hover:bg-marque-900 hover:text-perle"
                        aria-label="{{ __('vitrine.blog.arreter') }}" title="{{ __('vitrine.blog.arreter') }}"><i class="bi bi-stop-fill"></i></button>
                    <div x-show="etat !== 'arret'" class="h-1 min-w-24 flex-1 overflow-hidden rounded-full bg-marque-950/10" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="progression">
                        <div class="h-full bg-or-400 transition-all duration-500" :style="`width: ${progression}%`"></div>
                    </div>
                    <span x-show="etat === 'arret'" class="text-sm text-marque-950/50">{{ __('vitrine.blog.minutes', ['n' => $article->minutes($l)]) }}</span>
                </div>
                @endif
                <p class="v-chapeau" x-ref="chapeau">{{ $resume }}</p>
                <div x-ref="texte" class="v-texte mt-10 space-y-6 text-[1.05rem] leading-[1.9] [&_a]:text-marque-800 [&_a]:underline [&_blockquote]:border-s-2 [&_blockquote]:border-or-400 [&_blockquote]:ps-6 [&_blockquote]:font-titre [&_blockquote]:text-2xl [&_blockquote]:italic [&_h2]:mt-14 [&_h2]:font-titre [&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:text-marque-950 sm:[&_h2]:text-4xl [&_h3]:mt-10 [&_h3]:font-titre [&_h3]:text-2xl [&_h3]:text-marque-950 [&_li]:ms-6 [&_ol>li]:list-decimal [&_strong]:font-semibold [&_strong]:text-marque-950 [&_ul>li]:list-disc">
                    {!! $article->html($l) !!}
                </div>
                @include('vitrine.partials.partage', ['url' => $lien, 'titre' => $titre, 'classe' => 'mt-16 border-t border-marque-950/10 pt-8'])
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
