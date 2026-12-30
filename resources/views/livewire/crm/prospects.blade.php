@php
    use App\Support\Format;
    $statuts = config('queenpark.crm.statuts');
    $c = $this->compteurs;
    $filtres = ['ouverts' => ['À suivre', 'bi-funnel'], 'a_relancer' => ['À relancer', 'bi-alarm']]
        + collect($statuts)->map(fn ($s) => [$s['label'], $s['icone']])->all()
        + ['tous' => ['Tous', 'bi-collection']];
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre">Prospects</h1>
            <p class="text-sm text-gray-500">Personnes intéressées : on les suit jusqu'à la pré-réservation (devis), puis au contrat.</p>
        </div>
        <button type="button" wire:click="nouveau" class="qp-bouton"><i class="bi bi-person-plus"></i> Nouveau prospect</button>
    </div>

    {{-- Filtres --}}
    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filtrer les prospects">
        @foreach ($filtres as $cle => [$label, $icone])
            <button type="button" wire:click="$set('filtre', '{{ $cle }}')" role="tab" aria-selected="{{ $filtre === $cle ? 'true' : 'false' }}" @class([
                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-semibold transition',
                'border-marque-800 bg-marque-800 text-white' => $filtre === $cle,
                'border-red-300 bg-red-50 text-red-700 hover:bg-red-100' => $filtre !== $cle && $cle === 'a_relancer' && ($c['a_relancer'] ?? 0) > 0,
                'border-gray-200 bg-surface text-gray-700 hover:bg-gray-50' => $filtre !== $cle && ! ($cle === 'a_relancer' && ($c['a_relancer'] ?? 0) > 0),
            ])>
                <i class="bi {{ $icone }}"></i> {{ $label }}
                <span class="rounded-full bg-black/10 px-1.5 text-xs tabular-nums">{{ $c[$cle] ?? 0 }}</span>
            </button>
        @endforeach
    </div>

    <div class="qp-carte mt-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-qp-100 px-5 py-4">
            <h2 class="font-semibold text-qp-900">{{ $filtres[$filtre][0] ?? 'Nouveaux' }} <span class="ms-1 text-sm font-normal text-gray-500">({{ $prospects->total() }})</span></h2>
            <div class="relative">
                <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"></i>
                <input wire:model.live.debounce.300ms="recherche" type="search" placeholder="Nom ou téléphone…" aria-label="Rechercher un prospect" class="qp-champ w-64 py-1.5 pl-9">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-qp-50/60 text-left text-xs font-semibold tracking-wide text-gray-500 uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-3">Prospect</th>
                        <th scope="col" class="px-5 py-3">Projet</th>
                        <th scope="col" class="hidden px-5 py-3 md:table-cell">Source</th>
                        <th scope="col" class="px-5 py-3">Statut</th>
                        <th scope="col" class="hidden px-5 py-3 md:table-cell">Agent</th>
                        <th scope="col" class="px-5 py-3">Relance</th>
                        <th scope="col" class="hidden px-5 py-3 lg:table-cell">Dernier échange</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($prospects as $p)
                        @php $s = $p->infosStatut(); @endphp
                        <tr wire:key="p-{{ $p->id }}" class="hover:bg-qp-50/40">
                            <td class="px-5 py-3">
                                <a href="{{ route('crm.prospects.fiche', $p) }}" wire:navigate class="font-semibold text-qp-800 hover:underline">{{ $p->nomComplet() }}</a>
                                <p class="text-xs text-gray-500"><i class="bi bi-telephone"></i> {{ $p->telephone }}@if ($p->wilaya) · {{ $p->wilaya }}@endif</p>
                            </td>
                            <td class="px-5 py-3">
                                <p>{{ $p->type_evenement ?: '—' }}@if ($p->date_souhaitee) · <b>{{ $p->date_souhaitee->format('d/m/Y') }}</b>@endif</p>
                                <p class="text-xs text-gray-500">{{ $p->salle?->nom }}@if ($p->nombre_invites) · {{ $p->nombre_invites }} invités @endif @if ($p->budget) · {{ Format::montant($p->budget) }} @endif</p>
                            </td>
                            <td class="hidden px-5 py-3 text-gray-600 md:table-cell">{{ $p->source ?: '—' }}</td>
                            <td class="px-5 py-3"><span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold {{ $s['classes'] }}"><i class="bi {{ $s['icone'] }}"></i> {{ $s['label'] }}</span></td>
                            <td class="hidden px-5 py-3 text-gray-600 md:table-cell">@if ($p->agent)<span class="inline-flex items-center gap-2 whitespace-nowrap">@include('livewire.crm.partials.avatar-agent', ['a' => $p->agent]) {{ $p->agent->nom }}</span>@else — @endif</td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                @if ($p->date_relance && $p->estOuvert())
                                    @php $retard = $p->date_relance->lt(today()); $jour = $p->date_relance->isToday(); @endphp
                                    <span @class(['font-semibold', 'text-red-600' => $retard, 'text-amber-600' => $jour, 'text-gray-700' => ! $retard && ! $jour])>
                                        <i class="bi bi-alarm"></i> {{ $jour ? "Aujourd'hui" : $p->date_relance->format('d/m/Y') }}
                                    </span>
                                    @if ($retard)<p class="text-xs text-red-600">en retard</p>@endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="hidden px-5 py-3 text-xs text-gray-500 lg:table-cell">{{ $p->dernier_echange ? \Illuminate\Support\Carbon::parse($p->dernier_echange)->format('d/m/Y H:i') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-gray-500">Aucun prospect ici.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($prospects->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $prospects->links() }}</div>
        @endif
    </div>

    @include('livewire.crm.partials.formulaire', ['titre' => 'Nouveau prospect'])
</div>
