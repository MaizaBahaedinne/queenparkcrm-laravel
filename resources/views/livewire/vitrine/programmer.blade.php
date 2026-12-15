@php
    use App\Livewire\Vitrine\Programmer;
    $t = fn ($k, $r = []) => __("vitrine.programmer.$k", $r);
    $societe = config('queenpark.societe');
    $etapeCle = Programmer::ETAPES[$etape - 1] ?? null;
    $iconesEtapes = ['quand' => 'bi-calendar2-heart-fill', 'lieu' => 'bi-buildings-fill', 'moments' => 'bi-cup-hot', 'invites' => 'bi-people-fill', 'animation' => 'bi-music-note-beamed', 'extras' => 'bi-camera-reels-fill', 'coordonnees' => 'bi-telephone-fill'];
    $titres = ['quand' => 'quand.titre', 'lieu' => 'lieu.titre', 'moments' => 'moments.titre', 'invites' => 'invites.titre', 'animation' => 'animation.titre', 'extras' => 'extras.titre', 'coordonnees' => 'coordonnees.titre'];
    $pourcent = $etape > $total ? 100 : (int) round(($etape - 1) / $total * 100);
@endphp
<div>
    <section class="v-grain relative isolate min-h-[100svh] overflow-hidden bg-nuit pt-32 pb-24 text-white sm:pt-36">
        <div class="pointer-events-none absolute -top-40 -z-10 size-[42rem] rounded-full bg-marque-700/40 blur-3xl ltr:-left-40 rtl:-right-40"></div>
        <div class="pointer-events-none absolute -bottom-52 -z-10 size-[36rem] rounded-full bg-or-600/20 blur-3xl ltr:-right-40 rtl:-left-40"></div>

        <div class="v-conteneur">
            @if ($envoye)
                {{-- Merci --}}
                <div class="mx-auto max-w-2xl animate-monte text-center" role="status">
                    <span class="relative mx-auto flex size-28 items-center justify-center rounded-full bg-gradient-to-br from-or-300 to-or-600 text-6xl text-marque-950 shadow-2xl shadow-or-600/40">
                        <span class="absolute inset-0 animate-ping rounded-full ring-2 ring-or-300/60 [animation-duration:2.4s]"></span>
                        <i class="bi bi-suit-heart-fill text-5xl"></i>
                    </span>
                    <h1 class="mt-10 font-titre text-4xl leading-tight sm:text-5xl">{{ $t('merci.titre') }}</h1>
                    <p class="mx-auto mt-5 max-w-lg text-lg text-marque-200">{{ $t('merci.texte', ['tel' => $telephone ?: '—']) }}</p>
                    @if ($resume)
                        <dl class="mx-auto mt-10 grid max-w-xl gap-3 rounded-[2rem] border border-white/10 bg-white/[0.05] p-6 text-start text-sm backdrop-blur">
                            @foreach ($resume as [$libelle, $valeur])
                                @if ($valeur !== '')
                                    <div class="flex justify-between gap-4 border-b border-white/5 pb-2 last:border-0 last:pb-0"><dt class="text-marque-300">{{ $libelle }}</dt><dd class="text-end font-medium">{{ $valeur }}</dd></div>
                                @endif
                            @endforeach
                        </dl>
                    @endif
                    <div class="mt-10 flex flex-wrap justify-center gap-3">
                        <a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="v-bouton !bg-[#25d366] !text-white hover:!bg-[#1ebe5a]"><i class="bi bi-whatsapp"></i> {{ __('vitrine.contact.whatsapp') }}</a>
                        <a href="{{ route('vitrine.accueil') }}" class="v-bouton-verre">{{ __('vitrine.menu.accueil') }}</a>
                        <button type="button" wire:click="recommencer" class="v-bouton-verre">{{ $t('merci.recommencer') }}</button>
                    </div>
                </div>
            @elseif ($etape === 0)
                {{-- Accueil du simulateur --}}
                <div class="mx-auto max-w-4xl text-center">
                    <p class="v-surtitre animate-monte !text-or-300">Queen Park · Mornag</p>
                    <x-vitrine.titre-anime :texte="$t('titre')" :delai="120" class="mt-6 font-titre text-5xl leading-[1.05] sm:text-6xl lg:text-7xl" />
                    <div class="v-filet animate-fondu [animation-delay:.3s]"><i class="bi bi-suit-diamond-fill text-[0.5rem]"></i></div>
                    <p class="mx-auto mt-6 max-w-2xl animate-monte text-lg text-marque-200 [animation-delay:.35s]">{{ $t('intro') }}</p>
                    <ol class="mx-auto mt-14 grid max-w-3xl animate-monte grid-cols-4 gap-4 [animation-delay:.45s] sm:grid-cols-7">
                        @foreach (Programmer::ETAPES as $i => $cle)
                            <li class="flex flex-col items-center gap-2">
                                <span class="flex size-14 items-center justify-center rounded-full bg-white/[0.07] text-xl text-or-300 ring-1 ring-white/15 animate-flotte" style="animation-delay: {{ $i * 250 }}ms"><i class="bi {{ $iconesEtapes[$cle] }}"></i></span>
                                <span class="text-[0.7rem] font-semibold tracking-wider text-marque-200 uppercase rtl:tracking-normal">{{ $i + 1 }}. {{ $t('courts.'.$cle) }}</span>
                            </li>
                        @endforeach
                    </ol>
                    <button type="button" wire:click="commencer" class="v-bouton-or mt-14 animate-monte !px-10 !py-4 text-base [animation-delay:.55s]"><i class="bi bi-stars"></i> {{ $t('commencer') }}</button>
                    <p class="mt-4 animate-fondu text-sm text-marque-300 [animation-delay:.65s]">{{ $t('duree') }}</p>
                </div>
            @else
                <div class="grid gap-10 lg:grid-cols-[1fr_20rem]">
                    <div>
                        {{-- Avancement --}}
                        <div class="flex items-center justify-between gap-4 text-xs font-semibold tracking-[0.2em] text-marque-300 uppercase rtl:tracking-normal">
                            <span>{{ $etape <= $total ? $t('etape', ['n' => $etape, 'total' => $total]) : $t('recap.titre') }}</span>
                            <span dir="ltr">{{ $pourcent }} %</span>
                        </div>
                        <div class="mt-3 h-1 overflow-hidden rounded-full bg-white/10" role="progressbar" aria-valuenow="{{ $pourcent }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-gradient-to-r from-or-600 via-or-300 to-or-500 transition-all duration-1000 ease-luxe" style="width: {{ max(4, $pourcent) }}%"></div>
                        </div>

                        <form wire:submit="{{ $etape > $total ? 'envoyer' : 'suivant' }}" class="mt-10" novalidate>
                            {{-- nouvelle étape : la question remonte sous l'en-tête fixe, jamais derrière --}}
                            <div wire:key="etape-{{ $etape }}" class="animate-monte" x-data
                                x-init="const y = $el.getBoundingClientRect().top + window.scrollY - 130; if (window.scrollY > y) window.scrollTo({ top: y, behavior: 'smooth' })">
                                @if ($etapeCle)
                                    <span class="flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-or-300 to-or-600 text-2xl text-marque-950 shadow-lg shadow-or-600/30"><i class="bi {{ $iconesEtapes[$etapeCle] }}"></i></span>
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
                                                        <span class="flex size-12 items-center justify-center rounded-2xl bg-marque-50 text-xl text-marque-700"><i class="bi {{ $icone }}"></i></span>
                                                        <span class="mt-3 font-titre text-lg text-marque-900">{{ $t("quand.$cle") }}</span>
                                                        <span class="text-sm text-slate-500">{{ $t("quand.{$cle}_texte") }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @if ($quand === 'date')
                                                <div class="mt-6 max-w-sm animate-monte">
                                                    <label for="p-date" class="mb-2 block text-sm font-medium text-marque-200">{{ __('vitrine.devis.date') }}</label>
                                                    <input id="p-date" type="date" wire:model.live="date" min="{{ today()->toDateString() }}" max="{{ today()->addYears(\App\Services\Vitrine\SiteVitrine::MAX_ANNEES)->toDateString() }}" class="v-champ" @error('date') aria-invalid="true" @enderror>
                                                </div>
                                                @if ($this->dateLibre === true)
                                                    <p class="mt-4 flex animate-monte items-center gap-2 text-sm font-medium text-emerald-300" role="status"><i class="bi bi-check-circle-fill"></i> {{ $t('quand.libre') }}</p>
                                                @elseif ($this->dateLibre === false)
                                                    <p class="mt-4 flex animate-monte items-center gap-2 text-sm font-medium text-amber-300" role="status"><i class="bi bi-exclamation-circle-fill"></i> {{ $t('quand.complet') }}</p>
                                                @endif
                                            @elseif ($quand === 'periode')
                                                <div class="mt-6 grid max-w-md animate-monte grid-cols-2 gap-3">
                                                    <div>
                                                        <label for="p-mois" class="mb-2 block text-sm font-medium text-marque-200">{{ $t('quand.mois') }}</label>
                                                        <select id="p-mois" wire:model="mois" class="v-champ" @error('mois') aria-invalid="true" @enderror>
                                                            <option value="">—</option>
                                                            @foreach ($nomsMois as $n => $nom)<option value="{{ $n }}">{{ $nom }}</option>@endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label for="p-annee" class="mb-2 block text-sm font-medium text-marque-200">{{ $t('quand.annee') }}</label>
                                                        <select id="p-annee" wire:model="annee" class="v-champ">
                                                            @foreach (range(today()->year, today()->year + \App\Services\Vitrine\SiteVitrine::MAX_ANNEES) as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                            @endif
                                            @foreach (['quand', 'date', 'mois', 'annee'] as $champ)
                                                @error($champ) <p class="mt-3 text-sm text-red-300"><i class="bi bi-exclamation-circle"></i> {{ $message }}</p> @break @enderror
                                            @endforeach
                                            @break

                                        @case ('lieu')
                                            <div class="grid gap-4 sm:grid-cols-3">
                                                @foreach (Programmer::ESPACES as $cle => $icone)
                                                    <label class="v-choix">
                                                        <input type="radio" wire:model.live="espace" value="{{ $cle }}" class="sr-only">
                                                        <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                        <span class="flex size-12 items-center justify-center rounded-2xl bg-marque-50 text-xl text-marque-700"><i class="bi {{ $icone }}"></i></span>
                                                        <span class="mt-3 font-titre text-lg text-marque-900">{{ $t("lieu.$cle") }}</span>
                                                        <span class="text-sm text-slate-500">{{ $t("lieu.{$cle}_texte") }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @error('espace') <p class="mt-3 text-sm text-red-300"><i class="bi bi-exclamation-circle"></i> {{ $message }}</p> @enderror
                                            @if ($espace !== '' && $salles->isNotEmpty())
                                                <h2 class="mt-12 animate-monte font-titre text-2xl">{{ $t('lieu.salle') }}</h2>
                                                <div class="mt-5 grid animate-monte gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                                    @foreach ($salles as $s)
                                                        <label class="v-choix !p-0 overflow-hidden" wire:key="salle-{{ $s->id_salle }}">
                                                            <input type="radio" wire:model.live="salle" value="{{ $s->id_salle }}" class="sr-only">
                                                            <span class="v-choix-coche z-10 bg-white"><i class="bi bi-check-lg"></i></span>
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
                                                        <span class="flex size-12 items-center justify-center rounded-full bg-or-50 text-xl text-or-600"><i class="bi bi-magic"></i></span>
                                                        <span class="mt-2 font-titre text-lg text-marque-900">{{ $t('lieu.salle_aucune') }}</span>
                                                    </label>
                                                </div>
                                            @endif
                                            @break

                                        @case ('moments')
                                            <p class="-mt-4 mb-6 text-marque-200">{{ $t('moments.aide') }}</p>
                                            <div class="grid gap-4 sm:grid-cols-2">
                                                @foreach (Programmer::MOMENTS as $cle => $icone)
                                                    <label class="v-choix flex-row items-center gap-4">
                                                        <input type="checkbox" wire:model.live="moments" value="{{ $cle }}" class="sr-only">
                                                        <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-marque-50 text-2xl text-marque-700"><i class="bi {{ $icone }}"></i></span>
                                                        <span class="pe-8">
                                                            <span class="block font-titre text-lg text-marque-900">{{ $t("moments.$cle") }}</span>
                                                            <span class="block text-sm text-slate-500">{{ $t("moments.{$cle}_texte") }}</span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @error('moments') <p class="mt-3 text-sm text-red-300"><i class="bi bi-exclamation-circle"></i> {{ $message }}</p> @enderror
                                            @break

                                        @case ('invites')
                                            <div x-data="{ n: $wire.entangle('invites') }" class="max-w-xl">
                                                <p class="-mt-4 text-marque-200">{{ $t('invites.aide') }}</p>
                                                <p class="mt-8 flex items-baseline gap-3"><span class="v-or font-titre text-7xl sm:text-8xl" dir="ltr" x-text="n">{{ $invites }}</span> <span class="text-lg text-marque-200">{{ $t('invites.unite') }}</span></p>
                                                <label for="p-invites" class="sr-only">{{ $t('invites.titre') }}</label>
                                                <input id="p-invites" type="range" min="20" max="1200" step="10" x-model.number="n" class="mt-8 w-full accent-or-500">
                                                <div class="mt-6 flex flex-wrap gap-2">
                                                    @foreach ([100, 200, 300, 500, 800] as $v)
                                                        <button type="button" @click="n = {{ $v }}" class="rounded-full border px-4 py-1.5 text-sm font-semibold transition" :class="n === {{ $v }} ? 'border-or-400 bg-or-500 text-marque-950' : 'border-white/20 text-white/80 hover:border-or-300'">{{ $v }}</button>
                                                    @endforeach
                                                    <input type="number" min="10" max="5000" x-model.number="n" aria-label="{{ $t('invites.titre') }}" class="w-28 rounded-full border border-white/20 bg-white/5 px-4 py-1.5 text-sm text-white focus:border-or-300 focus:outline-none" dir="ltr">
                                                </div>
                                            </div>
                                            @error('invites') <p class="mt-3 text-sm text-red-300"><i class="bi bi-exclamation-circle"></i> {{ $message }}</p> @enderror
                                            @break

                                        @case ('animation')
                                            <label class="v-choix max-w-xl flex-row items-center gap-4">
                                                <input type="checkbox" wire:model.live="troupe" class="sr-only">
                                                <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-marque-50 text-2xl text-marque-700"><i class="bi bi-music-note-list"></i></span>
                                                <span class="pe-8">
                                                    <span class="block font-titre text-lg text-marque-900">{{ $t('animation.troupe') }}</span>
                                                    <span class="block text-sm text-slate-500">{{ $t('animation.troupe_texte') }}</span>
                                                </span>
                                            </label>
                                            @if ($listeArtistes->isNotEmpty())
                                                <h2 class="mt-10 font-titre text-2xl">{{ $t('animation.artistes') }}</h2>
                                                <p class="mt-1 text-sm text-marque-200">{{ $t('animation.artistes_aide') }}</p>
                                                <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                                                    @foreach ($listeArtistes as $a)
                                                        <label class="v-choix items-center !p-4 text-center" wire:key="art-{{ $a->id_artiste }}">
                                                            <input type="checkbox" wire:model.live="artistes" value="{{ $a->id_artiste }}" class="sr-only">
                                                            <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                            <span class="size-20 overflow-hidden rounded-full ring-4 ring-or-100"><x-vitrine.image :src="$a->portrait" :alt="$a->nom()" /></span>
                                                            <span class="mt-2 font-titre text-base leading-tight text-marque-900">{{ $a->nom() }}</span>
                                                            @if ($style = $a->traduit('style', $langue))<span class="text-xs text-slate-500">{{ $style }}</span>@endif
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @endif
                                            @break

                                        @case ('extras')
                                            <div class="grid gap-4 sm:grid-cols-2">
                                                @foreach (['photographe' => 'bi-camera-reels-fill', 'limousine' => 'bi-car-front-fill'] as $cle => $icone)
                                                    <label class="v-choix flex-row items-center gap-4">
                                                        <input type="checkbox" wire:model.live="{{ $cle }}" class="sr-only">
                                                        <span class="v-choix-coche"><i class="bi bi-check-lg"></i></span>
                                                        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-marque-50 text-2xl text-marque-700"><i class="bi {{ $icone }}"></i></span>
                                                        <span class="pe-8">
                                                            <span class="block font-titre text-lg text-marque-900">{{ $t("extras.$cle") }}</span>
                                                            <span class="block text-sm text-slate-500">{{ $t("extras.{$cle}_texte") }}</span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            @if ($photographe && $packs->isNotEmpty())
                                                <fieldset class="mt-8 animate-monte">
                                                    <legend class="font-titre text-xl">{{ $t('extras.pack') }}</legend>
                                                    <div class="mt-4 flex flex-wrap gap-2">
                                                        @foreach ([['', $t('extras.pack_conseil')], ...$packs->map(fn ($p) => [(string) $p->id, $p->nom])] as [$valeur, $libelle])
                                                            <label class="cursor-pointer rounded-full border border-white/20 px-5 py-2 text-sm font-semibold text-white/85 transition select-none hover:border-or-300 has-checked:border-or-400 has-checked:bg-or-500 has-checked:text-marque-950 has-focus-visible:ring-4 has-focus-visible:ring-or-300/40">
                                                                <input type="radio" wire:model.live="pack" value="{{ $valeur }}" class="sr-only"> {{ $libelle }}
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </fieldset>
                                            @endif
                                            @break

                                        @case ('coordonnees')
                                            <p class="-mt-4 mb-6 text-marque-200">{{ $t('coordonnees.aide') }}</p>
                                            <div class="relative grid max-w-2xl gap-4 rounded-[2rem] bg-creme p-6 text-slate-700 sm:grid-cols-2 sm:p-8">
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
                                            <dl class="divide-y divide-white/10 overflow-hidden rounded-[2rem] border border-white/10 bg-white/[0.04] backdrop-blur">
                                                @foreach ($resume as $n => [$libelle, $valeur])
                                                    <div class="flex items-center gap-4 px-6 py-4">
                                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/10 text-or-300"><i class="bi {{ $iconesEtapes[Programmer::ETAPES[$n - 1]] }}"></i></span>
                                                        <div class="min-w-0 flex-1">
                                                            <dt class="text-xs font-semibold tracking-wider text-marque-300 uppercase rtl:tracking-normal">{{ $libelle }}</dt>
                                                            <dd class="mt-0.5 font-medium">{{ $valeur !== '' ? $valeur : $t('recap.aucun') }}</dd>
                                                        </div>
                                                        <button type="button" wire:click="allerA({{ $n }})" class="text-sm font-semibold text-or-300 hover:text-or-200">{{ $t('recap.modifier') }}</button>
                                                    </div>
                                                @endforeach
                                                <div class="flex items-center gap-4 px-6 py-4">
                                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/10 text-or-300"><i class="bi bi-person-heart"></i></span>
                                                    <div class="min-w-0 flex-1"><dt class="sr-only">{{ __('vitrine.devis.nom') }}</dt><dd class="font-medium">{{ $nom }} · <span dir="ltr">{{ $telephone }}</span></dd></div>
                                                    <button type="button" wire:click="allerA({{ $total }})" class="text-sm font-semibold text-or-300 hover:text-or-200">{{ $t('recap.modifier') }}</button>
                                                </div>
                                            </dl>
                                            @error('telephone') <p class="mt-3 text-sm text-red-300">{{ $message }}</p> @enderror
                                    @endswitch
                                </div>
                            </div>

                            {{-- Navigation --}}
                            <div class="mt-12 flex flex-wrap items-center justify-between gap-3 border-t border-white/10 pt-8">
                                <button type="button" wire:click="precedent" class="v-bouton-verre"><i class="bi bi-arrow-left rtl:rotate-180"></i> {{ $t('precedent') }}</button>
                                <button type="submit" class="v-bouton-or !px-9" wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="suivant,envoyer">{{ $etape > $total ? $t('recap.envoyer') : $t('suivant') }} <i class="bi {{ $etape > $total ? 'bi-send' : 'bi-arrow-right rtl:rotate-180' }}"></i></span>
                                    <span wire:loading wire:target="suivant,envoyer"><i class="bi bi-arrow-repeat inline-block animate-spin"></i></span>
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Votre projet, au fil des réponses --}}
                    <aside class="hidden lg:block">
                        <div class="sticky top-28 rounded-[2rem] border border-white/10 bg-white/[0.05] p-6 backdrop-blur">
                            <p class="v-surtitre !text-or-300">{{ $t('recap.titre') }}</p>
                            <ol class="mt-6 space-y-4">
                                @foreach (Programmer::ETAPES as $i => $cle)
                                    @php
                                        $n = $i + 1;
                                        $valeur = $resume[$n][1] ?? '';
                                        $fait = $n < $etape;
                                    @endphp
                                    <li class="flex gap-3 {{ $n === $etape ? 'text-white' : ($fait ? 'text-marque-100' : 'text-marque-400') }}">
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm transition duration-500 {{ $fait ? 'bg-or-500 text-marque-950' : ($n === $etape ? 'bg-white/15 ring-1 ring-or-300' : 'bg-white/5') }}">
                                            @if ($fait)<i class="bi bi-check-lg"></i>@else<i class="bi {{ $iconesEtapes[$cle] }}"></i>@endif
                                        </span>
                                        <span class="min-w-0 pt-1 text-sm">
                                            <span class="block font-semibold">{{ $t($titres[$cle]) }}</span>
                                            @if ($fait && $valeur !== '' && $cle !== 'coordonnees')<span class="mt-0.5 block truncate text-xs text-or-200">{{ $valeur }}</span>@endif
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
