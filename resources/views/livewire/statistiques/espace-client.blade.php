@php
    use App\Livewire\Statistiques\EspaceClient as Page;
    use App\Services\Statistiques\UsageEspaceClient;
    $a = $s['adoption'];
    $r = $s['resume'];
    $inv = $s['invitations'];
    $duree = $r['duree'] === null ? '—' : ($r['duree'] >= 60 ? intdiv($r['duree'], 60).' min '.str_pad((string) ($r['duree'] % 60), 2, '0', STR_PAD_LEFT) : $r['duree'].' s');
    $maxSemaine = max(1, collect($s['semaines'])->max('visites'));
    $maxPages = max(1, collect($s['pages'])->max('vues'));
    $maxActions = max(1, collect($s['actions'])->max('nombre'));
    $maxMoments = max(1, max($s['moments']));
    $maxCanaux = max(1, $inv['canaux'] ? max($inv['canaux']) : 0);
    $totalAppareils = max(1, array_sum($s['appareils']));
    $totalConnexions = max(1, array_sum($s['connexions']));
@endphp
<div class="mx-auto max-w-6xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-phone-fill text-qp-600"></i> Usage de l'espace client</h1>
            <p class="text-sm text-gray-500">Ce que nos clients ouvrent et font dans leur espace : pour voir ce qui marche dans l'interface et ce qui ne sert pas.</p>
        </div>
        <label class="text-sm text-gray-600">Période
            <select wire:model.live="periode" class="qp-champ ms-2 inline-block w-auto py-1.5">
                @foreach (Page::PERIODES as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
            </select>
        </label>
    </div>

    <p class="rounded-lg border border-qp-100 bg-qp-50 px-4 py-2 text-sm text-qp-900"><i class="bi bi-info-circle"></i>
        @if ($debutJournal)
            Suivi en place depuis le {{ \Illuminate\Support\Carbon::parse($debutJournal)->format('d/m/Y') }} : les visites d'avant ne sont pas comptées. Rien n'est noté pendant la démo de la remise du contrat.
        @else
            Le suivi vient d'être mis en place : les chiffres apparaîtront dès les premières visites des clients.
        @endif
    </p>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="qp-carte p-4" title="Contrats de salle signés, fête à venir ou du dernier mois">
            <p class="text-xs font-semibold text-gray-500 uppercase">Ont ouvert leur espace</p>
            <p class="mt-1 text-3xl font-bold text-qp-900 tabular-nums">{{ $a['taux'] }}<span class="text-lg">%</span></p>
            <p class="text-xs text-gray-500">{{ $a['connectes'] }} clients sur {{ $a['clients'] }}</p>
        </div>
        <div class="qp-carte p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase">Clients venus</p>
            <p class="mt-1 text-3xl font-bold text-qp-900 tabular-nums">{{ $r['visiteurs'] }}</p>
            <p class="text-xs text-gray-500">{{ $r['visites'] }} visites</p>
        </div>
        <div class="qp-carte p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase">Durée d'une visite</p>
            <p class="mt-1 text-3xl font-bold text-qp-900 tabular-nums">{{ $duree }}</p>
            <p class="text-xs text-gray-500">en moyenne</p>
        </div>
        <div class="qp-carte p-4">
            <p class="text-xs font-semibold text-gray-500 uppercase">Pages par visite</p>
            <p class="mt-1 text-3xl font-bold text-qp-900 tabular-nums">{{ number_format($r['pages_par_visite'], 1, ',', ' ') }}</p>
            <p class="text-xs text-gray-500">{{ $r['pages'] }} pages vues</p>
        </div>
        <div class="qp-carte col-span-2 p-4 lg:col-span-1" title="Délai médian entre la signature du contrat et la première connexion">
            <p class="text-xs font-semibold text-gray-500 uppercase">1re visite après signature</p>
            <p class="mt-1 text-3xl font-bold text-qp-900 tabular-nums">{{ $a['delai_median'] === null ? '—' : $a['delai_median'] }}<span class="text-lg">{{ $a['delai_median'] === null ? '' : ' j' }}</span></p>
            <p class="text-xs text-gray-500">{{ $a['delais_mesures'] ? 'médiane sur '.$a['delais_mesures'].' clients' : 'pas encore mesuré' }}</p>
        </div>
    </div>

    {{-- Visites par semaine --}}
    <section class="qp-carte p-5">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-graph-up"></i> Visites par semaine</h2>
        <div class="mt-4 flex h-40 items-end gap-1.5" role="img" aria-label="Visites par semaine">
            @foreach ($s['semaines'] as $w)
                <div class="group flex h-full flex-1 flex-col justify-end" title="Semaine du {{ $w['debut']->format('d/m') }} : {{ $w['visites'] }} visite(s), {{ $w['visiteurs'] }} client(s)">
                    <span class="mb-1 text-center text-[10px] font-semibold text-gray-600 opacity-0 tabular-nums group-hover:opacity-100">{{ $w['visites'] }}</span>
                    <span class="block rounded-t-[4px] bg-qp-600 group-hover:bg-qp-700" style="height: {{ $w['visites'] ? max(2, round(100 * $w['visites'] / $maxSemaine)) : 0 }}%"></span>
                </div>
            @endforeach
        </div>
        <div class="mt-1 flex gap-1.5 border-t border-gray-200 pt-1 text-[10px] text-gray-500">
            @foreach ($s['semaines'] as $w)<span class="flex-1 text-center">{{ $w['debut']->format('d/m') }}</span>@endforeach
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Pages --}}
        <section class="qp-carte p-5">
            <h2 class="font-semibold text-qp-900"><i class="bi bi-window-stack"></i> Pages ouvertes</h2>
            <p class="mb-3 text-xs text-gray-500">Vues · part des clients venus qui l'ont ouverte. En orange : personne ne l'ouvre.</p>
            @foreach ($s['pages'] as $p)
                @include('livewire.statistiques.partials.barre', ['libelle' => $p['libelle'], 'icone' => $p['icone'], 'valeur' => $p['vues'], 'max' => $maxPages,
                    'texte' => $p['vues'] ? $p['vues'].' · '.$p['part'].' %' : 'Jamais ouverte', 'alerte' => $p['vues'] === 0,
                    'titre' => $p['libelle'].' : '.$p['vues'].' vue(s) par '.$p['clients'].' client(s)'])
            @endforeach
        </section>

        {{-- Parcours --}}
        <section class="qp-carte p-5">
            <h2 class="font-semibold text-qp-900"><i class="bi bi-signpost-split"></i> Parcours des clients</h2>
            <p class="mb-3 text-xs text-gray-500">Sur les clients venus, combien vont jusqu'à chaque étape.</p>
            @foreach ($s['parcours'] as $e)
                @include('livewire.statistiques.partials.barre', ['icone' => null, 'libelle' => $e['libelle'], 'valeur' => $e['nombre'], 'max' => max(1, $s['parcours'][0]['nombre']),
                    'texte' => $e['nombre'].' · '.$e['part'].' %'])
            @endforeach
        </section>
    </div>

    {{-- Invitations --}}
    <section class="qp-carte p-5">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-envelope-heart"></i> Invitations</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ([
                ['Cartes créées', $inv['cartes'], 'bi-envelope-paper-heart'],
                ['Couples qui ont envoyé', $inv['couples'], 'bi-people'],
                ['Invitations envoyées', $inv['envois'], 'bi-send'],
                ['Liens copiés', $inv['liens'], 'bi-link-45deg'],
                ['Ouvertes par les invités', $inv['ouvertures'], 'bi-eye'],
                ['Ouvertures par couple', $inv['par_couple'] === null ? '—' : number_format($inv['par_couple'], 1, ',', ' '), 'bi-graph-up-arrow'],
            ] as [$libelle, $valeur, $icone])
                <div class="rounded-xl bg-qp-50 p-3">
                    <p class="text-xs text-gray-600"><i class="bi {{ $icone }} text-qp-600"></i> {{ $libelle }}</p>
                    <p class="mt-1 text-2xl font-bold text-qp-900 tabular-nums">{{ $valeur }}</p>
                </div>
            @endforeach
        </div>
        <p class="mt-2 text-xs text-gray-500">{{ $inv['personnalisees'] }} envoi(s) avec le nom de l'invité · {{ $inv['ouvertures_perso'] }} ouverture(s) de liens personnalisés.</p>
        <h3 class="mt-4 mb-2 text-sm font-semibold text-gray-700">Envoyées par</h3>
        @forelse ($inv['canaux'] as $canal => $n)
            @include('livewire.statistiques.partials.barre', ['icone' => null, 'libelle' => $canal, 'valeur' => $n, 'max' => $maxCanaux, 'texte' => (string) $n])
        @empty
            <p class="text-sm text-gray-500">Aucune invitation envoyée sur la période.</p>
        @endforelse
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Actions --}}
        <section class="qp-carte p-5">
            <h2 class="font-semibold text-qp-900"><i class="bi bi-hand-index-thumb"></i> Ce que les clients font</h2>
            <p class="mb-3 text-xs text-gray-500">Chaque action ici, c'est un appel ou un message WhatsApp de moins pour l'équipe.</p>
            @foreach ($s['actions'] as $x)
                @include('livewire.statistiques.partials.barre', ['libelle' => $x['libelle'], 'icone' => $x['icone'], 'valeur' => $x['nombre'], 'max' => $maxActions,
                    'texte' => $x['nombre'].' · '.$x['clients'].' cl.', 'titre' => $x['libelle'].' : '.$x['nombre'].' fois, par '.$x['clients'].' client(s)'])
            @endforeach
        </section>

        <div class="space-y-6">
            {{-- Moment --}}
            <section class="qp-carte p-5">
                <h2 class="font-semibold text-qp-900"><i class="bi bi-hourglass-split"></i> Quand ils viennent</h2>
                <p class="mb-3 text-xs text-gray-500">Pages vues selon le temps qui reste avant la fête.</p>
                @foreach (UsageEspaceClient::MOMENTS as $cle => $libelle)
                    @include('livewire.statistiques.partials.barre', ['icone' => null, 'libelle' => $libelle, 'valeur' => $s['moments'][$cle], 'max' => $maxMoments, 'texte' => (string) $s['moments'][$cle]])
                @endforeach
            </section>

            {{-- Appareils et connexion --}}
            <section class="qp-carte p-5">
                <h2 class="mb-3 font-semibold text-qp-900"><i class="bi bi-phone"></i> Appareil et connexion</h2>
                @forelse ($s['appareils'] as $appareil => $n)
                    @include('livewire.statistiques.partials.barre', ['libelle' => $appareil === 'mobile' ? 'Téléphone' : 'Ordinateur', 'icone' => $appareil === 'mobile' ? 'bi-phone' : 'bi-laptop',
                        'valeur' => $n, 'max' => $totalAppareils, 'texte' => round(100 * $n / $totalAppareils).' %', 'titre' => $n.' client(s)'])
                @empty
                    <p class="text-sm text-gray-500">Pas encore de visite.</p>
                @endforelse
                <div class="mt-3 border-t border-gray-100 pt-3">
                    @foreach ($s['connexions'] as $moyen => $n)
                        @include('livewire.statistiques.partials.barre', ['libelle' => $moyen, 'icone' => 'bi-box-arrow-in-right', 'valeur' => $n, 'max' => $totalConnexions,
                            'texte' => round(100 * $n / $totalConnexions).' %', 'titre' => $n.' connexion(s)'])
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</div>
