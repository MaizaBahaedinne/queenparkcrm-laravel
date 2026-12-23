@php
    use App\Services\Troupe\ProgrammeScene;

    // couleur de chaque type de bloc (classes écrites en entier pour Tailwind)
    $couleurs = [
        'entree' => ['barre' => 'bg-emerald-500', 'pastille' => 'bg-emerald-100 text-emerald-800', 'bord' => 'border-s-emerald-500'],
        'chanteur' => ['barre' => 'bg-marque-600', 'pastille' => 'bg-marque-100 text-marque-800', 'bord' => 'border-s-marque-600'],
        'artiste' => ['barre' => 'bg-amber-500', 'pastille' => 'bg-amber-100 text-amber-800', 'bord' => 'border-s-amber-500'],
        'extra' => ['barre' => 'bg-rose-500', 'pastille' => 'bg-rose-100 text-rose-800', 'bord' => 'border-s-rose-500'],
        'pause' => ['barre' => 'bg-slate-300', 'pastille' => 'bg-slate-200 text-slate-600', 'bord' => 'border-s-slate-300'],
        'cloture' => ['barre' => 'bg-[#211527]', 'pastille' => 'bg-[#211527] text-[#EDE5DC]', 'bord' => 'border-s-[#211527]'],
    ];
    $duree = fn (int $m) => $m >= 60 ? intdiv($m, 60).' h'.($m % 60 ? ' '.sprintf('%02d', $m % 60) : '') : $m.' min';
@endphp
<div>
    @if ($r)
        @php
            $couple = $r->noms_maries ?: ($r->contratSalle?->noms_maries ?: 'Événement');
            $fin = $horaires ? end($horaires)['fin'] : $debut;
            $total = array_sum(array_column($horaires, 'duree'));
            $passages = count(array_filter($horaires, fn ($h) => ! ProgrammeScene::sansNom($h['type'])));
            // dépasse la fin de la soirée ? (une fin après minuit compte comme le lendemain)
            $enMinutes = fn (string $h) => ((int) substr($h, 0, 2)) * 60 + (int) substr($h, 3, 2);
            $base = $enMinutes($debut);
            $depasse = $finSoiree && $horaires
                && (($enMinutes($fin) - $base + 1440) % 1440) > (($enMinutes($finSoiree) - $base + 1440) % 1440);
        @endphp
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/60 p-3 backdrop-blur-[2px] sm:py-8"
             x-data x-on:keydown.escape.window="$wire.fermer()">
            <form wire:submit="enregistrer" class="w-full max-w-4xl overflow-hidden rounded-3xl bg-surface shadow-2xl ring-1 ring-black/5" role="dialog" aria-modal="true" aria-labelledby="titre-programme">
                {{-- En-tête --}}
                <div class="relative isolate overflow-hidden bg-[#0c090e] px-5 py-4 text-white sm:px-6">
                    <span class="qp-scene-halo qp-scene-halo-1"></span>
                    <p class="text-[11px] font-semibold tracking-[.25em] text-[#C3A477] uppercase">Programme de scène</p>
                    <h2 id="titre-programme" class="mt-1 font-serif text-2xl">{{ $couple }}</h2>
                    <p class="mt-0.5 text-sm text-white/60">{{ ucfirst($r->date_reservation->locale('fr')->translatedFormat('l j F Y')) }}@if ($finSoiree) · soirée jusqu'à {{ $finSoiree }}@endif</p>
                    <button type="button" wire:click="fermer" class="absolute end-3 top-3 flex size-9 items-center justify-center rounded-full text-white/70 transition hover:bg-white/10 hover:text-white" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                </div>

                {{-- Résumé : début, fin, durée totale + barre de la soirée --}}
                <div class="border-b border-trait bg-[#F8F5F0] px-5 py-4 sm:px-6 dark:bg-white/5">
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                        <label class="flex items-center gap-2 text-sm font-semibold text-slate-600">
                            <i class="bi bi-play-circle text-marque-700"></i> Début
                            <input type="time" wire:model.live="debut" class="qp-champ w-28 py-1.5 tabular-nums" aria-label="Heure de début">
                        </label>
                        <p class="flex items-center gap-2 text-sm text-slate-600"><i class="bi bi-flag text-marque-700"></i> Fin <b class="font-serif text-lg text-marque-900 tabular-nums">{{ $fin }}</b></p>
                        <p class="text-sm text-slate-500">{{ $duree($total) }} · {{ $passages }} {{ $passages > 1 ? 'passages' : 'passage' }}</p>
                        <button type="button" wire:click="proposer" wire:confirm="Remplacer le planning par une proposition (entrée, chanteurs de la soirée, extra, pauses, clôture) ?" class="qp-bouton-clair ms-auto py-1.5 text-sm"><i class="bi bi-magic"></i> Proposition automatique</button>
                    </div>
                    @error('debutProgramme') <p class="qp-erreur">{{ $message }}</p> @enderror
                    @if ($total > 0)
                        <div class="mt-3 flex h-3 overflow-hidden rounded-full bg-slate-200" aria-hidden="true">
                            @foreach ($horaires as $h)
                                <span class="{{ $couleurs[$h['type']]['barre'] }} border-e border-white/70 last:border-0" style="width: {{ round($h['duree'] / $total * 100, 2) }}%" title="{{ $h['debut'] }} · {{ ProgrammeScene::sansNom($h['type']) ? ProgrammeScene::TYPES[$h['type']][0] : $h['nom'] }}"></span>
                            @endforeach
                        </div>
                    @endif
                    @if ($depasse)
                        <p class="mt-2 text-sm font-semibold text-amber-700"><i class="bi bi-exclamation-triangle"></i> Le programme finit à {{ $fin }}, après la fin de la soirée ({{ $finSoiree }}).</p>
                    @endif
                </div>

                <div class="grid gap-5 p-5 sm:p-6 lg:grid-cols-[15rem_1fr]">
                    {{-- À placer : glisser dans le planning, ou toucher pour ajouter à la fin --}}
                    <aside aria-labelledby="titre-a-placer">
                        <h3 id="titre-a-placer" class="text-sm font-semibold text-marque-900">À placer</h3>
                        <p class="mb-3 text-xs text-slate-500">Glissez dans le planning, ou touchez pour ajouter à la fin.</p>
                        <div class="space-y-3 lg:max-h-[28rem] lg:overflow-y-auto lg:pe-1">
                            @foreach ($palette as $groupe => $elements)
                                @php $replie = $groupe === 'Autres chanteurs de la troupe'; @endphp
                                <details @if (! $replie) open @endif class="group/groupe" wire:key="g-{{ md5($groupe) }}">
                                    <summary @class(['mb-1.5 flex items-center gap-1 text-[11px] font-semibold tracking-wide text-slate-400 uppercase', 'pointer-events-none list-none' => ! $replie, 'cursor-pointer hover:text-marque-700' => $replie])>
                                        {{ $groupe }}
                                        @if ($replie)<span class="font-normal normal-case">({{ count($elements) }})</span><i class="bi bi-chevron-down transition group-open/groupe:rotate-180"></i>@endif
                                    </summary>
                                    <ul wire:sort="placer" wire:sort:config="{ group: { name: 'programme', pull: 'clone', put: false }, sort: false }" class="flex flex-wrap gap-1.5">
                                        @foreach ($elements as [$cle, $type, $nom, $place])
                                            <li wire:key="p-{{ $tour }}-{{ md5($cle) }}" wire:sort:item="P:{{ $cle }}">
                                                <button type="button" wire:click="ajouter(@js($cle))" class="inline-flex cursor-grab items-center gap-1.5 rounded-full border border-trait bg-surface py-1 ps-1 pe-2.5 text-sm text-slate-700 shadow-sm transition hover:border-marque-300 hover:bg-marque-50 active:cursor-grabbing">
                                                    <span class="flex size-6 items-center justify-center rounded-full {{ $couleurs[$type]['pastille'] }}"><i class="bi {{ ProgrammeScene::TYPES[$type][1] }} text-xs"></i></span>
                                                    <span class="max-w-[9rem] truncate">{{ $nom }}</span>
                                                    @if ($place)<i class="bi bi-check2 text-emerald-600" title="Déjà dans le planning"></i>@endif
                                                    <span class="text-[11px] text-slate-400">{{ ProgrammeScene::TYPES[$type][2] }}′</span>
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endforeach
                        </div>
                    </aside>

                    {{-- Planning de la soirée --}}
                    <section aria-labelledby="titre-planning">
                        <h3 id="titre-planning" class="text-sm font-semibold text-marque-900">Planning de la soirée</h3>
                        <p class="mb-3 text-xs text-slate-500">Faites glisser une ligne par la poignée <i class="bi bi-grip-vertical"></i> pour changer l'ordre : les heures se recalculent.</p>
                        <ol wire:sort="placer" wire:sort:group="programme" class="relative min-h-24 space-y-2 rounded-2xl" aria-label="Passages">
                            @forelse ($horaires as $i => $h)
                                @php
                                    [$libelle, $icone] = ProgrammeScene::TYPES[$h['type']];
                                    $sansNom = ProgrammeScene::sansNom($h['type']);
                                    $c = $couleurs[$h['type']];
                                @endphp
                                <li wire:key="l-{{ $tour }}-{{ $i }}" wire:sort:item="L{{ $i }}"
                                    @class(['group flex items-stretch gap-2 rounded-2xl border border-s-4 bg-surface shadow-sm', $c['bord'],
                                        'border-dashed border-slate-300 bg-slate-50 shadow-none dark:bg-white/5' => $h['type'] === 'pause', 'border-trait' => $h['type'] !== 'pause'])
                                    style="min-height: {{ round(2.75 + $h['duree'] * 0.035, 2) }}rem">
                                    <button type="button" wire:sort:handle class="flex w-7 shrink-0 cursor-grab touch-none items-center justify-center text-slate-300 transition hover:text-marque-700 active:cursor-grabbing" aria-label="Déplacer"><i class="bi bi-grip-vertical text-lg"></i></button>
                                    <div class="flex w-16 shrink-0 flex-col justify-center py-2">
                                        <span class="font-serif text-lg leading-none text-marque-900 tabular-nums">{{ $h['debut'] }}</span>
                                        <span class="mt-0.5 text-[11px] text-slate-400 tabular-nums">→ {{ $h['fin'] }}</span>
                                    </div>
                                    <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1.5 py-2 pe-2">
                                        <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold {{ $c['pastille'] }}"><i class="bi {{ $icone }}"></i> {{ $libelle }}</span>
                                        @if ($sansNom)
                                            <span class="min-w-0 flex-1 text-sm text-slate-500">{{ ['entree' => 'Entrée des mariés, ambiance d\'ouverture', 'pause' => 'La troupe fait une pause', 'cloture' => 'Fin de soirée'][$h['type']] }}</span>
                                        @else
                                            <label for="p-nom-{{ $i }}" class="sr-only">{{ $libelle }} : nom</label>
                                            <input id="p-nom-{{ $i }}" wire:sort:ignore type="text" list="p-noms" maxlength="120" wire:model.blur="lignes.{{ $i }}.nom" placeholder="Nom ({{ mb_strtolower($libelle) }})" class="qp-champ min-w-0 flex-1 basis-36 py-1.5 text-sm font-semibold">
                                        @endif
                                        <span wire:sort:ignore class="ms-auto flex shrink-0 items-center rounded-full border border-trait bg-surface">
                                            <button type="button" wire:click="duree({{ $i }}, -1)" class="flex size-8 items-center justify-center rounded-full text-slate-500 hover:bg-marque-50 hover:text-marque-800" aria-label="5 minutes de moins"><i class="bi bi-dash"></i></button>
                                            <span class="w-14 text-center text-sm font-semibold text-slate-700 tabular-nums">{{ $h['duree'] }} min</span>
                                            <button type="button" wire:click="duree({{ $i }}, 1)" class="flex size-8 items-center justify-center rounded-full text-slate-500 hover:bg-marque-50 hover:text-marque-800" aria-label="5 minutes de plus"><i class="bi bi-plus"></i></button>
                                        </span>
                                        <button type="button" wire:sort:ignore wire:click="retirer({{ $i }})" class="flex size-8 shrink-0 items-center justify-center rounded-full text-slate-400 transition hover:bg-red-50 hover:text-red-600" aria-label="Retirer"><i class="bi bi-trash3"></i></button>
                                    </div>
                                </li>
                            @empty
                                <li wire:sort:ignore class="flex min-h-24 items-center justify-center rounded-2xl border-2 border-dashed border-trait p-6 text-center text-sm text-slate-500">
                                    Glissez ici un chanteur, un artiste, l'entrée ou une pause.
                                </li>
                            @endforelse
                        </ol>
                        <datalist id="p-noms">
                            @foreach ($noms as $n)<option value="{{ $n }}"></option>@endforeach
                        </datalist>
                        @error('lignes') <p class="qp-erreur mt-2">{{ $message }}</p> @enderror
                    </section>
                </div>

                <div class="flex justify-end gap-2 border-t border-trait px-5 py-4 sm:px-6">
                    <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                    <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer"><i class="bi bi-check-lg"></i> Enregistrer le programme</button>
                </div>
            </form>
        </div>
    @endif
</div>
