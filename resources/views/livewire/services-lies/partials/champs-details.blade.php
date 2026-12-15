{{--
    Détails d'une troupe / d'un artiste / d'un photographe (trait ChampsDetails).
    Variables : $lieuContrat (nom de la salle si le service suit un contrat, sinon null), $prefixeId.
--}}
@php
    $p = $prefixeId ?? '';
    $devise = config('queenpark.devise');
    $suggere = $this->prixSuggere();
    $nomMin = fn ($v) => mb_strtolower(trim((string) $v));
@endphp
<div class="space-y-5">
    <div class="grid gap-4 sm:grid-cols-3">
        @if ($type === 'troupe')
            <div>
                <label for="{{ $p }}heure_debut" class="qp-label">Début <span class="text-red-600">*</span></label>
                <input wire:model="heure_debut" id="{{ $p }}heure_debut" type="time" required class="qp-champ">
                @error('heure_debut') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="{{ $p }}heure_fin" class="qp-label">Fin <span class="text-red-600">*</span></label>
                <input wire:model="heure_fin" id="{{ $p }}heure_fin" type="time" required class="qp-champ">
                <p class="mt-1 text-xs text-gray-500">Après minuit : mettez par ex. 01:00.</p>
                @error('heure_fin') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
        @elseif ($type === 'prestation')
            <div>
                <label for="{{ $p }}heure_debut" class="qp-label">Heure d'entrée <span class="text-red-600">*</span></label>
                <input wire:model="heure_debut" id="{{ $p }}heure_debut" type="time" required class="qp-champ">
                @error('heure_debut') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
        @endif
        <div @class(['sm:col-span-2' => $type !== 'troupe', 'sm:col-span-3' => $type === 'photographe'])>
            <label for="{{ $p }}lieu" class="qp-label">Lieu de l'événement @unless ($lieuContrat)<span class="text-red-600">*</span>@endunless</label>
            <input wire:model="lieu_evenement" id="{{ $p }}lieu" maxlength="255" class="qp-champ" list="{{ $p }}lieux-base" autocomplete="off" @unless ($lieuContrat) required @endunless
                   placeholder="{{ $lieuContrat ? $lieuContrat.' (salle du contrat)' : 'Salle des fêtes, maison, hôtel…' }}">
            <datalist id="{{ $p }}lieux-base">
                @foreach ($this->lieuxProposes as $l)<option value="{{ $l->nom_lieu }}">{{ $l->ville }}</option>@endforeach
            </datalist>
            @error('lieu_evenement') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
    </div>

    @if ($type === 'troupe')
        <div>
            <label for="{{ $p }}musiciens" class="qp-label">Nombre de musiciens <span class="text-red-600">*</span></label>
            <select wire:model.live="musiciens" id="{{ $p }}musiciens" required class="qp-champ sm:max-w-sm">
                <option value="">— Choisir —</option>
                @foreach ($this->tarifsMusiciens as $t)
                    <option value="{{ $t->nombre }}">{{ $t->nombre }} musiciens ({{ \App\Support\Format::montant($t->prix) }})</option>
                @endforeach
                @if ($musiciens !== '' && ! $this->tarifsMusiciens->contains('nombre', (int) $musiciens))
                    <option value="{{ $musiciens }}">{{ $musiciens }} musiciens (choix de cette fête)</option>
                @endif
            </select>
            @error('musiciens') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <fieldset>
            <legend class="qp-label">Chanteurs <span class="font-normal text-gray-500">(aucun = instrumental)</span></legend>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @php $connus = $this->catalogueChanteurs->map(fn ($c) => $nomMin($c->nom))->all(); @endphp
                @foreach ($this->catalogueChanteurs as $c)
                    <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm has-checked:border-marque-600 has-checked:bg-qp-50" wire:key="{{ $p }}ch{{ $c->id }}">
                        <input type="checkbox" wire:model.live="chanteurs" value="{{ $c->nom }}" class="size-4 accent-marque-800">
                        <span class="flex-1">{{ $c->nom }}</span>
                        <span class="text-xs text-gray-500">{{ \App\Support\Format::montant($c->prix) }}</span>
                    </label>
                @endforeach
                @foreach ($chanteurs as $ancien)
                    @unless (in_array($nomMin($ancien), $connus, true))
                        <label class="flex items-center gap-2 rounded-lg border border-marque-600 bg-qp-50 px-3 py-2 text-sm">
                            <input type="checkbox" wire:model.live="chanteurs" value="{{ $ancien }}" class="size-4 accent-marque-800"> {{ $ancien }} <span class="text-xs text-gray-500">(choix de cette fête)</span>
                        </label>
                    @endunless
                @endforeach
            </div>
            @if ($this->catalogueChanteurs->isEmpty())<p class="text-sm text-gray-500">Aucun chanteur dans les tarifs.</p>@endif
        </fieldset>
    @elseif ($type === 'prestation')
        <div>
            <label for="{{ $p }}artiste" class="qp-label">Artiste <span class="text-red-600">*</span></label>
            <select wire:model.live="artiste" id="{{ $p }}artiste" required class="qp-champ sm:max-w-md">
                <option value="">— Choisir —</option>
                @foreach ($this->catalogueArtistes as $a)<option value="{{ $a->nom }}">{{ $a->nom }} ({{ \App\Support\Format::montant($a->prix) }})</option>@endforeach
                @if ($artiste !== '' && ! $this->catalogueArtistes->contains(fn ($a) => $nomMin($a->nom) === $nomMin($artiste)))
                    <option value="{{ $artiste }}">{{ $artiste }} (choix de cette fête)</option>
                @endif
            </select>
            @error('artiste') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
    @else
        <div>
            <label for="{{ $p }}pack" class="qp-label">Pack <span class="text-red-600">*</span></label>
            <select wire:model.live="pack" id="{{ $p }}pack" required class="qp-champ sm:max-w-md">
                <option value="">— Choisir —</option>
                @foreach ($this->cataloguePacks as $k)<option value="{{ $k->nom }}">{{ $k->nom }} ({{ \App\Support\Format::montant($k->prix) }})</option>@endforeach
                @if ($pack !== '' && ! $this->cataloguePacks->contains(fn ($k) => $nomMin($k->nom) === $nomMin($pack)))
                    <option value="{{ $pack }}">{{ $pack }} (choix de cette fête)</option>
                @endif
            </select>
            @error('pack') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
    @endif

    <div class="flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-64">
            <label for="{{ $p }}prix_total" class="qp-label">Prix total ({{ $devise }}) <span class="text-red-600">*</span></label>
            <input wire:model.live.debounce.400ms="prix_total" id="{{ $p }}prix_total" type="number" step="0.001" min="0" required class="qp-champ font-semibold">
            @error('prix_total') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        @if ($suggere > 0 && round((float) $prix_total - $suggere, 3) != 0)
            <button type="button" wire:click="appliquerPrixSuggere" class="qp-bouton-clair"><i class="bi bi-calculator"></i> Prix des tarifs : {{ \App\Support\Format::montant($suggere) }}</button>
        @endif
    </div>
</div>
