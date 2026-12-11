@php
    use App\Support\Format;
    use App\Support\LienReservation;
    $groupes = $this->groupes;
    $titres = ['salle' => ['Salle', 'bi-houses-fill'], 'limousine' => ['Limousine', 'bi-car-front-fill'], 'troupe' => ['Troupe', 'bi-music-note-beamed'],
        'prestation' => ['Artiste prestation', 'bi-mic-fill'], 'photographe' => ['Photographe', 'bi-camera-fill']];
@endphp
<div class="space-y-8">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('client.accueil') }}" wire:navigate class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Accueil</a>
            <h1 class="mt-1 text-2xl font-bold text-qp-900"><i class="bi bi-file-earmark-text me-1"></i> Documents &amp; paiements</h1>
            <p class="text-sm text-gray-500">Rangés par service, puis par contrat. Chaque document s'ouvre dans un nouvel onglet : imprimez-le ou enregistrez-le en PDF.</p>
        </div>
        <div @class(['rounded-xl px-4 py-2 text-right', 'bg-red-50 text-red-800' => $this->resteTotal > 0, 'bg-emerald-50 text-emerald-800' => $this->resteTotal <= 0])>
            <p class="text-xs font-semibold uppercase tracking-wider">Reste à payer, tous contrats</p>
            <p class="text-lg font-bold tabular-nums">{{ Format::montant($this->resteTotal) }}</p>
        </div>
    </div>

    {{-- Raccourcis vers chaque type --}}
    @if ($groupes->count() > 1)
        <nav class="flex flex-wrap gap-2" aria-label="Types de service">
            @foreach ($groupes as $type => $liste)
                <a href="#type-{{ $type }}" class="inline-flex items-center gap-1.5 rounded-full border border-qp-200 bg-surface px-3 py-1 text-sm font-semibold text-qp-800 hover:bg-qp-50">
                    <i class="bi {{ $titres[$type][1] ?? 'bi-star' }}"></i> {{ $titres[$type][0] ?? Format::service($type) }} <span class="text-gray-400">{{ $liste->count() }}</span></a>
            @endforeach
        </nav>
    @endif

    @forelse ($groupes as $type => $liste)
        <section id="type-{{ $type }}" class="scroll-mt-4 space-y-3" aria-labelledby="titre-{{ $type }}">
            <h2 id="titre-{{ $type }}" class="flex items-center gap-2 text-lg font-bold text-qp-900"><i class="bi {{ $titres[$type][1] ?? 'bi-star' }}"></i> {{ $titres[$type][0] ?? Format::service($type) }}</h2>

            @foreach ($liste as $x)
                @php
                    $c = $x['contrat'];
                    $pct = $x['total'] > 0 ? min(100, round($x['paye'] * 100 / $x['total'])) : 0;
                    $limitePassee = $x['reste'] > 0 && $x['date_limite']->lt(today());
                @endphp
                <article wire:key="doc-contrat-{{ $c->id }}" @class(['qp-carte p-5', 'opacity-70' => $x['annule']])>
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-gray-500">{{ LienReservation::numero($c->type_service, $c->numero, $c->id) }}{{ $c->estPreContrat() ? ' · pré-réservation' : '' }}{{ $x['annule'] ? ' · annulé' : '' }}</p>
                            <h3 class="font-bold text-gray-900">{{ $c->libelleService() }}</h3>
                            <p class="text-sm text-gray-500">{{ ucfirst(Format::date($c->date_reservation)) }} · {{ Format::heure($c->heure_debut) }}
                                @if ($x['parent']) · <i class="bi bi-link-45deg"></i> lié au contrat {{ LienReservation::numero('salle', $x['parent']->numero, $x['parent']->id) }}@endif</p>
                        </div>
                        <a href="{{ route('client.contrat', $c->id) }}" wire:navigate class="text-sm font-semibold text-qp-700 hover:underline">Voir le contrat <i class="bi bi-arrow-right"></i></a>
                    </div>

                    @unless ($x['annule'])
                        <div class="mt-4 grid grid-cols-3 gap-2 text-center text-sm">
                            <div class="rounded-lg bg-gray-50 p-2"><p class="text-xs text-gray-500">Total</p><p class="font-bold tabular-nums text-qp-900">{{ Format::montant($x['total']) }}</p></div>
                            <div class="rounded-lg bg-emerald-50 p-2"><p class="text-xs text-gray-500">Payé</p><p class="font-bold tabular-nums text-emerald-700">{{ Format::montant($x['paye']) }}</p></div>
                            <div class="rounded-lg {{ $x['reste'] > 0 ? 'bg-red-50' : 'bg-emerald-50' }} p-2"><p class="text-xs text-gray-500">Reste</p><p class="font-bold tabular-nums {{ $x['reste'] > 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ Format::montant($x['reste']) }}</p></div>
                        </div>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Part payée">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div>
                        </div>
                        @if ($x['reste'] > 0)
                            <p class="mt-2 text-xs font-semibold {{ $limitePassee ? 'text-red-700' : 'text-amber-800' }}"><i class="bi bi-clock-history"></i> À régler avant le {{ $x['date_limite']->format('d/m/Y') }}{{ $limitePassee ? ' — délai dépassé, merci de nous contacter.' : '' }}</p>
                        @endif
                    @endunless

                    @if ($x['documents'] !== [])
                        <ul class="mt-4 grid gap-2 sm:grid-cols-2">
                            @foreach ($x['documents'] as $doc)
                                <li>
                                    <a href="{{ $doc['url'] }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-xl border border-gray-200 p-3 transition hover:border-qp-300 hover:bg-qp-50">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-marque-50 text-marque-700"><i class="bi {{ $doc['icone'] }}"></i></span>
                                        <span class="min-w-0 flex-1 font-semibold text-gray-900">{{ $doc['titre'] }}</span>
                                        <i class="bi bi-box-arrow-up-right text-gray-400"></i>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @elseif (! $x['annule'])
                        <p class="mt-3 text-sm text-gray-500">Pas encore de document pour ce contrat.</p>
                    @endif

                    @if ($x['paiements']->isNotEmpty())
                        <details class="group mt-3 text-sm">
                            <summary class="cursor-pointer font-semibold text-qp-700"><i class="bi bi-wallet2"></i> Paiements ({{ $x['paiements']->count() }})</summary>
                            <ul class="mt-2 divide-y divide-gray-100">
                                @foreach ($x['paiements'] as $p)
                                    <li class="flex justify-between py-1.5"><span class="text-gray-600">{{ \Illuminate\Support\Carbon::parse($p->date_paiement)->format('d/m/Y') }}</span><span class="font-semibold tabular-nums text-emerald-700">{{ Format::montant($p->montant) }}</span></li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </article>
            @endforeach
        </section>
    @empty
        <div class="qp-carte p-10 text-center text-gray-500">Aucun contrat.</div>
    @endforelse
</div>
