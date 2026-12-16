@php $vedette = $avis->first(fn ($a) => filled($a->remarque)); @endphp
<x-vitrine.page :titre="__('vitrine.avis.titre')">
    <x-vitrine.bandeau page="avis" :surtitre="__('vitrine.menu.avis')" :titre="__('vitrine.avis.titre')" :intro="__('vitrine.avis.intro')">
        @if ($satisfaction !== null && $nbAvis >= 5 && $avis->count() >= 6)
            <p class="mt-8 flex items-baseline gap-4 border-t border-perle/20 pt-5">
                <span class="font-titre text-5xl font-light text-or-300" dir="ltr">{{ $satisfaction }} %</span>
                <span class="v-etiquette text-perle/70">{{ __('vitrine.accueil.chiffres.avis') }} · {{ __('vitrine.avis.sur', ['n' => $nbAvis]) }}</span>
            </p>
        @endif
        @if ($lienAvisGoogle)
            <p class="mt-7"><a href="{{ $lienAvisGoogle }}" target="_blank" rel="noopener" class="v-lien !text-perle"><i class="bi bi-google text-or-300"></i> {{ __('vitrine.avis.google') }}</a></p>
        @endif
    </x-vitrine.bandeau>

    @if ($avis->isEmpty())
        <section class="py-24"><p class="v-chapeau v-conteneur text-center">{{ __('vitrine.avis.aucun') }}</p></section>
    @else
        {{-- La première citation, à la une --}}
        @if ($vedette)
            <section class="py-24 lg:py-32">
                <figure class="v-conteneur grid gap-12 lg:grid-cols-12 lg:items-center">
                    <div class="lg:col-span-3">
                        <div class="v-arche v-rideau mx-auto aspect-[3/4] w-48 bg-ivoire lg:mx-0 lg:w-full"><img src="{{ route('vitrine.avis.photo', $vedette->id) }}" alt="{{ $vedette->couple }}" loading="lazy" class="v-photo"></div>
                    </div>
                    <div class="lg:col-span-8 lg:col-start-5">
                        <span class="block font-titre text-8xl leading-none text-or-400" aria-hidden="true">“</span>
                        <blockquote class="v-revele -mt-8 font-titre text-3xl leading-[1.25] font-light text-marque-950 sm:text-5xl rtl:leading-[1.6]">{{ \Illuminate\Support\Str::limit($vedette->remarque, 320) }}</blockquote>
                        <figcaption class="v-revele mt-10 flex flex-wrap items-baseline gap-x-5 gap-y-2" style="--d: 120ms">
                            <span class="font-titre text-2xl text-marque-800 italic rtl:not-italic">{{ $vedette->couple }}</span>
                            <span class="v-etiquette text-marque-950/45">{{ collect([$vedette->salle, $vedette->date_reservation ? \Illuminate\Support\Carbon::parse($vedette->date_reservation)->translatedFormat('F Y') : null])->filter()->join(' · ') }}</span>
                        </figcaption>
                    </div>
                </figure>
            </section>
        @endif

        @php $suite = $vedette ? $avis->reject(fn ($a) => $a->id === $vedette->id) : $avis; @endphp
        @if ($suite->isNotEmpty())
            <section class="bg-ivoire py-24 lg:py-32">
                <div class="v-conteneur grid gap-x-12 gap-y-16 md:grid-cols-2 lg:grid-cols-3 lg:[&>*:nth-child(3n+2)]:mt-16">
                    @foreach ($suite as $a)
                        <x-vitrine.carte-avis :avis="$a" style="--d: {{ ($loop->index % 3) * 90 }}ms" />
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</x-vitrine.page>
