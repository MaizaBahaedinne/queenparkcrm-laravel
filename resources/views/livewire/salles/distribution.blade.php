@php
    use App\Services\Salles\DistributionEntrees;
    use App\Services\Salles\PlanningSoiree;
    $total = $entrees->count();
    $couleurs = PlanningSoiree::COULEURS_ETAPES;
@endphp
<div>
    {{-- Résumé --}}
    <section class="qp-carte flex flex-wrap items-center gap-3 p-4 text-gray-800" aria-labelledby="titre-distribution">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-sky-50 text-lg text-sky-700"><i class="bi bi-box-seam"></i></span>
        <div class="min-w-0 flex-1">
            <h2 id="titre-distribution" class="font-semibold text-qp-900">Entrées du couple & distribution</h2>
            <p class="text-sm text-gray-500">
                @if ($total === 0) Pas encore d'entrées : notez-les directement dans leur moment de la soirée.
                @else {{ $total }} entrée{{ $total > 1 ? 's' : '' }} · {{ $places }} placée{{ $places > 1 ? 's' : '' }} dans la soirée
                    @if ($places < $total)<b class="text-amber-700">· {{ $total - $places }} sans moment</b>@endif
                @endif
            </p>
            @if (session('succes-distribution'))<p class="mt-1 text-sm font-semibold text-emerald-700" role="status"><i class="bi bi-check-circle"></i> {{ session('succes-distribution') }}</p>@endif
        </div>
        @if ($droit)
            <button type="button" wire:click="ouvrir" class="qp-bouton"><i class="bi bi-diagram-3"></i> {{ $total ? 'Entrées & distribution' : 'Noter les entrées' }}</button>
        @endif
    </section>

    @if ($ouvert)
        @teleport('body')
            <div class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-3 sm:p-6" wire:keydown.escape.window="fermer">
                <form wire:submit="enregistrer" class="w-full max-w-6xl space-y-4 rounded-2xl bg-surface p-4 text-gray-800 shadow-xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="titre-fenetre-distribution">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 id="titre-fenetre-distribution" class="text-lg font-bold text-qp-900"><i class="bi bi-box-seam"></i> Entrées du couple & distribution</h2>
                            <p class="text-sm text-gray-500">Notez chaque entrée (ce que le couple apporte) dans le moment où elle est servie, dans l'ordre.
                                « Servir en même temps » = en parallèle. Le planning de la soirée suit.</p>
                        </div>
                        <button type="button" wire:click="fermer" class="text-gray-400 hover:text-gray-700" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                    </div>

                    <datalist id="natures-entrees">@foreach (\App\Support\CorrecteurEntrees::noms() as $n)<option value="{{ $n }}">@endforeach</datalist>

                    {{-- Anciennes entrées dont le moment ne correspond à aucune phase --}}
                    @if ($aPlacer)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3">
                            <p class="mb-2 text-sm font-semibold text-amber-900"><i class="bi bi-exclamation-circle"></i> Sans moment : choisissez quand les servir</p>
                            <ul class="flex flex-wrap gap-2">
                                @foreach ($aPlacer as $j => $a)
                                    <li wire:key="aplacer-{{ $a['id'] }}" class="flex items-center gap-2 rounded-lg bg-white px-2.5 py-1.5 text-sm ring-1 ring-amber-200">
                                        <b>{{ $a['quantite'] }} {{ $a['nature'] }}</b>@if ($a['moment'] !== '')<span class="text-xs text-gray-500">({{ $a['moment'] }})</span>@endif
                                        <select x-on:change="$wire.placer({{ $j }}, Number($event.target.value))" aria-label="Moment pour {{ $a['nature'] }}" class="qp-champ w-auto py-1 text-xs">
                                            <option value="">Moment…</option>
                                            @foreach ($phases as $p => $ph)<option value="{{ $p }}">{{ $ph['nom'] }}</option>@endforeach
                                        </select>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Une colonne par moment de la soirée --}}
                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                        @foreach ($phases as $p => $phase)
                            <section wire:key="phase-{{ $p }}" class="flex flex-col rounded-xl border border-trait bg-white">
                                <header class="rounded-t-xl px-3 py-2 text-white" style="background: {{ $couleurs[$p % count($couleurs)] }}">
                                    <div class="flex items-center gap-2">
                                        <h3 class="min-w-0 flex-1 truncate font-semibold">{{ $phase['nom'] }}</h3>
                                        @if ($phase['debut'] !== null)<span class="text-xs font-semibold tabular-nums opacity-90">{{ PlanningSoiree::heure($phase['debut']) }} → {{ PlanningSoiree::heure($phase['fin']) }}</span>@endif
                                    </div>
                                    @if ($ar = DistributionEntrees::ARABE[$phase['nom']] ?? null)<p class="text-xs opacity-80" dir="rtl" lang="ar">{{ $ar }}</p>@endif
                                </header>
                                <ol class="flex-1 space-y-2 p-2.5">
                                    @forelse ($plan[$p] ?? [] as $e => $ensemble)
                                        <li wire:key="etape-{{ $p }}-{{ $e }}" class="rounded-lg border border-gray-200 bg-gray-50 p-2">
                                            <div class="mb-1.5 flex items-center gap-1.5">
                                                <span class="flex size-6 items-center justify-center rounded-full bg-qp-800 text-xs font-bold text-white">{{ $e + 1 }}</span>
                                                <span class="flex-1 text-xs font-semibold text-gray-600">{{ count($ensemble) > 1 ? 'En même temps' : ($e === 0 ? 'En premier' : 'Ensuite') }}</span>
                                                <button type="button" wire:click="deplacer({{ $p }}, {{ $e }}, -1)" @disabled($e === 0) class="rounded p-0.5 text-gray-500 hover:bg-white hover:text-qp-800 disabled:opacity-30" aria-label="Servir plus tôt"><i class="bi bi-arrow-up"></i></button>
                                                <button type="button" wire:click="deplacer({{ $p }}, {{ $e }}, 1)" @disabled($loop->last) class="rounded p-0.5 text-gray-500 hover:bg-white hover:text-qp-800 disabled:opacity-30" aria-label="Servir plus tard"><i class="bi bi-arrow-down"></i></button>
                                            </div>
                                            <ul class="space-y-1.5">
                                                @foreach ($ensemble as $i => $item)
                                                    @php $verrou = $item['id'] !== '' && $droit !== 'complet'; @endphp
                                                    <li wire:key="item-{{ $p }}-{{ $e }}-{{ $i }}-{{ $item['id'] }}" @class(['rounded-md bg-white p-1.5 ring-1 ring-gray-200', 'border-s-4 border-s-sky-400' => $i > 0])>
                                                        <div class="grid grid-cols-[4.5rem_1fr] gap-1.5">
                                                            <input wire:model="plan.{{ $p }}.{{ $e }}.{{ $i }}.quantite" @readonly($verrou) maxlength="50" placeholder="Qté" aria-label="Quantité" inputmode="decimal" class="qp-champ py-1.5 text-sm read-only:bg-gray-50">
                                                            <input wire:model="plan.{{ $p }}.{{ $e }}.{{ $i }}.nature" @readonly($verrou) list="natures-entrees" x-on:change="$wire.aiderNature('plan.{{ $p }}.{{ $e }}.{{ $i }}.nature')" maxlength="255" placeholder="Ex : Jus, gâteaux…" aria-label="Nature" autocomplete="off" class="qp-champ py-1.5 text-sm read-only:bg-gray-50">
                                                        </div>
                                                        <x-qp.aide-ecriture :chemin="'plan.'.$p.'.'.$e.'.'.$i.'.nature'" :aides="$aides" />
                                                        @error("plan.$p.$e.$i.quantite") <p class="qp-erreur">{{ $message }}</p> @enderror
                                                        @error("plan.$p.$e.$i.nature") <p class="qp-erreur">{{ $message }}</p> @enderror
                                                        <div class="mt-1 flex items-center gap-1.5">
                                                            <select x-on:change="$wire.changerPhase({{ $p }}, {{ $e }}, {{ $i }}, Number($event.target.value))" aria-label="Changer de moment" class="qp-champ w-auto flex-1 py-0.5 text-xs text-gray-600">
                                                                @foreach ($phases as $q => $ph)<option value="{{ $q }}" @selected($q === $p)>{{ $ph['nom'] }}</option>@endforeach
                                                            </select>
                                                            @unless ($verrou)
                                                                <button type="button" wire:click="retirer({{ $p }}, {{ $e }}, {{ $i }})" class="rounded px-1.5 py-1 text-gray-400 hover:bg-red-50 hover:text-red-600" aria-label="Retirer l'entrée"><i class="bi bi-trash"></i></button>
                                                            @endunless
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <button type="button" wire:click="ajouterParallele({{ $p }}, {{ $e }})" class="mt-1.5 text-xs font-semibold text-sky-700 hover:underline"><i class="bi bi-plus-circle"></i> Servir en même temps</button>
                                        </li>
                                    @empty
                                        <li class="py-3 text-center text-sm text-gray-400">Rien à servir à ce moment.</li>
                                    @endforelse
                                </ol>
                                <div class="border-t border-trait p-2.5">
                                    <button type="button" wire:click="ajouterEtape({{ $p }})" class="qp-bouton-clair w-full justify-center py-1.5 text-sm"><i class="bi bi-plus-lg"></i> Ajouter une entrée</button>
                                </div>
                            </section>
                        @endforeach
                    </div>

                    <div class="flex justify-end gap-2 border-t border-trait pt-4">
                        <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                        <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
                    </div>
                </form>
            </div>
        @endteleport
    @endif
</div>
