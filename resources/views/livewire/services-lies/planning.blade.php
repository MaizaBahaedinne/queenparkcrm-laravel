@php
    use App\Support\{DetailsService, Format, Telephone};
    $partenaire = $this->partenaire();
    $conf = config("queenpark.services_lies.$type");
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi {{ $conf['icone'] }} text-qp-600"></i> Planning · {{ $conf['titre'] }}</h1>
            <p class="text-sm text-gray-500">
                @if ($partenaire) Vos dates réservées. @else Cliquez sur un jour pour réserver, sur une réservation pour l'ouvrir. @endif
            </p>
        </div>
        @can('gerer')
            <a href="{{ route($type.'.nouveau') }}" wire:navigate class="qp-bouton"><i class="bi bi-plus-lg"></i> Nouvelle réservation</a>
        @endcan
    </div>

    <div class="mb-4 inline-flex rounded-lg border border-qp-200 bg-surface p-1" role="tablist">
        @foreach (['calendrier' => ['Calendrier', 'bi-calendar3'], 'avenir' => ['À venir', 'bi-list-ul'], 'passe' => ['Passés', 'bi-clock-history']] as $cle => [$label, $icone])
            <button type="button" wire:click="$set('vue', '{{ $cle }}')" role="tab" aria-selected="{{ $vue === $cle ? 'true' : 'false' }}"
                    @class(['rounded-md px-4 py-1.5 text-sm font-semibold transition', 'bg-marque-800 text-white' => $vue === $cle, 'text-qp-800 hover:bg-qp-50' => $vue !== $cle])>
                <i class="bi {{ $icone }} me-1.5"></i>{{ $label }}
            </button>
        @endforeach
    </div>

    @if ($vue === 'calendrier')
        <div class="qp-carte p-4 sm:p-6" wire:ignore wire:key="calendrier-{{ $type }}"
             x-data="calendrier({ source: @js(route($type.'.evenements')), ouvrir: @js($partenaire ? null : url('/services').'/'), creer: @js(auth()->user()->can('gerer')) })">
            <x-qp.aller-date />
            <div x-ref="zone"></div>
        </div>
        @unless ($partenaire)
            <p class="mt-3 text-xs text-gray-600"><span class="me-1.5 inline-block size-3 rounded align-middle ring-2 ring-red-500"></span>Pas soldé à moins de 30 jours</p>
        @endunless
    @else
        <div class="qp-carte">
            @forelse ($this->liste as $r)
                @php
                    $d = DetailsService::depuis($r);
                    $parent = $r->contratSalle;
                    $heure = match ($conf['heures']) {
                        'debut_fin' => Format::heure($r->heure_debut).' – '.Format::heure($r->heure_fin),
                        'debut' => 'Entrée '.Format::heure($r->heure_debut),
                        default => $parent ? 'Soirée '.Format::heure($parent->heure_debut).' – '.Format::heure($parent->heure_fin) : 'Heure à définir',
                    };
                    $tel = $r->telephone ?: $parent?->telephone;
                @endphp
                <{{ $partenaire ? 'div' : 'a' }} @unless ($partenaire) href="{{ route('services.fiche', $r) }}" wire:navigate @endunless wire:key="s{{ $r->id }}"
                   @class(['flex items-center gap-4 border-b border-gray-100 px-5 py-3 transition last:border-0', 'hover:bg-qp-50/60' => ! $partenaire, 'opacity-75' => $vue === 'passe'])>
                    <div class="w-14 shrink-0 rounded-lg py-1.5 text-center text-white {{ $vue === 'passe' ? 'bg-slate-500' : 'bg-marque-800' }}">
                        <p class="text-lg font-bold leading-none">{{ $r->date_reservation->format('d') }}</p>
                        <p class="text-[11px] uppercase">{{ $r->date_reservation->locale('fr')->translatedFormat('M y') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-gray-900">{{ $r->noms_maries ?: $parent?->noms_maries ?: $r->nom_complet }}</p>
                        <p class="flex flex-wrap items-center gap-x-3 text-sm text-gray-500">
                            <span><i class="bi bi-clock"></i> {{ $heure }}</span>
                            <span><i class="bi {{ $conf['icone'] }}"></i> {{ $d->resume() }}</span>
                            <span><i class="bi bi-geo-alt"></i> {{ $d->lieuAffiche($parent) }}</span>
                            @if ($partenaire && $type === 'photographe' && $tel)
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', Telephone::decouper($tel)[0]) }}" class="text-qp-700 hover:underline"><i class="bi bi-telephone"></i> {{ $tel }}</a>
                            @endif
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
                <p class="px-5 py-10 text-center text-sm text-gray-500">{{ $vue === 'passe' ? 'Aucune réservation passée.' : 'Aucune réservation à venir.' }}</p>
            @endforelse
            @if ($this->liste->hasPages())
                <div class="border-t border-qp-100 px-5 py-3">{{ $this->liste->links() }}</div>
            @endif
        </div>
    @endif
</div>
