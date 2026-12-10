@php $l = app()->getLocale(); @endphp
<x-vitrine.page :titre="__('vitrine.artistes.titre')" :description="__('vitrine.artistes.intro')">
    <x-vitrine.bandeau page="artistes" surtitre="Queen Park" :titre="__('vitrine.artistes.titre')" :intro="__('vitrine.artistes.intro')" :image="$artistes->first()?->portrait" />

    <section class="py-24">
        <div class="v-conteneur">
            @if ($artistes->isEmpty())
                <p class="mx-auto max-w-md rounded-3xl bg-white p-10 text-center text-slate-500 shadow-sm">{{ __('vitrine.artistes.vide') }}</p>
            @else
                <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($artistes as $a)
                        <x-vitrine.carte-artiste :artiste="$a" :langue="$l" style="--d: {{ ($loop->index % 4) * 100 }}ms" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-vitrine.page>
