{{-- Client d'un service réservé sans contrat de salle (trait App\Livewire\Concerns\ClientExterne).
     $pre : pré-réservation → noms des mariés et prénom facultatifs. --}}
@php $pre = $pre ?? false; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="noms_maries" class="qp-label">Noms des mariés / célébrants @if ($pre)<span class="font-normal text-gray-500">(facultatif)</span>@else<span class="text-red-600">*</span>@endif</label>
        <input wire:model="noms_maries" x-noms-maries id="noms_maries" maxlength="150" @required(! $pre) class="qp-champ" placeholder="Ex. Ahmed &amp; Sarra">
        <p class="mt-1 text-xs text-slate-500">Format : Prénom &amp; Prénom (« - », « / » ou « et » sont remplacés par « &amp; »)</p>
        @error('noms_maries') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="cin" class="qp-label">CIN</label>
        <input wire:model.blur="cin" id="cin" maxlength="20" x-on:input="if (/^\d{8}$/.test($el.value.trim())) $wire.set('cin', $el.value.trim())" inputmode="text" autocomplete="off" class="qp-champ" placeholder="8 chiffres : recherche automatique">
        <p wire:loading wire:target="cin" class="mt-1 text-xs text-gray-500">Recherche…</p>
        @if ($messageCin)<p class="mt-1 text-xs font-semibold text-emerald-700"><i class="bi bi-check-circle"></i> {{ $messageCin }}</p>@endif
        @error('cin') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="date_delivrance" class="qp-label">Délivrée le</label>
        <input wire:model="date_delivrance" id="date_delivrance" type="date" max="{{ today()->toDateString() }}" class="qp-champ">
        @error('date_delivrance') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="nom_client" class="qp-label">Nom <span class="text-red-600">*</span></label>
        <input wire:model="nom_client" id="nom_client" maxlength="100" required class="qp-champ">
        @error('nom_client') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="prenom_client" class="qp-label">Prénom @if ($pre)<span class="font-normal text-gray-500">(facultatif)</span>@else<span class="text-red-600">*</span>@endif</label>
        <input wire:model="prenom_client" id="prenom_client" maxlength="100" @required(! $pre) class="qp-champ">
        @error('prenom_client') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label for="adresse" class="qp-label">Adresse</label>
        <input wire:model="adresse" id="adresse" maxlength="500" class="qp-champ">
        @error('adresse') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <x-qp.telephone :index="1" label="Téléphone 1" :obligatoire="true" exemple="Le marié" />
    <x-qp.telephone :index="2" label="Téléphone 2" exemple="La mère" />
    <x-qp.telephone :index="3" label="Téléphone 3" exemple="Le père" />
    <x-qp.whatsapp />
</div>
