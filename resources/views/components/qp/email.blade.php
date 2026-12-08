@props(['modele' => 'email'])
<div>
    <label class="qp-label" for="champ-{{ str_replace('.', '-', $modele) }}"><i class="bi bi-envelope text-qp-700"></i> E-mail <span class="font-normal text-gray-400">(facultatif)</span></label>
    <input wire:model="{{ $modele }}" id="champ-{{ str_replace('.', '-', $modele) }}" type="email" maxlength="150" placeholder="nom@exemple.com" autocomplete="off" class="qp-champ">
    @error($modele) <p class="qp-erreur">{{ $message }}</p> @enderror
</div>
