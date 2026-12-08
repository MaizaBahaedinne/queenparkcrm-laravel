@php
    use App\Support\Format;
    $c = $this->chiffres;
    $tuiles = [
        ['label' => "Événements aujourd'hui", 'valeur' => $c['evenements_aujourdhui'], 'icone' => 'bi-calendar-event'],
        ['label' => 'Salles · 30 prochains jours', 'valeur' => $c['salles_30_jours'], 'icone' => 'bi-building'],
        ['label' => 'Pré-réservations en cours', 'valeur' => $c['pre_contrats'], 'icone' => 'bi-hourglass-split'],
        ['label' => 'Encaissé ce mois', 'valeur' => Format::montant($c['encaisse_mois']), 'icone' => 'bi-cash-coin'],
        ['label' => 'Reste à encaisser', 'valeur' => Format::montant($c['reste_a_encaisser']), 'icone' => 'bi-wallet2'],
    ];
@endphp
<div>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-qp-900">Tableau de bord</h1>
        <p class="text-sm text-gray-500">{{ ucfirst(Format::date(today())) }}</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($tuiles as $t)
            <div class="qp-carte p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500">{{ $t['label'] }}</p>
                    <span class="flex size-9 items-center justify-center rounded-lg bg-qp-50 text-qp-700"><i class="bi {{ $t['icone'] }}"></i></span>
                </div>
                <p class="mt-3 whitespace-nowrap text-2xl font-bold tabular-nums text-qp-900 xl:text-xl 2xl:text-2xl">{{ $t['valeur'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="qp-carte xl:col-span-2">
            <h2 class="border-b border-qp-100 px-5 py-4 font-semibold text-qp-900">Prochains événements</h2>
            @forelse ($this->prochainsEvenements as $r)
                @php $idFiche = $r->type_service === 'salle' ? $r->id : $r->id_contrat_salle; @endphp
                <{{ $idFiche ? 'a' : 'div' }} @if ($idFiche) href="{{ route('contrats.fiche', $idFiche) }}" wire:navigate @endif
                    class="flex items-center gap-4 border-b border-gray-100 px-5 py-3 transition last:border-0 {{ $idFiche ? 'hover:bg-qp-50/60' : '' }}">
                    <div class="w-14 shrink-0 rounded-lg bg-qp-800 py-1.5 text-center text-white">
                        <p class="text-lg font-bold leading-none">{{ $r->date_reservation->format('d') }}</p>
                        <p class="text-[11px] uppercase">{{ $r->date_reservation->locale('fr')->translatedFormat('M') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-gray-900">{{ $r->noms_maries ?: $r->nom_complet ?: 'Client' }}</p>
                        <p class="truncate text-sm text-gray-500">
                            {{ Format::service($r->type_service) }}@if ($r->salle) · {{ $r->salle->nom }}@endif
                            · {{ Format::heure($r->heure_debut) }} – {{ Format::heure($r->heure_fin) }}
                        </p>
                    </div>
                    @if ((float) $r->reste > 0)
                        <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Reste {{ Format::montant($r->reste) }}</span>
                    @else
                        <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Payé</span>
                    @endif
                </{{ $idFiche ? 'a' : 'div' }}>
            @empty
                <p class="px-5 py-8 text-center text-sm text-gray-500">Aucun événement à venir.</p>
            @endforelse
        </section>

        <section class="qp-carte">
            <h2 class="border-b border-qp-100 px-5 py-4 font-semibold text-qp-900">Pré-réservations · échéance sous 7 jours</h2>
            @forelse ($this->preContratsBientotExpires as $r)
                <a href="{{ route('contrats.fiche', $r) }}" wire:navigate class="block border-b border-gray-100 px-5 py-3 transition last:border-0 hover:bg-qp-50/60">
                    <p class="font-medium text-gray-900">{{ $r->nom_complet ?: 'Client' }}</p>
                    <p class="text-sm text-gray-500">
                        {{ Format::date($r->date_reservation, 'j M Y') }}@if ($r->salle) · {{ $r->salle->nom }}@endif
                    </p>
                    <p class="mt-1 text-xs font-semibold text-red-600">Limite : {{ Format::date($r->date_limite, 'l j M') }}</p>
                </a>
            @empty
                <p class="px-5 py-8 text-center text-sm text-gray-500">Aucune échéance proche.</p>
            @endforelse
        </section>
    </div>
</div>
