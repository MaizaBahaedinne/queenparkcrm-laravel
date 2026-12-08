{{-- Historique des modifications d'une réservation $r. --}}
@php use App\Models\HistoriqueModification; use App\Support\Format; @endphp
<ol class="space-y-4 text-sm">
    @forelse ($r->historique as $h)
        <li wire:key="h{{ $h->id }}" class="border-l-2 border-qp-200 pl-3">
            <p class="font-medium text-gray-900">{{ HistoriqueModification::texte($h->action) }}</p>
            <p class="text-xs text-gray-500">{{ $h->modifie_par ?: '—' }} · {{ Format::date($h->date_modification, 'd/m/Y H\hi') }}</p>
            @if ($h->details_ancien || $h->details_nouveau)
                <div @class(['mt-1.5 grid gap-2 text-xs', 'grid-cols-2' => $h->details_ancien && $h->details_nouveau])>
                    @if ($h->details_ancien)<p class="whitespace-pre-line rounded bg-red-50 p-2 text-red-800">{{ HistoriqueModification::texte($h->details_ancien) }}</p>@endif
                    @if ($h->details_nouveau)<p class="whitespace-pre-line rounded bg-emerald-50 p-2 text-emerald-800">{{ HistoriqueModification::texte($h->details_nouveau) }}</p>@endif
                </div>
            @endif
        </li>
    @empty
        <li class="text-gray-500">Aucune modification.</li>
    @endforelse
</ol>
