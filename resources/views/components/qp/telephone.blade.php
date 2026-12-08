@props(['index', 'label', 'obligatoire' => false, 'exemple' => 'Le marié', 'modele' => 'telephones'])
<div>
    <label class="qp-label" for="tel{{ $index }}">{{ $label }}@if ($obligatoire) <span class="text-red-600">*</span>@endif</label>
    <div class="flex rounded-lg shadow-sm">
        <span class="inline-flex items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 px-2.5 text-gray-500"><i class="bi bi-telephone"></i></span>
        <input wire:model="{{ $modele }}.{{ $index }}.numero" id="tel{{ $index }}" type="tel" maxlength="20" placeholder="Numéro"
               class="qp-champ rounded-none shadow-none" @if ($obligatoire) required @endif>
        <input wire:model="{{ $modele }}.{{ $index }}.nom" type="text" maxlength="40" placeholder="À qui ? (ex. {{ $exemple }})" aria-label="À qui ? ({{ $label }})"
               class="qp-champ -ml-px rounded-l-none shadow-none" @if ($obligatoire) required @endif>
    </div>
    @error($modele.'.'.$index.'.numero') <p class="qp-erreur">{{ $message }}</p> @enderror
    @error($modele.'.'.$index.'.nom') <p class="qp-erreur">{{ $message }}</p> @enderror
</div>
