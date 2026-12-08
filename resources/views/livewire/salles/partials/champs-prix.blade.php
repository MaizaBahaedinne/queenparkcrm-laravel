<x-qp.section :titre="$pre ? '4. Prix et date limite' : '4. Prix et avance'" icone="bi-cash-coin"
              x-data="{ prix: $wire.entangle('prix_total'), avance: $wire.entangle('avance') }">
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
