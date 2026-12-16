<x-qp.section :titre="$pre ? '4. Prix et date limite' : '4. Prix et avance'" icone="bi-cash-coin"
              x-data="{ prix: $wire.entangle('prix_total'), avance: $wire.entangle('avance') }">
    @isset($prixGrille)
        {{-- Prix de la grille tarifaire (saison de la date, formule de l'horaire, options cochées) --}}
        @if ($prixGrille)
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                <div>
                    <p><i class="bi bi-cash-stack"></i> <b>Prix de la grille : {{ \App\Support\Format::montant($prixGrille['total']) }}</b>
                        <span class="text-emerald-800">· {{ $prixGrille['saison']->nom }} · {{ $prixGrille['formule']->nom }}</span></p>
                    <p class="text-xs text-emerald-800">{{ $prixGrille['formule']->nom }} : {{ \App\Support\Format::montant($prixGrille['prix']) }}
                        @foreach ($prixGrille['options'] as $o => $sup) · {{ $o }} : + {{ \App\Support\Format::montant($sup) }}@endforeach
                        @if ($prixGrille['sans_prix']) · <span class="text-amber-800">sans prix dans la grille : {{ implode(', ', $prixGrille['sans_prix']) }}</span>@endif
                        @if ($prixGrille['note']) · {{ $prixGrille['note'] }}@endif</p>
                </div>
                <button type="button" wire:click="appliquerPrixConseille" class="qp-bouton py-1.5 text-sm"><i class="bi bi-arrow-down-circle"></i> Utiliser ce prix</button>
            </div>
        @else
            <p class="mb-4 text-xs text-gray-500"><i class="bi bi-info-circle"></i> Pas de prix dans la grille tarifaire pour cette salle, cette date et cet horaire.</p>
        @endif
    @endisset
    <div class="grid gap-4 sm:grid-cols-3">
        <div>
            <label for="prix_total" class="qp-label">Prix total ({{ config('queenpark.devise') }}) <span class="text-red-600">*</span></label>
            <input x-model="prix" id="prix_total" type="number" step="0.001" min="0" required class="qp-champ font-semibold">
            @error('prix_total') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        @if ($pre)
            <div class="sm:col-span-2">
                <label for="date_limite" class="qp-label">Date limite de paiement <span class="text-red-600">*</span></label>
                <input wire:model="date_limite" id="date_limite" type="date" min="{{ today()->toDateString() }}" max="{{ $date_reservation }}" required class="qp-champ">
                <p class="mt-1 text-xs text-red-700"><i class="bi bi-exclamation-triangle"></i> Passé ce délai, la salle est libérée.</p>
                @error('date_limite') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
        @else
            <div>
                <label for="avance" class="qp-label">Avance payée ({{ config('queenpark.devise') }}) <span class="text-red-600">*</span></label>
                <input x-model="avance" id="avance" type="number" step="0.001" min="0" required class="qp-champ font-semibold">
                @error('avance') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <p class="qp-label">Reste à payer</p>
                <p class="rounded-lg px-3 py-2.5 font-bold tabular-nums"
                   :class="(+avance || 0) > (+prix || 0) ? 'bg-red-50 text-red-700' : 'bg-qp-50 text-qp-900'"
                   x-text="(+avance || 0) > (+prix || 0) ? 'L\'avance dépasse le prix' : (Math.max(0, (+prix || 0) - (+avance || 0))).toLocaleString('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' {{ config('queenpark.devise') }}'"></p>
            </div>
        @endif
    </div>
</x-qp.section>
