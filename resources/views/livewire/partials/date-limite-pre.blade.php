{{-- Date limite de paiement d'une pré-réservation (trait App\Livewire\Concerns\ModePreReservation). --}}
<div>
    <label for="date_limite" class="qp-label">Date limite de paiement <span class="text-red-600">*</span></label>
    <input wire:model="date_limite" id="date_limite" type="date" min="{{ today()->toDateString() }}" @if ($date_reservation) max="{{ $date_reservation }}" @endif required class="qp-champ">
    <p class="mt-1 text-xs text-red-700"><i class="bi bi-exclamation-triangle"></i> Passé ce délai, la pré-réservation est annulée automatiquement.</p>
    @error('date_limite') <p class="qp-erreur">{{ $message }}</p> @enderror
</div>
