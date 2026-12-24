{{-- Programme de scène d'une soirée de la troupe (lecture) : espace troupe et fiche de la réservation. --}}
@if ($programme->isNotEmpty())
    @php $finProg = $programme->last(); $finProg = date('H:i', strtotime($finProg->heure_debut) + 60 * $finProg->duree); @endphp
    <div class="mt-3 rounded-2xl border border-trait bg-surface p-3">
        <p class="mb-2 flex items-center justify-between text-xs font-semibold tracking-wide text-slate-500 uppercase">
            <span><i class="bi bi-music-note-list text-marque-700"></i> Programme de scène</span>
            <span class="font-normal tracking-normal normal-case tabular-nums">{{ substr($programme->first()->heure_debut, 0, 5) }} → {{ $finProg }}</span>
        </p>
        <ol class="divide-y divide-trait" aria-label="Programme de scène">
            @foreach ($programme as $p)
                @php
                    [$libP, $icoP] = \App\Services\Troupe\ProgrammeScene::TYPES[$p->type] ?? [ucfirst($p->type), 'bi-dot'];
                    $sansNomP = \App\Services\Troupe\ProgrammeScene::sansNom($p->type);
                @endphp
                <li @class(['flex items-center gap-3 py-1.5 text-sm', 'text-slate-400' => $p->type === 'pause', 'text-slate-700' => $p->type !== 'pause'])>
                    <span class="w-11 shrink-0 font-semibold text-marque-900 tabular-nums">{{ substr($p->heure_debut, 0, 5) }}</span>
                    <i class="bi {{ $icoP }} shrink-0 {{ $p->type === 'pause' ? '' : 'text-marque-700' }}"></i>
                    <span class="min-w-0 flex-1 truncate">
                        @if ($sansNomP)
                            {{ $libP }}
                        @else
                            <b class="font-semibold text-slate-800">{{ $p->nom }}</b> <span class="text-xs text-slate-400">{{ mb_strtolower($libP) }}</span>
                        @endif
                    </span>
                    <span class="shrink-0 text-xs text-slate-400 tabular-nums">{{ $p->duree }} min</span>
                </li>
            @endforeach
        </ol>
    </div>
@endif
