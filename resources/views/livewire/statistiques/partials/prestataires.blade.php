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

    <div class="grid gap-6 md:grid-cols-2 2xl:grid-cols-3">
        @foreach ($listes as $cle => [$titre, $icone, $couleur])
            @php $l = $d['detail'][$cle]; $max = max(1, (int) $l->max('total')); @endphp
            <section class="qp-carte overflow-hidden break-inside-avoid" aria-labelledby="titre-{{ $cle }}">
                <h2 id="titre-{{ $cle }}" class="px-5 py-3 font-semibold text-white" style="background: {{ $couleur }}"><i class="bi {{ $icone }}"></i> {{ $titre }}</h2>
                @if ($l->isEmpty())
                    <p class="px-5 py-6 text-center text-sm text-gray-500">Aucun événement sur la période.</p>
                @else
                    @if ($l->count() > 1)
                    @php
                        $top = $l->take(8);
                        $gListe = ['type' => 'bar', 'horizontal' => true, 'empile' => true, 'labels' => $top->pluck('nom')->all(), 'series' => [
                            ['label' => 'Réalisés', 'data' => $top->pluck('realises')->all(), 'couleur' => $couleur, 'pile' => 'n'],
                            ['label' => 'À venir', 'data' => $top->pluck('a_venir')->all(), 'couleur' => '#c4b5fd', 'pile' => 'n'],
                        ], 'legende' => false];
                    @endphp
                    <div class="border-b border-gray-100 px-4 pt-3 pb-2" wire:key="graphique-{{ $cle }}-{{ md5(json_encode($gListe)) }}">
                        <div x-data="graphiqueStats(@js($gListe))" class="relative" style="height: {{ $top->count() * 34 + 40 }}px"><canvas x-ref="toile" role="img" aria-label="{{ $titre }}"></canvas></div>
                        @if ($l->count() > 8)<p class="text-center text-xs text-gray-400">Les 8 premiers · la liste complète est dans le tableau</p>@endif
                        <p class="pb-1 text-center text-xs text-gray-400"><span class="inline-block size-2 rounded-full" style="background: {{ $couleur }}"></span> réalisés · <span class="inline-block size-2 rounded-full bg-violet-300"></span> à venir</p>
                    </div>
                    @endif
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
                @endif
            </section>
        @endforeach
    </div>
</div>
