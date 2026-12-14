{{-- 🏢 Gestion des départements du personnel --}}
<h2 id="titre-formulaire" class="text-lg font-bold text-qp-900"><i class="bi bi-building text-qp-600"></i> Départements</h2>
<p class="mt-1 text-sm text-gray-500">Chaque personne du personnel peut être rangée dans un département (dans sa fiche). Supprimer un département ne supprime personne.</p>

<ul class="mt-5 divide-y divide-gray-100">
    @forelse ($this->departements as $dep)
        <li wire:key="dep-{{ $dep->id }}" class="py-2.5">
            <form wire:submit="renommerDepartement({{ $dep->id }})" class="flex flex-wrap items-center gap-2">
                <label for="dep-nom-{{ $dep->id }}" class="sr-only">Nom du département</label>
                <input wire:model="noms_departements.{{ $dep->id }}" id="dep-nom-{{ $dep->id }}" maxlength="100" class="qp-champ min-w-0 flex-1">
                <span class="text-xs text-gray-500">{{ $dep->personnel_count }} personne{{ $dep->personnel_count > 1 ? 's' : '' }}</span>
                <button type="submit" class="qp-bouton-clair px-3 py-1.5 text-xs"><i class="bi bi-check-lg"></i> Renommer</button>
                <button type="button" wire:click="supprimerDepartement({{ $dep->id }})"
                    wire:confirm="Supprimer le département « {{ $dep->nom }} » ?{{ $dep->personnel_count ? ' '.$dep->personnel_count.' personne(s) resteront sans département.' : '' }}"
                    class="rounded-lg border border-red-200 px-3 py-1.5 text-xs text-red-600 hover:bg-red-50" title="Supprimer {{ $dep->nom }}"><i class="bi bi-trash"></i></button>
            </form>
            @error('noms_departements.'.$dep->id) <p class="qp-erreur">{{ $message }}</p> @enderror
        </li>
    @empty
        <li class="py-4 text-sm text-gray-500">Aucun département pour l'instant.</li>
    @endforelse
</ul>

<form wire:submit="ajouterDepartement" class="mt-4 flex flex-wrap items-start gap-2 border-t border-gray-100 pt-4">
    <div class="min-w-0 flex-1">
        <label for="dep-nouveau" class="sr-only">Nouveau département</label>
        <input wire:model="nouveau_departement" id="dep-nouveau" maxlength="100" placeholder="Ex. Salle, Cuisine, Administration, Commercial…" class="qp-champ">
        @error('nouveau_departement') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <button type="submit" class="qp-bouton"><i class="bi bi-plus-lg"></i> Ajouter</button>
</form>

<div class="mt-6 flex justify-end">
    <button type="button" wire:click="fermer" class="qp-bouton-clair">Fermer</button>
</div>
