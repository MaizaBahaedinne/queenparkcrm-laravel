<x-qp.section :titre="$pre ? '3. Contact' : '3. Le client'" icone="bi-person-vcard">
    @unless ($pre)
        @include('livewire.salles.partials.scan-cin')
    @endunless
    <div class="grid gap-4 sm:grid-cols-2">
        @unless ($pre)
            <div>
                <label for="cin" class="qp-label">CIN <span class="text-red-600">*</span></label>
                <input wire:model.blur="cin" id="cin" type="text" maxlength="20" required x-on:input="if (/^\d{8}$/.test($el.value.trim())) $wire.set('cin', $el.value.trim())" inputmode="text" autocomplete="off" class="qp-champ" placeholder="8 chiffres : recherche automatique">
                <p wire:loading wire:target="cin" class="mt-1 text-xs text-gray-500">Recherche…</p>
                @if ($messageCin)<p class="mt-1 text-xs font-semibold text-emerald-700"><i class="bi bi-check-circle"></i> {{ $messageCin }}</p>@endif
                @error('cin') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="date_delivrance" class="qp-label">Délivrée le <span class="text-red-600">*</span></label>
                <input wire:model="date_delivrance" id="date_delivrance" type="date" max="{{ today()->toDateString() }}" required class="qp-champ">
                @error('date_delivrance') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
        @endunless
        <div @class(['sm:col-span-2' => $pre])>
            <label for="nom_client" class="qp-label">Nom <span class="text-red-600">*</span></label>
            <input wire:model="nom_client" id="nom_client" type="text" maxlength="100" required class="qp-champ">
            @error('nom_client') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        @unless ($pre)
            <div>
                <label for="prenom_client" class="qp-label">Prénom <span class="text-red-600">*</span></label>
                <input wire:model="prenom_client" id="prenom_client" type="text" maxlength="100" required class="qp-champ">
                @error('prenom_client') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="adresse" class="qp-label">Adresse <span class="text-red-600">*</span></label>
                <input wire:model="adresse" id="adresse" type="text" maxlength="500" placeholder="Rue, cité, ville…" required class="qp-champ">
                @error('adresse') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="wilaya" class="qp-label">Wilaya <span class="text-red-600">*</span></label>
                <select wire:model="wilaya" id="wilaya" required class="qp-champ">
                    <option value="">— Choisir —</option>
                    @foreach (config('queenpark.wilayas') as $w)<option>{{ $w }}</option>@endforeach
                </select>
                @error('wilaya') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
        @endunless
        <x-qp.telephone :index="1" label="Téléphone 1" :obligatoire="true" exemple="Le marié" />
        <x-qp.telephone :index="2" label="Téléphone 2" exemple="La mère" />
        @unless ($pre)
            <x-qp.telephone :index="3" label="Téléphone 3" exemple="Le père" />
        @endunless
        <x-qp.whatsapp />
        <x-qp.email />
    </div>
</x-qp.section>
