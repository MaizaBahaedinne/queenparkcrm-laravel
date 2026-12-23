@php
    use App\Services\Troupe\ProgrammeScene;
@endphp
<div>
    @if ($r)
        @php
            $couple = $r->noms_maries ?: ($r->contratSalle?->noms_maries ?: 'Événement');
            $fin = $horaires ? end($horaires)['fin'] : $debut;
            // dépasse la fin de la soirée ? (une fin après minuit compte comme le lendemain)
            $enMinutes = fn (string $h) => ((int) substr($h, 0, 2)) * 60 + (int) substr($h, 3, 2);
            $base = $enMinutes($debut);
            $depasse = $finSoiree && $horaires
                && (($enMinutes($fin) - $base + 1440) % 1440) > (($enMinutes($finSoiree) - $base + 1440) % 1440);
        @endphp
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/60 p-3 backdrop-blur-[2px] sm:py-10"
             x-data x-on:keydown.escape.window="$wire.fermer()">
            <form wire:submit="enregistrer" class="w-full max-w-2xl overflow-hidden rounded-3xl bg-surface shadow-2xl ring-1 ring-black/5" role="dialog" aria-modal="true" aria-labelledby="titre-programme">
                {{-- En-tête --}}
                <div class="relative isolate overflow-hidden bg-[#0c090e] px-5 py-4 text-white sm:px-6">
                    <span class="qp-scene-halo qp-scene-halo-1"></span>
                    <p class="text-[11px] font-semibold tracking-[.25em] text-[#C3A477] uppercase">Programme de scène</p>
                    <h2 id="titre-programme" class="mt-1 font-serif text-2xl">{{ $couple }}</h2>
                    <p class="mt-0.5 text-sm text-white/60">{{ ucfirst($r->date_reservation->locale('fr')->translatedFormat('l j F Y')) }}@if ($finSoiree) · soirée jusqu'à {{ $finSoiree }}@endif</p>
                    <button type="button" wire:click="fermer" class="absolute end-3 top-3 flex size-9 items-center justify-center rounded-full text-white/70 transition hover:bg-white/10 hover:text-white" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                </div>

                <div class="space-y-4 p-5 sm:p-6">
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="p-debut" class="mb-1 block text-xs font-semibold text-slate-500">Début du premier passage</label>
                            <input id="p-debut" type="time" wire:model.live="debut" class="qp-champ w-32 tabular-nums">
                            @error('debutProgramme') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <button type="button" wire:click="proposer" wire:confirm="Remplacer le programme par une proposition (chanteurs de la soirée, extra, pauses de 15 min) ?" class="qp-bouton-clair"><i class="bi bi-magic"></i> Proposer</button>
                    </div>

                    {{-- Lignes : heure calculée, type, nom, durée, déplacer / retirer --}}
                    <ol class="space-y-2" aria-label="Passages">
                        @forelse ($horaires as $i => $h)
                            @php [$libelle, $icone] = ProgrammeScene::TYPES[$h['type']]; $pause = $h['type'] === 'pause'; @endphp
                            <li wire:key="ligne-{{ $i }}-{{ $h['type'] }}" @class(['flex flex-wrap items-center gap-2 rounded-2xl border p-2.5 sm:flex-nowrap',
                                'border-dashed border-slate-300 bg-slate-50 dark:bg-white/5' => $pause, 'border-trait bg-surface' => ! $pause])>
                                <span class="w-[4.75rem] shrink-0 text-center">
                                    <span class="block font-serif text-lg leading-none text-marque-900 tabular-nums">{{ $h['debut'] }}</span>
                                    <span class="text-[10px] text-slate-400 tabular-nums">→ {{ $h['fin'] }}</span>
                                </span>
                                <span @class(['flex size-9 shrink-0 items-center justify-center rounded-full',
                                    'bg-slate-200 text-slate-600' => $pause, 'bg-marque-50 text-marque-700' => ! $pause]) title="{{ $libelle }}"><i class="bi {{ $icone }}"></i></span>
                                <div class="min-w-0 flex-1 basis-40">
                                    @if ($pause)
                                        <p class="text-sm font-semibold text-slate-600">Pause technique</p>
                                    @else
                                        <label for="p-nom-{{ $i }}" class="sr-only">{{ $libelle }}</label>
                                        <input id="p-nom-{{ $i }}" type="text" list="p-noms" maxlength="120" wire:model.blur="lignes.{{ $i }}.nom" placeholder="{{ $libelle }} : nom" class="qp-champ py-1.5 text-sm">
                                        <p class="mt-0.5 text-[11px] font-semibold tracking-wide text-slate-400 uppercase">{{ $libelle }}</p>
                                    @endif
                                </div>
                                <label class="flex shrink-0 items-center gap-1 text-sm text-slate-600">
                                    <span class="sr-only">Durée en minutes</span>
                                    <input type="number" min="5" max="240" step="5" wire:model.live.debounce.400ms="lignes.{{ $i }}.duree" class="qp-champ w-20 py-1.5 text-center tabular-nums">
                                    <span class="text-xs">min</span>
                                </label>
                                <span class="flex shrink-0 items-center">
                                    <button type="button" wire:click="deplacer({{ $i }}, -1)" @disabled($i === 0) class="qp-bouton-icone size-8 text-slate-500 disabled:opacity-30" aria-label="Monter"><i class="bi bi-arrow-up"></i></button>
                                    <button type="button" wire:click="deplacer({{ $i }}, 1)" @disabled($i === count($horaires) - 1) class="qp-bouton-icone size-8 text-slate-500 disabled:opacity-30" aria-label="Descendre"><i class="bi bi-arrow-down"></i></button>
                                    <button type="button" wire:click="retirer({{ $i }})" class="qp-bouton-icone size-8 text-red-600" aria-label="Retirer"><i class="bi bi-x-lg"></i></button>
                                </span>
                            </li>
                        @empty
                            <li class="rounded-2xl border border-dashed border-trait p-6 text-center text-sm text-slate-500">Aucun passage. Ajoutez un chanteur, un artiste ou une pause.</li>
                        @endforelse
                    </ol>
                    <datalist id="p-noms">
                        @foreach ($noms as $n)<option value="{{ $n }}"></option>@endforeach
                    </datalist>

                    {{-- Ajouter --}}
                    <div class="flex flex-wrap gap-2">
                        @foreach (ProgrammeScene::TYPES as $type => [$libelle, $icone, $duree])
                            <button type="button" wire:click="ajouter('{{ $type }}')" class="inline-flex items-center gap-1.5 rounded-full border border-trait px-3 py-1.5 text-sm font-semibold text-slate-700 transition hover:border-marque-300 hover:bg-marque-50">
                                <i class="bi bi-plus-lg"></i> <i class="bi {{ $icone }}"></i> {{ $libelle }} <span class="text-xs font-normal text-slate-400">{{ $duree }} min</span>
                            </button>
                        @endforeach
                    </div>

                    @error('lignes') <p class="qp-erreur">{{ $message }}</p> @enderror

                    <div @class(['flex flex-wrap items-center justify-between gap-2 rounded-2xl px-4 py-3 text-sm',
                        'bg-amber-50 text-amber-900' => $depasse, 'bg-marque-50 text-marque-900' => ! $depasse])>
                        <span><i class="bi bi-flag"></i> Fin du programme : <b class="tabular-nums">{{ $fin }}</b></span>
                        @if ($depasse)
                            <span class="font-semibold"><i class="bi bi-exclamation-triangle"></i> Dépasse la fin de la soirée ({{ $finSoiree }})</span>
                        @endif
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-trait px-5 py-4 sm:px-6">
                    <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                    <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer"><i class="bi bi-check-lg"></i> Enregistrer le programme</button>
                </div>
            </form>
        </div>
    @endif
</div>
