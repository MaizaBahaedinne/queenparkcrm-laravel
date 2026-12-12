@php use App\Support\{Format, TrajetLimousine}; $partenaire = $this->partenaire(); @endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre">Planning de la limousine</h1>
            <p class="text-sm text-gray-500">
                <i class="bi bi-car-front-fill"></i> {{ config('queenpark.limousine.voiture') }}
                @unless ($partenaire) · cliquez sur un jour pour réserver, sur une course pour l'ouvrir.@endunless
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('caisse_limousine')
                <a href="{{ route('limousine.caisse') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-wallet2"></i> Caisse</a>
            @endcan
            @can('gerer')
                <a href="{{ route('limousine.nouvelle') }}" wire:navigate class="qp-bouton"><i class="bi bi-plus-lg"></i> Nouvelle réservation</a>
            @endcan
        </div>
    </div>

    <div class="mb-4 inline-flex rounded-lg border border-qp-200 bg-surface p-1" role="tablist">
        @foreach (['calendrier' => ['Calendrier', 'bi-calendar3'], 'liste' => ['À venir (liste)', 'bi-list-ul']] as $cle => [$label, $icone])
            <button type="button" wire:click="$set('vue', '{{ $cle }}')" role="tab" aria-selected="{{ $vue === $cle ? 'true' : 'false' }}"
                    @class(['rounded-md px-4 py-1.5 text-sm font-semibold transition', 'bg-marque-800 text-white' => $vue === $cle, 'text-qp-800 hover:bg-qp-50' => $vue !== $cle])>
                <i class="bi {{ $icone }} me-1.5"></i>{{ $label }}
            </button>
        @endforeach
    </div>

    @if ($vue === 'calendrier')
        <div class="qp-carte p-4 sm:p-6" wire:ignore wire:key="calendrier-limousine"
             x-data="calendrier({ source: @js(route('limousine.evenements')), ouvrir: @js($partenaire ? null : url('/limousine').'/'), creer: @js(auth()->user()->can('gerer')) })">
            <x-qp.aller-date />
            <div x-ref="zone"></div>
        </div>
        <div class="mt-3 flex flex-wrap gap-4 text-xs text-gray-600">
            <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-marque-800"></span>Avec un contrat de salle</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-slate-600"></span>Client externe</span>
            @unless ($partenaire)<span class="inline-flex items-center gap-1.5"><span class="size-3 rounded ring-2 ring-red-500"></span>Pas soldé à moins de 30 jours</span>@endunless
        </div>
    @else
        <div class="qp-carte">
            <h2 class="border-b border-qp-100 px-5 py-4 font-semibold text-qp-900">Courses à venir</h2>
            @forelse ($this->aVenir as $r)
                @php $t = TrajetLimousine::depuis($r); @endphp
                <{{ $partenaire ? 'div' : 'a' }} @unless ($partenaire) href="{{ route('limousine.fiche', $r) }}" wire:navigate @endunless wire:key="l{{ $r->id }}"
                   class="flex items-center gap-4 border-b border-gray-100 px-5 py-3 transition last:border-0 {{ $partenaire ? '' : 'hover:bg-qp-50/60' }}">
                    <div class="w-14 shrink-0 rounded-lg py-1.5 text-center text-white {{ $r->id_contrat_salle ? 'bg-marque-800' : 'bg-slate-600' }}">
                        <p class="text-lg font-bold leading-none">{{ $r->date_reservation->format('d') }}</p>
                        <p class="text-[11px] uppercase">{{ $r->date_reservation->locale('fr')->translatedFormat('M') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-gray-900">{{ $r->noms_maries ?: $r->contratSalle?->noms_maries ?: $r->nom_complet }}</p>
                        <p class="flex flex-wrap items-center gap-x-3 text-sm text-gray-500">
                            <span><i class="bi bi-clock"></i> {{ Format::heure($r->heure_debut) }}</span>
                            <span class="truncate"><i class="bi bi-signpost-split"></i> {{ $t->resume() }}</span>
                        </p>
                    </div>
                    @unless ($partenaire)
                        <span @class(['text-xs font-semibold', 'text-amber-700' => (float) $r->reste > 0, 'text-emerald-700' => (float) $r->reste <= 0])>
                            {{ (float) $r->reste > 0 ? 'Reste '.Format::montant($r->reste) : 'Payé' }}
                        </span>
                        <i class="bi bi-chevron-right text-gray-300"></i>
                    @endunless
                </{{ $partenaire ? 'div' : 'a' }}>
            @empty
                <p class="px-5 py-10 text-center text-sm text-gray-500">Aucune course à venir.</p>
            @endforelse
            @if ($this->aVenir->hasPages())
                <div class="border-t border-qp-100 px-5 py-3">{{ $this->aVenir->links() }}</div>
            @endif
        </div>
    @endif
</div>
