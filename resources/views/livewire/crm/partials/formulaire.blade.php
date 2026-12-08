{{-- Fenêtre « Nouveau prospect / Modifier le prospect » (trait FormulaireProspect) --}}
@if ($formulaireOuvert)
    <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-10" x-on:keydown.escape.window="$wire.fermerFormulaire()">
        <div class="qp-carte w-full max-w-2xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-prospect">
            <h2 id="titre-prospect" class="text-lg font-bold text-qp-900"><i class="bi bi-person-plus"></i> {{ $titre }}</h2>
            <form wire:submit="enregistrer" class="mt-4 space-y-5">
                <fieldset class="grid gap-4 sm:grid-cols-2">
                    <legend class="mb-2 text-sm font-semibold text-qp-800">Contact</legend>
                    <div>
                        <label for="p-nom" class="qp-label">Nom <span class="text-red-600">*</span></label>
                        <input id="p-nom" wire:model="f.nom" class="qp-champ" required maxlength="100" autocomplete="off">
                        @error('f.nom') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="p-prenom" class="qp-label">Prénom</label>
                        <input id="p-prenom" wire:model="f.prenom" class="qp-champ" maxlength="100" autocomplete="off">
                    </div>
                    <div>
                        <label for="p-tel" class="qp-label">Téléphone <span class="text-red-600">*</span></label>
                        <input id="p-tel" wire:model="f.telephone" type="tel" class="qp-champ" required placeholder="22 123 456">
                        @error('f.telephone') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="p-tel2" class="qp-label">Téléphone 2</label>
                        <input id="p-tel2" wire:model="f.telephone2" type="tel" class="qp-champ">
                        @error('f.telephone2') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="p-email" class="qp-label">E-mail <span class="font-normal text-gray-400">(facultatif)</span></label>
                        <input id="p-email" wire:model="f.email" type="email" class="qp-champ" maxlength="150" placeholder="nom@exemple.com" autocomplete="off">
                        @error('f.email') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="p-source" class="qp-label">Source (d'où vient-il ?)</label>
                        <select id="p-source" wire:model="f.source" class="qp-champ">
                            <option value="">— Choisir —</option>
                            @foreach (config('queenpark.sources_client') as $s)<option>{{ $s }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="p-wilaya" class="qp-label">Wilaya</label>
                        <select id="p-wilaya" wire:model="f.wilaya" class="qp-champ">
                            <option value="">— Choisir —</option>
                            @foreach (config('queenpark.wilayas') as $w)<option>{{ $w }}</option>@endforeach
                        </select>
                        @error('f.wilaya') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </fieldset>

                <fieldset class="grid gap-4 sm:grid-cols-2">
                    <legend class="mb-2 text-sm font-semibold text-qp-800">Projet</legend>
                    <div>
                        <label for="p-type" class="qp-label">Événement</label>
                        <select id="p-type" wire:model="f.type_evenement" class="qp-champ">
                            <option value="">— Choisir —</option>
                            @foreach (config('queenpark.types_evenement') as $t)<option>{{ $t }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="p-date" class="qp-label">Date souhaitée</label>
                        <input id="p-date" wire:model="f.date_souhaitee" type="date" class="qp-champ">
                        @error('f.date_souhaitee') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="p-salle" class="qp-label">Salle souhaitée</label>
                        <select id="p-salle" wire:model="f.id_salle" class="qp-champ">
                            <option value="">— Pas encore choisie —</option>
                            @foreach ($this->salles as $s)<option value="{{ $s->id }}">{{ $s->nom }}</option>@endforeach
                        </select>
                        @error('f.id_salle') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="p-invites" class="qp-label">Invités</label>
                            <input id="p-invites" wire:model="f.nombre_invites" type="number" min="1" class="qp-champ">
                            @error('f.nombre_invites') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="p-budget" class="qp-label">Budget (TND)</label>
                            <input id="p-budget" wire:model="f.budget" inputmode="decimal" class="qp-champ">
                            @error('f.budget') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="p-notes" class="qp-label">Notes</label>
                        <textarea id="p-notes" wire:model="f.notes" rows="2" maxlength="2000" class="qp-champ"></textarea>
                    </div>
                    <div>
                        <label for="p-relance" class="qp-label">Prochaine relance</label>
                        <input id="p-relance" wire:model="f.date_relance" type="date" class="qp-champ">
                        @error('f.date_relance') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </fieldset>

                <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
                    <button type="button" wire:click="fermerFormulaire" class="qp-bouton-clair">Annuler</button>
                    <button type="submit" class="qp-bouton" wire:loading.attr="disabled"><i class="bi bi-check-lg"></i> Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
@endif
