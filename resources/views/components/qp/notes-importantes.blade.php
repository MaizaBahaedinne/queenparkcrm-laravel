{{--
    Accueil d'un espace de service : les demandes importantes des couples marquées pour ce service, fête par fête
    (aujourd'hui en premier). Chaque groupe : ['id', 'date' (Carbon), 'titre', 'heure', 'lieu', 'lien' (?string), 'demandes' (Collection)].
    $regler : bouton « C'est bon » sur les demandes d'aujourd'hui (méthode Livewire fait(id)).
--}}
@props(['groupes', 'regler' => false, 'jours' => 60])
@php
    $groupes = collect($groupes);
    $aFaire = $groupes->sum(fn ($g) => $g['demandes']->whereNull('date_regle')->count());
@endphp
<section {{ $attributes->class('overflow-hidden rounded-2xl border border-red-200 bg-surface shadow-sm dark:border-red-500/30') }} aria-labelledby="titre-notes-importantes">
    <header class="flex flex-wrap items-center gap-2 border-b border-red-100 bg-red-50 px-4 py-3 dark:border-red-500/20 dark:bg-red-500/10">
        <span class="flex size-8 items-center justify-center rounded-full bg-red-600 text-white"><i class="bi bi-pin-angle-fill"></i></span>
        <h2 id="titre-notes-importantes" class="font-semibold text-red-900 dark:text-red-200">Notes importantes</h2>
        @if ($aFaire)
            <span class="rounded-full bg-red-600 px-2 py-0.5 text-xs font-bold text-white tabular-nums">{{ $aFaire }}</span>
        @endif
        <span class="ms-auto text-xs text-red-800/70 dark:text-red-200/70">Demandes des couples pour votre service · {{ $jours }} prochains jours</span>
    </header>

    @if ($groupes->isEmpty())
        <p class="px-4 py-4 text-sm text-slate-500"><i class="bi bi-check2-circle text-emerald-600"></i> Aucune note importante pour vos prochains événements.</p>
    @else
        <ul class="divide-y divide-trait">
            @foreach ($groupes as $g)
                @php
                    $date = $g['date'];
                    [$quand, $teinte] = $date->isToday() ? ["Aujourd'hui", 'bg-red-600 text-white']
                        : ($date->isTomorrow() ? ['Demain', 'bg-amber-500 text-white'] : [ucfirst($date->locale('fr')->translatedFormat('D j M')), 'bg-marque-50 text-marque-800']);
                @endphp
                <li wire:key="notes-{{ $g['id'] }}" class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:gap-4">
                    <div class="flex shrink-0 items-center gap-2 sm:w-52 sm:flex-col sm:items-start sm:gap-1">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $teinte }}">{{ $quand }}</span>
                        <span class="min-w-0">
                            @if ($g['lien'])
                                <a href="{{ $g['lien'] }}" wire:navigate class="block truncate font-semibold text-gray-900 hover:text-marque-700 hover:underline">{{ $g['titre'] }}</a>
                            @else
                                <span class="block truncate font-semibold text-gray-900">{{ $g['titre'] }}</span>
                            @endif
                            <span class="block truncate text-xs text-slate-500">{{ collect([$g['heure'], $g['lieu']])->filter()->implode(' · ') }}</span>
                        </span>
                    </div>
                    <ul class="min-w-0 flex-1 space-y-1.5">
                        @foreach ($g['demandes'] as $d)
                            @php $fait = $d->date_regle !== null; @endphp
                            <li wire:key="note-{{ $d->id }}" @class(['flex items-start gap-2 rounded-xl px-3 py-2 text-sm', 'bg-red-50/70 text-gray-800 dark:bg-red-500/10' => ! $fait, 'bg-slate-50 text-slate-400 dark:bg-white/5' => $fait])>
                                <i @class(['bi mt-0.5 shrink-0', 'bi-exclamation-circle-fill text-red-600' => ! $fait, 'bi-check-circle-fill text-emerald-500' => $fait])></i>
                                <span class="min-w-0 flex-1">
                                    @if ($d->note_rappel)<b @class(['text-red-900 dark:text-red-200' => ! $fait])>{{ $d->note_rappel }}</b>@if (trim((string) $d->message) !== '') · @endif @endif
                                    <span class="whitespace-pre-line">{{ \Illuminate\Support\Str::limit(trim((string) $d->message), 300) ?: ($d->note_rappel ? '' : 'Photo / vidéo jointe') }}</span>
                                    @if ($fait)<span class="ms-1 text-xs">(réglé)</span>@endif
                                </span>
                                @if ($regler && ! $fait && $date->isToday())
                                    <button type="button" wire:click="fait({{ $d->id }})" class="shrink-0 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-700"><i class="bi bi-check-lg"></i> C'est bon</button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    @endif
</section>
