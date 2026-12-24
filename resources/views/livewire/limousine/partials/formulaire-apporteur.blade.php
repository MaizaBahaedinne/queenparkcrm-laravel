{{-- Fenêtre « Nouveau partenaire / Modifier » (trait App\Livewire\Limousine\Concerns\FormulaireApporteur). --}}
@if ($formulaireOuvert)
    @teleport('body')
    <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-10" x-data @keydown.escape.window="$wire.fermerFormulaire()">
        <div class="qp-carte w-full max-w-2xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-apporteur">
            <h2 id="titre-apporteur" class="text-lg font-bold text-qp-900">{{ $formulaireId ? 'Modifier le partenaire' : 'Nouveau partenaire' }}</h2>
            <form wire:submit="enregistrerFormulaire" class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="ap-nom" class="qp-label">Nom <span class="text-red-600">*</span></label>
                    <input wire:model="formulaire.nom" id="ap-nom" type="text" maxlength="150" required class="qp-champ" placeholder="Ex. : Hôtel Les Jasmins">
                    @error('formulaire.nom') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ap-type" class="qp-label">Type</label>
                    <select wire:model="formulaire.type" id="ap-type" class="qp-champ">
                        <option value="">—</option>
                        @foreach (\App\Models\PartenaireApporteur::TYPES as $cle => $libelle)
                            <option value="{{ $cle }}">{{ $libelle }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ap-contact" class="qp-label">Personne à contacter</label>
                    <input wire:model="formulaire.contact" id="ap-contact" type="text" maxlength="150" class="qp-champ">
                </div>
                <div>
                    <label for="ap-tel" class="qp-label">Téléphone <span class="text-red-600">*</span></label>
                    <div class="flex">
                        <span class="inline-flex items-center rounded-s-lg border border-e-0 border-gray-300 bg-gray-50 px-3 text-sm font-semibold text-gray-600">+216</span>
                        <input wire:model="formulaire.telephone" id="ap-tel" type="tel" inputmode="tel" maxlength="20" required class="qp-champ rounded-s-none" placeholder="22 123 456">
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Sert à la connexion à son espace (avec son code à 6 chiffres).</p>
                    @error('formulaire.telephone') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ap-email" class="qp-label">E-mail</label>
                    <input wire:model="formulaire.email" id="ap-email" type="email" maxlength="150" class="qp-champ">
                    @error('formulaire.email') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-end">
                    <label class="inline-flex cursor-pointer items-center gap-2 pb-2.5 text-sm font-medium text-gray-700">
                        <input wire:model="formulaire.actif" type="checkbox" class="size-4 rounded border-gray-300 text-marque-700"> Actif (peut se connecter et envoyer des demandes)
                    </label>
                </div>
                <div class="sm:col-span-2">
                    <label for="ap-notes" class="qp-label">Notes (internes)</label>
                    <textarea wire:model="formulaire.notes" id="ap-notes" rows="2" maxlength="1000" class="qp-champ"></textarea>
                </div>
                <div class="flex justify-end gap-3 sm:col-span-2">
                    <button type="button" wire:click="fermerFormulaire" class="qp-bouton-clair">Annuler</button>
                    <button type="submit" class="qp-bouton" wire:loading.attr="disabled">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
    @endteleport
@endif
