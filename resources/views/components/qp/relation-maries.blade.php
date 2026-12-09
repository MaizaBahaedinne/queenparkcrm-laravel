@props(['champ' => 'relation'])
{{-- Lien du réceptionnaire avec les mariés : grosses pastilles faciles à toucher sur téléphone. --}}
<fieldset {{ $attributes }}>
    <legend class="mb-2 block w-full text-center text-base font-semibold text-qp-900 sm:text-lg">Relation avec les mariés <span class="block text-sm font-normal text-gray-500" dir="rtl" lang="ar">(صلة القرابة مع العروسين)</span></legend>
    <div class="flex flex-wrap justify-center gap-2" role="radiogroup" aria-label="Relation avec les mariés">
        @foreach (\App\Services\JourJ\JourJService::RELATIONS as $cle => $libelle)
            <label wire:key="relation-{{ $cle }}" class="cursor-pointer rounded-full border-2 border-gray-200 bg-surface px-4 py-2 text-sm font-semibold text-gray-600 transition select-none hover:border-qp-300 has-checked:border-marque-700 has-checked:bg-marque-800 has-checked:text-white has-focus-visible:ring-2 has-focus-visible:ring-qp-400">
                <input type="radio" wire:model="{{ $champ }}" value="{{ $cle }}" class="sr-only"> {{ $libelle }}
            </label>
        @endforeach
    </div>
    @error($champ) <p class="qp-erreur text-center">{{ $message }}</p> @enderror
</fieldset>
