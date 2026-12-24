<div class="w-full">
    <a href="{{ route('apporteur.accueil') }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Mes réservations</a>

    <div class="mt-2 mb-6">
        <h1 class="qp-titre">Demander une limousine</h1>
        <p class="text-sm text-gray-500"><i class="bi bi-car-front-fill"></i> {{ config('queenpark.limousine.voiture') }} · Queen Park confirme la demande ici, avec le prix.</p>
    </div>

    <form wire:submit="envoyer" class="space-y-6">
        <x-qp.section titre="1. Le passager" icone="bi-person">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="passager_nom" class="qp-label">Nom et prénom <span class="text-red-600">*</span></label>
                    <input wire:model="passager_nom" id="passager_nom" type="text" maxlength="150" required class="qp-champ" autocomplete="off">
                    @error('passager_nom') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="passager_telephone" class="qp-label">Téléphone <span class="text-red-600">*</span></label>
                    <input wire:model="passager_telephone" id="passager_telephone" type="tel" inputmode="tel" maxlength="20" required class="qp-champ" placeholder="22 123 456">
                    @error('passager_telephone') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-qp.section>

        <x-qp.section titre="2. Date et heure" icone="bi-calendar-check">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="date_course" class="qp-label">Date <span class="text-red-600">*</span></label>
                    <input wire:model="date_course" id="date_course" type="date" min="{{ today()->toDateString() }}" required class="qp-champ">
                    @error('date_course') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="heure_debut" class="qp-label">Heure de prise en charge (point 1) <span class="text-red-600">*</span></label>
                    <input wire:model="heure_debut" id="heure_debut" type="time" required class="qp-champ">
                    @error('heure_debut') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            </div>
        </x-qp.section>

        <x-qp.section titre="3. Le trajet" icone="bi-signpost-split">
            @include('livewire.limousine.partials.champs-trajet', ['arriveeFixe' => null, 'passager' => true])
        </x-qp.section>

        <x-qp.section titre="4. Remarque" icone="bi-chat-left-text">
            <label for="remarque" class="sr-only">Remarque</label>
            <textarea wire:model="remarque" id="remarque" rows="3" maxlength="500" class="qp-champ" placeholder="Ex. : vol d'arrivée, nombre de passagers, décoration souhaitée…"></textarea>
            @error('remarque') <p class="qp-erreur">{{ $message }}</p> @enderror
        </x-qp.section>

        @if ($errors->any())
            <p class="rounded-lg bg-red-50 p-3 text-sm font-medium text-red-700"><i class="bi bi-exclamation-circle me-1"></i> Le formulaire contient des erreurs : vérifiez les champs en rouge.</p>
        @endif

        <div class="flex justify-end gap-3">
            <a href="{{ route('apporteur.accueil') }}" wire:navigate class="qp-bouton-clair">Annuler</a>
            <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="envoyer">
                <i class="bi bi-send"></i>
                <span wire:loading.remove wire:target="envoyer">Envoyer la demande</span>
                <span wire:loading wire:target="envoyer">Envoi…</span>
            </button>
        </div>
    </form>

    @include('livewire.limousine.partials.carte', ['sansEnregistrer' => true])
</div>
