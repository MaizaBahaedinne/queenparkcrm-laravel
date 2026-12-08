@php
    use App\Services\Statistiques\StatistiquesService;
    use App\Support\Format;
    $t = $d['total'];
    $m = StatistiquesService::masrouf();
    $pct = fn ($paye, $prix) => $prix > 0 ? (int) round($paye / $prix * 100) : 0;
    $n = fn ($v) => number_format((float) $v, 3, ',', ' ');
    $tiret = fn ($v, $argent = true) => (float) $v > 0 ? ($argent ? $n($v) : (int) $v) : '—';
    $th = 'px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500';
    $annul = 'bg-red-50 text-red-800';
@endphp
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-qp.stat.tuile titre="Contrats" icone="bi-file-earmark-text" :valeur="$t['nb']" :sous="'Prix total : '.Format::montant($t['prix'])" />
        <x-qp.stat.tuile titre="Déjà payé" icone="bi-cash-coin" :valeur="Format::montant($t['paye'])" :sous="$pct($t['paye'], $t['prix']).' % du prix total'" couleur="text-emerald-700" bord="border-emerald-600" />
        <x-qp.stat.tuile titre="Reste à payer" icone="bi-hourglass-split" :valeur="Format::montant($t['reste'])" sous="à encaisser" couleur="text-orange-600" bord="border-orange-500" />
        <x-qp.stat.tuile titre="Annulations (à part)" icone="bi-x-octagon" :valeur="Format::montant($t['annul_garde'])" :sous="'gardés (non remboursés) · '.$t['nb_annul'].' contrat'.($t['nb_annul'] > 1 ? 's' : '').' annulé'.($t['nb_annul'] > 1 ? 's' : '')" couleur="text-red-700" bord="border-red-600" />
        <x-qp.stat.tuile titre="Masrouf serveurs" icone="bi-people" :valeur="Format::montant($t['masrouf'])" :sous="'payés aux serveurs ('.$t['nb'].' événement'.($t['nb'] > 1 ? 's' : '').')'" couleur="text-violet-700" bord="border-violet-600" />
        <x-qp.stat.tuile titre="Prix total − masrouf" icone="bi-graph-up-arrow" :valeur="Format::montant($t['net'])" sous="ce qui reste après les serveurs" couleur="text-teal-700" bord="border-teal-600" />
        <x-qp.stat.tuile titre="Salaires du personnel" icone="bi-person-badge" :valeur="Format::montant($t['salaires'])" :sous="$d['salairesCycles']->count().' mois de paie'" couleur="text-purple-700" bord="border-purple-600" />
        <x-qp.stat.tuile titre="Résultat" icone="bi-trophy" :valeur="Format::montant($t['resultat'])" sous="prix total − masrouf − salaires" :couleur="$t['resultat'] >= 0 ? 'text-emerald-800' : 'text-red-700'" :bord="$t['resultat'] >= 0 ? 'border-emerald-800' : 'border-red-700'" />
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-qp.section titre="Détail masrouf serveurs" icone="bi-cash">
            <table class="w-full text-sm">
                <thead><tr class="border-b border-gray-200 text-left"><th class="{{ $th }}">Type</th><th class="{{ $th }} text-right">Tarif</th><th class="{{ $th }} text-center">Nb</th><th class="{{ $th }} text-right">Total</th></tr></thead>
                <tbody class="divide-y divide-gray-100 tabular-nums">
                    @foreach ([['Soirée avec cuisine', $m['cuisine'], $t['nb_cuisine']], ['Soirée sans cuisine', $m['sans_cuisine'], $t['nb_sans_cuisine']], ['Journée (12h → 20h)', $m['journee'], $t['nb_journee']]] as [$lib, $tarif, $nb])
                        <tr><td class="px-3 py-2">{{ $lib }}</td><td class="px-3 py-2 text-right">{{ $tarif }}</td><td class="px-3 py-2 text-center">{{ $nb }}</td><td class="px-3 py-2 text-right font-semibold">{{ $n($nb * $tarif) }}</td></tr>
                    @endforeach
                </tbody>
                <tfoot><tr class="border-t-2 border-gray-300 font-bold"><td class="px-3 py-2" colspan="2">Total</td><td class="px-3 py-2 text-center">{{ $t['nb'] }}</td><td class="px-3 py-2 text-right">{{ $n($t['masrouf']) }}</td></tr></tfoot>
            </table>
        </x-qp.section>

        <x-qp.section titre="Salaires du personnel (par mois de paie, du 06 au 05)" icone="bi-person-badge">
            @if ($d['salairesCycles']->isEmpty())
                <p class="py-4 text-center text-sm text-gray-500">Aucun salaire enregistré sur la période.<br>Le personnel à salaire fixe (page « Personnel ») est compté ici chaque mois.</p>
            @else
                <table class="w-full text-sm">
                    <thead><tr class="border-b border-gray-200 text-left"><th class="{{ $th }}">Mois de paie</th><th class="{{ $th }} text-center">Employés</th><th class="{{ $th }} text-right">Salaires</th></tr></thead>
                    <tbody class="divide-y divide-gray-100 tabular-nums">
                        @foreach ($d['salairesCycles'] as $cycle => $s)
                            @php [$ya, $ym] = array_map('intval', explode('-', $cycle)); @endphp
                            <tr><td class="px-3 py-2 font-semibold">{{ $nomsMois[$ym] }} {{ $ya }} <span class="text-xs font-normal text-gray-500">(06/{{ sprintf('%02d', $ym) }} → {{ \Illuminate\Support\Carbon::create($ya, $ym, 1)->addMonth()->format('05/m') }})</span></td>
                                <td class="px-3 py-2 text-center">{{ $s['nb'] }}</td><td class="px-3 py-2 text-right font-semibold">{{ $n($s['total']) }}</td></tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="border-t-2 border-gray-300 font-bold"><td class="px-3 py-2" colspan="2">Total</td><td class="px-3 py-2 text-right">{{ $n($t['salaires']) }}</td></tr></tfoot>
                </table>
            @endif
        </x-qp.section>
    </div>

    <p class="text-xs text-gray-500 print:hidden"><i class="bi bi-info-circle"></i> Masrouf : journée (début à partir de 12h et fin avant 20h) = {{ $m['journee'] }} DT ; sinon avec cuisine = {{ $m['cuisine'] }} DT, sans cuisine = {{ $m['sans_cuisine'] }} DT.
        Les contrats annulés ne sont pas dans « Contrats / Payé / Reste » : leur argent est compté à part, dans les colonnes rouges. Les pré-contrats ne sont pas comptés.
        Salaires : comptés à partir du {{ $d['premierCycle'] ? '06/'.substr($d['premierCycle'], 5, 2).'/'.substr($d['premierCycle'], 0, 4) : 'premier mois de paie enregistré' }} (avant, l'application ne gardait pas l'historique des salaires).</p>

    <div class="grid gap-6">
        <x-qp.section titre="Par mois (mois de l'événement)" icone="bi-calendar3" class="overflow-x-auto">
            @if ($d['parMois']->isEmpty())
                <p class="py-4 text-center text-sm text-gray-500">Aucun contrat sur la période.</p>
            @else
                <table class="w-full text-sm whitespace-nowrap">
                    <thead><tr class="border-b border-gray-200 text-left">
                        <th class="{{ $th }}">Mois</th><th class="{{ $th }} text-center">Contrats</th><th class="{{ $th }} text-right">Prix total</th><th class="{{ $th }} text-right">Payé</th><th class="{{ $th }} text-right">Reste</th><th class="{{ $th }} text-right">Masrouf</th><th class="{{ $th }} text-right">Salaires</th>
                        <th class="{{ $th }} {{ $annul }} text-center">Annulés</th><th class="{{ $th }} {{ $annul }} text-right">Argent gardé</th></tr></thead>
                    <tbody class="divide-y divide-gray-100 tabular-nums">
                        @foreach ($d['parMois'] as $r)
                            <tr>
                                <td class="px-3 py-2 font-semibold">{{ $nomsMois[$r['m']] }} {{ $r['a'] }}
                                    <div class="mt-1 h-1 w-full overflow-hidden rounded bg-gray-100"><div class="h-full bg-emerald-600" style="width: {{ $pct($r['paye'], $r['prix']) }}%"></div></div></td>
                                <td class="px-3 py-2 text-center">{{ $r['nb'] }}</td>
                                <td class="px-3 py-2 text-right">{{ $n($r['prix']) }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-emerald-700">{{ $n($r['paye']) }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-orange-600">{{ $n($r['reste']) }}</td>
                                <td class="px-3 py-2 text-right text-violet-700">{{ $n($r['masrouf']) }}</td>
                                <td class="px-3 py-2 text-right text-purple-700">{{ $n($r['salaires']) }}</td>
                                <td class="px-3 py-2 text-center {{ $annul }}">{{ $tiret($r['nb_annul'], false) }}</td>
                                <td class="px-3 py-2 text-right {{ $annul }}">{{ $tiret($r['annul_garde']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="border-t-2 border-gray-300 font-bold tabular-nums">
                        <td class="px-3 py-2">Total</td><td class="px-3 py-2 text-center">{{ $t['nb'] }}</td><td class="px-3 py-2 text-right">{{ $n($t['prix']) }}</td>
                        <td class="px-3 py-2 text-right text-emerald-700">{{ $n($t['paye']) }}</td><td class="px-3 py-2 text-right text-orange-600">{{ $n($t['reste']) }}</td>
                        <td class="px-3 py-2 text-right text-violet-700">{{ $n($t['masrouf']) }}</td><td class="px-3 py-2 text-right text-purple-700">{{ $n($t['salaires']) }}</td>
                        <td class="px-3 py-2 text-center {{ $annul }}">{{ $t['nb_annul'] }}</td><td class="px-3 py-2 text-right {{ $annul }}">{{ $n($t['annul_garde']) }}</td></tr></tfoot>
                </table>
            @endif
        </x-qp.section>

        <x-qp.section titre="Argent reçu par mois (date du paiement)" icone="bi-wallet2" class="overflow-x-auto">
            @if ($d['recu']->isEmpty())
                <p class="py-4 text-center text-sm text-gray-500">Aucun paiement reçu sur la période.</p>
            @else
                <table class="w-full text-sm whitespace-nowrap">
                    <thead><tr class="border-b border-gray-200 text-left"><th class="{{ $th }}">Mois</th><th class="{{ $th }} text-center">Paiements</th><th class="{{ $th }} text-right">Reçu</th><th class="{{ $th }} {{ $annul }} text-right">Dont annulés</th></tr></thead>
                    <tbody class="divide-y divide-gray-100 tabular-nums">
                        @foreach ($d['recu'] as $r)
                            <tr><td class="px-3 py-2 font-semibold">{{ $nomsMois[$r['m']] }} {{ $r['a'] }}</td><td class="px-3 py-2 text-center">{{ $r['nb'] }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-emerald-700">{{ $n($r['recu']) }}</td><td class="px-3 py-2 text-right {{ $annul }}">{{ $tiret($r['recu_annul']) }}</td></tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="border-t-2 border-gray-300 font-bold tabular-nums"><td class="px-3 py-2">Total</td><td class="px-3 py-2 text-center">{{ $d['recu']->sum('nb') }}</td>
                        <td class="px-3 py-2 text-right text-emerald-700">{{ $n($d['recu']->sum('recu')) }}</td><td class="px-3 py-2 text-right {{ $annul }}">{{ $n($d['recu']->sum('recu_annul')) }}</td></tr></tfoot>
                </table>
            @endif
        </x-qp.section>
    </div>

    <x-qp.section titre="Par année (toutes les années)" icone="bi-calendar-range" class="overflow-x-auto">
        <table class="w-full text-sm whitespace-nowrap">
            <thead><tr class="border-b border-gray-200 text-left">
                <th class="{{ $th }}">Année</th><th class="{{ $th }} text-center">Contrats</th><th class="{{ $th }} text-right">Prix total</th><th class="{{ $th }} text-right">Payé</th><th class="{{ $th }} text-right">Reste</th><th class="{{ $th }} text-center">% payé</th>
                <th class="{{ $th }} text-right">Masrouf</th><th class="{{ $th }} text-right">Prix − masrouf</th><th class="{{ $th }} text-right">Salaires</th><th class="{{ $th }} text-right">Résultat</th>
                <th class="{{ $th }} {{ $annul }} text-center">Annulés</th><th class="{{ $th }} {{ $annul }} text-right">Prix des annulés</th><th class="{{ $th }} {{ $annul }} text-right">Argent gardé</th></tr></thead>
            <tbody class="divide-y divide-gray-100 tabular-nums">
                @forelse ($d['parAnnee'] as $r)
                    <tr>
                        <td class="px-3 py-2 font-semibold">{{ $r['a'] }}</td><td class="px-3 py-2 text-center">{{ $r['nb'] }}</td>
                        <td class="px-3 py-2 text-right">{{ $n($r['prix']) }}</td><td class="px-3 py-2 text-right font-semibold text-emerald-700">{{ $n($r['paye']) }}</td>
                        <td class="px-3 py-2 text-right font-semibold text-orange-600">{{ $n($r['reste']) }}</td><td class="px-3 py-2 text-center">{{ $pct($r['paye'], $r['prix']) }} %</td>
                        <td class="px-3 py-2 text-right text-violet-700">{{ $n($r['masrouf']) }}</td><td class="px-3 py-2 text-right font-semibold text-teal-700">{{ $n($r['net']) }}</td>
                        <td class="px-3 py-2 text-right text-purple-700">{{ $n($r['salaires']) }}</td>
                        <td class="px-3 py-2 text-right font-bold {{ $r['resultat'] >= 0 ? 'text-emerald-800' : 'text-red-700' }}">{{ $n($r['resultat']) }}</td>
                        <td class="px-3 py-2 text-center {{ $annul }}">{{ $tiret($r['nb_annul'], false) }}</td><td class="px-3 py-2 text-right {{ $annul }}">{{ $tiret($r['annul_prix']) }}</td><td class="px-3 py-2 text-right {{ $annul }}">{{ $tiret($r['annul_garde']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="13" class="px-3 py-4 text-center text-gray-500">Aucun contrat de salle.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-qp.section>

    {{-- Comparaison entre années --}}
    @php
        $c = $d['comparaison']['annees'];
        $nbc = count($comparer);
        $derniere = $nbc ? $comparer[$nbc - 1] : null;
        $avant = $nbc > 1 ? $comparer[$nbc - 2] : null;
        $evol = function ($cle, $source) use ($derniere, $avant) {
            return $avant ? StatistiquesService::evolution((float) ($source[$derniere][$cle] ?? 0), (float) ($source[$avant][$cle] ?? 0)) : null;
        };
        $lignes = [['Contrats', 'nb', false, ''], ['Prix total', 'prix', true, ''], ['Payé', 'paye', true, 'text-emerald-700'], ['Reste', 'reste', true, 'text-orange-600'],
            ['Masrouf serveurs', 'masrouf', true, 'text-violet-700'], ['Prix − masrouf', 'net', true, 'text-teal-700'], ['Salaires du personnel', 'salaires', true, 'text-purple-700'],
            ['Résultat (− masrouf − salaires)', 'resultat', true, 'text-teal-700'], ['Contrats annulés', 'nb_annul', false, $annul], ['Argent gardé (annulations)', 'annul_garde', true, $annul]];
    @endphp
    <x-qp.section titre="Comparaison entre les années" icone="bi-arrow-left-right" class="overflow-x-auto break-inside-avoid">
        <div class="mb-4 flex flex-wrap items-center gap-2 print:hidden">
            <span class="text-sm text-gray-500">Choisir les années :</span>
            @foreach ($d['anneesSalles'] as $a)
                <button type="button" wire:click="basculerComparaison({{ $a }})" aria-pressed="{{ in_array($a, $comparer, true) ? 'true' : 'false' }}"
                    class="rounded-full border-2 px-3.5 py-1 text-sm font-semibold transition {{ in_array($a, $comparer, true) ? 'border-qp-800 bg-qp-800 text-white' : 'border-gray-300 bg-white text-gray-700 hover:border-qp-400' }}">
                    @if (in_array($a, $comparer, true))<i class="bi bi-check-lg"></i>@endif {{ $a }}</button>
            @endforeach
        </div>
        @if (! $c)
            <p class="py-4 text-center text-sm text-gray-500">Aucune année choisie.</p>
        @else
            <table class="w-full text-sm whitespace-nowrap">
                <thead><tr class="border-b border-gray-200 text-left"><th class="{{ $th }}">Total de l'année</th>
                    @foreach ($comparer as $a)<th class="{{ $th }} text-right">{{ $a }}</th>@endforeach
                    @if ($avant)<th class="{{ $th }} text-right">Évolution {{ $avant }} → {{ $derniere }}</th>@endif</tr></thead>
                <tbody class="divide-y divide-gray-100 tabular-nums">
                    @foreach ($lignes as [$lib, $cle, $argent, $classe])
                        @php $e = $evol($cle, $c); @endphp
                        <tr class="{{ $classe === $annul ? $annul : '' }}"><td class="px-3 py-2 font-semibold {{ $classe }}">{{ $lib }}</td>
                            @foreach ($comparer as $a)<td class="px-3 py-2 text-right font-semibold {{ $classe }}">{{ $argent ? $n($c[$a][$cle] ?? 0) : (int) ($c[$a][$cle] ?? 0) }}</td>@endforeach
                            @if ($avant)<td class="px-3 py-2 text-right font-semibold {{ $e ? ($e[1] ? 'text-emerald-600' : 'text-red-600') : 'text-gray-400' }}">{{ $e[0] ?? '—' }}</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p class="mt-5 mb-1 text-xs font-semibold tracking-wide text-gray-500 uppercase">Prix total par mois (nombre de contrats entre parenthèses)</p>
            <table class="w-full text-sm whitespace-nowrap">
                <thead><tr class="border-b border-gray-200 text-left"><th class="{{ $th }}">Mois</th>
                    @foreach ($comparer as $a)<th class="{{ $th }} text-right">{{ $a }}</th>@endforeach
                    @if ($avant)<th class="{{ $th }} text-right">Évolution</th>@endif</tr></thead>
                <tbody class="divide-y divide-gray-100 tabular-nums">
                    @foreach ($nomsMois as $num => $nom)
                        @php $parAn = $d['comparaison']['mois'][$num] ?? []; $e = $evol('prix', $parAn); @endphp
                        <tr><td class="px-3 py-2 font-semibold">{{ $nom }}</td>
                            @foreach ($comparer as $a)
                                <td class="px-3 py-2 text-right">@if (($parAn[$a]['nb'] ?? 0) > 0){{ $n($parAn[$a]['prix']) }} <span class="text-xs text-gray-500">({{ $parAn[$a]['nb'] }})</span>@else<span class="text-gray-400">—</span>@endif</td>
                            @endforeach
                            @if ($avant)<td class="px-3 py-2 text-right font-semibold {{ $e ? ($e[1] ? 'text-emerald-600' : 'text-red-600') : 'text-gray-400' }}">{{ $e[0] ?? '—' }}</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-qp.section>
</div>
