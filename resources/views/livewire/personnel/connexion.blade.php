<div>
    <div class="mb-8 lg:hidden">
        <span class="inline-flex rounded-xl bg-qp-800 p-2.5">
            <img src="{{ asset('images/q-menu.png') }}" alt="" class="h-10 w-auto">
        </span>
    </div>

    <h1 class="text-2xl font-bold text-qp-900">Connexion</h1>
    <p class="mt-1 text-sm text-gray-500">Entrez votre e-mail et votre mot de passe.</p>

    <form wire:submit="connecter" class="mt-8 space-y-5">
        <div>
            <label for="email" class="qp-label">E-mail</label>
            <input wire:model="email" id="email" type="email" autocomplete="username" autofocus required class="qp-champ">
            @error('email') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="mot_de_passe" class="qp-label">Mot de passe</label>
            <input wire:model="mot_de_passe" id="mot_de_passe" type="password" autocomplete="current-password" required class="qp-champ">
            @error('mot_de_passe') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="qp-bouton w-full" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="connecter">Se connecter</span>
            <span wire:loading wire:target="connecter">Connexion…</span>
        </button>
    </form>
</div>
