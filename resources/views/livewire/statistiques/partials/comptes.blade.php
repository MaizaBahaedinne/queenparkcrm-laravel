@php
    use App\Support\Format;
    $t = $d['total'];
    $n = fn ($v) => number_format((float) $v, 3, ',', ' ');
    $th = 'px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500';
    $nbAnnul = count($d['annulations']);
@endphp
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-3">
        <x-qp.stat.tuile titre="Contrats" icone="bi-file-earmark-check" :valeur="$t['nb']" :sous="'salles, annulés compris ('.$t['annules'].')'" bord="border-teal-700" couleur="text-teal-800" />
        <x-qp.stat.tuile titre="1ères avances" icone="bi-cash-coin" :valeur="Format::montant($t['avance'])" sous="encaissées à la signature, annulés compris" couleur="text-emerald-700" bord="border-emerald-600" />
        <x-qp.stat.tuile titre="Annulations" icone="bi-x-octagon" :valeur="$t['annules']" couleur="text-red-700" bord="border-red-600">
            <p class="mt-0.5 text-xs text-gray-500">dont {{ Format::montant($t['avance_annules']) }} d'avances · <a href="#liste-annulations" class="text-qp-700 underline print:hidden">voir la liste</a></p>
        </x-qp.stat.tuile>
    </div>

    {{-- 📈 Graphiques : les mêmes chiffres que le tableau « Contrats par compte » --}}
    @if ($d['comptes'])
        @php
            $palette = ['#8b5cf6', '#10b981', '#f59e0b', '#0ea5e9', '#f43f5e', '#14b8a6', '#d946ef', '#64748b'];
            $comptes = collect($d['comptes']);
            $gComptes = ['type' => 'bar', 'horizontal' => true, 'empile' => true, 'labels' => $comptes->keys()->map(fn ($k) => (string) $k)->all(), 'series' => [
                ['label' => 'Contrats', 'data' => $comptes->map(fn ($c) => $c['nb'] - $c['annules'])->values()->all(), 'couleur' => '#8b5cf6', 'pile' => 'c'],
                ['label' => 'Annulés', 'data' => $comptes->map(fn ($c) => $c['annules'])->values()->all(), 'couleur' => '#f43f5e', 'pile' => 'c'],
            ], 'pied' => $comptes->map(fn ($c) => 'Total : '.$c['nb'].' · 1ère avance : '.Format::montant($c['avance']))->values()->all()];
            // Les plus grosses parts, le reste regroupé dans « Autres » pour que l'anneau reste lisible
            $parts = function ($valeurs, $nb = 6) {
                $v = collect($valeurs)->filter(fn ($x) => $x > 0)->sortDesc();
                $tete = $v->take($nb);
                if ($v->count() > $nb) {
                    $tete['Autres'] = $v->slice($nb)->sum();
                }

                return $tete;
            };
            $avances = $parts($comptes->map(fn ($c) => round((float) $c['avance'], 3)));
            $gAvances = ['type' => 'doughnut', 'argent' => true, 'labels' => $avances->keys()->map(fn ($k) => (string) $k)->all(),
                'series' => [['data' => $avances->values()->all(), 'couleurs' => array_slice($palette, 0, $avances->count())]],
                'centre' => ['valeur' => Format::montant($t['avance']), 'libelle' => '1ères avances']];
            $salles = [];
            foreach ($d['comptes'] as $c) {
                foreach ($c['salles'] as $salle => $s) {
                    $salles[$salle] = ($salles[$salle] ?? 0) + $s['nb'];
                }
            }
            $salles = $parts($salles);
            $gSalles = ['type' => 'doughnut', 'labels' => $salles->keys()->map(fn ($k) => (string) $k)->all(),
                'series' => [['data' => $salles->values()->all(), 'couleurs' => array_slice($palette, 0, $salles->count())]],
                'centre' => ['valeur' => (string) $t['nb'], 'libelle' => 'contrats']];
        @endphp
        <div class="grid gap-6 xl:grid-cols-3">
            <x-qp.graphique id="comptes" :spec="$gComptes" titre="Contrats par compte" icone="bi-person-badge-fill" class="xl:col-span-3" :hauteur="max(220, $comptes->count() * 38 + 60)" />
            @if ($avances->isNotEmpty())
                <x-qp.graphique id="avances" :spec="$gAvances" titre="1ères avances par compte" icone="bi-cash-coin" teinte="bg-emerald-50 text-emerald-700" class="xl:col-span-2" />
            @endif
            <x-qp.graphique id="salles" :spec="$gSalles" titre="Contrats par salle" icone="bi-houses-fill" teinte="bg-sky-50 text-sky-700" />
        </div>
    @endif

    <section class="qp-carte overflow-hidden" aria-labelledby="titre-comptes">
        <h2 id="titre-comptes" class="border-b border-gray-100 px-5 py-4 font-semibold text-qp-900"><i class="bi bi-person-badge-fill text-qp-600"></i> Contrats par compte <span class="text-sm font-normal text-gray-500">(fêtes en {{ $periode }})</span></h2>
        @if (! $d['comptes'])
            <p class="px-5 py-8 text-center text-gray-500">Aucun contrat de salle sur cette période.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left"><tr>
                        <th class="{{ $th }} ps-5">Compte / salle</th><th class="{{ $th }} text-center">Contrats <span class="block font-normal normal-case">annulés compris</span></th>
                        <th class="{{ $th }} text-right">1ère avance</th><th class="{{ $th }} pe-5 text-center">Dont annulés</th></tr></thead>
                    <tbody class="tabular-nums">
                        @foreach ($d['comptes'] as $nom => $c)
                            <tr class="border-t border-gray-200 bg-qp-50/60 font-semibold">
                                <td class="px-3 py-2.5 ps-5"><i class="bi {{ isset($d['horsPersonne'][$nom]) ? 'bi-question-circle' : 'bi-person-fill' }} text-qp-600"></i> {{ $nom }}
                                    @if (! isset($d['horsPersonne'][$nom]) && ! isset($d['avecCompte'][$nom]))
                                        <span class="ms-1 rounded-full border border-gray-200 bg-surface px-2 py-0.5 text-xs font-normal text-gray-500" title="Personne de l'ancienne application, sans compte ici">sans compte</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center text-base">{{ $c['nb'] }}</td>
                                <td class="px-3 py-2.5 text-right">{{ $n($c['avance']) }}</td>
                                <td class="px-3 py-2.5 pe-5 text-center text-red-600">{{ $c['annules'] ?: '—' }}</td>
                            </tr>
                            @foreach ($c['salles'] as $salle => $s)
                                <tr class="border-t border-gray-100">
                                    <td class="px-3 py-2 ps-12 text-gray-600"><i class="bi bi-houses"></i> {{ $salle }}</td>
                                    <td class="px-3 py-2 text-center">{{ $s['nb'] }}</td>
                                    <td class="px-3 py-2 text-right text-gray-600">{{ $n($s['avance']) }}</td>
                                    <td class="px-3 py-2 pe-5 text-center text-xs text-red-600">{{ $s['annules'] ?: '' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section id="liste-annulations" class="qp-carte overflow-hidden" aria-labelledby="titre-annulations">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-red-100 bg-red-50 px-5 py-4">
            <h2 id="titre-annulations" class="font-semibold text-red-800"><i class="bi bi-x-octagon"></i> Annulations (fêtes en {{ $periode }})</h2>
            <span class="rounded-full bg-surface px-3 py-1 text-sm font-semibold text-red-700">{{ $nbAnnul }} annulation{{ $nbAnnul > 1 ? 's' : '' }} · {{ Format::montant($t['avance_annules']) }}</span>
        </div>
        @if (! $d['annulations'])
            <p class="px-5 py-8 text-center text-gray-500">Aucune annulation sur cette période.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left"><tr>
                        <th class="{{ $th }} ps-5">N°</th><th class="{{ $th }}">Date de la fête</th><th class="{{ $th }}">Client</th><th class="{{ $th }}">Salle</th><th class="{{ $th }}">Compte</th>
                        <th class="{{ $th }} text-right">1ère avance</th><th class="{{ $th }}">Motif</th><th class="{{ $th }} pe-5">Annulé par</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($d['annulations'] as $a)
                            <tr>
                                <td class="px-3 py-2 ps-5"><a href="{{ route('contrats.fiche', $a['id']) }}" wire:navigate class="font-semibold text-qp-700 hover:underline">{{ $a['id'] }}</a></td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($a['date'])->format('d/m/Y') }}</td>
                                <td class="px-3 py-2">{{ $a['client'] }}</td>
                                <td class="px-3 py-2">{{ $a['salle'] }}</td>
                                <td class="px-3 py-2">{{ $a['compte'] }}</td>
                                <td class="px-3 py-2 text-right font-semibold whitespace-nowrap tabular-nums">{{ $n($a['avance']) }}</td>
                                <td class="px-3 py-2 text-xs">{{ $a['motif'] ?: '—' }}</td>
                                <td class="px-3 py-2 pe-5 text-xs">{{ $a['par'] ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="border-t-2 border-gray-300 bg-gray-50 font-bold"><td class="px-3 py-2 ps-5" colspan="5">Total : {{ $nbAnnul }} annulation{{ $nbAnnul > 1 ? 's' : '' }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap tabular-nums">{{ $n($t['avance_annules']) }}</td><td colspan="2"></td></tr></tfoot>
                </table>
            </div>
        @endif
    </section>

    <p class="text-xs text-gray-500"><i class="bi bi-info-circle"></i> Compte = celui qui a créé le contrat (« sans compte » : personne de l'ancienne application qui n'a pas de compte ici).
        Année et mois = date de la fête (un contrat signé en 2025 pour une fête en 2026 compte en 2026). 1ère avance = premier paiement du contrat.
        Les contrats annulés sont comptés (leur avance a été encaissée) et listés dans « Annulations ». Pré-contrats non comptés.</p>
</div>
