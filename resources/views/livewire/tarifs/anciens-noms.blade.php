@php
    use App\Livewire\Tarifs\AnciensNoms;
    use App\Livewire\Tarifs\Catalogues;
    $titres = ['artiste' => 'Artistes & prestations', 'pack' => 'Packs photographe', 'chanteur' => 'Chanteurs (troupe)'];
@endphp
<div class="space-y-5" id="liste-anciens" role="tabpanel" aria-labelledby="onglet-anciens">
    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <i class="bi bi-info-circle me-1"></i>
        Ces noms sont écrits dans des réservations (souvent celles de l'ancienne application) mais ne sont pas dans votre liste :
        les statistiques et les fiches ne les relient pas au bon artiste. Choisissez le bon nom puis « Corriger » :
        toutes les réservations concernées prennent le nom de la liste.
    </div>

    @if (session('anciens'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            <i class="bi bi-check-circle me-1"></i> {{ session('anciens') }}
        </div>
    @endif

    @foreach ($this->orphelins as $type => $lignes)
        @php $l = Catalogues::LISTES[$type]; @endphp
        <section class="qp-carte overflow-hidden" wire:key="anciens-{{ $type }}" aria-labelledby="anciens-titre-{{ $type }}">
            <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-5 py-3">
                <span class="qp-pastille size-9 text-base" style="background: color-mix(in oklab, {{ $l['couleur'] }} 14%, transparent); color: {{ $l['couleur'] }}"><i class="bi {{ $l['icone'] }}"></i></span>
                <h2 id="anciens-titre-{{ $type }}" class="text-[15px] font-medium text-slate-700">{{ $titres[$type] }}</h2>
                <span class="qp-badge bg-slate-100 text-slate-500 tabular-nums">{{ count($lignes) }}</span>
                @if ($lignes)
                    <button type="button" wire:click="toutRattacher('{{ $type }}')" wire:loading.attr="disabled"
                        wire:confirm="Corriger tous les noms choisis dans cette liste ?" class="qp-bouton ms-auto py-1.5">
                        <i class="bi bi-check2-all"></i> Tout corriger
                    </button>
                @endif
            </div>
            @if (! $lignes)
                <p class="px-5 py-4 text-sm text-emerald-700"><i class="bi bi-check-circle me-1"></i> Tous les noms des réservations sont dans la liste.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr><th class="px-4 py-2">Nom dans les réservations</th><th class="px-4 py-2 text-right">Réservations</th><th class="px-4 py-2">Bon nom</th><th class="w-28"></th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($lignes as $o)
                                @php $c = AnciensNoms::code($o['nom']); @endphp
                                <tr wire:key="ancien-{{ $type }}-{{ $c }}">
                                    <td class="px-4 py-2.5 font-medium text-gray-900">{{ $o['nom'] }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums text-gray-600">{{ $o['nombre'] }}</td>
                                    <td class="px-4 py-2.5">
                                        <select wire:model="choix.{{ $type }}.{{ $c }}" class="qp-champ min-w-56 py-1.5" aria-label="Bon nom pour {{ $o['nom'] }}">
                                            <option value="">— Laisser tel quel —</option>
                                            @foreach ($this->listes[$type] as $nom)
                                                <option value="{{ $nom }}">{{ $nom }}{{ $nom === $o['suggestion'] ? ' (proposé)' : '' }}</option>
                                            @endforeach
                                            <option value="{{ AnciensNoms::AJOUTER }}">+ Ajouter « {{ $o['nom'] }} » à la liste</option>
                                        </select>
                                        @error("choix.$type.$c") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <button type="button" wire:click="rattacher('{{ $type }}', '{{ $c }}')" wire:loading.attr="disabled" class="qp-bouton-clair py-1.5">Corriger</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endforeach
</div>
