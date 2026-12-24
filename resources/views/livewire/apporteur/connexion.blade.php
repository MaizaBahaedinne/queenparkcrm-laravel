<div class="mx-auto max-w-md">
    <div class="qp-carte overflow-hidden">
        <div class="bg-marque-800 px-8 py-7 text-center text-white">
            <img src="{{ asset('images/q-couronne.png') }}" alt="" class="mx-auto h-14 w-auto">
            <h1 class="mt-3 text-2xl font-bold">Espace partenaire</h1>
            <p class="mt-1 text-sm text-marque-200">Réservez la limousine pour vos clients et suivez vos courses.</p>
        </div>

        <div class="p-8">
            @if (session('acces_direct'))
                <p class="mb-5 rounded-lg bg-amber-50 px-3 py-2 text-sm font-medium text-amber-900" role="alert"><i class="bi bi-exclamation-triangle"></i> {{ session('acces_direct') }}</p>
            @endif
            <form wire:submit="connecter" class="space-y-5">
                <div>
                    <label for="telephone" class="qp-label">Numéro du partenaire</label>
                    <div class="flex">
                        <span class="inline-flex items-center rounded-s-lg border border-e-0 border-gray-300 bg-gray-50 px-3 text-sm font-semibold text-gray-600">+216</span>
                        <input wire:model="telephone" id="telephone" type="tel" inputmode="tel" autocomplete="tel-national" placeholder="22 123 456" autofocus required maxlength="30" class="qp-champ rounded-s-none">
                    </div>
                    @error('telephone') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="code" class="qp-label">Code d'accès</label>
                    <input wire:model="code" id="code" type="text" inputmode="numeric" autocomplete="off" maxlength="7" required
                           class="qp-champ text-center font-mono text-2xl tracking-[0.5em]" placeholder="••••••">
                    <p class="mt-1 text-xs text-gray-500">Le code à 6 chiffres donné par Queen Park.</p>
                    @error('code') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="qp-bouton w-full" wire:loading.attr="disabled">Se connecter</button>
                <p class="text-center text-sm text-gray-600">Pas de code, ou code perdu ?
                    <a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="font-semibold text-qp-700 hover:underline"><i class="bi bi-whatsapp"></i> Demandez-le à Queen Park</a></p>
            </form>
        </div>
    </div>
    <p class="mt-4 text-center text-xs text-gray-500"><i class="bi bi-lock"></i> Ne communiquez votre code d'accès à personne.</p>
</div>
