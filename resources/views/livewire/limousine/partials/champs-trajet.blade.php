{{--
    Trajet de la limousine (toujours en Tunisie). Variables : $arriveeFixe (nom de la salle quand la limousine suit un contrat, sinon null),
    $prefixeId (pour des id uniques quand le formulaire est dans une fenêtre), $passager (vrai : client d'un partenaire, pas « les mariés »).
    Le départ et le retour de la voiture à Queen Park ne sont pas des étapes : ils sont seulement comptés dans le calcul.
--}}
@php
    use App\Services\Limousine\CalculItineraire;
    $p = $prefixeId ?? '';
    $qui = ($passager ?? false) ? 'le passager' : 'les mariés';
    $calcul = $this->itineraire;
    $duree = fn (int $m) => CalculItineraire::duree($m);
@endphp

<div class="space-y-6">
    {{-- Itinéraire --}}
    <div>
        <p class="qp-label">Itinéraire <span class="text-red-600">*</span></p>
        <p class="mb-3 text-xs text-gray-500">Où passer prendre {{ $qui }}, dans l'ordre : type de lieu, adresse, gouvernorat et ville. Le point sur la carte (facultatif) donne un lien Google Maps au chauffeur et un calcul plus précis.</p>
        <ol class="space-y-3">
            @foreach ($etapes as $i => $e)
                <li class="flex items-start gap-2 rounded-xl border border-qp-100 bg-qp-50/40 p-3" wire:key="{{ $p }}etape{{ $i }}">
                    <span class="mt-2 inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-marque-800 text-xs font-bold text-white">{{ $i + 1 }}</span>
                    <div class="min-w-0 flex-1">
                        @include('livewire.limousine.partials.champ-lieu', [
                            'modele' => "etapes.$i", 'cible' => "etape.$i", 'lieu' => $e, 'id' => $p.'etape'.$i, 'libelle' => 'étape '.($i + 1),
                            'exemple' => $i === 0 ? 'Ex. Rue des Jasmins, résidence Les Pins' : 'Adresse', 'requis' => true,
                        ])
                    </div>
                    @if (count($etapes) > 1)
                        <button type="button" wire:click="retirerEtape({{ $i }})" class="mt-1.5 shrink-0 rounded-lg px-2 py-1 text-gray-400 hover:bg-red-50 hover:text-red-700" aria-label="Retirer l'étape {{ $i + 1 }}"><i class="bi bi-x-lg"></i></button>
                    @endif
                </li>
            @endforeach
        </ol>
        @if (count($etapes) < 8)
            <button type="button" wire:click="ajouterEtape" class="mt-2 text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-plus-circle"></i> Ajouter une étape</button>
        @endif
    </div>

    {{-- Arrivée --}}
    <div>
        <p class="qp-label">Arrivée @unless ($arriveeFixe)<span class="text-red-600">*</span>@endunless</p>
        @if ($arriveeFixe)
            <p class="rounded-lg bg-qp-50 px-3 py-2.5 text-sm font-semibold text-qp-900"><i class="bi bi-building"></i> {{ $arriveeFixe }} <span class="font-normal text-gray-500">(la salle du contrat)</span></p>
        @else
            <div class="rounded-xl border border-qp-100 bg-qp-50/40 p-3">
                @include('livewire.limousine.partials.champ-lieu', [
                    'modele' => 'arrivee_lieu', 'cible' => 'arrivee', 'lieu' => $arrivee_lieu, 'id' => $p.'arrivee', 'libelle' => 'arrivée',
                    'exemple' => 'Salle des fêtes, hôtel…', 'requis' => true,
                ])
            </div>
        @endif
    </div>

    {{-- Retour des mariés --}}
    <div>
        <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-800">
            <input type="checkbox" wire:model.live="a_retour" class="size-4 rounded border-gray-300 text-qp-800 focus:ring-qp-300">
            Ramener {{ $qui }}{{ ($passager ?? false) ? ' (retour)' : ' après la fête' }}
        </label>
        @if ($a_retour)
            <div class="mt-3 space-y-3 rounded-xl border border-qp-100 bg-qp-50/40 p-3">
                <div class="max-w-xs">
                    <label for="{{ $p }}heure_transfert" class="qp-label">Heure de départ du transfert <span class="text-red-600">*</span></label>
                    <input wire:model.live.debounce.500ms="heure_transfert" id="{{ $p }}heure_transfert" type="time" class="qp-champ" required>
                    @error('heure_transfert') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <p class="qp-label mb-0">Lieu du retour <span class="text-red-600">*</span></p>
                @include('livewire.limousine.partials.champ-lieu', [
                    'modele' => 'retour', 'cible' => 'retour', 'lieu' => $retour, 'id' => $p.'retour', 'libelle' => 'lieu du retour',
                    'exemple' => 'Où ramener '.$qui.' ?', 'requis' => true,
                ])
            </div>
        @endif
    </div>

    {{-- Calcul de l'itinéraire --}}
    <section class="rounded-xl border border-marque-200 bg-surface p-4 shadow-sm" aria-live="polite" wire:loading.class="opacity-60">
        <h3 class="flex items-center gap-2 font-bold text-marque-900"><i class="bi bi-speedometer2"></i> Calcul de l'itinéraire</h3>
        @if (! $calcul['complet'])
            <p class="mt-2 text-sm text-gray-500"><i class="bi bi-info-circle"></i> Choisissez le gouvernorat et la ville ({{ implode(', ', $calcul['manquants']) }}) pour calculer la distance et la durée.</p>
        @else
            <div class="mt-3 grid gap-3 sm:grid-cols-{{ $calcul['retour'] ? '3' : '2' }}">
                <div class="rounded-lg bg-marque-50 p-3">
                    <p class="text-xs font-bold tracking-wide text-marque-700 uppercase">Aller</p>
                    <p class="mt-1 text-2xl font-extrabold text-marque-950 tabular-nums">{{ number_format($calcul['aller']['km'], 1, ',', ' ') }} km</p>
                    <p class="text-sm font-semibold text-gray-800">{{ $duree($calcul['aller']['total']) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Route {{ $duree($calcul['aller']['conduite']) }} + {{ $calcul['aller']['nb_arrets'] }} arrêt(s) × {{ config('queenpark.limousine.itineraire.arret_minutes') }} min</p>
                    @if ($calcul['aller']['depart'])
                        <p class="mt-1 text-xs text-gray-500">Prise en charge (point 1) à <b>{{ $calcul['aller']['prise_en_charge'] }}</b> · arrivée ≈ {{ $calcul['aller']['arrivee'] }}</p>
                        <p class="text-xs text-gray-500">Départ de Queen Park {{ $calcul['aller']['depart'] }} · voiture libre vers {{ $calcul['aller']['fin'] }}</p>
                    @endif
                </div>
                @if ($calcul['retour'])
                    <div class="rounded-lg bg-amber-50 p-3">
                        <p class="text-xs font-bold tracking-wide text-amber-800 uppercase">{{ ($passager ?? false) ? 'Retour du passager' : 'Retour des mariés' }}</p>
                        <p class="mt-1 text-2xl font-extrabold text-amber-950 tabular-nums">{{ number_format($calcul['retour']['km'], 1, ',', ' ') }} km</p>
                        <p class="text-sm font-semibold text-gray-800">{{ $duree($calcul['retour']['total']) }}</p>
                        @if ($calcul['retour']['depart'])
                            <p class="mt-1 text-xs text-gray-500">Transfert à <b>{{ $calcul['retour']['prise_en_charge'] }}</b> · arrivée ≈ {{ $calcul['retour']['arrivee'] }}</p>
                            <p class="text-xs text-gray-500">Départ de Queen Park {{ $calcul['retour']['depart'] }} · voiture libre vers {{ $calcul['retour']['fin'] }}</p>
                        @else
                            <p class="mt-1 text-xs text-amber-700">Indiquez l'heure de départ du transfert.</p>
                        @endif
                    </div>
                @endif
                <div class="rounded-lg bg-marque-800 p-3 text-white">
                    <p class="text-xs font-bold tracking-wide text-white/70 uppercase">Total</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums">{{ number_format($calcul['km'], 1, ',', ' ') }} km</p>
                    <p class="text-sm font-semibold">{{ $duree($calcul['minutes']) }}</p>
                </div>
            </div>
            <p class="mt-2 text-xs text-gray-500">
                <i class="bi bi-info-circle"></i> Départ et retour de la voiture à Queen Park compris.
                @if ($calcul['estime'] || $calcul['approx'])
                    <span class="font-semibold text-amber-700">Estimation :</span>
                    {{ $calcul['approx'] ? 'certains lieux sont placés au centre de leur ville — placez-les sur la carte pour plus de précision.' : 'distance à vol d\'oiseau corrigée (service de calcul routier indisponible).' }}
                @endif
            </p>
        @endif
    </section>
</div>
