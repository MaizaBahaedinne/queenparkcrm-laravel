@php
    $l = app()->getLocale();
    $site = app(\App\Services\Vitrine\SiteVitrine::class);
    $images = $galerie->map->url()->values();
    $societe = config('queenpark.societe');
@endphp
<x-vitrine.page :titre="__('vitrine.apropos.titre')" :description="__('vitrine.apropos.intro')" :image="$couverture?->url()">
    <x-vitrine.bandeau page="apropos" surtitre="Queen Park" :titre="__('vitrine.apropos.titre')" :intro="__('vitrine.apropos.intro')" :image="$couverture?->url()" />

    {{-- I. Le récit : la phrase de la Maison en très grand, puis le texte entre deux photos --}}
    <section class="py-24 lg:py-36">
        <div class="v-conteneur">
            <p class="v-surtitre v-revele">{{ __('vitrine.apropos.histoire') }}</p>
            <h2 class="v-revele mt-10 max-w-5xl font-titre text-4xl leading-[1.12] font-light text-marque-950 sm:text-6xl lg:text-[4.6rem] rtl:leading-[1.45]" style="--d: 80ms">{{ __('vitrine.palace.manifeste') }}</h2>
        </div>
        <div @class(['v-conteneur mt-20 grid gap-14 lg:mt-28 lg:grid-cols-12', 'max-w-3xl' => $images->isEmpty()])>
            @if ($images->isNotEmpty())
                <div class="lg:col-span-5">
                    <div class="v-arche v-rideau aspect-[3/4] bg-ivoire"><x-vitrine.image :src="$images->get(0)" alt="Queen Park" classe="v-photo" /></div>
                </div>
            @endif
            <div @class(['lg:col-span-6 lg:col-start-7 lg:pt-24' => $images->isNotEmpty()])>
                <h3 class="v-chapeau v-revele">{{ $site->texte('apropos_titre', $l) }}</h3>
                <p class="v-texte v-revele mt-7 whitespace-pre-line" style="--d: 120ms">{{ $site->texte('apropos_texte', $l) }}</p>
                @if ($images->get(1))
                    <div class="v-rideau mt-14 aspect-[16/10] overflow-hidden bg-ivoire lg:w-[85%]" style="--d: 200ms"><img src="{{ $images->get(1) }}" alt="Queen Park" loading="lazy" class="v-photo"></div>
                @endif
            </div>
        </div>
    </section>

    {{-- II. Les chiffres, posés comme une ligne de colonnes --}}
    @if ($chiffres)
        <section class="bg-ivoire py-20 lg:py-28">
            <div class="v-conteneur">
                <h2 class="v-etiquette v-revele text-marque-950/50">{{ __('vitrine.palace.chiffres_titre') }}</h2>
                <dl @class(['mt-12 grid grid-cols-2 border-t border-marque-950/12', 'lg:grid-cols-3' => count($chiffres) === 3, 'lg:grid-cols-4' => count($chiffres) >= 4])>
                    @foreach ($chiffres as $cle => $valeur)
                        <div class="v-revele border-b border-marque-950/12 py-8 lg:border-b-0 lg:py-10 lg:not-first:border-s lg:not-first:ps-10" style="--d: {{ $loop->index * 90 }}ms">
                            <dd class="font-titre text-6xl font-light text-marque-800 lg:text-7xl" dir="ltr" data-compteur>{{ $valeur }}</dd>
                            <dt class="v-etiquette mt-3 text-marque-950/50">{{ __("vitrine.accueil.chiffres.$cle") }}</dt>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
    @endif

    {{-- III. Les engagements : quatre articles numérotés, comme les règles de la Maison --}}
    <section class="v-grain v-sombre relative isolate overflow-hidden bg-nuit py-24 text-perle lg:py-36">
        <div class="v-conteneur grid gap-16 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <p class="v-surtitre v-revele">{{ __('vitrine.palace.maison') }}</p>
                <h2 class="v-titre v-revele mt-8" style="--d: 80ms">{{ __('vitrine.apropos.engagements_titre') }}</h2>
                @if ($images->get(2))
                    <div class="v-arche v-rideau mt-14 hidden aspect-[3/4] w-3/4 bg-marque-900 lg:block" style="--d: 160ms"><img src="{{ $images->get(2) }}" alt="" loading="lazy" class="v-photo"></div>
                @endif
            </div>
            <ol class="grid gap-x-14 sm:grid-cols-2 lg:col-span-7 lg:col-start-6">
                @foreach (__('vitrine.apropos.engagements') as [$icone, $titre, $texte])
                    <li class="v-revele border-t border-perle/15 py-10" style="--d: {{ $loop->index * 110 }}ms">
                        <span class="v-romain text-5xl">{{ ['I', 'II', 'III', 'IV', 'V', 'VI'][$loop->index] ?? $loop->iteration }}</span>
                        <h3 class="mt-6 font-titre text-3xl font-light">{{ $titre }}</h3>
                        <p class="v-texte mt-4">{{ $texte }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- IV. Un triptyque de photos --}}
    @if ($images->count() >= 4)
        <section class="py-24 lg:py-32">
            <div class="v-conteneur grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-12">
                @foreach ($images->slice(3)->take(3)->values() as $i => $img)
                    <div @class(['v-rideau overflow-hidden bg-ivoire', 'col-span-2 aspect-[16/10] lg:col-span-6' => $i === 0, 'aspect-[3/4] lg:col-span-3 lg:mt-24' => $i === 1, 'aspect-[3/4] lg:col-span-3' => $i === 2]) style="--d: {{ $i * 110 }}ms"><img src="{{ $img }}" alt="Queen Park" loading="lazy" class="v-photo"></div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($avis->isNotEmpty())
        <section class="bg-ivoire py-24 lg:py-32">
            <div class="v-conteneur">
                <p class="v-surtitre v-revele">{{ __('vitrine.menu.avis') }}</p>
                <h2 class="v-titre v-revele mt-8">{{ __('vitrine.palace.avis_titre') }} <em>{{ __('vitrine.palace.avis_em') }}</em></h2>
                <div class="mt-16 grid gap-x-12 gap-y-16 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($avis as $a)<x-vitrine.carte-avis :avis="$a" style="--d: {{ $loop->index * 100 }}ms" />@endforeach
                </div>
                <a href="{{ route('vitrine.avis') }}" class="v-lien v-revele mt-14">{{ __('vitrine.avis.titre') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
            </div>
        </section>
    @endif

    {{-- V. Nous rendre visite : la carte en grand, l'adresse posée dessus --}}
    <section id="contact" class="relative scroll-mt-20 lg:min-h-[38rem]">
        <iframe src="{{ config('queenpark.vitrine.carte') }}" title="Queen Park — {{ __('vitrine.contact.adresse') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="h-80 w-full border-0 bg-ivoire grayscale-[60%] lg:absolute lg:inset-0 lg:h-full"></iframe>
        <div class="v-conteneur relative lg:pointer-events-none lg:py-20">
            <div class="v-revele bg-perle px-0 py-14 lg:pointer-events-auto lg:max-w-md lg:px-12 lg:py-14 lg:shadow-[0_30px_80px_-40px_rgb(33_21_39/0.5)]">
                <p class="v-surtitre">{{ __('vitrine.contact.titre') }}</p>
                <h2 class="v-titre mt-7">{{ __('vitrine.palace.contact_titre') }} <em>{{ __('vitrine.palace.contact_em') }}</em></h2>
                <p class="v-texte mt-6">{{ __('vitrine.apropos.lieu_texte') }}</p>
                <dl class="mt-8 border-t border-marque-950/12 text-sm">
                    <div class="border-b border-marque-950/12 py-4"><dt class="v-etiquette text-marque-950/45">{{ __('vitrine.contact.adresse') }}</dt><dd class="mt-1.5 text-marque-950">{{ $societe['adresse'] }}</dd></div>
                    <div class="border-b border-marque-950/12 py-4"><dt class="v-etiquette text-marque-950/45">{{ __('vitrine.contact.telephone') }}</dt>
                        <dd class="mt-1.5 flex flex-wrap gap-x-5">@foreach ($societe['telephones'] as $tel)<a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" class="font-titre text-xl text-marque-950 hover:text-marque-800" dir="ltr">{{ $tel }}</a>@endforeach</dd></div>
                </dl>
                <div class="mt-8 flex flex-wrap items-center gap-x-7 gap-y-4">
                    <a href="{{ config('queenpark.limousine.lien_queen_park') }}" target="_blank" rel="noopener" class="v-bouton">{{ __('vitrine.contact.itineraire') }}</a>
                    <a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="v-lien">{{ __('vitrine.contact.whatsapp') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a>
                </div>
            </div>
        </div>
    </section>
</x-vitrine.page>
