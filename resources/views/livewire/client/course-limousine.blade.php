{{-- 🚘 Course de la limousine en direct, sur l'accueil de l'espace client (visible dès que le chauffeur a démarré) --}}
<section x-data="suiviCourseClient(@js($initial))" x-show="d.statut !== 'bientot'" @if ($initial['statut'] === 'bientot') x-cloak @endif
         aria-labelledby="titre-course-{{ $limoId }}" class="overflow-hidden rounded-3xl border border-trait bg-surface shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3 px-5 pt-5">
        <div class="min-w-0">
            <h2 id="titre-course-{{ $limoId }}" class="flex items-center gap-2 text-[11px] font-semibold tracking-[.2em] text-marque-700 uppercase">
                <span x-show="d.statut === 'en_route' || d.statut === 'arrive'" class="relative flex size-2">
                    <span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-500 opacity-70"></span>
                    <span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
                </span>
                {{ $titre ?? 'Votre limousine · en direct' }}
            </h2>
            <p class="mt-1 truncate text-sm text-slate-500"><i class="bi bi-car-front-fill"></i> {{ $voiture }}</p>
        </div>
        <p class="text-xs text-slate-400" x-show="d.demarre_a">Partie à <b x-text="d.demarre_a"></b></p>
    </div>

    {{-- Où en est la limousine --}}
    <div class="px-5 pt-3" aria-live="polite">
        <template x-if="d.statut === 'en_route'">
            <div>
                <p class="text-sm font-semibold text-slate-500">En route vers <b class="text-gray-900" x-text="d.point"></b> <span dir="rtl" lang="ar">· في الطريق</span></p>
                <p class="mt-1 text-3xl font-black text-marque-800" x-show="d.eta">Arrivée vers <span x-text="d.eta"></span></p>
                <p class="text-sm text-slate-600" x-show="d.dans !== null">dans <span x-text="dureeTexte(d.dans)"></span></p>
            </div>
        </template>
        <template x-if="d.statut === 'arrive'">
            <div>
                <p class="text-2xl font-black text-emerald-700"><i class="bi bi-geo-alt-fill"></i> La limousine est arrivée</p>
                <p class="text-sm text-slate-600">à <b x-text="d.point"></b> depuis <span x-text="d.sur_place"></span> <span dir="rtl" lang="ar">· وصلت</span></p>
            </div>
        </template>
        <template x-if="d.statut === 'termine'">
            <div>
                <p class="text-xl font-black text-gray-900"><i class="bi bi-flag-fill text-emerald-600"></i> Course terminée<span x-show="d.termine_a"> à <span x-text="d.termine_a"></span></span></p>
                <p class="text-sm text-slate-600">Belle fête ! <span dir="rtl" lang="ar">مبروك</span></p>
            </div>
        </template>
        {{-- avancement --}}
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-marque-50" role="progressbar" aria-label="Avancement de la course" x-bind:aria-valuenow="d.progression" aria-valuemin="0" aria-valuemax="100">
            <div class="h-2 rounded-full bg-gradient-to-r from-marque-700 to-[#C3A477] transition-all duration-700" x-bind:style="'width: ' + Math.max(4, d.progression) + '%'"></div>
        </div>
    </div>

    <div class="mt-4 grid md:grid-cols-[1fr_16rem]">
        <div wire:ignore x-ref="carte" class="relative isolate z-0 h-72 bg-gray-100 md:h-80" role="img" aria-label="Carte : position de la limousine"></div>

        {{-- Les points du trajet --}}
        <ol class="space-y-1 p-4 text-sm">
            <template x-for="(p, i) in d.points" :key="i">
                <li class="flex items-start gap-3 rounded-xl px-2 py-1.5" :class="p.statut === 'en_cours' || p.statut === 'sur_place' ? 'bg-marque-50' : ''">
                    <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                          :class="{ 'bg-emerald-600 text-white': p.statut === 'fait', 'bg-marque-800 text-white ring-4 ring-marque-200': p.statut === 'en_cours' || p.statut === 'sur_place', 'bg-gray-100 text-gray-500': p.statut === 'a_venir' }">
                        <i x-show="p.statut === 'fait'" class="bi bi-check-lg"></i>
                        <span x-show="p.statut !== 'fait'" x-text="p.type === 'arrivee' ? '★' : (p.type === 'retour' ? '↩' : i + 1)"></span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold" :class="p.statut === 'fait' ? 'text-gray-400 line-through' : 'text-gray-900'" x-text="p.nom"></span>
                        <span class="block text-xs text-slate-500">
                            <span x-show="p.statut === 'fait'">Fait</span>
                            <span x-show="p.statut === 'sur_place'" class="font-semibold text-emerald-700">Limousine sur place</span>
                            <span x-show="p.statut !== 'fait' && p.statut !== 'sur_place' && p.eta">Arrivée ≈ <b x-text="p.eta"></b></span>
                        </span>
                    </span>
                </li>
            </template>
        </ol>
    </div>
</section>
