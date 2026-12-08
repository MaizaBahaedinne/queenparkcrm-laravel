<div>
    <label class="qp-label" for="whatsapp_numero"><i class="bi bi-whatsapp text-emerald-600"></i> Numéro WhatsApp <span class="font-normal text-gray-400">(facultatif)</span></label>
    <div class="flex rounded-lg shadow-sm">
        <select wire:model="whatsapp_pays" aria-label="Pays" class="qp-champ w-40 rounded-r-none shadow-none">
            @foreach (config('pays') as [$iso, $nom, $code])
                <option value="{{ $iso }}">{{ $nom }} (+{{ $code }})</option>
            @endforeach
        </select>
        <input wire:model="whatsapp_numero" id="whatsapp_numero" type="tel" maxlength="20" placeholder="Ex. 22 123 456" class="qp-champ -ml-px rounded-l-none shadow-none">
    </div>
    <p class="mt-1 text-xs text-gray-500">Laissé vide, les messages WhatsApp vont au téléphone 1.</p>
    @error('whatsapp_numero') <p class="qp-erreur">{{ $message }}</p> @enderror
</div>
