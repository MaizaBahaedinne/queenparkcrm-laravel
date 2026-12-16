@php
    $l = app()->getLocale();
    $romains = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];
@endphp
<x-vitrine.page :titre="__('vitrine.salles.titre')">
    <x-vitrine.bandeau page="salles" :surtitre="'Queen Park'" :titre="__('vitrine.salles.titre')" :intro="__('vitrine.salles.intro')" :image="$salles->first()?->photos->first()?->url()">
        @if ($salles->isNotEmpty())
            <nav class="mt-8 flex flex-wrap gap-x-7 gap-y-3" aria-label="{{ __('vitrine.salles.titre') }}">
                @foreach ($salles as $s)
                    <a href="#salle-{{ $s->slug }}" class="v-lien !text-perle">{{ $s->salle->nom }}</a>
                @endforeach
            </nav>
        @endif
    </x-vitrine.bandeau>

    @forelse ($salles as $s)
        @php
            $photos = $s->photos;
            $nom = $s->salle->nom;
            $lien = route('vitrine.salle', ['slug' => $s->slug]);
            $texte = $s->traduit('accroche', $l) ?: \Illuminate\Support\Str::limit((string) $s->traduit('description', $l), 260);
            $inverse = $loop->index % 2 === 1;
        @endphp
        {{-- Un chapitre par salle : numéro, nom en très grand, photo panoramique, puis le texte et une bande de photos --}}
        <section id="salle-{{ $s->slug }}" @class(['scroll-mt-20 py-24 lg:py-36', 'bg-ivoire' => $inverse])>
            <div class="v-conteneur">
                <div @class(['flex items-end gap-6 sm:gap-10', 'flex-row-reverse text-end' => $inverse])>
                    <span class="v-romain v-revele text-[5rem] sm:text-[8rem] lg:text-[11rem]">{{ $romains[$loop->index] ?? $loop->iteration }}</span>
                    <div class="v-revele pb-3 sm:pb-6" style="--d: 100ms">
                        <p class="v-etiquette text-marque-950/45">{{ __('vitrine.palace.la_salle') }} @if ($s->espace)· {{ __('vitrine.luxe.espaces.'.$s->espace) }}@endif</p>
                        <h2 class="mt-3 font-titre text-5xl leading-[0.95] font-light text-marque-950 sm:text-7xl lg:text-[6rem]"><a href="{{ $lien }}">{{ $nom }}</a></h2>
                    </div>
                </div>
            </div>

            <a href="{{ $lien }}" class="group v-rideau mt-12 block overflow-hidden bg-nuit lg:mt-16 {{ $inverse ? 'lg:me-[8vw]' : 'lg:ms-[8vw]' }}" aria-label="{{ $nom }}">
                <div class="aspect-[4/3] sm:aspect-[21/9]">
                    <x-vitrine.image :src="$photos->first()?->url()" :alt="$nom" classe="v-photo transition duration-[2s] ease-luxe group-hover:scale-[1.03]" />
                </div>
            </a>

            <div class="v-conteneur mt-12 grid gap-12 lg:mt-16 lg:grid-cols-12">
                <div @class(['v-revele lg:col-span-5', 'lg:col-start-8' => $inverse])>
                    @if ($texte)<p class="v-chapeau">{{ $texte }}</p>@endif
                    <dl class="mt-10 grid grid-cols-2 border-t border-marque-950/12">
                        @if ($s->capacite)
                            <div class="border-b border-marque-950/12 py-5"><dt class="v-etiquette text-marque-950/45">{{ __('vitrine.palace.capacite') }}</dt><dd class="mt-2 font-titre text-3xl text-marque-950">{{ $s->capacite }} <span class="font-sans text-xs text-marque-950/55">{{ __('vitrine.programmer.invites.unite') }}</span></dd></div>
                        @endif
                        @if ($s->espace)
                            <div class="border-b border-marque-950/12 py-5"><dt class="v-etiquette text-marque-950/45">{{ __('vitrine.palace.espace') }}</dt><dd class="mt-2 font-titre text-3xl text-marque-950">{{ __('vitrine.luxe.espaces.'.$s->espace) }}</dd></div>
                        @endif
                    </dl>
                    <div class="mt-10 flex flex-wrap items-center gap-x-8 gap-y-5">
                        <a href="{{ $lien }}" class="v-bouton">{{ __('vitrine.palace.decouvrir_salle') }}</a>
                        <a href="{{ route('vitrine.disponibilite') }}" class="v-lien">{{ __('vitrine.salles.disponibilite') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                    </div>
                </div>
                @if ($photos->count() > 1)
                    <div @class(['grid grid-cols-3 gap-3 self-end sm:gap-4 lg:col-span-6', 'lg:col-start-7' => ! $inverse, 'lg:col-start-1 lg:row-start-1' => $inverse])>
                        @foreach ($photos->slice(1, 3) as $p)
                            <a href="{{ $lien }}" @class(['v-rideau block overflow-hidden', 'v-arche aspect-[3/4]' => $loop->index === 1, 'aspect-[3/4] mt-10' => $loop->index !== 1]) style="--d: {{ $loop->index * 120 }}ms" tabindex="-1" aria-hidden="true">
                                <img src="{{ $p->url() }}" alt="" loading="lazy" class="v-photo transition duration-[1.6s] ease-luxe hover:scale-105">
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @empty
        <section class="py-24"><p class="v-conteneur text-center text-marque-950/50">—</p></section>
    @endforelse

    {{-- Les salles côte à côte : un tableau sobre pour comparer d'un regard --}}
    @if ($salles->count() > 1)
        <section class="v-sombre bg-nuit py-24 text-perle lg:py-32">
            <div class="v-conteneur">
                <p class="v-surtitre v-revele">{{ __('vitrine.palace.comparer') }}</p>
                <h2 class="v-titre v-revele mt-6" style="--d: 80ms">{{ __('vitrine.palace.salles_titre') }} <em>{{ __('vitrine.palace.salles_em') }}</em></h2>
                <div class="mt-14 overflow-x-auto">
                    <table class="w-full min-w-[34rem] text-start">
                        <thead>
                            <tr class="v-etiquette text-or-300">
                                <th scope="col" class="pb-5 text-start font-medium"></th>
                                <th scope="col" class="pb-5 text-start font-medium">{{ __('vitrine.palace.capacite') }}</th>
                                <th scope="col" class="pb-5 text-start font-medium">{{ __('vitrine.palace.espace') }}</th>
                                <th scope="col" class="pb-5"><span class="sr-only">{{ __('vitrine.palace.decouvrir_salle') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($salles as $s)
                                <tr class="group border-t border-perle/15 last:border-b">
                                    <th scope="row" class="py-7 text-start font-normal"><span class="v-romain text-2xl">{{ $romains[$loop->index] ?? $loop->iteration }}</span> <a href="{{ route('vitrine.salle', ['slug' => $s->slug]) }}" class="ms-4 font-titre text-3xl font-light transition group-hover:text-or-300 sm:text-4xl">{{ $s->salle->nom }}</a></th>
                                    <td class="py-7 font-titre text-2xl">{{ $s->capacite ?: '—' }} @if ($s->capacite)<span class="font-sans text-xs text-perle/55">{{ __('vitrine.programmer.invites.unite') }}</span>@endif</td>
                                    <td class="py-7 text-perle/80">{{ $s->espace ? __('vitrine.luxe.espaces.'.$s->espace) : '—' }}</td>
                                    <td class="py-7 text-end"><a href="{{ route('vitrine.salle', ['slug' => $s->slug]) }}" class="text-xl text-or-300" aria-label="{{ $s->salle->nom }}"><i class="bi bi-arrow-right inline-block transition group-hover:translate-x-1.5 rtl:rotate-180 rtl:group-hover:-translate-x-1.5"></i></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
</x-vitrine.page>
