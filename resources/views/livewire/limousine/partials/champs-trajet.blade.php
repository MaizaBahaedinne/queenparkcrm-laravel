{{--
    Trajet de la limousine. Variables : $arriveeFixe (nom de la salle quand la limousine suit un contrat, sinon null),
    $prefixeId (pour des id uniques quand le formulaire est dans une fenêtre).
--}}
@php $p = $prefixeId ?? ''; @endphp
<datalist id="{{ $p }}lieux-enregistres">
    @foreach ($this->lieux as $l)<option value="{{ $l->nom_lieu }}"></option>@endforeach
</datalist>

<div class="space-y-5">
    <div>
        <p class="qp-label">Itinéraire <span class="text-red-600">*</span></p>
        <p class="mb-2 text-xs text-gray-500">Où passer prendre les mariés (maison, coiffeur, photographe…), dans l'ordre. Le point sur la carte donne un lien Google Maps au chauffeur.</p>
        <ol class="space-y-2">
            @foreach ($etapes as $i => $e)
                <li class="flex items-start gap-2" wire:key="{{ $p }}etape{{ $i }}">
                    <span class="mt-2 inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-marque-800 text-xs font-bold text-white">{{ $i + 1 }}</span>
                    <div class="min-w-0 flex-1">
                        <label for="{{ $p }}etape{{ $i }}" class="sr-only">Adresse {{ $i + 1 }}</label>
                        <div class="flex gap-2">
                            <input wire:model.blur="etapes.{{ $i }}.nom" id="{{ $p }}etape{{ $i }}" list="{{ $p }}lieux-enregistres" maxlength="255"
                                   placeholder="{{ $i === 0 ? 'Ex. maison de la mariée, Ennasr 2' : 'Étape suivante' }}" class="qp-champ" @if ($i === 0) required @endif>
                            <button type="button" class="qp-bouton-clair shrink-0 px-3" title="Choisir sur la carte" aria-label="Choisir l'adresse {{ $i + 1 }} sur la carte"
                                    x-on:click="$dispatch('ouvrir-carte', { cible: 'etape.{{ $i }}', nom: $wire.etapes[{{ $i }}].nom, coords: $wire.etapes[{{ $i }}].coords })">
                                <i class="bi bi-geo-alt"></i>
                            </button>
                            @if (count($etapes) > 1)
                                <button type="button" wire:click="retirerEtape({{ $i }})" class="shrink-0 rounded-lg px-2 text-gray-400 hover:bg-red-50 hover:text-red-700" aria-label="Retirer l'adresse {{ $i + 1 }}"><i class="bi bi-x-lg"></i></button>
                            @endif
                        </div>
                        @if (\App\Support\TrajetLimousine::coordsValides($e['coords'] ?? ''))
                            <p class="mt-1 text-xs text-emerald-700">
                                <i class="bi bi-pin-map-fill"></i> Point placé sur la carte
                                · <a href="{{ \App\Support\TrajetLimousine::lien($e['coords']) }}" target="_blank" rel="noopener" class="underline">voir</a>
                                · <button type="button" wire:click="retirerPoint('etape.{{ $i }}')" class="underline">retirer</button>
                            </p>
                        @endif
                        @error("etapes.$i.nom") <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </li>
            @endforeach
        </ol>
        @if (count($etapes) < 8)
            <button type="button" wire:click="ajouterEtape" class="mt-2 text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-plus-circle"></i> Ajouter une étape</button>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="{{ $p }}arrivee" class="qp-label">Arrivée @unless ($arriveeFixe)<span class="text-red-600">*</span>@endunless</label>
            @if ($arriveeFixe)
                <p class="rounded-lg bg-qp-50 px-3 py-2.5 text-sm font-semibold text-qp-900"><i class="bi bi-building"></i> {{ $arriveeFixe }} <span class="font-normal text-gray-500">(la salle du contrat)</span></p>
            @else
                <input wire:model="arrivee" id="{{ $p }}arrivee" list="{{ $p }}lieux-enregistres" maxlength="255" placeholder="Salle des fêtes, hôtel…" required class="qp-champ">
                @error('arrivee') <p class="qp-erreur">{{ $message }}</p> @enderror
            @endif
        </div>
        <div>
            <p class="qp-label">Retour</p>
            <label class="inline-flex items-center gap-2 py-2.5 text-sm">
                <input type="checkbox" wire:model.live="a_retour" class="size-4 rounded border-gray-300 text-qp-800 focus:ring-qp-300">
                Ramener les mariés après la fête
            </label>
        </div>
    </div>

    @if ($a_retour)
        <div>
            <label for="{{ $p }}retour" class="qp-label">Lieu du retour <span class="text-red-600">*</span></label>
            <div class="flex gap-2">
                <input wire:model.blur="retour.nom" id="{{ $p }}retour" list="{{ $p }}lieux-enregistres" maxlength="255" placeholder="Où ramener les mariés ?" class="qp-champ">
                <button type="button" class="qp-bouton-clair shrink-0 px-3" title="Choisir sur la carte" aria-label="Choisir le lieu du retour sur la carte"
                        x-on:click="$dispatch('ouvrir-carte', { cible: 'retour', nom: $wire.retour.nom, coords: $wire.retour.coords })">
                    <i class="bi bi-geo-alt"></i>
                </button>
            </div>
            @if (\App\Support\TrajetLimousine::coordsValides($retour['coords'] ?? ''))
                <p class="mt-1 text-xs text-emerald-700"><i class="bi bi-pin-map-fill"></i> Point placé sur la carte
                    · <a href="{{ \App\Support\TrajetLimousine::lien($retour['coords']) }}" target="_blank" rel="noopener" class="underline">voir</a>
                    · <button type="button" wire:click="retirerPoint('retour')" class="underline">retirer</button></p>
            @endif
            @error('retour.nom') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
    @endif
</div>
