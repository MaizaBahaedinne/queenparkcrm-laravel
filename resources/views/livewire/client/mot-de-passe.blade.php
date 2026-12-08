<div class="qp-carte mx-auto max-w-md p-8">
    <h1 class="text-2xl font-bold text-qp-900">{{ $premiere_fois ? 'Choisissez votre mot de passe' : 'Changer le mot de passe' }}</h1>
    @if ($premiere_fois)
        <p class="mt-2 rounded-lg bg-qp-50 p-3 text-sm text-qp-800">
            <i class="bi bi-info-circle me-1"></i> Pour votre sécurité, remplacez le mot de passe provisoire reçu par message.
        </p>
    @endif

    <form wire:submit="enregistrer" class="mt-6 space-y-5">
        <div>
            <label for="actuel" class="qp-label">Mot de passe actuel</label>
            <input wire:model="actuel" id="actuel" type="password" autocomplete="current-password" required class="qp-champ">
            @error('actuel') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="nouveau" class="qp-label">Nouveau mot de passe <span class="font-normal text-gray-400">(8 caractères minimum)</span></label>
            <input wire:model="nouveau" id="nouveau" type="password" autocomplete="new-password" required minlength="8" class="qp-champ">
            @error('nouveau') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="nouveau_confirmation" class="qp-label">Confirmer le nouveau mot de passe</label>
            <input wire:model="nouveau_confirmation" id="nouveau_confirmation" type="password" autocomplete="new-password" required class="qp-champ">
        </div>
        <button type="submit" class="qp-bouton w-full" wire:loading.attr="disabled">Enregistrer</button>
    </form>
</div>
