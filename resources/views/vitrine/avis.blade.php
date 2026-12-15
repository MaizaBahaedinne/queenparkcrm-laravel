<x-vitrine.page :titre="__('vitrine.avis.titre')">
    <x-vitrine.bandeau page="avis" :surtitre="__('vitrine.menu.avis')" :titre="__('vitrine.avis.titre')" :intro="__('vitrine.avis.intro')">
        @if ($satisfaction !== null && $nbAvis >= 5 && $avis->count() >= 6)
            <p class="mt-8 inline-flex items-center gap-3 rounded-full bg-white/10 px-6 py-3 ring-1 ring-white/20">
                <span class="text-3xl" aria-hidden="true">😍</span>
                <span class="text-start"><span class="block font-titre text-2xl text-or-300" dir="ltr">{{ $satisfaction }} %</span>
                    <span class="text-xs text-marque-100">{{ __('vitrine.accueil.chiffres.avis') }} · {{ __('vitrine.avis.sur', ['n' => $nbAvis]) }}</span></span>
            </p>
        @endif
        @if ($lienAvisGoogle)
            <p class="mt-6"><a href="{{ $lienAvisGoogle }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 font-semibold text-marque-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-or-100">
                <i class="bi bi-google text-or-500"></i> {{ __('vitrine.avis.google') }}</a></p>
        @endif
    </x-vitrine.bandeau>

    <section class="py-20">
        <div class="v-conteneur">
            @if ($avis->isEmpty())
                <p class="text-center text-slate-500">{{ __('vitrine.avis.aucun') }}</p>
            @else
                <div class="flex flex-wrap items-stretch justify-center gap-8">
                    @foreach ($avis as $a)
                        <x-vitrine.carte-avis :avis="$a" style="transition-delay: {{ ($loop->index % 3) * 90 }}ms" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-vitrine.page>
