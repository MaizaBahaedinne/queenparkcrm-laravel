{{-- 🛰 Suivi en direct de la limousine (boîtier GPS) --}}
<section class="qp-carte mt-6 overflow-hidden" wire:ignore.self x-data="suiviLimousine(@js($initial), {{ $secondes }})">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-qp-100 px-5 py-3">
        <h2 class="font-bold text-qp-900"><i class="bi bi-geo-alt-fill text-qp-600"></i> Suivi en direct</h2>
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <template x-if="d.en_cours">
                <span class="qp-badge bg-emerald-50 text-emerald-700"><span class="me-1 inline-block size-2 animate-pulse rounded-full bg-emerald-500"></span> Suivi en cours</span>
            </template>
            <template x-if="!d.en_cours">
                <span class="qp-badge bg-gray-100 text-gray-600" x-text="'Suivi du ' + d.debut + ' au ' + d.fin"></span>
            </template>
        </div>
    </div>

    @if (! $initial['actif'])
        <p class="px-5 py-6 text-sm text-gray-500">Le boîtier GPS n'est pas configuré (lien de partage à mettre dans <code>QP_GPS_PARTAGE</code> du fichier .env).</p>
    @else
        <div class="grid lg:grid-cols-3">
            {{-- isolate : les calques de Leaflet (z-index 400 à 1000) restent sous le menu et les fenêtres de la page --}}
            <div class="relative isolate z-0 lg:col-span-2">
                <div x-ref="carte" class="h-80 w-full bg-qp-50 sm:h-[28rem]" wire:ignore></div>
                <button type="button" x-on:click="recentrer()" class="absolute right-3 bottom-3 z-[1000] rounded-lg bg-white px-3 py-1.5 text-sm font-semibold text-qp-800 shadow" title="Recentrer sur la limousine">
                    <i class="bi bi-crosshair"></i> Limousine
                </button>
            </div>
            <div class="space-y-4 p-5 text-sm">
                {{-- État de la voiture --}}
                <div>
                    <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Limousine</p>
                    <template x-if="!d.position && d.phase === 'apres'">
                        <p class="mt-1 font-semibold text-gray-600"><i class="bi bi-flag"></i> Trajet terminé · <span x-text="d.trace.length ? 'parcours enregistré sur la carte' : 'aucune position enregistrée pendant ce trajet'"></span></p>
                    </template>
                    <template x-if="!d.position && d.phase !== 'apres'">
                        <div class="mt-1">
                            <p class="font-semibold text-amber-700"><i class="bi bi-exclamation-triangle"></i> Le boîtier GPS ne répond pas</p>
                            <p x-show="d.erreur" class="text-xs text-gray-500" x-text="'Raison : ' + d.erreur"></p>
                        </div>
                    </template>
                    <template x-if="d.position && d.hors_ligne">
                        <p class="mt-1 font-semibold text-amber-700"><i class="bi bi-wifi-off"></i> Pas de nouvelle position depuis <span x-text="d.position.heure"></span> (moteur coupé ou hors réseau)</p>
                    </template>
                    <template x-if="d.position && !d.hors_ligne && d.en_route">
                        <p class="mt-1 text-lg font-bold text-emerald-700"><i class="bi bi-speedometer2"></i> En route · <span x-text="d.position.vitesse"></span> km/h</p>
                    </template>
                    <template x-if="d.position && !d.hors_ligne && !d.en_route">
                        <p class="mt-1 text-lg font-bold text-qp-800"><i class="bi bi-p-circle"></i> À l'arrêt</p>
                    </template>
                    <p x-show="d.position" class="text-xs text-gray-500">Position de <span x-text="d.position?.heure"></span> · <span x-text="d.position?.il_y_a"></span></p>
                </div>

                {{-- Prochain point --}}
                <template x-if="d.vers">
                    <div class="rounded-xl border p-3" :class="d.vers.sur_place ? 'border-emerald-200 bg-emerald-50' : 'border-qp-100 bg-qp-50'">
                        <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase" x-text="d.vers.sur_place ? 'Sur place' : 'En route vers'"></p>
                        <p class="font-bold text-gray-900" x-text="d.vers.nom"></p>
                        <p x-show="!d.vers.sur_place" class="mt-1 text-qp-800">
                            <b x-text="'~' + d.vers.minutes + ' min'"></b> · <span x-text="String(d.vers.km).replace('.', ',') + ' km'"></span> · arrivée vers <b x-text="d.vers.arrivee_vers.replace(':', 'h')"></b>
                        </p>
                    </div>
                </template>
                <p x-show="d.termine" class="rounded-xl bg-emerald-50 p-3 font-semibold text-emerald-700"><i class="bi bi-flag-fill"></i> Tous les points du trajet sont atteints.</p>

                {{-- Avancement --}}
                <div>
                    <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Avancement · départ prévu <span x-text="d.depart"></span></p>
                    <ol class="mt-2 space-y-2">
                        <template x-for="(p, i) in d.points" :key="i">
                            <li class="flex items-start gap-2">
                                <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                    :class="p.atteint_a ? 'bg-emerald-600 text-white' : (d.vers && d.vers.nom === p.nom ? 'bg-qp-700 text-white' : 'bg-gray-200 text-gray-600')">
                                    <i x-show="p.atteint_a" class="bi bi-check-lg"></i><span x-show="!p.atteint_a" x-text="i + 1"></span>
                                </span>
                                <span class="min-w-0">
                                    <span class="block" :class="p.atteint_a ? 'text-gray-500' : 'font-semibold text-gray-900'" x-text="p.nom"></span>
                                    <span x-show="p.rayon > 0" class="block text-xs text-amber-700"><i class="bi bi-bullseye"></i> Zone approximative : <span x-text="p.zone"></span></span>
                                    <span x-show="p.atteint_a" class="block text-xs text-emerald-700" x-text="'Atteint à ' + p.atteint_a"></span>
                                </span>
                            </li>
                        </template>
                    </ol>
                    <p x-show="d.points.length === 0" class="mt-1 text-gray-500">Aucun point du trajet n'est placé sur la carte : seule la position de la voiture est suivie.</p>
                </div>
            </div>
        </div>
    @endif
</section>
