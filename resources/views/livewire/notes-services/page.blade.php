@php
    use App\Models\NoteService;
    $couleurs = [
        'urgente' => 'bg-red-100 text-red-800',
        'importante' => 'bg-amber-100 text-amber-900',
        'normale' => 'bg-slate-100 text-slate-700',
    ];
    $lectures = $this->lectures;
@endphp
<div class="mx-auto max-w-6xl space-y-6">
    <div>
        <h1 class="qp-titre"><i class="bi bi-megaphone-fill text-qp-600"></i> Notes aux services</h1>
        <p class="text-sm text-gray-500">Une note publiée ici s'affiche dans l'espace des services choisis, avec la cloche des notifications. Chaque membre voit si elle est nouvelle.</p>
    </div>

    @if (session('succes'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Rédaction --}}
        <form wire:submit="enregistrer" class="qp-carte space-y-4 p-5 lg:col-span-2 lg:self-start">
            <h2 class="font-bold text-gray-900">
                <i class="bi {{ $edition ? 'bi-pencil-square' : 'bi-plus-circle' }} text-qp-600"></i>
                {{ $edition ? 'Modifier la note' : 'Nouvelle note' }}
            </h2>

            <div>
                <label for="note-titre" class="mb-1 block text-sm font-semibold text-gray-700">Titre</label>
                <input id="note-titre" type="text" wire:model="titre" maxlength="160" class="qp-champ" placeholder="Ex. : Tenue noire obligatoire samedi">
                @error('titre') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="note-texte" class="mb-1 block text-sm font-semibold text-gray-700">Message <span class="font-normal text-gray-400">(facultatif)</span></label>
                <textarea id="note-texte" wire:model="texte" rows="5" maxlength="5000" class="qp-champ" placeholder="Les détails de la consigne…"></textarea>
                @error('texte') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <fieldset>
                <legend class="mb-1.5 text-sm font-semibold text-gray-700">Services qui la reçoivent</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (NoteService::SERVICES as $cle => [$libelle, $icone])
                        <label wire:key="srv-{{ $cle }}" class="flex cursor-pointer items-center gap-2 rounded-lg border border-qp-100 px-3 py-2 text-sm has-checked:border-marque-600 has-checked:bg-marque-50 has-checked:font-semibold has-checked:text-marque-900">
                            <input type="checkbox" wire:model="services" value="{{ $cle }}" class="rounded border-gray-300 text-marque-700">
                            <i class="bi {{ $icone }} text-marque-700"></i> {{ $libelle }}
                        </label>
                    @endforeach
                </div>
                @error('services') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </fieldset>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="note-importance" class="mb-1 block text-sm font-semibold text-gray-700">Importance</label>
                    <select id="note-importance" wire:model="importance" class="qp-champ">
                        @foreach (NoteService::IMPORTANCES as $cle => $libelle)
                            <option value="{{ $cle }}">{{ $libelle }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="note-fin" class="mb-1 block text-sm font-semibold text-gray-700">Visible jusqu'au</label>
                    <input id="note-fin" type="date" wire:model="visible_jusqu_au" class="qp-champ">
                    @error('visible_jusqu_au') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" wire:model="epinglee" class="rounded border-gray-300 text-marque-700">
                <i class="bi bi-pin-angle-fill text-marque-700"></i> Épingler en haut
            </label>

            <div class="flex justify-end gap-2 border-t border-qp-100 pt-4">
                @if ($edition)
                    <button type="button" wire:click="nouvelle" class="qp-bouton-clair">Annuler</button>
                @endif
                <button type="submit" class="qp-bouton"><i class="bi bi-send"></i> {{ $edition ? 'Enregistrer' : 'Publier' }}</button>
            </div>
        </form>

        {{-- Notes publiées --}}
        <section class="space-y-3 lg:col-span-3">
            <div class="flex flex-wrap items-center gap-1.5 text-sm">
                <button type="button" wire:click="$set('filtre', '')" @class(['rounded-full px-3 py-1 font-semibold', 'bg-marque-800 text-white' => $filtre === '', 'border border-qp-200 bg-surface text-slate-600 hover:bg-marque-50' => $filtre !== ''])>Toutes</button>
                @foreach (NoteService::SERVICES as $cle => [$libelle, $icone])
                    <button type="button" wire:key="filtre-{{ $cle }}" wire:click="$set('filtre', '{{ $cle }}')" @class(['rounded-full px-3 py-1 font-semibold', 'bg-marque-800 text-white' => $filtre === $cle, 'border border-qp-200 bg-surface text-slate-600 hover:bg-marque-50' => $filtre !== $cle])><i class="bi {{ $icone }}"></i> {{ $libelle }}</button>
                @endforeach
            </div>

            @forelse ($this->notes as $n)
                @php($expiree = $n->visible_jusqu_au && $n->visible_jusqu_au->lt(today()))
                <article wire:key="note-{{ $n->id }}" @class(['qp-carte p-4', 'opacity-60' => $expiree, 'ring-2 ring-marque-300' => $edition === $n->id])>
                    <div class="flex flex-wrap items-start gap-2">
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-gray-900">
                                @if ($n->epinglee)<i class="bi bi-pin-angle-fill text-marque-700" title="Épinglée"></i>@endif
                                {{ $n->titre }}
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-500">
                                {{ $n->created_at?->locale('fr')->translatedFormat('j M Y à H:i') }}
                                @if ($n->auteur) · {{ $n->auteur->nom }} @endif
                                · <i class="bi bi-eye"></i> lue par {{ $lectures[$n->id] ?? 0 }}
                                @if ($n->visible_jusqu_au) · {{ $expiree ? 'expirée le' : 'jusqu\'au' }} {{ $n->visible_jusqu_au->format('d/m/Y') }} @endif
                            </p>
                        </div>
                        <span class="qp-badge {{ $couleurs[$n->importance] ?? $couleurs['normale'] }}">{{ NoteService::IMPORTANCES[$n->importance] ?? 'Normale' }}</span>
                    </div>
                    @if ($n->texte)
                        <p class="mt-2 text-sm whitespace-pre-line text-gray-700">{{ $n->texte }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap items-center gap-1.5">
                        @foreach ($n->listeServices() as $s)
                            <span class="qp-badge bg-marque-50 text-marque-800"><i class="bi {{ NoteService::SERVICES[$s][1] }}"></i> {{ NoteService::SERVICES[$s][0] }}</span>
                        @endforeach
                        <span class="flex-1"></span>
                        <button type="button" wire:click="modifier({{ $n->id }})" class="qp-bouton-icone size-8 text-qp-700" title="Modifier"><i class="bi bi-pencil"></i></button>
                        <button type="button" wire:click="renvoyer({{ $n->id }})" wire:confirm="Signaler de nouveau cette note comme non lue pour tout le monde ?" class="qp-bouton-icone size-8 text-qp-700" title="Signaler à nouveau"><i class="bi bi-bell"></i></button>
                        <button type="button" wire:click="supprimer({{ $n->id }})" wire:confirm="Supprimer cette note ?" class="qp-bouton-icone size-8 text-red-600" title="Supprimer"><i class="bi bi-trash"></i></button>
                    </div>
                </article>
            @empty
                <div class="qp-carte p-10 text-center text-gray-500">
                    <i class="bi bi-megaphone block text-4xl opacity-40"></i>
                    <p class="mt-2 font-semibold">Aucune note publiée.</p>
                </div>
            @endforelse
        </section>
    </div>
</div>
