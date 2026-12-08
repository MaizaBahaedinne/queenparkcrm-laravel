{{-- Bloc paiements d'une réservation $r (prix, encaissé, reste, encaisser, liste). Le composant fournit peutEncaisser() et encaisser(). --}}
@php use App\Support\Format; $encaisse = (float) $r->avance; $pourcentage = (float) $r->prix_total > 0 ? min(100, round($encaisse / (float) $r->prix_total * 100)) : 0; @endphp
<div class="grid gap-4 sm:grid-cols-3">
    <div><p class="text-sm text-gray-500">Prix total</p><p class="text-xl font-bold tabular-nums text-qp-900">{{ Format::montant($r->prix_total) }}</p></div>
    <div><p class="text-sm text-gray-500">Encaissé</p><p class="text-xl font-bold tabular-nums text-emerald-700">{{ Format::montant($encaisse) }}</p></div>
    <div><p class="text-sm text-gray-500">Reste</p><p class="text-xl font-bold tabular-nums {{ (float) $r->reste > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ Format::montant($r->reste) }}</p></div>
</div>
<div class="mt-4 h-2 overflow-hidden rounded-full bg-qp-100" role="progressbar" aria-valuenow="{{ $pourcentage }}" aria-valuemin="0" aria-valuemax="100" aria-label="Part encaissée">
    <div class="h-full rounded-full bg-marque-700" style="width: {{ $pourcentage }}%"></div>
</div>

@if ($this->peutEncaisser())
    <form wire:submit="encaisser" class="mt-5 flex flex-wrap items-start gap-3 rounded-xl bg-qp-50 p-4">
        <div class="min-w-48 flex-1">
            <label for="montant" class="qp-label">Nouveau paiement ({{ config('queenpark.devise') }})</label>
            <input wire:model="montant" id="montant" type="number" step="0.001" min="0.001" max="{{ (float) $r->reste }}" required class="qp-champ font-semibold" placeholder="Ex. 100">
            @error('montant') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="qp-bouton mt-7" wire:loading.attr="disabled" wire:target="encaisser"><i class="bi bi-plus-circle"></i> Encaisser</button>
        <button type="button" wire:click="$set('montant', '{{ (float) $r->reste }}')" class="qp-bouton-clair mt-7">Solder ({{ Format::montant($r->reste) }})</button>
    </form>
@endif

@if ($r->paiements->isNotEmpty())
    <table class="mt-5 w-full text-sm">
        <thead><tr class="border-b border-gray-100 text-left text-gray-500"><th class="py-2 font-medium">Date</th><th class="py-2 font-medium">Reçu par</th><th class="py-2 text-right font-medium">Montant</th></tr></thead>
        <tbody>
            @foreach ($r->paiements as $p)
                <tr class="border-b border-gray-50 last:border-0" wire:key="p{{ $p->id }}">
                    <td class="py-2">{{ Format::date($p->date_paiement, 'd/m/Y H\hi') }}</td>
                    <td class="py-2 text-gray-600">{{ $p->recu_par ?: '—' }}</td>
                    <td class="py-2 text-right font-semibold tabular-nums">{{ Format::montant($p->montant) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <p class="mt-4 text-sm text-gray-500">Aucun paiement enregistré.</p>
@endif
