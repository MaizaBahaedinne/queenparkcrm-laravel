@php
    use App\Services\Salles\PlanningSoiree;
    $libelle = fn ($e) => trim(trim((string) $e->quantite).' '.trim((string) $e->nature));
    $total = $entrees->count();
@endphp
<div>
    {{-- Résumé --}}
    <section class="qp-carte flex flex-wrap items-center gap-3 p-4 text-gray-800" aria-labelledby="titre-distribution">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-sky-50 text-lg text-sky-700"><i class="bi bi-box-seam"></i></span>
        <div class="min-w-0 flex-1">
            <h2 id="titre-distribution" class="font-semibold text-qp-900">Distribution des entrées du couple</h2>
            <p class="text-sm text-gray-500">
                @if ($total === 0) Pas encore d'entrées notées pour cette soirée.
                @else {{ $prevues }} / {{ $total }} entrée{{ $total > 1 ? 's' : '' }} prévue{{ $total > 1 ? 's' : '' }} dans la soirée @endif
            </p>
            @if (session('succes-distribution'))<p class="mt-1 text-sm font-semibold text-emerald-700" role="status"><i class="bi bi-check-circle"></i> {{ session('succes-distribution') }}</p>@endif
        </div>
        @if ($peutOrganiser && $total > 0)
            <button type="button" wire:click="ouvrir" class="qp-bouton"><i class="bi bi-diagram-3"></i> Organiser la distribution</button>
        @endif
    </section>

    @if ($ouvert)
        @php
            $prises = collect($plan)->flatten(2)->pluck('entree')->filter()->map(fn ($v) => (int) $v)->unique();
            $aPrevoir = $entrees->reject(fn ($e, $id) => $prises->contains((int) $id));
            $couleurs = PlanningSoiree::COULEURS_ETAPES;
        @endphp
        @teleport('body')
            <div class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-3 sm:p-6" wire:keydown.escape.window="fermer">
                <form wire:submit="enregistrer" class="w-full max-w-6xl space-y-4 rounded-2xl bg-surface p-4 text-gray-800 shadow-xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="titre-fenetre-distribution">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 id="titre-fenetre-distribution" class="text-lg font-bold text-qp-900"><i class="bi bi-diagram-3"></i> Distribution des entrées</h2>
                            <p class="text-sm text-gray-500">Dans chaque phase, les étapes se suivent dans l'ordre. Les entrées d'une même étape sont servies <b>en même temps</b>.
                                Quantité vide = toute l'entrée.</p>
                        </div>
                        <button type="button" wire:click="fermer" class="text-gray-400 hover:text-gray-700" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                    </div>

                    {{-- Entrées pas encore placées --}}
                    <div class="rounded-xl bg-[#F8F5F0] p-3">
                        <p class="mb-1.5 text-xs font-semibold tracking-wider text-gray-500 uppercase">À prévoir</p>
                        @if ($aPrevoir->isEmpty())
                            <p class="text-sm font-semibold text-emerald-700"><i class="bi bi-check-circle-fill"></i> Toutes les entrées sont prévues.</p>
                        @else
                            <ul class="flex flex-wrap gap-1.5">
                                @foreach ($aPrevoir as $e)
                                    <li class="rounded-full border border-sky-200 bg-white px-3 py-1 text-sm font-medium text-sky-900"><i class="bi bi-box-seam text-sky-600"></i> {{ $libelle($e) }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    {{-- Phases --}}
                    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                        @foreach ($phases as $p => $phase)
                            <section wire:key="phase-{{ $p }}" class="flex flex-col rounded-xl border border-trait bg-white">
                                <header class="flex items-center gap-2 rounded-t-xl px-3 py-2 text-white" style="background: {{ $couleurs[$p % count($couleurs)] }}">
                                    <h3 class="min-w-0 flex-1 truncate font-semibold">{{ $phase['nom'] }}</h3>
                                    @if ($phase['debut'] !== null)<span class="text-xs font-semibold tabular-nums opacity-90">{{ PlanningSoiree::heure($phase['debut']) }} → {{ PlanningSoiree::heure($phase['fin']) }}</span>@endif
                                </header>
                                <ol class="flex-1 space-y-2 p-2.5">
                                    @forelse ($plan[$p] ?? [] as $e => $ensemble)
                                        <li wire:key="etape-{{ $p }}-{{ $e }}" class="rounded-lg border border-gray-200 bg-gray-50 p-2">
                                            <div class="mb-1.5 flex items-center gap-1.5">
                                                <span class="flex size-6 items-center justify-center rounded-full bg-qp-800 text-xs font-bold text-white">{{ $e + 1 }}</span>
                                                <span class="flex-1 text-xs font-semibold text-gray-600">{{ count($ensemble) > 1 ? 'En même temps' : 'Étape '.($e + 1) }}</span>
                                                <button type="button" wire:click="deplacer({{ $p }}, {{ $e }}, -1)" @disabled($e === 0) class="rounded p-0.5 text-gray-500 hover:bg-white hover:text-qp-800 disabled:opacity-30" aria-label="Monter l'étape {{ $e + 1 }}"><i class="bi bi-arrow-up"></i></button>
                                                <button type="button" wire:click="deplacer({{ $p }}, {{ $e }}, 1)" @disabled($loop->last) class="rounded p-0.5 text-gray-500 hover:bg-white hover:text-qp-800 disabled:opacity-30" aria-label="Descendre l'étape {{ $e + 1 }}"><i class="bi bi-arrow-down"></i></button>
                                            </div>
                                            <ul class="space-y-1.5">
                                                @foreach ($ensemble as $i => $item)
                                                    <li wire:key="item-{{ $p }}-{{ $e }}-{{ $i }}" @class(['rounded-md bg-white p-1.5 ring-1 ring-gray-200', 'border-s-4 border-s-sky-400' => $i > 0])>
                                                        <select wire:model.live="plan.{{ $p }}.{{ $e }}.{{ $i }}.entree" aria-label="Entrée" class="qp-champ w-full py-1.5 text-sm">
                                                            @foreach ($entrees as $id => $en)<option value="{{ $id }}">{{ $libelle($en) }}</option>@endforeach
                                                        </select>
                                                        <div class="mt-1 flex items-center gap-1.5 text-xs text-gray-500">
                                                            <label for="q-{{ $p }}-{{ $e }}-{{ $i }}">Quantité</label>
                                                            <input id="q-{{ $p }}-{{ $e }}-{{ $i }}" wire:model.blur="plan.{{ $p }}.{{ $e }}.{{ $i }}.quantite" maxlength="50" placeholder="Tout" class="qp-champ w-20 py-1 text-sm">
                                                            <button type="button" wire:click="retirer({{ $p }}, {{ $e }}, {{ $i }})" class="ms-auto rounded px-1.5 py-1 text-gray-400 hover:bg-red-50 hover:text-red-600" aria-label="Retirer"><i class="bi bi-trash"></i></button>
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <button type="button" wire:click="ajouterParallele({{ $p }}, {{ $e }})" class="mt-1.5 text-xs font-semibold text-sky-700 hover:underline"><i class="bi bi-plus-circle"></i> Servir en même temps</button>
                                        </li>
                                    @empty
                                        <li class="py-3 text-center text-sm text-gray-400">Rien à servir dans cette phase.</li>
                                    @endforelse
                                </ol>
                                <div class="border-t border-trait p-2.5">
                                    <button type="button" wire:click="ajouterEtape({{ $p }})" class="qp-bouton-clair w-full justify-center py-1.5 text-sm"><i class="bi bi-plus-lg"></i> Ajouter une étape</button>
                                </div>
                            </section>
                        @endforeach
                    </div>

                    <div class="flex justify-end gap-2 border-t border-trait pt-4">
                        <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                        <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer la distribution</button>
                    </div>
                </form>
            </div>
        @endteleport
    @endif
</div>
