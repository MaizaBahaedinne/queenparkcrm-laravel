{{-- Bandeau d'une pré-réservation de service (trait App\Livewire\Concerns\ConfirmationPreService). $r : la réservation. --}}
@if ($r->estPreContrat() && ! $r->estAnnulee())
    <div class="flex flex-wrap items-center justify-between gap-2 bg-amber-400 px-6 py-2 text-sm font-semibold text-gray-900">
        <span>
            <i class="bi bi-hourglass-split me-1"></i> Pré-réservation
            @if ($r->date_limite) · {{ $r->delaiDepasse() ? 'date limite dépassée le' : 'à payer avant le' }} {{ $r->date_limite->format('d/m/Y') }}@endif
        </span>
        <span class="flex flex-wrap items-center gap-2">
            @include('livewire.partials.statut-impression', ['r' => $r])
            <a href="{{ route('pre-reservations.fiche', $r) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js('Fiche de pré-réservation'), url: $el.href })"
               class="rounded-lg bg-white px-3 py-1 text-gray-900 hover:bg-amber-50"><i class="bi bi-printer"></i> Fiche</a>
            @if ($this->peutModifier() && ! $r->delaiDepasse())
                <button type="button" wire:click="confirmerPre" wire:confirm="Confirmer la pré-réservation ? Elle devient une réservation ferme."
                        class="rounded-lg bg-marque-800 px-3 py-1 text-white hover:bg-marque-900"><i class="bi bi-check2-circle"></i> Confirmer la réservation</button>
            @endif
        </span>
    </div>
@endif
