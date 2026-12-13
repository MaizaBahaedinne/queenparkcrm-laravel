{{-- Impression automatique de la fiche d'une pré-réservation (trait App\Livewire\Concerns\ReimpressionPre). $r : la réservation. --}}
@php
    $actif = \App\Services\Impression\ImpressionService::actif();
    $derniere = \App\Services\Impression\ImpressionService::derniere($r);
@endphp
@if ($actif || $derniere)
    <span class="inline-flex flex-wrap items-center gap-2">
        @if ($derniere)
            <span class="rounded-lg bg-white/80 px-2 py-1 text-xs font-semibold text-gray-900" title="{{ $derniere->erreur }}">
                <i class="bi bi-printer"></i>
                @switch($derniere->etat)
                    @case('imprimee') Imprimée le {{ $derniere->imprimee_le?->format('d/m à H:i') }} @break
                    @case('erreur') Erreur d'impression @break
                    @case('ignoree') Non imprimée @break
                    @default En attente d'impression
                @endswitch
            </span>
        @endif
        @if ($actif && $r->estPreContrat() && ! $r->estAnnulee() && auth()->user()->can('gerer') && ! in_array($derniere?->etat, ['en_attente', 'en_cours'], true))
            <button type="button" wire:click="reimprimerPre" class="rounded-lg bg-white px-3 py-1 text-gray-900 hover:bg-amber-50"><i class="bi bi-printer-fill"></i> {{ $derniere ? 'Réimprimer' : 'Imprimer' }}</button>
        @endif
    </span>
@endif
