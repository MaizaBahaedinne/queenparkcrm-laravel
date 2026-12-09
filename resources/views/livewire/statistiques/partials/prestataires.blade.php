@php
    $services = [
        'troupe' => ['Troupe musicale', 'bi-music-note-beamed', 'border-pink-500', 'text-pink-700'],
        'limousine' => ['Limousine', 'bi-car-front-fill', 'border-sky-500', 'text-sky-700'],
        'photographe' => ['Photographe', 'bi-camera-fill', 'border-slate-500', 'text-slate-700'],
        'prestation' => ['Prestation', 'bi-stars', 'border-amber-500', 'text-amber-700'],
    ];
    $listes = [
        'prestation' => ['Par artiste (prestation)', 'bi-mic-fill', '#f59e0b'],
        'chanteurs' => ['Par chanteur (troupe)', 'bi-music-note', '#ec4899'],
        'photographe' => ['Par pack (photographe)', 'bi-camera-fill', '#64748b'],
        'limousine' => ['Par voiture (limousine)', 'bi-car-front-fill', '#0ea5e9'],
        'troupe' => ['Par troupe', 'bi-music-note-beamed', '#db2777'],
    ];
    $th = 'px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500';
@endphp
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($services as $cle => [$nom, $icone, $bord, $couleur])
            @php $s = $d['compteurs'][$cle] ?? ['total' => 0, 'realises' => 0, 'a_venir' => 0, 'annules' => 0]; @endphp
            <x-qp.stat.tuile :titre="$nom" :icone="$icone" :valeur="$s['total']" :bord="$bord" :couleur="$couleur"
                :sous="$s['realises'].' réalisé'.($s['realises'] > 1 ? 's' : '').' · '.$s['a_venir'].' à venir'">
                @if ($s['annules'])
                    <p class="mt-2 inline-block rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700">{{ $s['annules'] }} annulé{{ $s['annules'] > 1 ? 's' : '' }} — non compté{{ $s['annules'] > 1 ? 's' : '' }}</p>
                @endif
            </x-qp.stat.tuile>
        @endforeach
    </div>

    {{-- 📈 Graphiques : les mêmes compteurs que les cartes ci-dessus --}}
    @if ($d['total'] > 0)
        @php
            $teintes = ['troupe' => '#ec4899', 'limousine' => '#0ea5e9', 'photographe' => '#64748b', 'prestation' => '#f59e0b'];
            $cpt = fn ($cle, $k) => (int) ($d['compteurs'][$cle][$k] ?? 0);
            $gServices = ['type' => 'doughnut', 'labels' => array_column($services, 0),
                'series' => [['data' => array_map(fn ($cle) => $cpt($cle, 'total'), array_keys($services)), 'couleurs' => array_values($teintes)]],
                'centre' => ['valeur' => (string) $d['total'], 'libelle' => 'événements']];
            $gEtat = ['type' => 'bar', 'horizontal' => true, 'empile' => true, 'labels' => array_column($services, 0), 'series' => [
                ['label' => 'Réalisés', 'data' => array_map(fn ($cle) => $cpt($cle, 'realises'), array_keys($services)), 'couleur' => '#10b981', 'pile' => 'e'],
                ['label' => 'À venir', 'data' => array_map(fn ($cle) => $cpt($cle, 'a_venir'), array_keys($services)), 'couleur' => '#8b5cf6', 'pile' => 'e'],
                ['label' => 'Annulés (non comptés)', 'data' => array_map(fn ($cle) => $cpt($cle, 'annules'), array_keys($services)), 'couleur' => '#f43f5e', 'pile' => 'x'],
            ]];
        @endphp
        <div class="grid gap-6 xl:grid-cols-3">
            <x-qp.graphique id="services" :spec="$gServices" titre="Événements par service" icone="bi-pie-chart-fill" />
            <x-qp.graphique id="etat" :spec="$gEtat" titre="Réalisés, à venir et annulés" icone="bi-bar-chart-steps" teinte="bg-emerald-50 text-emerald-700" class="xl:col-span-2" />
        </div>
    @endif

    {{-- Détail par nom : un onglet par liste (à l'impression, toutes les listes l'une après l'autre) --}}
    <div x-data="{ liste: $persist('prestation').as('qp-stats-liste') }" x-init="if (! @js(array_keys($listes)).includes(liste)) liste = 'prestation'">
        <div class="qp-defilement mb-5 flex gap-1 overflow-x-auto rounded-xl bg-surface p-1.5 shadow-douce print:hidden" role="tablist" aria-label="Détail par nom">
            @foreach ($listes as $cle => [$titre, $icone, $couleur])
                <button type="button" role="tab" id="onglet-{{ $cle }}" aria-controls="liste-{{ $cle }}" :aria-selected="liste === '{{ $cle }}'" @click="liste = '{{ $cle }}'"
                    class="flex shrink-0 items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition duration-200"
                    :class="liste === '{{ $cle }}' ? 'bg-marque-800 text-white shadow-lg shadow-marque-800/25' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'">
                    <i class="bi {{ $icone }}" :style="liste === '{{ $cle }}' ? '' : 'color: {{ $couleur }}'"></i>
                    {{ $titre }}
                    <span class="qp-badge tabular-nums" :class="liste === '{{ $cle }}' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'">{{ $d['detail'][$cle]->count() }}</span>
                </button>
            @endforeach
        </div>

        @foreach ($listes as $cle => [$titre, $icone, $couleur])
            @php $l = $d['detail'][$cle]; $max = max(1, (int) $l->max('total')); @endphp
            <section id="liste-{{ $cle }}" role="tabpanel" aria-labelledby="onglet-{{ $cle }}" x-show="liste === '{{ $cle }}'" x-cloak
                class="qp-carte animate-apparition overflow-hidden break-inside-avoid print:mb-6 print:!block">
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                    <h2 class="flex items-center gap-2.5 text-[15px] font-medium text-slate-700">
                        <span class="qp-pastille size-9 text-base text-white" style="background: {{ $couleur }}"><i class="bi {{ $icone }}"></i></span> {{ $titre }}
                    </h2>
                    @if ($l->isNotEmpty())
                        <span class="text-sm text-gray-500">{{ $l->count() }} nom{{ $l->count() > 1 ? 's' : '' }} · {{ $l->sum('total') }} événement{{ $l->sum('total') > 1 ? 's' : '' }}</span>
                    @endif
                </div>
                @if ($l->isEmpty())
                    <p class="px-5 py-8 text-center text-sm text-gray-500">Aucun événement sur la période.</p>
                @else
                    @php
                        $top = $l->take(12);
                        $gListe = ['type' => 'bar', 'horizontal' => true, 'empile' => true, 'labels' => $top->pluck('nom')->all(), 'series' => [
                            ['label' => 'Réalisés', 'data' => $top->pluck('realises')->all(), 'couleur' => $couleur, 'pile' => 'n'],
                            ['label' => 'À venir', 'data' => $top->pluck('a_venir')->all(), 'couleur' => '#a78bfa', 'pile' => 'n'],
                        ]];
                    @endphp
                    <div class="grid xl:grid-cols-2">
                        <div class="border-b border-gray-100 px-4 pt-4 pb-3 xl:border-e xl:border-b-0" wire:key="graphique-{{ $cle }}-{{ md5(json_encode($gListe)) }}">
                            <div x-data="graphiqueStats(@js($gListe))" class="relative" style="height: {{ max(180, $top->count() * 36 + 70) }}px"><canvas x-ref="toile" role="img" aria-label="{{ $titre }}"></canvas></div>
                            @if ($l->count() > 12)<p class="mt-1 text-center text-xs text-gray-400">Les 12 premiers · la liste complète est dans le tableau</p>@endif
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 text-left"><tr><th class="{{ $th }} ps-5">Nom</th><th class="{{ $th }} text-center">Réalisés</th><th class="{{ $th }} text-center">À venir</th><th class="{{ $th }} pe-5 text-right">Total</th></tr></thead>
                                <tbody class="divide-y divide-gray-100 tabular-nums">
                                    @foreach ($l as $x)
                                        <tr>
                                            <td class="px-3 py-2 ps-5"><span class="font-semibold text-gray-900">{{ $x['nom'] }}</span>
                                                <div class="mt-1 h-1 overflow-hidden rounded bg-gray-100"><div class="h-full" style="width: {{ round($x['total'] / $max * 100) }}%; background: {{ $couleur }}"></div></div></td>
                                            <td class="px-3 py-2 text-center">{{ $x['realises'] }}</td>
                                            <td class="px-3 py-2 text-center">{{ $x['a_venir'] }}</td>
                                            <td class="px-3 py-2 pe-5 text-right text-base font-bold">{{ $x['total'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </section>
        @endforeach
    </div>
</div>
