@php $l = app()->getLocale(); @endphp
<x-vitrine.page :titre="__('vitrine.salles.titre')">
    <x-vitrine.bandeau page="salles" :surtitre="'Queen Park'" :titre="__('vitrine.salles.titre')" :intro="__('vitrine.salles.intro')" :image="$salles->first()?->photos->first()?->url()" />

    <section class="py-20">
        <div class="v-conteneur grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($salles as $s)
                <x-vitrine.carte-salle :salle="$s" :langue="$l" style="transition-delay: {{ $loop->index * 90 }}ms" />
            @empty
                <p class="col-span-full text-center text-slate-500">—</p>
            @endforelse
        </div>
    </section>
</x-vitrine.page>
