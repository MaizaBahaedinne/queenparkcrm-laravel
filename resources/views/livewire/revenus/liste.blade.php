@php
    use App\Livewire\Revenus\Liste;
    use App\Support\Format;
    $r = $this->resume;
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-qp-900"><i class="bi bi-cash-stack text-qp-600"></i> Historique des revenus</h1>
            <p class="text-sm text-gray-500">Tous les paiements encaissés, du plus récent au plus ancien.</p>
        </div>
        <div class="qp-carte px-5 py-3 text-right">
            <p class="text-xs text-gray-500">{{ $r['nb'] }} paiement{{ $r['nb'] > 1 ? 's' : '' }} {{ $recherche !== '' || $du || $au ? 'trouvé'.($r['nb'] > 1 ? 's' : '') : '' }}</p>
            <p class="text-xl font-bold tabular-nums text-emerald-700">{{ Format::montant($r['total']) }}</p>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap gap-2" role="tablist" aria-label="Service">
        @foreach (Liste::FILTRES as $cle => [$libelle])
            <button type="button" wire:click="filtrer('{{ $cle }}')" role="tab" aria-selected="{{ $filtre === $cle ? 'true' : 'false' }}"
                class="rounded-full border px-4 py-1.5 text-sm font-semibold transition {{ $filtre === $cle ? 'border-qp-800 bg-qp-800 text-white' : 'border-qp-200 bg-white text-qp-800 hover:bg-qp-50' }}">{{ $libelle }}</button>
        @endforeach
    </div>

    <div class="qp-carte overflow-hidden">
        <div class="flex flex-wrap items-end gap-3 border-b border-gray-100 bg-gray-50 px-4 py-3">
            <div class="relative min-w-64 flex-1">
                <label for="recherche" class="sr-only">Chercher</label>
                <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"></i>
                <input wire:model.live.debounce.400ms="recherche" id="recherche" type="search" class="qp-champ ps-9" placeholder="Chercher : client, salle, reçu par, date, avance…">
            </div>
            <div>
                <label for="du" class="text-xs text-gray-500">Payé du</label>
                <input wire:model.live="du" id="du" type="date" class="qp-champ py-2">
            </div>
            <div>
                <label for="au" class="text-xs text-gray-500">au</label>
                <input wire:model.live="au" id="au" type="date" class="qp-champ py-2">
            </div>
            @if ($recherche !== '' || $du || $au)
                <button type="button" wire:click="effacer" class="qp-bouton-clair py-2"><i class="bi bi-x-lg"></i> Effacer</button>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Date du paiement</th>
                        <th class="px-4 py-3">Espace / service</th>
                        <th class="px-4 py-3">Date de l'événement</th>
                        <th class="px-4 py-3">Client</th>
                        <th class="px-4 py-3 text-right">Montant</th>
                        <th class="px-4 py-3 text-center">Reçu par</th>
                        <th class="px-4 py-3 text-center">Motif</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100" wire:loading.class="opacity-60" wire:target="recherche, du, au, filtrer, gotoPage, nextPage, previousPage">
                    @forelse ($this->paiements as $p)
                        <tr wire:key="p-{{ $p->id }}" class="hover:bg-qp-50/40">
                            <td class="px-4 py-3 font-semibold whitespace-nowrap text-gray-900">{{ $p->date_paiement?->format('d/m/Y') }}<span class="block text-xs font-normal text-gray-500"><i class="bi bi-clock"></i> {{ $p->date_paiement?->format('H:i') }}</span></td>
                            <td class="px-4 py-3"><span class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 text-xs font-medium whitespace-nowrap"><i class="bi bi-shop text-qp-600"></i> {{ $p->nom_salle ?: 'Service ('.$p->type_service.')' }}</span></td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600">{{ $p->date_reservation ? \Illuminate\Support\Carbon::parse($p->date_reservation)->format('d/m/Y') : '—' }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ trim($p->nom_client.' '.$p->prenom_client) ?: ($p->noms_maries ?: '—') }}</td>
                            <td class="px-4 py-3 text-right font-bold whitespace-nowrap text-emerald-700 tabular-nums">+ {{ Format::montant($p->montant) }}</td>
                            <td class="px-4 py-3 text-center"><span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium whitespace-nowrap text-gray-700">{{ ucfirst(explode('@', (string) $p->recu_par)[0]) ?: '—' }}</span></td>
                            <td class="px-4 py-3 text-center">
                                @if ($p->est_avance)
                                    <span class="rounded-full bg-qp-800 px-2.5 py-1 text-xs font-semibold text-white"><i class="bi bi-star-fill text-amber-300"></i> Avance</span>
                                @else
                                    <span class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-semibold text-sky-800">Partie</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right"><a href="{{ Liste::lien($p) }}" wire:navigate class="qp-bouton-clair px-3 py-1.5 text-xs"><i class="bi bi-box-arrow-in-right"></i> Voir</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-gray-500">
                            <i class="bi bi-{{ $recherche !== '' ? 'search' : 'info-circle' }} mb-2 block text-3xl text-gray-300"></i>
                            {{ $recherche !== '' || $du || $au ? 'Aucun paiement ne correspond.' : 'Aucun revenu enregistré pour cette catégorie.' }}
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($this->paiements->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">{{ $this->paiements->links() }}</div>
        @endif
    </div>
</div>
