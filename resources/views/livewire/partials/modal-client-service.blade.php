{{-- Contenu de la fenêtre « Modifier le client » (trait App\Livewire\Concerns\EditionClientService). --}}
<h2 id="titre-edition" class="text-lg font-bold text-qp-900">Modifier le client</h2>
<form wire:submit="enregistrerClient" class="mt-5 grid gap-4 sm:grid-cols-2">
    @foreach (['noms_maries' => 'Noms des mariés', 'nom_client' => 'Nom', 'prenom_client' => 'Prénom', 'cin' => 'CIN'] as $champ => $label)
        <div @class(['sm:col-span-2' => $champ === 'noms_maries'])>
            <label for="cl-{{ $champ }}" class="qp-label">{{ $label }}</label>
            <input wire:model="client.{{ $champ }}" id="cl-{{ $champ }}" type="text" class="qp-champ">
            @error('client.'.$champ) <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
    @endforeach
    <div>
        <label for="cl-date" class="qp-label">CIN délivrée le</label>
        <input wire:model="client.date_delivrance" id="cl-date" type="date" class="qp-champ">
        @error('client.date_delivrance') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="cl-adresse" class="qp-label">Adresse</label>
        <input wire:model="client.adresse" id="cl-adresse" type="text" class="qp-champ">
    </div>
    <x-qp.telephone :index="1" label="Téléphone 1" :obligatoire="true" />
    <x-qp.telephone :index="2" label="Téléphone 2" exemple="La mère" />
    <x-qp.telephone :index="3" label="Téléphone 3" exemple="Le père" />
    <x-qp.whatsapp />
    <div class="flex justify-end gap-3 sm:col-span-2">
        <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
        <button type="submit" class="qp-bouton" wire:loading.attr="disabled">Enregistrer</button>
    </div>
</form>
