<div class="qp-carte mx-auto max-w-md p-8">
    <h1 class="text-2xl font-bold text-qp-900">Bienvenue</h1>
    <p class="mt-1 text-sm text-gray-500">Connectez-vous avec l'identifiant reçu de Queen Park.</p>

    <form wire:submit="connecter" class="mt-7 space-y-5">
        <div>
            <label for="identifiant" class="qp-label">Identifiant</label>
            <input wire:model="identifiant" id="identifiant" type="text" autocomplete="username" autofocus required class="qp-champ">
            @error('identifiant') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="mot_de_passe" class="qp-label">Mot de passe</label>
            <input wire:model="mot_de_passe" id="mot_de_passe" type="password" autocomplete="current-password" required class="qp-champ">
            @error('mot_de_passe') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="qp-bouton w-full" wire:loading.attr="disabled">Se connecter</button>
    </form>
</div>
