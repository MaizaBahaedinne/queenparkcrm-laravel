{{-- Aide d'écriture sous un champ « Nature » d'entrée : correction faite (avec « Annuler ») ou propositions. Variables : $chemin, $aides. --}}
@props(['chemin', 'aides' => []])
@if ($a = $aides[$chemin] ?? null)
    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs" role="status">
        @if ($a['avant'] !== '')
            <span class="text-emerald-700"><i class="bi bi-magic"></i> Corrigé · vous aviez écrit « {{ $a['avant'] }} »</span>
            <button type="button" wire:click="annulerCorrection('{{ $chemin }}')" class="font-semibold text-gray-500 underline hover:text-gray-800">Annuler</button>
        @endif
        @if ($a['suggestions'])
            <span class="text-amber-800"><i class="bi bi-lightbulb"></i> Vouliez-vous dire <span dir="rtl" lang="ar">(هل تقصد)</span> :</span>
            @foreach ($a['suggestions'] as $s)
                <button type="button" wire:click="choisirSuggestion('{{ $chemin }}', {{ \Illuminate\Support\Js::from($s) }})" class="rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-900 hover:bg-amber-200">{{ $s }}</button>
            @endforeach
        @endif
    </div>
@endif
