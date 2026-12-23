<x-qp.section titre="2. L'événement" icone="bi-stars">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="type_evenement" class="qp-label">Type d'événement <span class="text-red-600">*</span></label>
            <select wire:model="type_evenement" id="type_evenement" required class="qp-champ">
                <option value="">— Choisir —</option>
                @foreach (config('queenpark.types_evenement') as $t)<option>{{ $t }}</option>@endforeach
            </select>
            @error('type_evenement') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="nombre_invites" class="qp-label">Nombre d'invités <span class="text-red-600">*</span></label>
            <input wire:model="nombre_invites" id="nombre_invites" type="number" min="1" max="{{ config('queenpark.salles.invites_max') }}" required class="qp-champ">
            @error('nombre_invites') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="noms_maries" class="qp-label">Noms des mariés <span class="text-red-600">*</span></label>
            <input wire:model="noms_maries" x-noms-maries id="noms_maries" type="text" maxlength="150" placeholder="Ex. Ahmed & Sarah" required class="qp-champ">
            <p class="mt-1 text-xs text-slate-500">Format : Prénom &amp; Prénom (« - », « / » ou « et » sont remplacés par « &amp; »)</p>
            @error('noms_maries') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <fieldset class="sm:col-span-2">
            <legend class="qp-label">Options</legend>
            <div class="flex flex-wrap gap-3">
                @foreach (config('queenpark.options_salle') as $i => $o)
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm has-checked:border-marque-600 has-checked:bg-qp-50">
                        <input type="checkbox" wire:model.live="options" value="{{ $o }}" class="size-4 accent-marque-800"> {{ $o }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        @unless ($pre)
            <div class="sm:col-span-2">
                <label for="source_client" class="qp-label">D'où le client a-t-il connu Queen Park ?</label>
                <select wire:model="source_client" id="source_client" class="qp-champ">
                    <option value="">— Choisir —</option>
                    @foreach (config('queenpark.sources_client') as $s)<option>{{ $s }}</option>@endforeach
                </select>
            </div>
        @endunless
    </div>
</x-qp.section>
