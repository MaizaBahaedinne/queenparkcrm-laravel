{{-- Planning général de la soirée : salle + services liés sur une ligne de temps, puis le déroulé dans l'ordre. Variable : $planning (PlanningSoiree::pour). --}}
@props(['planning'])
@php
    use App\Services\Salles\PlanningSoiree;

    $debut = $planning['debut'];
    $fin = $planning['fin'];
    $total = max(60, $fin - $debut);
    $pc = fn (int $m) => round(($m - $debut) / $total * 100, 3);
    $h = fn (int $m) => PlanningSoiree::heure($m);
    // blocs du programme de la troupe : couleur du type (comme sur le programme de scène)
    $couleurBloc = ['entree' => '#10b981', 'chanteur' => '#7e3a99', 'artiste' => '#f59e0b', 'extra' => '#f43f5e', 'pause' => '#cbd5e1', 'cloture' => '#211527'];
    $lignes = collect($planning['lignes']);
    $deroule = $lignes->flatMap(fn ($l) => collect($l['blocs'])->map(fn ($b) => $b + ['ligne' => $l]))->sortBy([['debut', 'asc'], ['fin', 'asc']])->values();
@endphp
<section {{ $attributes->merge(['class' => 'qp-carte p-5 sm:p-6 text-gray-800']) }} aria-labelledby="titre-planning-soiree">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h2 id="titre-planning-soiree" class="flex items-center gap-2 font-semibold text-qp-900"><i class="bi bi-calendar3-range text-qp-600"></i> Planning de la soirée</h2>
        @if ($deroule->isNotEmpty())
            <span class="rounded-full bg-[#F8F5F0] px-3 py-1 text-sm font-semibold text-marque-900 tabular-nums"><i class="bi bi-clock"></i> {{ $h($deroule->min('debut')) }} → {{ $h($deroule->max('fin')) }}</span>
        @endif
    </div>

    @if ($deroule->isEmpty())
        <p class="text-sm text-gray-500">Pas encore d'horaires pour cette soirée.</p>
    @else
        {{-- Ligne de temps --}}
        <div class="overflow-x-auto pb-1">
            <div class="relative min-w-[44rem]">
                {{-- Aiguille « maintenant » : avance toute seule pendant la soirée (après minuit compris) --}}
                @if ($planning['date'] ?? null)
                    <div class="pointer-events-none absolute inset-y-0 start-[10.75rem] end-0 z-10" aria-hidden="true"
                         x-data="{
                             debut: new Date(@js($planning['date']) + 'T00:00:00').getTime() + {{ $debut }} * 60000,
                             duree: {{ $total }} * 60000, maintenant: Date.now(), minuteur: null,
                             init() { this.minuteur = setInterval(() => this.maintenant = Date.now(), 30000) },
                             destroy() { clearInterval(this.minuteur) },
                             get part() { return (this.maintenant - this.debut) / this.duree },
                             get heure() { return new Date(this.maintenant).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) },
                         }">
                        <div x-show="part >= 0 && part <= 1" x-cloak class="absolute inset-y-0 w-0.5 -translate-x-1/2 bg-red-500 shadow-[0_0_0_1px_rgba(255,255,255,.8)]" x-bind:style="'left: ' + (part * 100) + '%'">
                            <span class="absolute -top-1 left-1/2 -translate-x-1/2 rounded-full bg-red-500 px-1.5 py-0.5 text-[0.65rem] font-bold whitespace-nowrap text-white tabular-nums shadow" x-text="heure"></span>
                            <span class="absolute -bottom-1 left-1/2 size-2.5 -translate-x-1/2 rounded-full bg-red-500"></span>
                        </div>
                    </div>
                @endif
                <div class="grid grid-cols-[10rem_1fr] gap-3">
                    <span></span>
                    <div class="relative h-5 text-[0.7rem] font-semibold text-gray-500 tabular-nums" aria-hidden="true">
                        @for ($m = $debut; $m <= $fin; $m += 60)
                            <span class="absolute -translate-x-1/2 {{ $m === $debut ? 'translate-x-0' : '' }} {{ $m === $fin ? '-translate-x-full' : '' }}" style="left: {{ $pc($m) }}%">{{ $h($m) }}</span>
                        @endfor
                    </div>
                </div>
                <ul class="space-y-2">
                    @foreach ($lignes as $l)
                        <li wire:key="planning-{{ $l['service'] }}-{{ $loop->index }}" class="grid grid-cols-[10rem_1fr] items-center gap-3">
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm" style="background: {{ $l['fond'] }}; color: {{ $l['couleur'] }}"><i class="bi {{ $l['icone'] }}"></i></span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-gray-900">{{ $l['libelle'] }}</span>
                                    @if ($l['detail'] !== '')<span class="block truncate text-xs text-gray-500" title="{{ $l['detail'] }}">{{ $l['detail'] }}</span>@endif
                                </span>
                            </div>
                            <div class="relative h-11 rounded-lg bg-gray-50 ring-1 ring-gray-100" @if (($l['pistes'] ?? 1) > 1) style="height: {{ ($l['pistes'] * 1.75) + 0.5 }}rem" @endif>
                                @for ($m = $debut + 60; $m < $fin; $m += 60)
                                    <span class="absolute inset-y-0 border-s border-dashed border-gray-200" style="left: {{ $pc($m) }}%" aria-hidden="true"></span>
                                @endfor
                                @forelse ($l['blocs'] as $b)
                                    @php
                                        $fond = $b['couleur'] ?? ($l['service'] === 'troupe' ? ($couleurBloc[$b['type']] ?? $l['couleur']) : $l['couleur']);
                                        $clair = $b['type'] === 'pause';
                                    @endphp
                                    <div class="absolute {{ isset($b['piste']) ? '' : 'inset-y-1' }} flex min-w-0 items-center overflow-hidden rounded-md px-1.5 text-[0.7rem] leading-tight font-semibold shadow-sm {{ $clair ? 'text-slate-700' : 'text-white' }} {{ $b['approx'] ? 'opacity-80 ring-2 ring-white ring-inset [background-image:repeating-linear-gradient(135deg,transparent_0_6px,rgba(255,255,255,.18)_6px_12px)]' : '' }}"
                                         style="left: {{ $pc($b['debut']) }}%; width: {{ max(0.6, $pc($b['fin']) - $pc($b['debut'])) }}%; background-color: {{ $fond }};@isset($b['piste']) top: {{ 0.25 + $b['piste'] * 1.75 }}rem; height: 1.5rem;@endisset"
                                         title="{{ $h($b['debut']) }} → {{ $h($b['fin']) }}{{ $b['approx'] ? ' (environ)' : '' }}{{ ! empty($b['estime']) ? ' (fin estimée)' : '' }} · {{ $b['titre'] }}">
                                        <span class="truncate">{{ $b['titre'].(! empty($b['estime']) ? ' · fin ≈ '.$h($b['fin']) : '') }}</span>
                                    </div>
                                @empty
                                    <span class="absolute inset-0 flex items-center px-3 text-xs text-gray-400">{{ $l['service'] === 'entrees' ? 'Moment non précisé' : 'Heure à définir' }}</span>
                                @endforelse
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Déroulé dans l'ordre --}}
        <h3 class="mt-5 mb-2 text-xs font-semibold tracking-wider text-gray-500 uppercase">Déroulé</h3>
        <ol class="gap-x-8 sm:columns-2">
            @foreach ($deroule as $b)
                @php $couleur = $b['couleur'] ?? ($b['ligne']['service'] === 'troupe' ? ($couleurBloc[$b['type']] ?? $b['ligne']['couleur']) : $b['ligne']['couleur']); @endphp
                <li class="flex break-inside-avoid items-center gap-2 border-b border-gray-100 py-1.5 text-sm">
                    <span class="w-[6.5rem] shrink-0 font-semibold text-marque-900 tabular-nums">{{ $h($b['debut']) }}<span class="font-normal text-gray-400"> → {{ $b['approx'] || ! empty($b['estime']) ? '≈ ' : '' }}{{ $h($b['fin']) }}</span></span>
                    <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $couleur }}" aria-hidden="true"></span>
                    <span class="min-w-0 flex-1"><b class="font-semibold text-gray-900">{{ $b['titre'] }}</b>
                        @if (! empty($b['estime']))<span class="text-gray-500"> · {{ $b['ligne']['libelle'] }}, fin estimée (retour à Queen Park compris)</span>@elseif (isset($b['phase']))<span class="text-gray-500"> · distribution, {{ mb_strtolower($b['phase']) }}</span>@elseif ($b['titre'] !== $b['ligne']['libelle'])<span class="text-gray-500"> · {{ $b['ligne']['libelle'] }}</span>@endif</span>
                </li>
            @endforeach
        </ol>
        @if ($deroule->contains('approx', true))
            <p class="mt-2 text-xs text-gray-500"><i class="bi bi-info-circle"></i> Bloc hachuré : seule l'heure de début est connue ({{ PlanningSoiree::DUREE_DEFAUT }} min comptées).</p>
        @endif
    @endif
    @php $sansHeure = $lignes->flatMap(fn ($l) => $l['sans_heure'] ?? []); @endphp
    @if ($sansHeure->isNotEmpty())
        <p class="mt-3 rounded-lg bg-sky-50 px-3 py-2 text-sm text-sky-900"><i class="bi bi-box-seam"></i> <b>Entrées pas encore prévues dans la distribution :</b> {{ $sansHeure->join(' · ') }}</p>
    @endif
</section>
