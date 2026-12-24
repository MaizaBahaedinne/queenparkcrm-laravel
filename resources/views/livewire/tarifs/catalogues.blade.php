@php
    use App\Livewire\Tarifs\Catalogues;
    use App\Services\Tarifs\PhotoArtiste;
    use App\Support\Format;
    $listes = Catalogues::LISTES;
    $avecPhoto = fn ($type) => (bool) \App\Services\Tarifs\CatalogueService::CATALOGUES[$type]['photo'];
@endphp
<div x-data="recadrage">
    <div class="mb-6">
        <h1 class="qp-titre"><i class="bi bi-tags-fill text-qp-600"></i> Tarifs & artistes</h1>
        <p class="text-sm text-gray-500">Prix proposés dans les réservations, couleurs du planning, numéros WhatsApp et photos.</p>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            <i class="bi bi-check-circle me-1"></i> {{ session('succes') }}
        </div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}
        </div>
    @endif

    {{-- Onglets --}}
    @php $onglets = $listes + ['musicien' => ['titre' => 'Tarifs musiciens', 'icone' => 'bi-people-fill', 'couleur' => '#3b82f6'], 'anciens' => ['titre' => 'Anciens noms', 'icone' => 'bi-arrow-left-right', 'couleur' => '#d97706']]; @endphp
    <div class="qp-defilement mb-5 flex gap-1 overflow-x-auto rounded-xl bg-surface p-1.5 shadow-douce" role="tablist" aria-label="Catalogues">
        @foreach ($onglets as $type => $o)
            <button type="button" role="tab" id="onglet-{{ $type }}" aria-controls="liste-{{ $type }}" aria-selected="{{ $onglet === $type ? 'true' : 'false' }}"
                wire:click="$set('onglet', '{{ $type }}')" @class([
                    'flex shrink-0 items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition duration-200',
                    'bg-marque-800 text-white shadow-lg shadow-marque-800/25' => $onglet === $type,
                    'text-slate-500 hover:bg-slate-100 hover:text-slate-800' => $onglet !== $type,
                ])>
                <i class="bi {{ $o['icone'] }}" @if ($onglet !== $type) style="color: {{ $o['couleur'] }}" @endif></i>
                {{ $o['titre'] }}
                <span @class(['qp-badge tabular-nums', 'bg-white/20 text-white' => $onglet === $type, 'bg-slate-100 text-slate-500' => $onglet !== $type])>{{ $this->totaux[$type] }}</span>
            </button>
        @endforeach
    </div>

    <div wire:key="onglet-{{ $onglet }}">
        @foreach ($listes as $type => $l)
            @continue($onglet !== $type)
            @php $elements = $this->elements[$type]; @endphp
            <section class="qp-carte overflow-hidden" id="liste-{{ $type }}" role="tabpanel" aria-labelledby="onglet-{{ $type }}">
                <div class="flex items-center gap-3 px-5 pb-2 pt-4">
                    <span class="qp-pastille size-9 text-base" style="background: color-mix(in oklab, {{ $l['couleur'] }} 14%, transparent); color: {{ $l['couleur'] }}"><i class="bi {{ $l['icone'] }}"></i></span>
                    <h2 id="titre-{{ $type }}" class="text-[15px] font-medium text-slate-700">{{ $l['titre'] }}</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 px-5 py-3">
                    <div class="relative min-w-40 flex-1">
                        <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"></i>
                        <input type="search" wire:model.live.debounce.250ms="recherche.{{ $type }}" class="qp-champ py-1.5 ps-9" placeholder="Chercher un nom…" aria-label="Chercher dans {{ $l['titre'] }}">
                    </div>
                    <button type="button" wire:click="ajouter('{{ $type }}')" class="qp-bouton py-1.5"><i class="bi bi-plus-lg"></i> Ajouter</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr><th class="px-4 py-2">Nom</th><th class="px-4 py-2">WhatsApp</th><th class="px-4 py-2 text-right">{{ $l['prix'] }}</th><th class="w-24"></th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($elements as $x)
                                @php $wa = Catalogues::whatsapp($x->telephone); $url = $avecPhoto($type) ? PhotoArtiste::url($x->photo) : null; @endphp
                                <tr wire:key="{{ $type }}-{{ $x->id }}">
                                    <td class="px-4 py-2.5">
                                        <div class="flex items-center gap-2.5">
                                            @if ($avecPhoto($type))
                                                @if ($url)
                                                    <button type="button" title="Recadrer la photo (centrer le visage)" class="shrink-0 rounded-full focus:ring-2 focus:ring-qp-300 focus:outline-none"
                                                        x-on:click="ouvrirPhoto(@js(PhotoArtiste::urlOriginal($x->photo)), (c) => $wire.recadrer('{{ $type }}', {{ $x->id }}, c))">
                                                        <img src="{{ $url }}" alt="Photo de {{ $x->nom }}" loading="lazy" class="size-9 rounded-full object-cover shadow ring-2 ring-white">
                                                    </button>
                                                @else
                                                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full font-bold text-white" style="background: {{ $l['couleur'] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($x->nom, 0, 1)) }}</span>
                                                @endif
                                            @endif
                                            <span class="size-3.5 shrink-0 rounded-full ring-2 ring-white shadow" style="background: {{ $x->couleur ?: $l['couleur'] }}" title="Couleur du planning"></span>
                                            <span class="font-semibold break-words text-gray-900">{{ $x->nom }}</span>
                                            @if ($type === 'artiste' && $x->type)<span class="qp-badge bg-qp-50 text-qp-800">{{ \App\Models\Artiste::TYPES[$x->type] ?? $x->type }}</span>@endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs">
                                        @if ($wa)
                                            <span class="text-emerald-700"><i class="bi bi-whatsapp"></i> +{{ $wa }}</span>
                                        @elseif ($x->telephone)
                                            <span class="text-red-600" title="Numéro invalide"><i class="bi bi-exclamation-triangle"></i> {{ $x->telephone }}</span>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-bold whitespace-nowrap text-emerald-700 tabular-nums">{{ $type === 'chanteur' ? '+ ' : '' }}{{ Format::montant($x->prix) }}</td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                        <button type="button" wire:click="modifier('{{ $type }}', {{ $x->id }})" class="rounded-md p-1.5 text-qp-700 hover:bg-qp-50" title="Modifier {{ $x->nom }}"><i class="bi bi-pencil"></i></button>
                                        <button type="button" wire:click="supprimer('{{ $type }}', {{ $x->id }})" wire:confirm="Supprimer « {{ $x->nom }} » ? Les réservations existantes gardent le nom." class="rounded-md p-1.5 text-red-600 hover:bg-red-50" title="Supprimer {{ $x->nom }}"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400">{{ $this->totaux[$type] ? 'Aucun nom ne correspond.' : 'Aucun élément. Cliquez sur « Ajouter ».' }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach

        @if ($onglet === 'anciens')
            <livewire:tarifs.anciens-noms />
        @endif

        {{-- Tarifs par nombre de musiciens --}}
        @if ($onglet === 'musicien')
        <section class="qp-carte overflow-hidden" id="liste-musicien" role="tabpanel" aria-labelledby="onglet-musicien">
            <div class="flex items-center gap-3 px-5 pb-2 pt-4">
                <span class="qp-pastille size-9 bg-blue-50 text-base text-blue-500"><i class="bi bi-people-fill"></i></span>
                <h2 id="titre-musicien" class="text-[15px] font-medium text-slate-700">Tarifs par nombre de musiciens</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 px-5 py-3">
                <div class="relative min-w-40 flex-1">
                    <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"></i>
                    <input type="search" wire:model.live.debounce.250ms="recherche.musicien" class="qp-champ py-1.5 ps-9" placeholder="Chercher un nombre…" aria-label="Chercher un tarif">
                </div>
                <button type="button" wire:click="ajouter('musicien')" class="qp-bouton py-1.5"><i class="bi bi-plus-lg"></i> Ajouter</button>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr><th class="px-4 py-2">Musiciens</th><th class="px-4 py-2 text-right">Prix de base</th><th class="w-24"></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($this->tarifs as $t)
                        <tr wire:key="musicien-{{ $t->id }}">
                            <td class="px-4 py-2.5 font-semibold text-gray-900"><i class="bi bi-person-fill text-blue-500"></i> {{ $t->nombre }} musiciens</td>
                            <td class="px-4 py-2.5 text-right font-bold text-blue-700 tabular-nums">{{ Format::montant($t->prix) }}</td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                <button type="button" wire:click="modifier('musicien', {{ $t->id }})" class="rounded-md p-1.5 text-qp-700 hover:bg-qp-50" title="Modifier le tarif {{ $t->nombre }} musiciens"><i class="bi bi-pencil"></i></button>
                                <button type="button" wire:click="supprimer('musicien', {{ $t->id }})" wire:confirm="Supprimer le tarif {{ $t->nombre }} musiciens ?" class="rounded-md p-1.5 text-red-600 hover:bg-red-50" title="Supprimer le tarif {{ $t->nombre }} musiciens"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-gray-400">{{ $this->totaux['musicien'] ? 'Aucun tarif ne correspond.' : 'Aucun tarif.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        @endif
    </div>

    {{-- Formulaire : ajouter / modifier --}}
    @if ($liste)
        @php
            $l = $listes[$liste] ?? null;
            $actuel = $elementId && $l && $avecPhoto($liste) ? \App\Services\Tarifs\CatalogueService::modele($liste)::find($elementId) : null;
        @endphp
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-16" x-on:keydown.escape.window="if (!ouvert) $wire.fermer()">
            <div class="qp-carte w-full max-w-xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-formulaire">
                <h2 id="titre-formulaire" class="text-lg font-bold text-qp-900">
                    @if ($liste === 'musicien')
                        {{ $elementId ? 'Modifier le tarif' : 'Nouveau tarif musiciens' }}
                    @else
                        {{ $elementId ? 'Modifier' : 'Ajouter' }} · {{ $l['titre'] }}
                    @endif
                </h2>
                <form wire:submit="enregistrer" class="mt-5 space-y-4">
                    @error('general') <p class="qp-erreur">{{ $message }}</p> @enderror
                    @if ($liste === 'musicien')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="f-nombre" class="qp-label">Nombre de musiciens</label>
                                <input wire:model="nombre" id="f-nombre" type="number" min="1" max="50" required class="qp-champ" placeholder="Ex. 13" autofocus>
                                @error('nombre') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="f-prix" class="qp-label">Prix de base (TND)</label>
                                <input wire:model="prix" id="f-prix" type="number" step="0.001" min="0" required class="qp-champ">
                                @error('prix') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @else
                        <div>
                            <label for="f-nom" class="qp-label">Nom</label>
                            <input wire:model="nom" id="f-nom" maxlength="255" required class="qp-champ" placeholder="{{ $l['exemple'] }}" autofocus>
                            @error('nom') <p class="qp-erreur">{{ $message }}</p> @enderror
                            @if ($elementId)
                                <p class="mt-1 text-xs text-gray-500">Si vous changez le nom, il est aussi changé dans les réservations existantes.</p>
                            @endif
                        </div>
                        @if ($liste === 'artiste')
                            <div>
                                <label for="f-type" class="qp-label">Type d'artiste</label>
                                <select wire:model="typeArtiste" id="f-type" class="qp-champ">
                                    <option value="">— À préciser —</option>
                                    @foreach (\App\Models\Artiste::TYPES as $cleType => $libelleType)<option value="{{ $cleType }}">{{ $libelleType }}</option>@endforeach
                                </select>
                                @error('typeArtiste') <p class="qp-erreur">{{ $message }}</p> @enderror
                                <p class="mt-1 text-xs text-gray-500">Classe l'artiste sur le site et dans « Programmer mon mariage ».</p>
                            </div>
                        @endif
                        <div class="grid gap-4 sm:grid-cols-[1fr_10rem_5rem]">
                            <div>
                                <label for="f-tel" class="qp-label">WhatsApp <span class="font-normal text-gray-400">(facultatif)</span></label>
                                <input wire:model="telephone" id="f-tel" type="tel" maxlength="20" class="qp-champ" placeholder="Ex. 22 123 456">
                                @error('telephone') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="f-prix" class="qp-label">{{ $l['prix'] }} (TND)</label>
                                <input wire:model="prix" id="f-prix" type="number" step="0.001" min="0" required class="qp-champ">
                                @error('prix') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="f-couleur" class="qp-label">Couleur</label>
                                <input wire:model="couleur" id="f-couleur" type="color" class="h-[2.875rem] w-full cursor-pointer rounded-lg border border-gray-300 bg-surface p-1" title="Couleur du planning">
                                @error('couleur') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        @if ($avecPhoto($liste))
                            <div>
                                <span class="qp-label">Photo <span class="font-normal text-gray-400">(facultatif)</span></span>
                                <div class="flex flex-wrap items-center gap-3">
                                    @if ($photo && ! $errors->has('photo'))
                                        <span class="text-sm text-emerald-700"><i class="bi bi-check-circle"></i> Nouvelle photo choisie</span>
                                    @elseif ($actuel?->photo && ! $enleverPhoto)
                                        <img src="{{ PhotoArtiste::url($actuel->photo) }}" alt="Photo actuelle" class="size-14 rounded-full object-cover shadow">
                                    @endif
                                    <label class="qp-bouton-clair cursor-pointer py-1.5">
                                        <i class="bi bi-camera"></i> {{ $actuel?->photo ? 'Changer la photo' : 'Choisir une photo' }}
                                        <input type="file" wire:model="photo" accept="image/*" class="sr-only" x-on:change="ouvrirFichier($event, 'cadre')">
                                    </label>
                                    @if ($actuel?->photo)
                                        <label class="flex items-center gap-1.5 text-sm text-red-600"><input type="checkbox" wire:model.live="enleverPhoto" class="size-4 accent-red-600"> Enlever la photo</label>
                                    @endif
                                    <span wire:loading wire:target="photo" class="text-sm text-gray-500">Envoi…</span>
                                </div>
                                @error('photo') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    @endif
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                        <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer, photo"><i class="bi bi-check-lg"></i> Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Outil de recadrage : glisser la photo, zoomer pour que le visage remplisse le rond --}}
    <div wire:ignore>
        <div x-show="ouvert" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-marque-950/60 p-4" x-on:keydown.escape.window.stop="annuler()">
            <div class="qp-carte w-full max-w-sm p-5 text-center" role="dialog" aria-modal="true" aria-labelledby="titre-recadrage">
                <h2 id="titre-recadrage" class="font-bold text-qp-900"><i class="bi bi-bullseye text-amber-500"></i> Centrer le visage</h2>
                <div x-ref="zone" class="relative mx-auto mt-4 size-[300px] cursor-grab touch-none overflow-hidden rounded-xl bg-marque-950 select-none"
                    x-on:pointerdown="saisir($event)" x-on:pointermove="glisser($event)" x-on:pointerup="lacher()" x-on:wheel.prevent="molette($event)">
                    <img x-ref="image" alt="" draggable="false" class="absolute top-0 left-0 max-w-none origin-top-left">
                    <div class="pointer-events-none absolute inset-0 rounded-full border-2 border-white shadow-[0_0_0_999px_rgba(38,13,48,.55)]"></div>
                </div>
                <div class="mt-4 flex items-center gap-2 px-2 text-gray-500">
                    <i class="bi bi-zoom-out"></i>
                    <input type="range" min="1" max="6" step="0.01" :value="zoom" x-on:input="zoomer(parseFloat($event.target.value))" class="w-full accent-marque-800" aria-label="Zoom">
                    <i class="bi bi-zoom-in"></i>
                </div>
                <p class="mt-1 text-xs text-gray-500">Glissez la photo, zoomez sur le visage (molette ou curseur).</p>
                <div class="mt-4 flex justify-end gap-3">
                    <button type="button" x-on:click="annuler()" class="qp-bouton-clair">Annuler</button>
                    <button type="button" x-on:click="valider()" class="qp-bouton"><i class="bi bi-check-lg"></i> OK</button>
                </div>
            </div>
        </div>
    </div>
</div>
