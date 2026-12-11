@php
    use App\Support\Format;
    $d = $this->donnees;
    $limitePassee = $d['reste'] > 0 && $d['date_limite']->lt(today());
    $paye = $d['total'] > 0 ? min(100, round($d['paye'] * 100 / $d['total'])) : 0;
@endphp
<div class="space-y-6">
    @include('livewire.client.partials.choix-contrat', ['titre' => 'Documents & paiements', 'icone' => 'bi-file-earmark-text'])

    <section class="qp-carte p-6">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-wallet2 me-1"></i> Échéancier</h2>
        <div class="mt-4 grid grid-cols-3 gap-3 text-center">
            <div class="rounded-xl bg-gray-50 p-3"><p class="text-sm text-gray-500">Total</p><p class="font-bold tabular-nums text-qp-900">{{ Format::montant($d['total']) }}</p></div>
            <div class="rounded-xl bg-emerald-50 p-3"><p class="text-sm text-gray-500">Payé</p><p class="font-bold tabular-nums text-emerald-700">{{ Format::montant($d['paye']) }}</p></div>
            <div class="rounded-xl {{ $d['reste'] > 0 ? 'bg-red-50' : 'bg-emerald-50' }} p-3"><p class="text-sm text-gray-500">Reste</p><p class="font-bold tabular-nums {{ $d['reste'] > 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ Format::montant($d['reste']) }}</p></div>
        </div>
        <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-valuenow="{{ $paye }}" aria-valuemin="0" aria-valuemax="100" aria-label="Part payée">
            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $paye }}%"></div>
        </div>
        <p class="mt-1 text-right text-xs text-gray-500">{{ $paye }} % payé</p>
        @unless ($d['annule'])
            @if ($d['reste'] > 0)
                <p class="mt-3 rounded-lg {{ $limitePassee ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-900' }} px-3 py-2 text-sm font-semibold">
                    <i class="bi bi-clock-history"></i> Le reste ({{ Format::montant($d['reste']) }}) est à régler avant le {{ $d['date_limite']->format('d/m/Y') }}{{ $limitePassee ? ' — délai dépassé, merci de nous contacter.' : '' }}</p>
            @else
                <p class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800"><i class="bi bi-check-circle"></i> Tout est réglé. Merci !</p>
            @endif
        @endunless

        <h3 class="mt-6 text-sm font-semibold text-gray-700">Historique des paiements</h3>
        @if ($d['paiements']->isEmpty())
            <p class="mt-2 text-sm text-gray-500">Aucun paiement enregistré.</p>
        @else
            <ul class="mt-2 divide-y divide-gray-100 text-sm">
                @foreach ($d['paiements'] as $p)
                    <li class="flex justify-between py-2"><span class="text-gray-600">{{ \Illuminate\Support\Carbon::parse($p->date_paiement)->format('d/m/Y') }} · {{ Format::service($p->type_service) }}</span><span class="font-semibold tabular-nums text-emerald-700">{{ Format::montant($p->montant) }}</span></li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="qp-carte p-6">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-folder2-open me-1"></i> Mes documents</h2>
        @if ($this->documents === [])
            <p class="mt-3 text-sm text-gray-500">Pas encore de document pour ce contrat.</p>
        @else
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach ($this->documents as $doc)
                    <li wire:key="doc-{{ $loop->index }}">
                        <a href="{{ $doc['url'] }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-xl border border-gray-200 p-3 transition hover:border-qp-300 hover:bg-qp-50">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-marque-50 text-lg text-marque-700"><i class="bi {{ $doc['icone'] }}"></i></span>
                            <span class="min-w-0">
                                <span class="block font-semibold text-gray-900">{{ $doc['titre'] }}</span>
                                <span class="block truncate text-xs text-gray-500">{{ $doc['detail'] }}</span>
                            </span>
                            <i class="bi bi-box-arrow-up-right ms-auto text-gray-400"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-gray-500"><i class="bi bi-printer"></i> Chaque document s'ouvre dans un nouvel onglet : vous pouvez l'imprimer ou l'enregistrer en PDF.</p>
        @endif
    </section>
</div>
