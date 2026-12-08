@php
    $fiche = $editionId ? \App\Models\Serveur::find($editionId) : null;
    $compteFiche = $fiche?->id_utilisateur ? \App\Models\Utilisateur::find($fiche->id_utilisateur) : null;
    $etape = 'mb-2 text-xs font-semibold tracking-wide text-gray-500 uppercase';
    $choix = fn ($actif) => 'flex-1 cursor-pointer rounded-xl border p-3 text-sm transition '.($actif ? 'border-marque-700 bg-qp-50 ring-1 ring-marque-700' : 'border-gray-300 bg-surface hover:border-qp-300');
@endphp
<h2 id="titre-formulaire" class="text-lg font-bold text-qp-900">{{ $fiche ? 'Modifier : '.$fiche->nom : 'Nouvel employé' }}</h2>
<form wire:submit="enregistrerEmploye" class="mt-5 space-y-6" autocomplete="off">
    <fieldset>
        <legend class="{{ $etape }}">1. Payé comment ?</legend>
        <div class="flex gap-3">
            <label class="{{ $choix($type_employe === 'serveur') }}"><input type="radio" wire:model.live="type_employe" value="serveur" class="sr-only">
                <span class="block font-semibold text-gray-900"><i class="bi bi-clock-history"></i> Par jour</span><span class="text-xs text-gray-500">Serveur payé par soirée</span></label>
            <label class="{{ $choix($type_employe === 'personnel') }}"><input type="radio" wire:model.live="type_employe" value="personnel" class="sr-only">
                <span class="block font-semibold text-gray-900"><i class="bi bi-calendar-check"></i> Par mois</span><span class="text-xs text-gray-500">Salarié avec salaire fixe</span></label>
        </div>
        @if ($type_employe === 'personnel')
            <div class="mt-3 sm:max-w-xs">
                <label for="f-salaire" class="qp-label">Salaire mensuel (TND)</label>
                <input wire:model="salaire" id="f-salaire" type="number" step="0.001" min="0" required class="qp-champ">
                @error('salaire') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
        @endif
    </fieldset>

    <fieldset class="space-y-3">
        <legend class="{{ $etape }}">2. La personne</legend>
        <div>
            <label for="f-nom" class="qp-label">Nom et prénom</label>
            <input wire:model="nom" id="f-nom" maxlength="255" required class="qp-champ">
            @error('nom') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="f-poste" class="qp-label"><i class="bi bi-briefcase"></i> Il fait quoi ?</label>
                <select wire:model="poste" id="f-poste" @unless ($fiche) required @endunless class="qp-champ">
                    <option value="">— Choisir —</option>
                    @foreach (\App\Services\Equipe\ComptesService::types() as $cle => $t)<option value="{{ $cle }}">{{ $t['label'] }}</option>@endforeach
                </select>
                @error('poste') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="f-acces" class="qp-label">Ce qu'il voit</label>
                <select wire:model="type_acces" id="f-acces" class="qp-champ">
                    <option value="affecte">Occasionnel : seulement les fêtes où il est affecté</option>
                    <option value="permanent">Chef d'équipe : toutes les fêtes, il affecte l'équipe</option>
                </select>
            </div>
        </div>
    </fieldset>

    @if (! $fiche || $compteFiche?->estServeur())
        <fieldset x-data="{ voir: false }">
            <legend class="{{ $etape }}">3. Son compte</legend>
            @if ($compteFiche)<p class="mb-1 text-sm text-gray-500"><i class="bi bi-key"></i> {{ $compteFiche->email }}</p>@endif
            <label for="f-mdp" class="qp-label">{{ $fiche ? 'Nouveau mot de passe' : 'Mot de passe' }} <span class="font-normal text-gray-400">({{ $fiche ? "vide = on garde l'ancien" : '6 caractères minimum' }})</span></label>
            <div class="flex gap-2 sm:max-w-md">
                <input wire:model="mot_de_passe" id="f-mdp" :type="voir ? 'text' : 'password'" minlength="6" @unless ($fiche) required @endunless autocomplete="new-password" class="qp-champ">
                <button type="button" x-on:click="voir = !voir" class="qp-bouton-clair px-3" :aria-label="voir ? 'Cacher le mot de passe' : 'Afficher le mot de passe'"><i class="bi" :class="voir ? 'bi-eye-slash' : 'bi-eye'"></i></button>
            </div>
            @error('mot_de_passe') <p class="qp-erreur">{{ $message }}</p> @enderror
            @unless ($fiche)<p class="mt-1 text-xs text-gray-500">L'e-mail de connexion est créé tout seul à partir du nom.</p>@endunless
        </fieldset>
    @endif

    <fieldset x-data="appareilPhoto('photo')">
        <legend class="{{ $etape }}">Photo <span class="font-normal normal-case text-gray-400">(facultatif)</span></legend>
        <div class="flex flex-wrap items-center gap-3">
            @if ($photo && ! $errors->has('photo'))
                <img src="{{ $photo->temporaryUrl() }}" alt="Nouvelle photo" class="size-16 rounded-full object-cover shadow">
            @elseif ($fiche && ($url = \App\Services\Equipe\PersonnelService::urlPhoto($fiche->photo)))
                <img src="{{ $url }}" alt="Photo actuelle" class="size-16 rounded-full object-cover shadow">
            @endif
            <label class="qp-bouton-clair cursor-pointer py-1.5"><i class="bi bi-upload"></i> Importer
                <input type="file" wire:model="photo" accept="image/*" class="sr-only"></label>
            <button type="button" x-on:click="ouvrir()" x-show="!ouverte" class="qp-bouton-clair py-1.5"><i class="bi bi-camera"></i> Appareil photo</button>
            <span wire:loading wire:target="photo" class="text-sm text-gray-500">Envoi…</span>
        </div>
        <p x-show="erreur" x-text="erreur" class="qp-erreur" x-cloak></p>
        <div x-show="ouverte" x-cloak class="mt-3 max-w-sm text-center">
            <video x-ref="video" autoplay playsinline class="w-full rounded-lg bg-gray-900"></video>
            <canvas x-ref="canvas" class="hidden"></canvas>
            <div class="mt-2 flex justify-center gap-2">
                <button type="button" x-on:click="prendre()" class="qp-bouton py-1.5"><i class="bi bi-camera"></i> Prendre la photo</button>
                <button type="button" x-on:click="arreter()" class="qp-bouton-clair py-1.5">Fermer</button>
            </div>
        </div>
        @error('photo') <p class="qp-erreur">{{ $message }}</p> @enderror
    </fieldset>

    <div class="flex justify-end gap-3 border-t border-gray-100 pt-4">
        <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
        <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrerEmploye, photo"><i class="bi bi-check-lg"></i> {{ $fiche ? 'Enregistrer' : "Enregistrer l'employé" }}</button>
    </div>
</form>
