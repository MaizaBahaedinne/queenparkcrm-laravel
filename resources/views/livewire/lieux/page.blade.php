@php
    $lieux = $this->lieux;
    $c = $this->compteurs;
    $villes = \App\Support\Tunisie::villes($gouvernorat);
    $tousLesTypes = config('queenpark.limousine.types_lieux');
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-pin-map-fill text-qp-600"></i> Lieux</h1>
            <p class="text-sm text-gray-500">Coiffeurs, hôtels, salles, points shooting… avec leur point sur la carte. Ils sont proposés dans les trajets de la limousine et les lieux des services.</p>
            <p class="mt-1 text-xs text-gray-500"><i class="bi bi-shield-lock"></i> Les maisons des clients ne sont pas gardées ici : elles restent seulement sur leur réservation.</p>
        </div>
        <button type="button" wire:click="ouvrir" class="qp-bouton"><i class="bi bi-plus-circle"></i> Ajouter un lieu</button>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="relative min-w-64 flex-1">
            <label for="recherche-lieux" class="sr-only">Rechercher un lieu</label>
            <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"></i>
            <input wire:model.live.debounce.300ms="recherche" id="recherche-lieux" type="search" placeholder="Nom, adresse, ville…" class="qp-champ ps-9">
        </div>
        <div class="flex flex-wrap gap-1.5 text-sm" role="group" aria-label="Filtre">
            @foreach (['' => 'Tous ('.$c['tous'].')'] + $types + ['a_completer' => 'À compléter ('.$c['a_completer'].')', 'archives' => 'Archivés ('.$c['archives'].')'] as $cle => $libelle)
                <button type="button" wire:click="$set('filtre', '{{ $cle }}')" aria-pressed="{{ $filtre === (string) $cle ? 'true' : 'false' }}"
                    class="rounded-full border px-3 py-1 {{ $filtre === (string) $cle ? 'border-qp-700 bg-qp-700 text-white' : 'border-qp-100 bg-surface text-gray-700 hover:bg-qp-50' }}">{{ $libelle }}</button>
            @endforeach
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-5">
        {{-- Carte de tous les lieux affichés --}}
        <div class="qp-carte overflow-hidden xl:col-span-2" x-data="carteLieux(@js($lieux->map(fn ($l) => ['id' => $l->id, 'nom' => $l->nom_lieu, 'lat' => $l->latitude, 'lng' => $l->longitude])->values()))"
             wire:key="carte-lieux-{{ md5($recherche.'|'.$filtre.'|'.$lieux->pluck('id')->join(',')) }}">
            <div x-ref="carte" wire:ignore class="relative isolate z-0 h-80 w-full bg-qp-50 xl:h-[36rem]"></div>
        </div>

        {{-- Liste --}}
        <div class="qp-carte overflow-hidden xl:col-span-3">
            <p class="border-b border-gray-100 px-4 py-2 text-xs text-gray-500">{{ $this->total }} lieu(x){{ $this->total > $lieux->count() ? ' · les '.$lieux->count().' plus utilisés affichés' : '' }}</p>
            <ul class="max-h-[36rem] divide-y divide-gray-100 overflow-y-auto">
                @forelse ($lieux as $l)
                    <li wire:key="lieu-{{ $l->id }}" class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm hover:bg-gray-50">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-gray-900">{{ $l->nom_lieu }}</p>
                            <p class="text-xs text-gray-500">
                                @if ($l->type)<span class="qp-badge bg-qp-50 text-qp-800">{{ $tousLesTypes[$l->type] ?? $l->type }}</span>@else<span class="qp-badge bg-amber-50 text-amber-800">Type à préciser</span>@endif
                                {{ implode(', ', array_filter([$l->adresse, $l->ville, $l->gouvernorat])) ?: 'Ville à préciser' }}
                            </p>
                            @if ($l->note)<p class="mt-0.5 text-xs text-gray-600"><i class="bi bi-info-circle"></i> {{ $l->note }}</p>@endif
                        </div>
                        <span class="text-xs text-gray-500 tabular-nums" title="Nombre de fois choisi dans un formulaire">{{ $l->utilisations }} <i class="bi bi-arrow-repeat"></i></span>
                        <div class="flex gap-1">
                            <a href="{{ \App\Support\TrajetLimousine::lien($l->coords()) }}" target="_blank" rel="noopener" class="qp-bouton-clair px-2.5 py-1.5" title="Voir sur Google Maps" aria-label="Voir {{ $l->nom_lieu }} sur Google Maps"><i class="bi bi-map"></i></a>
                            <button type="button" wire:click="ouvrir({{ $l->id }})" class="qp-bouton-clair px-2.5 py-1.5" title="Modifier" aria-label="Modifier {{ $l->nom_lieu }}"><i class="bi bi-pencil-square"></i></button>
                            @if ($l->archive)
                                <button type="button" wire:click="archiver({{ $l->id }}, false)" class="qp-bouton-clair px-2.5 py-1.5" title="Proposer de nouveau" aria-label="Proposer de nouveau {{ $l->nom_lieu }}"><i class="bi bi-arrow-counterclockwise"></i></button>
                                <button type="button" wire:click="supprimer({{ $l->id }})" wire:confirm="Supprimer définitivement « {{ $l->nom_lieu }} » ? (par exemple la maison d'un client enregistrée par erreur)" class="qp-bouton-clair px-2.5 py-1.5 text-red-700" title="Supprimer définitivement" aria-label="Supprimer {{ $l->nom_lieu }}"><i class="bi bi-trash"></i></button>
                            @else
                                <button type="button" wire:click="ouvrirFusion({{ $l->id }})" class="qp-bouton-clair px-2.5 py-1.5" title="Fusionner avec un doublon" aria-label="Fusionner {{ $l->nom_lieu }}"><i class="bi bi-intersect"></i></button>
                                <button type="button" wire:click="archiver({{ $l->id }})" wire:confirm="Archiver « {{ $l->nom_lieu }} » ? Il ne sera plus proposé dans les formulaires." class="qp-bouton-clair px-2.5 py-1.5 text-red-700" title="Archiver" aria-label="Archiver {{ $l->nom_lieu }}"><i class="bi bi-archive"></i></button>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="px-4 py-12 text-center text-gray-500"><i class="bi bi-pin-map mb-2 block text-4xl text-gray-300"></i> Aucun lieu.</li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- Ajouter / modifier --}}
    @if ($edite !== null)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-12" x-data x-on:keydown.escape.window="$wire.fermer()">
            <form wire:submit="enregistrer" class="qp-carte w-full max-w-2xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-lieu">
                <h2 id="titre-lieu" class="text-lg font-bold text-qp-900"><i class="bi bi-pin-map"></i> {{ $edite ? 'Modifier le lieu' : 'Ajouter un lieu' }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="l-nom" class="qp-label">Nom <span class="text-red-600">*</span></label>
                        <input wire:model="nom_lieu" id="l-nom" maxlength="255" required class="qp-champ" placeholder="Ex. Salon de coiffure Lina, Hôtel Laico">
                        @error('nom_lieu') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="l-type" class="qp-label">Type <span class="text-red-600">*</span></label>
                        <select wire:model="type" id="l-type" required class="qp-champ">
                            <option value="">— Type de lieu —</option>
                            @foreach ($types as $cle => $nom)<option value="{{ $cle }}">{{ $nom }}</option>@endforeach
                        </select>
                        @error('type') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="l-tel" class="qp-label">Téléphone du lieu</label>
                        <input wire:model="telephone" id="l-tel" maxlength="40" class="qp-champ" inputmode="tel">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="l-adresse" class="qp-label">Adresse</label>
                        <input wire:model="adresse" id="l-adresse" maxlength="255" class="qp-champ" placeholder="Rue, quartier…">
                    </div>
                    <div>
                        <label for="l-gouv" class="qp-label">Gouvernorat</label>
                        <select wire:model.live="gouvernorat" id="l-gouv" class="qp-champ">
                            <option value="">— Gouvernorat —</option>
                            @foreach (\App\Support\Tunisie::gouvernorats() as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach
                        </select>
                        @error('gouvernorat') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="l-ville" class="qp-label">Ville</label>
                        <select wire:model="ville" id="l-ville" class="qp-champ disabled:opacity-60" @disabled($villes === [])>
                            <option value="">{{ $villes === [] ? '— Choisissez d\'abord le gouvernorat —' : '— Ville —' }}</option>
                            @foreach ($villes as $v)<option value="{{ $v }}">{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="l-note" class="qp-label">Note pratique</label>
                        <input wire:model="note" id="l-note" maxlength="500" class="qp-champ" placeholder="Ex. entrée par la rue derrière, parking difficile">
                    </div>
                    <div class="sm:col-span-2">
                        <p class="qp-label">Point sur la carte <span class="text-red-600">*</span></p>
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" class="qp-bouton-clair" x-on:click="$dispatch('ouvrir-carte', { cible: 'lieu', nom: $wire.nom_lieu || $wire.adresse, coords: $wire.coords })">
                                <i class="bi bi-geo-alt"></i> {{ $coords ? 'Déplacer le point' : 'Placer sur la carte' }}
                            </button>
                            @if ($coords)
                                <span class="text-sm text-emerald-700"><i class="bi bi-pin-map-fill"></i> Point placé · <a href="{{ \App\Support\TrajetLimousine::lien($coords) }}" target="_blank" rel="noopener" class="underline">voir</a></span>
                            @endif
                        </div>
                        @error('coords') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 pt-4">
                    <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                    <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer"><i class="bi bi-check-lg"></i> Enregistrer</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Fusionner un doublon --}}
    @if ($fusionDe && ($doublon = \App\Models\LieuSauvegarde::find($fusionDe)))
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-16" x-data x-on:keydown.escape.window="$wire.fermerFusion()">
            <form wire:submit="fusionner" class="qp-carte w-full max-w-md p-6" role="dialog" aria-modal="true" aria-labelledby="titre-fusion">
                <h2 id="titre-fusion" class="text-lg font-bold text-qp-900"><i class="bi bi-intersect"></i> Fusionner un doublon</h2>
                <p class="mt-1 text-sm text-gray-600">« <b>{{ $doublon->nom_lieu }}</b> » sera supprimé ; ses utilisations et les infos manquantes passent au lieu gardé.</p>
                <label for="fusion-vers" class="qp-label mt-4">Lieu à garder</label>
                <select wire:model="fusionVers" id="fusion-vers" required class="qp-champ">
                    <option value="">— Choisir —</option>
                    @foreach (\App\Models\LieuSauvegarde::where('archive', false)->whereKeyNot($doublon->id)->orderBy('nom_lieu')->get(['id', 'nom_lieu', 'ville']) as $autre)
                        <option value="{{ $autre->id }}">{{ $autre->nom_lieu }}{{ $autre->ville ? ' · '.$autre->ville : '' }}</option>
                    @endforeach
                </select>
                @error('fusionVers') <p class="qp-erreur">{{ $message }}</p> @enderror
                <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 pt-4">
                    <button type="button" wire:click="fermerFusion" class="qp-bouton-clair">Annuler</button>
                    <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Fusionner</button>
                </div>
            </form>
        </div>
    @endif

    @include('livewire.limousine.partials.carte', ['sansEnregistrer' => true])
</div>
