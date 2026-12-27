{{--
    Demandes importantes du couple pour ce service (épinglées par l'administration dans la discussion du client),
    dans la carte de la réservation. Les demandes déjà réglées (« C'est bon ») restent visibles, en grisé.
    $regler : bouton « C'est bon » (méthode Livewire fait(id)) sur celles qui restent à faire.
--}}
@props(['demandes', 'titre' => __('Notes importantes du couple'), 'regler' => false])
@if ($demandes->isNotEmpty())
    @php $aFaire = $demandes->whereNull('date_regle')->count(); @endphp
    <div {{ $attributes->class(['mt-3 rounded-xl border-s-4 p-3 text-sm',
        'border-red-500 bg-red-50 dark:bg-red-500/10' => $aFaire > 0, 'border-slate-300 bg-slate-50 dark:bg-white/5' => $aFaire === 0]) }}>
        <p @class(['flex items-center gap-1.5 text-xs font-bold tracking-wide uppercase', 'text-red-800' => $aFaire > 0, 'text-slate-500' => $aFaire === 0])>
            <i class="bi bi-pin-angle-fill"></i> {{ $titre }}
            @if ($aFaire > 0)<span class="rounded-full bg-red-600 px-1.5 py-px text-[10px] text-white tabular-nums">{{ $aFaire }}</span>@endif
        </p>
        <ul class="mt-1.5 space-y-1.5">
            @foreach ($demandes->sortBy(fn ($d) => $d->date_regle !== null) as $d)
                @php $fait = $d->date_regle !== null; @endphp
                <li wire:key="demande-{{ $d->id }}" @class(['flex items-start gap-2', 'text-gray-800' => ! $fait, 'text-slate-400' => $fait])>
                    <i @class(['bi mt-0.5 shrink-0', 'bi-exclamation-circle-fill text-red-600' => ! $fait, 'bi-check-circle-fill text-emerald-500' => $fait])></i>
                    <div class="flex min-w-0 flex-1 flex-wrap items-start gap-x-2 gap-y-1">
                    <span class="min-w-0 flex-1 basis-40">
                        @if ($d->note_rappel)<b @class(['text-red-900 dark:text-red-200' => ! $fait])>{{ $d->note_rappel }}</b>@if (trim((string) $d->message) !== '') · @endif @endif
                        <span class="whitespace-pre-line">{{ \Illuminate\Support\Str::limit(trim((string) $d->message), 300) ?: ($d->note_rappel ? '' : __('Photo / vidéo jointe')) }}</span>
                        @if ($fait)<span class="ms-1 text-xs">{{ __('(réglé)') }}</span>@endif
                    </span>
                    @if ($regler && ! $fait)
                        <button type="button" wire:click="fait({{ $d->id }})" class="shrink-0 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-700"><i class="bi bi-check-lg"></i> C'est bon</button>
                    @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endif
