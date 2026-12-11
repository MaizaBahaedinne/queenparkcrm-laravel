{{--
    Un lieu du trajet (toujours en Tunisie) : type, adresse, gouvernorat, ville, point sur la carte.
    Variables : $modele (« etapes.0 », « arrivee_lieu », « retour »), $cible (« etape.0 », « arrivee », « retour »),
    $lieu (valeurs actuelles), $id (préfixe des id), $libelle (pour les lecteurs d'écran), $exemple (adresse), $requis.
--}}
@php
    $types = config('queenpark.limousine.types_lieux');
    $villes = \App\Support\Tunisie::villes($lieu['gouvernorat'] ?? '');
    $jsLieu = '$wire.'.preg_replace('/\.(\d+)/', '[$1]', $modele);
@endphp
<div class="grid gap-2 sm:grid-cols-12">
    <div class="sm:col-span-3">
        <label for="{{ $id }}-type" class="sr-only">Type de lieu ({{ $libelle }})</label>
        <select wire:model.live="{{ $modele }}.type" id="{{ $id }}-type" class="qp-champ" @if ($requis) required @endif>
            <option value="">— Type de lieu —</option>
            @foreach ($types as $cle => $nom)<option value="{{ $cle }}">{{ $nom }}</option>@endforeach
        </select>
        @error("$modele.type") <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-9">
        <label for="{{ $id }}-adresse" class="sr-only">Adresse ({{ $libelle }})</label>
        <div class="flex gap-2">
            <input wire:model.blur="{{ $modele }}.adresse" id="{{ $id }}-adresse" list="{{ $listeLieux }}" maxlength="200" placeholder="{{ $exemple }}" class="qp-champ" @if ($requis) required @endif>
            <button type="button" class="qp-bouton-clair shrink-0 px-3" title="Choisir sur la carte" aria-label="Choisir sur la carte ({{ $libelle }})"
                    x-on:click="$dispatch('ouvrir-carte', { cible: '{{ $cible }}', nom: {{ $jsLieu }}.adresse, coords: {{ $jsLieu }}.coords })">
                <i class="bi bi-geo-alt"></i>
            </button>
        </div>
        @error("$modele.adresse") <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-6">
        <label for="{{ $id }}-gouvernorat" class="sr-only">Gouvernorat ({{ $libelle }})</label>
        <select wire:model.live="{{ $modele }}.gouvernorat" id="{{ $id }}-gouvernorat" class="qp-champ" @if ($requis) required @endif>
            <option value="">— Gouvernorat —</option>
            @foreach (\App\Support\Tunisie::gouvernorats() as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach
        </select>
        @error("$modele.gouvernorat") <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-6">
        <label for="{{ $id }}-ville" class="sr-only">Ville ({{ $libelle }})</label>
        <select wire:model.live="{{ $modele }}.ville" id="{{ $id }}-ville" class="qp-champ disabled:opacity-60" @disabled($villes === []) @if ($requis) required @endif>
            <option value="">{{ $villes === [] ? '— Choisissez d\'abord le gouvernorat —' : '— Ville —' }}</option>
            @foreach ($villes as $v)<option value="{{ $v }}">{{ $v }}</option>@endforeach
        </select>
        @error("$modele.ville") <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
</div>
@if (\App\Support\Tunisie::contient($lieu['coords'] ?? ''))
    <p class="mt-1 text-xs text-emerald-700">
        <i class="bi bi-pin-map-fill"></i> Point placé sur la carte
        · <a href="{{ \App\Support\TrajetLimousine::lien($lieu['coords']) }}" target="_blank" rel="noopener" class="underline">voir</a>
        · <button type="button" wire:click="retirerPoint('{{ $cible }}')" class="underline">retirer</button>
    </p>
@endif
@error("$modele.coords") <p class="qp-erreur">{{ $message }}</p> @enderror
