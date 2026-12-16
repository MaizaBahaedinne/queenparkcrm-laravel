@php $salles = $this->salles; @endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-building-gear text-qp-600"></i> Gestion des salles</h1>
            <p class="text-sm text-gray-500">Le nom de chaque salle, si elle est proposée, et son type d'espace : c'est lui qui trie les salles « intérieur » et « plein air » dans « Programmer mon mariage » sur le site.</p>
            <p class="mt-1 text-xs text-gray-500"><i class="bi bi-info-circle"></i> Une salle n'est jamais supprimée : désactivez-la, ses réservations restent intactes. Les photos et les textes de la page publique se règlent dans « Site vitrine ».</p>
        </div>
        <button type="button" wire:click="ouvrir" class="qp-bouton"><i class="bi bi-plus-circle"></i> Ajouter une salle</button>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    @if ($salles->where('active', true)->contains(fn ($s) => ! $s->fiche?->espace))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="note">
            <i class="bi bi-exclamation-triangle me-1"></i> Certaines salles n'ont pas de type d'espace : elles sont proposées pour « intérieur » comme pour « plein air » sur le site. Précisez-le pour que le tri fonctionne.
        </div>
    @endif

    <div class="qp-carte overflow-hidden">
        <table class="w-full text-sm">
            <thead class="border-b border-gray-100 bg-gray-50 text-start text-xs font-semibold tracking-wide text-gray-500 uppercase">
                <tr>
                    <th scope="col" class="px-4 py-3 text-start">Salle</th>
                    <th scope="col" class="px-4 py-3 text-start">Espace</th>
                    <th scope="col" class="hidden px-4 py-3 text-start sm:table-cell">Capacité</th>
                    <th scope="col" class="hidden px-4 py-3 text-start md:table-cell">Site vitrine</th>
                    <th scope="col" class="px-4 py-3 text-end"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($salles as $s)
                    <tr wire:key="salle-{{ $s->id }}" @class(['hover:bg-gray-50', 'opacity-60' => ! $s->active])>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-gray-900">{{ $s->nom }}</p>
                            @unless ($s->active)<span class="qp-badge bg-gray-100 text-gray-600">Désactivée</span>@endunless
                        </td>
                        <td class="px-4 py-3">
                            @if ($s->fiche?->espace)
                                <span class="qp-badge bg-qp-50 text-qp-800"><i class="bi {{ ['interieur' => 'bi-building', 'plein_air' => 'bi-tree', 'mixte' => 'bi-intersect'][$s->fiche->espace] ?? 'bi-building' }}"></i> {{ $espaces[$s->fiche->espace] ?? $s->fiche->espace }}</span>
                            @else
                                <span class="qp-badge bg-amber-50 text-amber-800">À préciser</span>
                            @endif
                        </td>
                        <td class="hidden px-4 py-3 text-gray-700 tabular-nums sm:table-cell">{{ $s->fiche?->capacite ? $s->fiche->capacite.' invités' : '—' }}</td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            @if ($s->active && $s->fiche?->visible)
                                <a href="{{ route('vitrine.salle', ['langue' => 'fr', 'slug' => $s->fiche->slug]) }}" target="_blank" rel="noopener" class="text-qp-700 hover:underline"><i class="bi bi-eye"></i> Visible</a>
                            @else
                                <span class="text-gray-500"><i class="bi bi-eye-slash"></i> Masquée</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                @can('vitrine')
                                    <a href="{{ route('site-vitrine', ['salle' => $s->id]) }}" class="qp-bouton-clair px-2.5 py-1.5" title="Photos et textes du site" aria-label="Photos et textes du site de {{ $s->nom }}"><i class="bi bi-images"></i></a>
                                @endcan
                                <button type="button" wire:click="ouvrir({{ $s->id }})" class="qp-bouton-clair px-2.5 py-1.5" title="Modifier" aria-label="Modifier {{ $s->nom }}"><i class="bi bi-pencil-square"></i></button>
                                <button type="button" wire:click="basculerActive({{ $s->id }})" @if ($s->active) wire:confirm="Désactiver « {{ $s->nom }} » ? Elle ne sera plus proposée aux nouvelles réservations ni sur le site. Les réservations existantes restent." @endif
                                    class="qp-bouton-clair px-2.5 py-1.5 {{ $s->active ? 'text-red-700' : 'text-emerald-700' }}" title="{{ $s->active ? 'Désactiver' : 'Réactiver' }}" aria-label="{{ $s->active ? 'Désactiver' : 'Réactiver' }} {{ $s->nom }}">
                                    <i class="bi {{ $s->active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-12 text-center text-gray-500"><i class="bi bi-building mb-2 block text-4xl text-gray-300"></i> Aucune salle.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Ajouter / modifier --}}
    @if ($edite !== null)
        @teleport('body')
            <div class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-12" x-data x-on:keydown.escape.window="$wire.fermer()">
                <form wire:submit="enregistrer" class="qp-carte w-full max-w-xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-salle">
                    <h2 id="titre-salle" class="text-lg font-bold text-qp-900"><i class="bi bi-building"></i> {{ $edite ? 'Modifier la salle' : 'Ajouter une salle' }}</h2>

                    <div class="mt-5 space-y-5">
                        <div>
                            <label for="salle-nom" class="qp-label">Nom de la salle <span class="text-red-600">*</span></label>
                            <input id="salle-nom" wire:model="nom" class="qp-champ" maxlength="100" autocomplete="off" @error('nom') aria-invalid="true" aria-describedby="salle-nom-err" @enderror>
                            @error('nom')<p id="salle-nom-err" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            @if ($edite)<p class="mt-1 text-xs text-gray-500">Le nouveau nom s'affiche partout : planning, contrats, site.</p>@endif
                        </div>

                        <fieldset>
                            <legend class="qp-label">Type d'espace</legend>
                            <div class="grid gap-2 sm:grid-cols-3">
                                @foreach (['' => ['À préciser', 'bi-question-circle']] + collect($espaces)->map(fn ($l, $k) => [$l, ['interieur' => 'bi-building', 'plein_air' => 'bi-tree', 'mixte' => 'bi-intersect'][$k]])->all() as $cle => [$libelle, $icone])
                                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 px-3 py-2.5 text-sm has-checked:border-qp-700 has-checked:bg-qp-50 has-checked:font-semibold has-checked:text-qp-900 has-focus-visible:ring-2 has-focus-visible:ring-qp-300">
                                        <input type="radio" wire:model="espace" value="{{ $cle }}" class="sr-only"> <i class="bi {{ $icone }}"></i> {{ $libelle }}
                                    </label>
                                @endforeach
                            </div>
                            @error('espace')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            <p class="mt-1 text-xs text-gray-500">« Intérieur et plein air » : la salle est proposée pour les deux choix.</p>
                        </fieldset>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="salle-capacite" class="qp-label">Capacité (invités)</label>
                                <input id="salle-capacite" type="number" min="1" max="5000" inputmode="numeric" wire:model="capacite" class="qp-champ" @error('capacite') aria-invalid="true" @enderror>
                                @error('capacite')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div class="space-y-2 pt-6">
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="active" class="rounded border-gray-300 text-qp-700"> Salle active (proposée aux réservations)</label>
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="visible" class="rounded border-gray-300 text-qp-700"> Visible sur le site</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-2">
                        <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                        <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer"><i class="bi bi-check2"></i> Enregistrer</button>
                    </div>
                </form>
            </div>
        @endteleport
    @endif
</div>
