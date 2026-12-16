@php
    use App\Livewire\Vitrine\Programmer;
    $t = fn ($k, $r = []) => __("vitrine.programmer.$k", $r);
    $societe = config('queenpark.societe');
    $etapeCle = Programmer::ETAPES[$etape - 1] ?? null;
    $iconesEtapes = ['quand' => 'bi-calendar2-heart-fill', 'lieu' => 'bi-buildings-fill', 'moments' => 'bi-cup-hot', 'invites' => 'bi-people-fill', 'animation' => 'bi-music-note-beamed', 'photographe' => 'bi-camera-reels-fill', 'limousine' => 'bi-car-front-fill', 'coordonnees' => 'bi-telephone-fill'];
    $titres = ['quand' => 'quand.titre', 'lieu' => 'lieu.titre', 'moments' => 'moments.titre', 'invites' => 'invites.titre', 'animation' => 'animation.titre', 'photographe' => 'extras.photographe_titre', 'limousine' => 'extras.limousine_titre', 'coordonnees' => 'coordonnees.titre'];
    $pourcent = $etape > $total ? 100 : (int) round(($etape - 1) / $total * 100);
@endphp
<div>
    <section class="relative isolate min-h-[100svh] overflow-hidden bg-perle pt-36 pb-24 text-marque-950 sm:pt-44">

        <div class="v-conteneur">
            @if ($envoye)
                {{-- Merci --}}
                <div class="mx-auto max-w-2xl animate-monte text-center" role="status">
                    <span class="relative mx-auto flex size-28 items-center justify-center rounded-t-full border border-or-400/60 text-5xl text-or-700">
                        
                        <i class="bi bi-suit-heart-fill text-5xl"></i>
                    </span>
                    <h1 class="mt-10 font-titre text-4xl leading-tight sm:text-5xl">{{ $t('merci.titre') }}</h1>
                    <p class="mx-auto mt-5 max-w-lg text-lg text-marque-950/65">{{ $t('merci.texte', ['tel' => $telephone ?: '—']) }}</p>
                    @if ($resume)
                        <dl class="mx-auto mt-10 grid max-w-xl gap-3 border-y border-marque-950/12 py-6 text-start text-sm">
                            @foreach ($resume as [$libelle, $valeur])
                                @if ($valeur !== '')
                                    <div class="flex justify-between gap-4 border-b border-marque-950/8 pb-2 last:border-0 last:pb-0"><dt class="text-marque-950/50">{{ $libelle }}</dt><dd class="text-end font-medium">{{ $valeur }}</dd></div>
                                @endif
                            @endforeach
                        </dl>
                    @endif
                    <div class="mt-10 flex flex-wrap justify-center gap-3">
                        <a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="v-bouton"><i class="bi bi-whatsapp"></i> {{ __('vitrine.contact.whatsapp') }}</a>
                        <a href="{{ route('vitrine.accueil') }}" class="v-bouton-clair">{{ __('vitrine.menu.accueil') }}</a>
                        <button type="button" wire:click="recommencer" class="v-bouton-clair">{{ $t('merci.recommencer') }}</button>
                    </div>
                </div>
            @elseif ($etape === 0)
                {{-- Accueil du simulateur --}}
                <div class="mx-auto max-w-4xl text-center">
                    <p class="v-surtitre animate-monte !text-or-700">Queen Park · Mornag</p>
                    <x-vitrine.titre-anime :texte="$t('titre')" :delai="120" class="mt-6 font-titre text-5xl leading-[1.05] sm:text-6xl lg:text-7xl" />
                    <span class="mx-auto mt-8 block h-px w-16 animate-fondu bg-or-400 [animation-delay:.3s]"></span>
                    <p class="mx-auto mt-6 max-w-2xl animate-monte text-lg text-marque-950/65 [animation-delay:.35s]">{{ $t('intro') }}</p>
                    <ol class="mx-auto mt-14 grid max-w-4xl animate-monte grid-cols-4 gap-4 [animation-delay:.45s] sm:grid-cols-8">
                        @foreach (Programmer::ETAPES as $i => $cle)
                            <li class="flex flex-col items-center gap-2">
                                <span class="flex size-14 items-center justify-center rounded-t-full border border-or-400/40 text-xl text-or-700" style="animation-delay: {{ $i * 250 }}ms"><i class="bi {{ $iconesEtapes[$cle] }}"></i></span>
                                <span class="text-[0.7rem] font-semibold tracking-wider text-marque-950/65 uppercase rtl:tracking-normal">{{ $i + 1 }}. {{ $t('courts.'.$cle) }}</span>
                            </li>
                        @endforeach
                    </ol>
                    <button type="button" wire:click="commencer" class="v-bouton-or mt-14 animate-monte !px-10 !py-4 text-base [animation-delay:.55s]"><i class="bi bi-stars"></i> {{ $t('commencer') }}</button>
                    <p class="mt-4 animate-fondu text-sm text-marque-950/50 [animation-delay:.65s]">{{ $t('duree') }}</p>
                </div>
            @else
                <div class="grid gap-10 lg:grid-cols-[1fr_20rem]">
                    <div>
                        {{-- Avancement --}}
                        <div class="flex items-center justify-between gap-4 text-xs font-semibold tracking-[0.2em] text-marque-950/50 uppercase rtl:tracking-normal">
                            <span>{{ $etape <= $total ? $t('etape', ['n' => $etape, 'total' => $total]) : $t('recap.titre') }}</span>
                            <span dir="ltr">{{ $pourcent }} %</span>
                        </div>
                        <div class="mt-3 h-px overflow-hidden bg-marque-950/10" role="progressbar" aria-valuenow="{{ $pourcent }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full bg-or-400 transition-all duration-1000 ease-luxe" style="width: {{ max(4, $pourcent) }}%"></div>
                        </div>

                        <form wire:submit="{{ $etape > $total ? 'envoyer' : 'suivant' }}" class="mt-10" novalidate>
                            {{-- nouvelle étape : la question remonte sous l'en-tête fixe, jamais derrière --}}
                            <div wire:key="etape-{{ $etape }}" class="animate-monte" x-data
                                x-init="const y = $el.getBoundingClientRect().top + window.scrollY - 130; if (window.scrollY > y) window.scrollTo({ top: y, behavior: 'smooth' })">
                                @if ($etapeCle)
                                    <span class="v-romain text-6xl">{{ str_pad((string) $etape, 2, '0', STR_PAD_LEFT) }}</span>
                                    <h1 class="mt-6 font-titre text-3xl leading-tight sm:text-5xl">{{ $t($titres[$etapeCle]) }}</h1>
                                @else
                                    <h1 class="font-titre text-3xl leading-tight sm:text-5xl">{{ $t('recap.titre') }}</h1>
                                @endif

                                <div class="mt-8">
                                    @switch ($etapeCle)
                                        @case ('quand')
                                            <div class="grid gap-4 sm:grid-cols-3">
                                                @foreach (['date' => 'bi-calendar2-heart-fill', 'periode' => 'bi-calendar-range', 'indecis' => 'bi-chat-heart'] as $cle => $icone)
                                                    <label class="v-choix">
                                                        <input type="radio" wire:model.live="quand" value="{{ $cle }}" class="sr-only">
                                                        <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                        <span class="flex size-12 items-center justify-center text-2xl text-or-700"><i class="bi {{ $icone }}"></i></span>
                                                        <span class="mt-3 font-titre text-lg text-marque-900">{{ $t("quand.$cle") }}</span>
                                                        <span class="text-sm text-slate-500">{{ $t("quand.{$cle}_texte") }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @if ($quand === 'date')
                                                <div class="mt-6 max-w-sm animate-monte">
                                                    <label for="p-date" class="mb-2 block text-sm font-medium text-marque-950/65">{{ __('vitrine.devis.date') }}</label>
                                                    <input id="p-date" type="date" wire:model.live="date" min="{{ today()->toDateString() }}" max="{{ today()->addYears(\App\Services\Vitrine\SiteVitrine::MAX_ANNEES)->toDateString() }}" class="v-champ" @error('date') aria-invalid="true" @enderror>
                                                </div>
                                                @if ($this->dateLibre === true)
                                                    <p class="mt-4 flex animate-monte items-center gap-2 text-sm font-medium text-emerald-700" role="status"><i class="bi bi-check-circle-fill"></i> {{ $t('quand.libre') }}</p>
                                                @elseif ($this->dateLibre === false)
                                                    <p class="mt-4 flex animate-monte items-center gap-2 text-sm font-medium text-amber-700" role="status"><i class="bi bi-exclamation-circle-fill"></i> {{ $t('quand.complet') }}</p>
                                                @endif
                                            @elseif ($quand === 'periode')
                                                <div class="mt-6 grid max-w-md animate-monte grid-cols-2 gap-3">
                                                    <div>
                                                        <label for="p-mois" class="mb-2 block text-sm font-medium text-marque-950/65">{{ $t('quand.mois') }}</label>
                                                        <select id="p-mois" wire:model="mois" class="v-champ" @error('mois') aria-invalid="true" @enderror>
                                                            <option value="">—</option>
                                                            @foreach ($nomsMois as $n => $nom)<option value="{{ $n }}">{{ $nom }}</option>@endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label for="p-annee" class="mb-2 block text-sm font-medium text-marque-950/65">{{ $t('quand.annee') }}</label>
                                                        <select id="p-annee" wire:model="annee" class="v-champ">
                                                            @foreach (range(today()->year, today()->year + \App\Services\Vitrine\SiteVitrine::MAX_ANNEES) as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                            @endif
                                            @foreach (['quand', 'date', 'mois', 'annee'] as $champ)
                                                @error($champ) <p class="mt-3 text-sm text-red-700"><i class="bi bi-exclamation-circle"></i> {{ $message }}</p> @break @enderror
                                            @endforeach
                                            @break

                                        @case ('lieu')
                                            <div class="grid gap-4 sm:grid-cols-3">
                                                @foreach (Programmer::ESPACES as $cle => $icone)
                                                    <label class="v-choix">
                                                        <input type="radio" wire:model.live="espace" value="{{ $cle }}" class="sr-only">
                                                        <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                        <span class="flex size-12 items-center justify-center text-2xl text-or-700"><i class="bi {{ $icone }}"></i></span>
                                                        <span class="mt-3 font-titre text-lg text-marque-900">{{ $t("lieu.$cle") }}</span>
                                                        <span class="text-sm text-slate-500">{{ $t("lieu.{$cle}_texte") }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @error('espace') <p class="mt-3 text-sm text-red-700"><i class="bi bi-exclamation-circle"></i> {{ $message }}</p> @enderror
                                            @if ($espace !== '' && $salles->isNotEmpty())
                                                <h2 class="mt-12 animate-monte font-titre text-2xl">{{ $t('lieu.salle') }}</h2>
                                                <div class="mt-5 grid animate-monte gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                                    @foreach ($salles as $s)
                                                        <label class="v-choix !p-0 overflow-hidden" wire:key="salle-{{ $s->id_salle }}">
                                                            <input type="radio" wire:model.live="salle" value="{{ $s->id_salle }}" class="sr-only">
                                                            <span class="v-choix-coche z-10 bg-nuit/60"><i class="bi bi-check-lg"></i></span>
                                                            <span class="block aspect-[16/10] overflow-hidden"><x-vitrine.image :src="$s->photos->first()?->url()" :alt="$s->salle->nom" /></span>
                                                            <span class="block p-4">
                                                                <span class="block font-titre text-lg text-marque-900">{{ $s->salle->nom }}</span>
                                                                @if ($s->capacite)<span class="text-xs text-slate-500"><i class="bi bi-people text-or-500"></i> {{ __('vitrine.salles.jusqu_a', ['n' => $s->capacite]) }}</span>@endif
                                                            </span>
                                                        </label>
                                                    @endforeach
                                                    <label class="v-choix items-center justify-center text-center">
                                                        <input type="radio" wire:model.live="salle" value="" class="sr-only">
                                                        <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                        <span class="flex size-12 items-center justify-center text-2xl text-or-700"><i class="bi bi-magic"></i></span>
                                                        <span class="mt-2 font-titre text-lg text-marque-900">{{ $t('lieu.salle_aucune') }}</span>
                                                    </label>
                                                </div>
                                            @endif
                                            @break

                                        @case ('moments')
                                            <p class="-mt-4 mb-6 text-marque-950/65">{{ $t('moments.aide') }}</p>
                                            <div class="grid gap-4 sm:grid-cols-2">
                                                @foreach (Programmer::MOMENTS as $cle => $icone)
                                                    <label class="v-choix flex-row items-center gap-4">
                                                        <input type="checkbox" wire:model.live="moments" value="{{ $cle }}" class="sr-only">
                                                        <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                        <span class="flex size-14 shrink-0 items-center justify-center text-3xl text-or-700"><i class="bi {{ $icone }}"></i></span>
                                                        <span class="pe-8">
                                                            <span class="block font-titre text-lg text-marque-900">{{ $t("moments.$cle") }}</span>
                                                            <span class="block text-sm text-slate-500">{{ $t("moments.{$cle}_texte") }}</span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @error('moments') <p class="mt-3 text-sm text-red-700"><i class="bi bi-exclamation-circle"></i> {{ $message }}</p> @enderror
                                            @break

                                        @case ('invites')
                                            <div x-data="{ n: $wire.entangle('invites') }" class="max-w-xl">
                                                <p class="-mt-4 text-marque-950/65">{{ $t('invites.aide') }}</p>
                                                <p class="mt-8 flex items-baseline gap-3"><span class="font-titre text-7xl font-light text-marque-800 sm:text-8xl" dir="ltr" x-text="n">{{ $invites }}</span> <span class="text-lg text-marque-950/65">{{ $t('invites.unite') }}</span></p>
                                                <label for="p-invites" class="sr-only">{{ $t('invites.titre') }}</label>
                                                <input id="p-invites" type="range" min="20" max="1200" step="10" x-model.number="n" class="mt-8 w-full accent-or-500">
                                                <div class="mt-6 flex flex-wrap gap-2">
                                                    @foreach ([100, 200, 300, 500, 800] as $v)
                                                        <button type="button" @click="n = {{ $v }}" class="border px-4 py-1.5 text-sm font-medium transition" :class="n === {{ $v }} ? 'border-marque-800 bg-marque-800 text-perle' : 'border-marque-950/20 text-marque-950/75 hover:border-marque-800'">{{ $v }}</button>
                                                    @endforeach
                                                    <input type="number" min="10" max="5000" x-model.number="n" aria-label="{{ $t('invites.titre') }}" class="w-28 border border-marque-950/20 bg-transparent px-4 py-1.5 text-sm text-marque-950 focus:border-marque-800 focus:outline-none" dir="ltr">
                                                </div>
                                            </div>
                                            @error('invites') <p class="mt-3 text-sm text-red-700"><i class="bi bi-exclamation-circle"></i> {{ $message }}</p> @enderror
                                            @break

                                        @case ('animation')
                                            <label class="v-choix max-w-xl flex-row items-center gap-4">
                                                <input type="checkbox" wire:model.live="troupe" class="sr-only">
                                                <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                <span class="flex size-14 shrink-0 items-center justify-center text-3xl text-or-700"><i class="bi bi-music-note-list"></i></span>
                                                <span class="pe-8">
                                                    <span class="block font-titre text-lg text-marque-900">{{ $t('animation.troupe') }}</span>
                                                    <span class="block text-sm text-slate-500">{{ $t('animation.troupe_texte') }}</span>
                                                </span>
                                            </label>
                                            @if ($listeArtistes->isNotEmpty())
                                                <h2 class="mt-10 font-titre text-2xl">{{ $t('animation.artistes') }}</h2>
                                                <p class="mt-1 text-sm text-marque-950/65">{{ $t('animation.artistes_aide') }}</p>
                                                {{-- Rangés par type (chanteurs, animation…) quand les types sont renseignés --}}
                                                @php $groupesArtistes = $listeArtistes->groupBy(fn ($a) => $a->type() ?? 'autres')->sortBy(fn ($g, $cle) => array_search($cle, [...array_keys(\App\Models\Artiste::TYPES), 'autres'], true)); @endphp
                                                @foreach ($groupesArtistes as $typeGroupe => $groupe)
                                                    @if ($groupesArtistes->count() > 1)<h3 class="v-etiquette mt-8 text-or-700">{{ __('vitrine.artistes.types.'.$typeGroupe) }}</h3>@endif
                                                <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                                                    @foreach ($groupe as $a)
                                                        <label class="v-choix items-center !p-4 text-center" wire:key="art-{{ $a->id_artiste }}">
                                                            <input type="checkbox" wire:model.live="artistes" value="{{ $a->id_artiste }}" class="sr-only">
                                                            <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                            <span class="v-arche block aspect-[3/4] w-20"><x-vitrine.image :src="$a->portrait" :alt="$a->nom()" /></span>
                                                            <span class="mt-2 font-titre text-base leading-tight text-marque-900">{{ $a->nom() }}</span>
                                                            @if ($style = $a->traduit('style', $langue))<span class="text-xs text-slate-500">{{ $style }}</span>@endif
                                                        </label>
                                                    @endforeach
                                                </div>
                                                @endforeach
                                            @endif
                                            @break

                                        @case ('photographe')
                                        @case ('limousine')
                                            {{-- Un service par étape : la photo du service, une carte à cocher ; on peut continuer sans --}}
                                            @php
                                                $photoService = app(\App\Services\Vitrine\SiteVitrine::class)->medias($etapeCle)->firstWhere('type', 'photo')?->urlPhoto();
                                            @endphp
                                            <p class="-mt-4 mb-8 text-marque-950/65">{{ $t('extras.aide') }}</p>
                                            <label class="v-choix !p-0 max-w-2xl overflow-hidden sm:flex-row">
                                                <input type="checkbox" wire:model.live="{{ $etapeCle }}" class="sr-only">
                                                <span class="v-choix-coche z-10 bg-perle"><i class="bi bi-check-lg"></i></span>
                                                @if ($photoService)
                                                    <span class="block aspect-[16/10] shrink-0 overflow-hidden sm:aspect-auto sm:w-56"><img src="{{ $photoService }}" alt="" loading="lazy" class="size-full object-cover"></span>
                                                @endif
                                                <span class="flex flex-1 items-center gap-4 p-6">
                                                    <span class="flex size-12 shrink-0 items-center justify-center text-3xl text-or-700"><i class="bi {{ $etapeCle === 'photographe' ? 'bi-camera-reels-fill' : 'bi-car-front-fill' }}"></i></span>
                                                    <span class="pe-8">
                                                        <span class="block font-titre text-xl text-marque-900">{{ $t("extras.$etapeCle") }}</span>
                                                        <span class="block text-sm text-slate-500">{{ $t("extras.{$etapeCle}_texte") }}</span>
                                                    </span>
                                                </span>
                                            </label>
                                            @if ($etapeCle === 'photographe' && $photographe && $packs->isNotEmpty())
                                                <fieldset class="mt-8 animate-monte">
                                                    <legend class="font-titre text-xl">{{ $t('extras.pack') }}</legend>
                                                    <div class="mt-4 flex flex-wrap gap-2">
                                                        @foreach ([['', $t('extras.pack_conseil')], ...$packs->map(fn ($p) => [(string) $p->id, $p->nom])] as [$valeur, $libelle])
                                                            <label class="cursor-pointer border border-marque-950/20 px-5 py-2 text-sm font-semibold text-marque-950/80 transition select-none hover:border-marque-800 has-checked:border-marque-800 has-checked:bg-marque-800 has-checked:text-perle has-focus-visible:ring-4 has-focus-visible:ring-or-300/40">
                                                                <input type="radio" wire:model.live="pack" value="{{ $valeur }}" class="sr-only"> {{ $libelle }}
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </fieldset>
                                            @endif
                                            @break

                                        @case ('coordonnees')
                                            <p class="-mt-4 mb-6 text-marque-950/65">{{ $t('coordonnees.aide') }}</p>
                                            <div class="relative grid max-w-2xl gap-x-8 gap-y-6 bg-ivoire p-6 text-marque-950 sm:grid-cols-2 sm:p-10">
                                                <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true" inert>
                                                    <label for="p-site">Site web</label><input id="p-site" type="text" wire:model="site_web" tabindex="-1" autocomplete="off">
                                                </div>
                                                <div class="sm:col-span-2">
                                                    <label for="p-nom" class="v-label">{{ __('vitrine.devis.nom') }} <span class="text-or-600">*</span></label>
                                                    <input id="p-nom" wire:model="nom" autocomplete="name" class="v-champ" @error('nom') aria-invalid="true" aria-describedby="p-e-nom" @enderror>
                                                    @error('nom') <p id="p-e-nom" class="v-erreur">{{ $message }}</p> @enderror
                                                </div>
                                                <div>
                                                    <label for="p-tel" class="v-label">{{ __('vitrine.devis.telephone') }} <span class="text-or-600">*</span></label>
                                                    <input id="p-tel" type="tel" wire:model="telephone" autocomplete="tel" inputmode="tel" dir="ltr" placeholder="+216 …" class="v-champ" @error('telephone') aria-invalid="true" aria-describedby="p-e-tel" @enderror>
                                                    @error('telephone') <p id="p-e-tel" class="v-erreur">{{ $message }}</p> @enderror
                                                </div>
                                                <div>
                                                    <label for="p-email" class="v-label">{{ __('vitrine.devis.email') }}</label>
                                                    <input id="p-email" type="email" wire:model="email" autocomplete="email" dir="ltr" class="v-champ" @error('email') aria-invalid="true" @enderror>
                                                    @error('email') <p class="v-erreur">{{ $message }}</p> @enderror
                                                </div>
                                                <div class="sm:col-span-2">
                                                    <label for="p-msg" class="v-label">{{ __('vitrine.devis.message') }}</label>
                                                    <textarea id="p-msg" wire:model="message" rows="3" maxlength="1500" placeholder="{{ __('vitrine.demande.message_aide') }}" class="v-champ"></textarea>
                                                    @error('message') <p class="v-erreur">{{ $message }}</p> @enderror
                                                </div>
                                                <p class="text-xs text-slate-400 sm:col-span-2"><i class="bi bi-shield-lock"></i> {{ __('vitrine.devis.confidentialite') }}</p>
                                            </div>
                                            @break

                                        @default
                                            {{-- Récapitulatif --}}
                                            <dl class="divide-y divide-marque-950/12 border-y border-marque-950/12">
                                                @foreach ($resume as $n => [$libelle, $valeur])
                                                    <div class="flex items-center gap-4 px-6 py-4">
                                                        <span class="flex size-10 shrink-0 items-center justify-center text-or-700"><i class="bi {{ $iconesEtapes[Programmer::ETAPES[$n - 1]] }}"></i></span>
                                                        <div class="min-w-0 flex-1">
                                                            <dt class="text-xs font-semibold tracking-wider text-marque-950/50 uppercase rtl:tracking-normal">{{ $libelle }}</dt>
                                                            <dd class="mt-0.5 font-medium">{{ $valeur !== '' ? $valeur : $t('recap.aucun') }}</dd>
                                                        </div>
                                                        <button type="button" wire:click="allerA({{ $n }})" class="text-sm font-semibold text-or-700 hover:text-marque-800">{{ $t('recap.modifier') }}</button>
                                                    </div>
                                                @endforeach
                                                <div class="flex items-center gap-4 px-6 py-4">
                                                    <span class="flex size-10 shrink-0 items-center justify-center text-or-700"><i class="bi bi-person-heart"></i></span>
                                                    <div class="min-w-0 flex-1"><dt class="sr-only">{{ __('vitrine.devis.nom') }}</dt><dd class="font-medium">{{ $nom }} · <span dir="ltr">{{ $telephone }}</span></dd></div>
                                                    <button type="button" wire:click="allerA({{ $total }})" class="text-sm font-semibold text-or-700 hover:text-marque-800">{{ $t('recap.modifier') }}</button>
                                                </div>
                                            </dl>
                                            @error('telephone') <p class="mt-3 text-sm text-red-700">{{ $message }}</p> @enderror
                                    @endswitch
                                </div>
                            </div>

                            {{-- Navigation --}}
                            <div class="mt-12 flex flex-wrap items-center justify-between gap-3 border-t border-marque-950/12 pt-8">
                                <button type="button" wire:click="precedent" class="v-bouton-clair"><i class="bi bi-arrow-left rtl:rotate-180"></i> {{ $t('precedent') }}</button>
                                <button type="submit" class="v-bouton-or !px-9" wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="suivant,envoyer">{{ $etape > $total ? $t('recap.envoyer') : $t('suivant') }} <i class="bi {{ $etape > $total ? 'bi-send' : 'bi-arrow-right rtl:rotate-180' }}"></i></span>
                                    <span wire:loading wire:target="suivant,envoyer"><i class="bi bi-arrow-repeat inline-block animate-spin"></i></span>
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Votre projet, au fil des réponses --}}
                    <aside class="hidden lg:block">
                        <div class="sticky top-28 border-s border-marque-950/12 ps-8">
                            <p class="v-surtitre !text-or-700">{{ $t('recap.titre') }}</p>
                            <ol class="mt-6 space-y-4">
                                @foreach (Programmer::ETAPES as $i => $cle)
                                    @php
                                        $n = $i + 1;
                                        $valeur = $resume[$n][1] ?? '';
                                        $fait = $n < $etape;
                                    @endphp
                                    <li class="flex gap-3 {{ $n === $etape ? 'text-marque-950' : ($fait ? 'text-marque-950/80' : 'text-marque-950/40') }}">
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm transition duration-500 {{ $fait ? 'bg-or-500 text-marque-950' : ($n === $etape ? 'bg-perle ring-1 ring-or-500' : 'bg-ivoire') }}">
                                            @if ($fait)<i class="bi bi-check-lg"></i>@else<i class="bi {{ $iconesEtapes[$cle] }}"></i>@endif
                                        </span>
                                        <span class="min-w-0 pt-1 text-sm">
                                            <span class="block font-semibold">{{ $t($titres[$cle]) }}</span>
                                            @if ($fait && $valeur !== '' && $cle !== 'coordonnees')<span class="mt-0.5 block truncate text-xs text-or-700">{{ $valeur }}</span>@endif
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </aside>
                </div>
            @endif
        </div>
    </section>
</div>
