@php
    $heure = fn (?string $h) => $h && substr($h, 0, 5) !== '00:00' ? substr($h, 0, 5) : null;
    $premier = collect($initial['points'])->firstWhere('type', 'prise_en_charge') ?? ($initial['points'][0] ?? null);
    $initiales = collect(preg_split('/[\s&]+/u', $couple))->filter()->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->take(2)->implode('');
    $bouton = 'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3 font-bold transition disabled:opacity-50';
@endphp
<div x-data="courseChauffeur(@js($initial))" x-on:keydown.escape.window="ouvert && fermer()">

    {{-- Carte « Course du jour » dans la page --}}
    <article class="relative overflow-hidden rounded-2xl bg-[#211527] text-white shadow-lg">
        <div class="pointer-events-none absolute -top-20 -right-16 size-56 rounded-full bg-[#4B1F5C]/60"></div>
        <div class="relative p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="inline-flex items-center gap-1.5 rounded-full bg-[#C3A477]/20 px-3 py-1 text-xs font-bold tracking-wide text-[#E8D5B0] uppercase">
                        <i class="bi bi-car-front-fill"></i> {{ $r->date_reservation->isToday() ? __('Course du jour') : __('Course d\'hier (retour)') }}
                    </p>
                    <p class="mt-3 text-3xl font-black tracking-tight">{{ $heure($r->heure_debut) ?? __('Heure à définir') }}</p>
                    <p class="mt-1 text-lg font-bold"><i class="bi bi-suit-heart-fill me-1 text-rose-400"></i> {{ $couple }}</p>
                    <p class="text-sm text-white/60">{{ $trajet->voiture }}</p>
                </div>
                <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold"
                      x-bind:class="{ 'bg-white/10 text-white/80': d.etape === 'preparation', 'bg-emerald-400 text-emerald-950': d.etape === 'en_route', 'bg-white/20 text-white': d.etape === 'termine' }"
                      x-text="{ preparation: @js(__('À préparer')), en_route: @js(__('En cours')), termine: @js(__('Terminée')) }[d.etape]"></span>
            </div>

            @if ($premier)
                <div class="mt-4 flex items-start gap-3 rounded-xl bg-white/5 p-3 ring-1 ring-white/10">
                    <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-[#C3A477] text-sm font-black text-[#211527]">1</span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-white/50 uppercase">{{ __('Prise en charge') }}</p>
                        <p class="font-bold break-words">{{ $premier['nom'] }}</p>
                        @if ($premier['libelle'])<p class="text-sm text-white/60">{{ $premier['libelle'] }}</p>@endif
                        @if ($premier['approx'])<p class="text-xs font-semibold text-amber-300"><i class="bi bi-bullseye"></i> {{ __('Pas de point précis · zone : :zone', ['zone' => $premier['zone']]) }}</p>@endif
                    </div>
                </div>
            @endif

            <div class="mt-4 grid grid-cols-[auto_1fr] gap-2">
                @if ($lienTel)
                    <a href="{{ $lienTel }}" class="{{ $bouton }} bg-white/10 text-white hover:bg-white/20" aria-label="{{ __('Appeler le client') }}"><i class="bi bi-telephone-fill"></i></a>
                @endif
                <button type="button" x-on:click="ouvrir()" class="{{ $bouton }} bg-[#C3A477] text-[#211527] hover:bg-[#d4b98c] @unless ($lienTel) col-span-2 @endunless">
                    <i class="bi bi-map-fill"></i>
                    <span x-text="d.etape === 'en_route' ? @js(__('Reprendre la navigation')) : (d.etape === 'termine' ? @js(__('Voir la course')) : @js(__('Ouvrir la course')))"></span>
                </button>
            </div>
        </div>
    </article>

    {{-- Écran de la course (plein écran, comme Uber / Bolt) --}}
    <div x-show="ouvert" x-cloak x-bind:class="ouvert && 'qp-course-ouverte'" class="fixed inset-0 z-[60] bg-[#211527]" role="dialog" aria-modal="true" aria-label="{{ __('Course en cours') }}">
        <div wire:ignore x-ref="carte" dir="ltr" class="absolute inset-0 z-0"></div>

        {{-- Barre du haut --}}
        <div x-ref="haut" class="pointer-events-none absolute inset-x-0 top-0 z-10 space-y-2 p-3" style="padding-top: max(.75rem, env(safe-area-inset-top))">
            <div class="pointer-events-auto flex items-center gap-2">
                <button type="button" x-on:click="fermer()" class="flex size-11 items-center justify-center rounded-full bg-white text-xl text-gray-900 shadow-lg" aria-label="{{ __('Fermer la carte') }}"><i class="bi bi-arrow-left rtl:-scale-x-100"></i></button>
                <div class="min-w-0 flex-1 rounded-full bg-white px-4 py-2 shadow-lg">
                    <p class="truncate text-sm font-bold text-gray-900">{{ $couple }}</p>
                    <p class="truncate text-xs text-gray-500">{{ $heure($r->heure_debut) ?? '' }} · {{ $trajet->voiture }}</p>
                </div>
                <span class="rounded-full px-3 py-2 text-xs font-bold shadow-lg"
                      x-bind:class="{ 'bg-emerald-500 text-white': gps === 'ok', 'bg-amber-400 text-amber-950': gps === 'attente', 'bg-red-600 text-white': gps === 'refuse' || gps === 'indisponible' }">
                    <i class="bi bi-broadcast"></i> <span x-text="{ ok: 'GPS', attente: 'GPS…', refuse: @js(__('GPS refusé')), indisponible: @js(__('Sans GPS')) }[gps]"></span>
                </span>
            </div>

            {{-- Prochaine manœuvre --}}
            <template x-if="d.etape === 'en_route' && !d.sur_place && instruction">
                <div class="pointer-events-auto overflow-hidden rounded-2xl bg-[#4B1F5C] text-white shadow-xl">
                    <div class="flex items-center gap-3 p-3">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-white/15 text-2xl"><i class="bi" x-bind:class="instruction.icone"></i></span>
                        <div class="min-w-0">
                            <p class="text-2xl leading-none font-black" x-text="instruction.distance"></p>
                            <p class="mt-1 text-sm leading-snug font-semibold" x-text="instruction.texte"></p>
                        </div>
                    </div>
                    <p x-show="puis" class="bg-black/20 px-4 py-1.5 text-xs text-white/80">{{ __('Puis :') }} <span x-text="puis?.texte"></span></p>
                </div>
            </template>
            <p x-show="gps === 'refuse'" class="pointer-events-auto rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-lg">
                {{ __('Localisation refusée : autorisez-la pour ce site dans les réglages du navigateur pour voir votre position et l\'itinéraire.') }}
            </p>
        </div>

        {{-- Boutons de la carte --}}
        <div class="absolute right-3 z-10 flex flex-col gap-2 transition-[bottom] duration-200" x-bind:style="'bottom: ' + (hauteurPanneau + 12) + 'px'">
            <button type="button" x-on:click="toutVoir()" class="flex size-11 items-center justify-center rounded-full bg-white text-lg text-gray-800 shadow-lg" title="{{ __('Voir tout le trajet') }}" aria-label="{{ __('Voir tout le trajet') }}"><i class="bi bi-arrows-fullscreen"></i></button>
            <button type="button" x-on:click="recentrer()" class="flex size-11 items-center justify-center rounded-full bg-white text-lg shadow-lg" x-bind:class="suivre ? 'text-[#4B1F5C]' : 'text-gray-500'" title="{{ __('Me suivre') }}" aria-label="{{ __('Me suivre') }}"><i class="bi bi-cursor-fill"></i></button>
        </div>

        {{-- Panneau du bas --}}
        <section x-ref="panneau" class="absolute inset-x-0 bottom-0 z-10 overflow-y-auto rounded-t-3xl bg-white text-gray-900 shadow-[0_-8px_30px_rgba(0,0,0,.25)]"
                 x-bind:class="grand ? 'max-h-[75vh]' : 'max-h-[38vh]'" style="padding-bottom: max(.75rem, env(safe-area-inset-bottom))"
                 x-on:touchstart.passive="debutGlisse($event)" x-on:touchend.passive="finGlisse($event)">
            <button type="button" x-on:click="agrandir(!grand)" class="sticky top-0 z-10 flex w-full flex-col items-center bg-white pt-2 pb-1" x-bind:aria-label="grand ? @js(__('Réduire le panneau')) : @js(__('Agrandir le panneau'))" x-bind:aria-expanded="grand">
                <span class="h-1.5 w-12 rounded-full bg-gray-300"></span>
            </button>
            <div class="px-4 pb-1" x-bind:class="grand ? 'space-y-4' : 'space-y-2'">
                <p x-show="message" x-cloak x-transition class="rounded-xl bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-800" role="status" x-text="message"></p>

                {{-- ▸ Préparation --}}
                <template x-if="d.etape === 'preparation'">
                    <div x-bind:class="grand ? 'space-y-3' : 'space-y-2'">
                        <h2 x-show="grand" class="text-xl font-black">{{ __('Avant de partir') }}</h2>
                        <div class="rounded-2xl border border-gray-200 p-3">
                            <div class="flex items-center gap-3">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-black" x-bind:class="d.confirme_a ? 'bg-emerald-500 text-white' : 'bg-[#4B1F5C] text-white'">
                                    <i class="bi" x-bind:class="d.confirme_a ? 'bi-check-lg' : 'bi-telephone-fill'"></i></span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold">{{ __('Appelez le client') }}</p>
                                    <p class="text-sm text-gray-500" x-text="d.confirme_a ? @js(__('Point de prise en charge vérifié à :heure')).replace(':heure', d.confirme_a) : @js(__('Vérifiez avec lui le point de prise en charge.'))"></p>
                                </div>
                            </div>
                            <div class="mt-3 grid grid-cols-2 gap-2" x-show="!d.confirme_a">
                                @if ($lienTel)
                                    <a href="{{ $lienTel }}" class="{{ $bouton }} bg-gray-100 text-gray-900 hover:bg-gray-200"><i class="bi bi-telephone-fill"></i> {{ __('Appeler') }}</a>
                                @else
                                    <span class="{{ $bouton }} bg-gray-50 text-sm text-gray-400">{{ __('Pas de numéro') }}</span>
                                @endif
                                <button type="button" x-on:click="faire('confirmer')" x-bind:disabled="envoi" class="{{ $bouton }} bg-[#4B1F5C] text-white hover:bg-[#3a1748]"><i class="bi bi-check2-circle"></i> {{ __('C\'est vérifié') }}</button>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- ▸ En route vers le point --}}
                <template x-if="d.etape === 'en_route' && !d.sur_place && point">
                    <div>
                        <p class="text-xs font-bold tracking-wide text-gray-500 uppercase" x-text="point.type === 'prise_en_charge' ? @js(__('Vers la prise en charge')) : (point.type === 'arrivee' ? @js(__('Vers la fête')) : (point.type === 'retour' ? @js(__('Retour des mariés')) : @js(__('Vers l\'étape :numero')).replace(':numero', d.courant + 1)))"></p>
                        <p class="mt-0.5 text-xl leading-tight font-black break-words" x-text="point.nom"></p>
                        <p class="text-sm text-gray-500" x-show="grand && point.libelle" x-text="point.libelle"></p>
                        <div class="flex items-end gap-3" x-bind:class="grand ? 'mt-3' : 'mt-1'" x-show="point.eta">
                            <p class="leading-none font-black text-[#4B1F5C]" x-bind:class="grand ? 'text-4xl' : 'text-3xl'" x-text="point.eta"></p>
                            <p class="pb-0.5 text-sm font-semibold text-gray-600">{{ __('dans') }} <span x-text="dureeTexte(point.dans)"></span> · <span x-text="String(point.km).replace('.', ',')"></span> {{ __('km') }}</p>
                        </div>
                        <p x-show="!grand && (point.lat === null || point.approx || sansTrace)" class="mt-1 truncate text-xs font-semibold text-amber-800">
                            <i class="bi bi-info-circle-fill"></i> <span x-text="point.lat === null ? @js(__('Point sans localisation')) : (point.approx ? @js(__('Zone approximative :')) + ' ' + point.zone : @js(__('Itinéraire en attente du GPS')))"></span>
                            · <button type="button" class="underline" x-on:click="agrandir(true)">{{ __('détails') }}</button></p>
                        <p x-show="grand && point.lat === null" class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-900"><i class="bi bi-exclamation-triangle-fill"></i> {{ __('Ce point n\'a pas de localisation : appelez le client, ou demandez-lui de partager sa position.') }}</p>
                        <p x-show="grand && point.approx" class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-900"><i class="bi bi-bullseye"></i> {{ __('Pas de point précis : itinéraire vers la zone') }} <span x-text="point.zone"></span>. {{ __('Appelez le client ou demandez-lui sa position pour l\'adresse exacte.') }}</p>
                        <p x-show="grand && sansTrace" class="mt-3 rounded-xl bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-700">
                            <i class="bi bi-hourglass-split"></i>
                            <span x-text="gps === 'refuse' ? @js(__('Localisation refusée : sans votre position, pas d\'itinéraire. Autorisez-la, ou utilisez Google Maps / Waze.'))
                                : (gps === 'indisponible' ? @js(__('Position GPS introuvable : pas d\'itinéraire. Utilisez Google Maps / Waze ci-dessous.'))
                                : @js(__('Calcul de l\'itinéraire… (en attente de votre position GPS)')))"></span></p>
                        <p x-show="grand && d.estime" class="mt-2 text-xs text-gray-500"><i class="bi bi-info-circle"></i> {{ __('Temps estimé à vol d\'oiseau : itinéraire indisponible pour le moment.') }}</p>
                        <div class="flex gap-2" x-bind:class="grand ? 'mt-4' : 'mt-2'">
                            <button type="button" x-on:click="faire('arrive')" x-bind:disabled="envoi"
                                    class="{{ $bouton }} flex-1 py-3 text-lg" x-bind:class="d.proche ? 'bg-[#C3A477] text-[#211527] ring-4 ring-[#C3A477]/40' : 'bg-[#4B1F5C] text-white'">
                                <i class="bi bi-geo-alt-fill"></i> {{ __('Je suis arrivé') }}</button>
                            <template x-if="point.lat !== null">
                                <div class="flex gap-2">
                                    <button type="button" x-on:click="navigation('google')" class="{{ $bouton }} bg-gray-100 px-3.5 text-lg text-gray-800" title="{{ __('Ouvrir dans Google Maps') }}" aria-label="{{ __('Ouvrir dans Google Maps') }}"><i class="bi bi-google"></i></button>
                                    <button type="button" x-on:click="navigation('waze')" class="{{ $bouton }} bg-gray-100 px-3.5 text-lg text-gray-800" title="{{ __('Ouvrir dans Waze') }}" aria-label="{{ __('Ouvrir dans Waze') }}"><i class="bi bi-sign-turn-right-fill"></i></button>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- ▸ Sur place : attente du client --}}
                <template x-if="d.etape === 'en_route' && d.sur_place && point">
                    <div>
                        <p class="text-xs font-bold tracking-wide text-emerald-700 uppercase"><i class="bi bi-geo-alt-fill"></i> {{ __('Sur place depuis') }} <span x-text="d.sur_place"></span></p>
                        <p class="mt-0.5 text-xl leading-tight font-black break-words" x-text="point.nom"></p>
                        <p class="mt-1 text-3xl font-black text-[#4B1F5C]"><span x-text="d.attente_minutes"></span> {{ __('min') }} <span class="text-base font-semibold text-gray-500">{{ __('d\'attente') }}</span></p>
                        <button type="button" x-on:click="faire('repartir')" x-bind:disabled="envoi" class="{{ $bouton }} w-full bg-[#4B1F5C] py-3 text-lg text-white" x-bind:class="grand ? 'mt-4' : 'mt-2'">
                            <i class="bi" x-bind:class="dernier ? 'bi-flag-fill' : 'bi-play-fill'"></i>
                            <span x-text="dernier ? @js(__('Terminer la course')) : (point.type === 'arrivee' ? @js(__('Mariés déposés, continuer')) : @js(__('Client à bord, repartir')))"></span></button>
                    </div>
                </template>

                {{-- ▸ Terminée --}}
                <template x-if="d.etape === 'termine'">
                    <div class="py-2 text-center">
                        <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-emerald-100 text-3xl text-emerald-700"><i class="bi bi-check-lg"></i></span>
                        <p class="mt-2 text-xl font-black">{{ __('Course terminée') }}</p>
                        <p class="text-sm text-gray-500" x-show="d.termine_a">{{ __('à') }} <span x-text="d.termine_a"></span></p>
                    </div>
                </template>

                {{-- Client en direct (réduit : une ligne seulement s'il partage sa position) --}}
                <button type="button" x-show="!grand && d.client && d.etape !== 'termine'" x-on:click="agrandir(true)"
                        class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-start text-sm font-semibold"
                        x-bind:class="d.ecart && !d.ecart.bon_endroit ? 'bg-amber-50 text-amber-900' : 'bg-blue-50 text-blue-800'">
                    <span class="inline-block size-2 shrink-0 animate-pulse rounded-full bg-blue-600"></span>
                    <span class="min-w-0 flex-1 truncate" x-text="@js(__('Client en direct')) + (d.ecart ? ' · ' + (d.ecart.bon_endroit ? @js(__('au point ✓')) : @js(__('à :distance du point')).replace(':distance', distanceTexte(d.ecart.metres))) : '')"></span>
                    <i class="bi bi-chevron-up"></i>
                </button>
                <div x-show="grand && d.etape !== 'termine'" class="rounded-2xl border p-3" x-bind:class="d.client ? (d.ecart && !d.ecart.bon_endroit ? 'border-amber-300 bg-amber-50' : 'border-blue-200 bg-blue-50') : 'border-gray-200'">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#211527] text-sm font-black text-[#E8D5B0]">{{ $initiales ?: '?' }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold">{{ $couple }}</p>
                            <p class="text-sm" x-show="d.client">
                                <span class="inline-block size-2 animate-pulse rounded-full bg-blue-600"></span>
                                <span class="font-semibold text-blue-800">{{ __('Position en direct') }}</span>
                                <template x-if="d.ecart">
                                    <span x-bind:class="d.ecart.bon_endroit ? 'text-emerald-700' : 'text-amber-800'"
                                          x-text="'· ' + (d.ecart.bon_endroit ? @js(__('au point ✓')) + ' (' + distanceTexte(d.ecart.metres) + ')' : @js(__('à :distance du point')).replace(':distance', distanceTexte(d.ecart.metres)))"></span>
                                </template>
                            </p>
                            <p class="text-sm text-gray-500" x-show="!d.client" x-text="d.partage ? @js(__('Lien envoyé · en attente de sa position')) : @js(__('Ne partage pas sa position'))"></p>
                        </div>
                        @if ($lienTel)
                            <a href="{{ $lienTel }}" class="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white" aria-label="{{ __('Appeler le client') }}"><i class="bi bi-telephone-fill"></i></a>
                        @endif
                    </div>
                    <p x-show="d.client && d.ecart && !d.ecart.bon_endroit" class="mt-2 text-sm font-semibold text-amber-900">
                        <i class="bi bi-exclamation-triangle-fill"></i> {{ __('Le client n\'est pas au point prévu : appelez-le pour vérifier l\'adresse.') }}</p>
                    <button type="button" x-show="d.client && point && (point.cible === 'etape' || point.cible === 'retour') && (point.lat === null || point.approx || (d.ecart && !d.ecart.bon_endroit))"
                            x-on:click="utiliserPositionClient()" class="{{ $bouton }} mt-2 w-full bg-blue-600 py-2.5 text-sm text-white"><i class="bi bi-pin-map-fill"></i> {{ __('Utiliser sa position comme point') }}</button>
                    <div x-show="!d.client" class="mt-3 grid grid-cols-[1fr_auto_auto] gap-2">
                        <button type="button" x-on:click="envoyerLien('whatsapp')" class="{{ $bouton }} bg-[#25D366] py-2.5 text-sm text-white"><i class="bi bi-whatsapp"></i> {{ __('Demander sa position') }}</button>
                        @if ($telephone)
                            <button type="button" x-on:click="envoyerLien('sms')" class="{{ $bouton }} bg-gray-100 px-3 py-2.5 text-sm text-gray-800" aria-label="{{ __('Envoyer le lien par SMS') }}"><i class="bi bi-chat-dots-fill"></i></button>
                        @endif
                        <button type="button" x-on:click="copierLien()" class="{{ $bouton }} bg-gray-100 px-3 py-2.5 text-sm text-gray-800" aria-label="{{ __('Copier le lien') }}"><i class="bi bi-link-45deg"></i></button>
                    </div>
                </div>

                {{-- Démarrer --}}
                <template x-if="d.etape === 'preparation'">
                    <div>
                        <button type="button" x-on:click="faire('demarrer')" x-bind:disabled="envoi || !d.confirme_a" class="{{ $bouton }} w-full bg-[#4B1F5C] py-3 text-lg text-white">
                            <i class="bi bi-play-fill"></i> {{ __('Démarrer la course') }}</button>
                        <p x-show="grand && !d.confirme_a" class="mt-1 text-center text-xs text-gray-500">{{ __('Appelez d\'abord le client pour vérifier le point de prise en charge.') }}</p>
                    </div>
                </template>

                <button type="button" x-show="!grand" x-on:click="agrandir(true)" class="flex w-full items-center justify-center gap-1 pt-1 text-sm font-semibold text-[#4B1F5C]">
                    <i class="bi bi-chevron-up"></i> <span x-text="d.etape === 'termine' ? @js(__('Étapes et options')) : @js(__('Étapes, client et options'))"></span>
                </button>

                {{-- Étapes de la course, avec l'heure d'arrivée estimée --}}
                <div x-show="grand">
                    <h3 class="mb-2 text-sm font-bold tracking-wide text-gray-500 uppercase">{{ __('Étapes de la course') }}</h3>
                    <ol class="relative space-y-0">
                        <template x-for="(p, i) in d.points" :key="i">
                            <li class="relative flex gap-3 pb-4 last:pb-0">
                                <span x-show="i < d.points.length - 1" class="absolute top-8 bottom-0 start-[15px] w-0.5" x-bind:class="p.statut === 'fait' ? 'bg-emerald-400' : 'bg-gray-200'"></span>
                                <span class="relative flex size-8 shrink-0 items-center justify-center rounded-full text-xs font-black"
                                      x-bind:class="{ 'bg-emerald-500 text-white': p.statut === 'fait', 'bg-[#4B1F5C] text-white ring-4 ring-[#C3A477]/50': p.statut === 'en_cours' || p.statut === 'sur_place', 'bg-gray-100 text-gray-600': p.statut === 'a_venir' }"
                                      x-text="p.statut === 'fait' ? '✓' : (p.type === 'arrivee' ? '★' : (p.type === 'retour' ? '↩' : i + 1))"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="font-bold break-words" x-bind:class="p.statut === 'fait' && 'text-gray-400 line-through'" x-text="p.nom"></p>
                                        <p class="shrink-0 text-end text-sm font-black text-[#4B1F5C]" x-show="p.eta && p.statut !== 'fait'" x-text="p.eta"></p>
                                    </div>
                                    <p class="text-xs text-gray-500" x-show="p.libelle" x-text="p.libelle"></p>
                                    <p class="text-xs font-semibold" x-show="p.statut !== 'fait'"
                                       x-bind:class="p.lat === null ? 'text-amber-700' : 'text-gray-500'"
                                       x-text="p.statut === 'sur_place' ? @js(__('Sur place')) : (p.dans !== null ? @js(__('dans')) + ' ' + dureeTexte(p.dans) + (p.type !== 'arrivee' && p.type !== 'retour' ? ' · ' + @js(__(':minutes min d\'arrêt prévues', ['minutes' => (int) config('queenpark.limousine.itineraire.arret_minutes')])) : '') : (p.lat === null ? @js(__('Localisation inconnue')) : ''))"></p>
                                    <p class="text-xs font-semibold text-amber-700" x-show="p.approx && p.statut !== 'fait'"><i class="bi bi-bullseye"></i> {{ __('Zone approximative :') }} <span x-text="p.zone"></span></p>
                                </div>
                            </li>
                        </template>
                    </ol>
                </div>

                <div x-show="grand" class="flex justify-center gap-4 border-t border-gray-100 pt-3 text-sm">
                    <button type="button" x-show="d.etape === 'en_route'" x-on:click="faire('terminer')" class="font-semibold text-red-600 hover:underline">{{ __('Terminer la course') }}</button>
                    <button type="button" x-show="d.etape !== 'preparation'" x-on:click="faire('reprendre')" class="font-semibold text-gray-500 hover:underline">{{ __('Remettre au début') }}</button>
                </div>
            </div>
        </section>
    </div>
</div>
