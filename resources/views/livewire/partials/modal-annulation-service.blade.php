{{-- Fenêtre d'annulation d'un service $r. Variables : $titreAnnulation, $resumeAnnulation. Le composant fournit annuler(). --}}
<h2 id="titre-edition" class="text-lg font-bold text-red-800"><i class="bi bi-x-octagon"></i> {{ $titreAnnulation }}</h2>
<p class="mt-1 text-sm text-gray-600">{{ $resumeAnnulation }}
    @if ($r->id_contrat_salle) Le contrat de salle reste valable. @endif</p>
<form wire:submit="annuler" wire:confirm="Confirmer : {{ mb_strtolower($titreAnnulation) }} ?" class="mt-5 space-y-4">
    <div>
        <label for="motif_choix" class="qp-label">Motif / السبب <span class="text-red-600">*</span></label>
        <select wire:model.live="motif_choix" id="motif_choix" required class="qp-champ">
            <option value="">— Choisir —</option>
            @foreach (\App\Services\Annulations\AnnulationService::motifs($r->type_service) as $m)<option value="{{ $m }}">{{ $m }}</option>@endforeach
            <option value="autre">Autre / سبب آخر</option>
        </select>
        @error('motif_choix') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="motif_details" class="qp-label">{{ $motif_choix === 'autre' ? 'Motif' : 'Détails (facultatif)' }}</label>
        <textarea wire:model="motif_details" id="motif_details" rows="3" maxlength="400" class="qp-champ"
                  placeholder="{{ $motif_choix === 'autre' ? 'Écrivez le motif / اكتب السبب' : 'Détails / تفاصيل' }}"></textarea>
        @error('motif_details') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <p class="text-xs text-gray-500"><i class="bi bi-printer"></i> Ensuite, la feuille d'annulation s'ouvre pour être imprimée et signée par le client.</p>
    <div class="flex justify-end gap-3">
        <button type="button" wire:click="fermer" class="qp-bouton-clair">Retour</button>
        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-red-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-60" wire:loading.attr="disabled">
            <i class="bi bi-x-octagon"></i> {{ $titreAnnulation }}
        </button>
    </div>
</form>
