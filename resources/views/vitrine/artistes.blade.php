@php
    $l = app()->getLocale();
    $vedette = $artistes->first();
    // types présents (chanteur, animation…), dans l'ordre de la liste : un filtre n'est proposé qu'à partir de deux types
    $typesPresents = collect(array_keys(\App\Models\Artiste::TYPES))->filter(fn ($t) => $artistes->contains(fn ($a) => $a->type() === $t))->values();
@endphp
<x-vitrine.page :titre="__('vitrine.artistes.titre')" :description="__('vitrine.artistes.intro')">
    <x-vitrine.bandeau page="artistes" surtitre="Queen Park" :titre="__('vitrine.artistes.titre')" :intro="__('vitrine.artistes.intro')" :image="$vedette?->portrait">
        @if ($artistes->isNotEmpty())
            <p class="mt-8 flex items-baseline gap-4 border-t border-perle/20 pt-5"><span class="font-titre text-4xl font-light text-or-300">{{ $artistes->count() }}</span> <span class="v-etiquette text-perle/70">{{ __('vitrine.artistes.titre') }}</span></p>
        @endif
    </x-vitrine.bandeau>

    <section class="py-24 lg:py-36">
        <div class="v-conteneur">
            @if ($artistes->isEmpty())
                <p class="v-chapeau mx-auto max-w-xl text-center">{{ __('vitrine.artistes.vide') }}</p>
            @else
                <div x-data="{ type: 'tous' }">
                    @if ($typesPresents->count() > 1)
                        {{-- Filtre par type : un index typographique, pas des boutons --}}
                        <nav class="mb-20 flex flex-wrap gap-x-8 gap-y-3 border-b border-marque-950/12 pb-6" aria-label="{{ __('vitrine.artistes.titre') }}">
                            @foreach (['tous', ...$typesPresents] as $t)
                                <button type="button" @click="type = '{{ $t }}'" :aria-pressed="type === '{{ $t }}'"
                                    class="v-etiquette relative pb-2 transition" :class="type === '{{ $t }}' ? 'text-marque-800 after:absolute after:inset-x-0 after:-bottom-[1.6rem] after:h-px after:bg-marque-800' : 'text-marque-950/45 hover:text-marque-950'">
                                    {{ __('vitrine.artistes.types.'.$t) }}
                                    <span class="ms-1 font-titre text-xs tracking-normal">{{ $t === 'tous' ? $artistes->count() : $artistes->filter(fn ($a) => $a->type() === $t)->count() }}</span>
                                </button>
                            @endforeach
                        </nav>
                    @endif
                    {{-- Le programme : trois colonnes en quinconce (toute la liste) ; une grille simple une fois filtrée --}}
                    <div class="grid gap-x-8 gap-y-20 sm:grid-cols-2 lg:grid-cols-3 lg:gap-x-14 lg:gap-y-28"
                        :class="type === 'tous' && 'sm:[&>*:nth-child(2n)]:mt-20 lg:[&>*:nth-child(2n)]:mt-0 lg:[&>*:nth-child(3n+2)]:mt-32'">
                        @foreach ($artistes as $a)
                            <x-vitrine.carte-artiste :artiste="$a" :langue="$l" style="--d: {{ ($loop->index % 3) * 120 }}ms" x-show="type === 'tous' || type === '{{ $a->type() ?? 'autres' }}'" />
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Composer sa soirée avec eux --}}
    <section class="bg-ivoire py-24">
        <div class="v-conteneur grid gap-10 lg:grid-cols-12 lg:items-end">
            <h2 class="v-titre v-revele lg:col-span-7">{{ __('vitrine.palace.artistes_titre') }} <em>{{ __('vitrine.palace.artistes_em') }}</em></h2>
            <div class="v-revele flex flex-wrap items-center gap-x-8 gap-y-4 lg:col-span-5 lg:justify-end" style="--d: 120ms">
                <a href="{{ route('vitrine.programmer') }}" class="v-bouton-or">{{ __('vitrine.menu.programmer') }}</a>
                <a href="{{ route('vitrine.services') }}#troupe" class="v-lien">{{ __('vitrine.services.troupe') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
            </div>
        </div>
    </section>
</x-vitrine.page>
