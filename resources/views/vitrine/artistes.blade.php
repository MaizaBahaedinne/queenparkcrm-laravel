@php
    $l = app()->getLocale();
    $vedette = $artistes->first();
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
                {{-- Le programme : trois colonnes en quinconce, la colonne du milieu descend d'un demi-portrait --}}
                <div class="grid gap-x-8 gap-y-20 sm:grid-cols-2 lg:grid-cols-3 lg:gap-x-14 lg:gap-y-28 sm:[&>*:nth-child(2n)]:mt-20 lg:[&>*:nth-child(2n)]:mt-0 lg:[&>*:nth-child(3n+2)]:mt-32">
                    @foreach ($artistes as $a)
                        <x-vitrine.carte-artiste :artiste="$a" :langue="$l" style="--d: {{ ($loop->index % 3) * 120 }}ms" />
                    @endforeach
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
