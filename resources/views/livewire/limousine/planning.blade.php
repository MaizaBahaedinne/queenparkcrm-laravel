@php use App\Support\{Format, TrajetLimousine}; $partenaire = $this->partenaire(); $gerer = $this->peutGerer(); $dm = $this->demande; @endphp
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
            @if ($gerer)
                <a href="{{ route('limousine.partenaires') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-building"></i> Partenaires</a>
                <a href="{{ route('limousine.nouvelle', ['express' => 1]) }}" wire:navigate class="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-600"><i class="bi bi-lightning-charge-fill"></i> Express</a>
            @endif
            @can('gerer')
                <a href="{{ route('limousine.nouvelle') }}" wire:navigate class="qp-bouton"><i class="bi bi-plus-lg"></i> Nouvelle réservation</a>
            @endcan
        </div>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    {{-- Demandes des partenaires (hôtels, agences…) en attente --}}
    @if ($this->demandes->isNotEmpty())
        <section class="qp-carte mb-6 overflow-hidden border-s-4 border-s-sky-500" aria-labelledby="titre-demandes">
            <h2 id="titre-demandes" class="flex items-center gap-2 border-b border-qp-100 px-5 py-3 font-semibold text-qp-900">
                <i class="bi bi-inbox-fill text-sky-600"></i> Demandes des partenaires
                <span class="rounded-full bg-sky-100 px-2 text-xs font-bold text-sky-800">{{ $this->demandes->count() }}</span>
            </h2>
            <ul>
                @foreach ($this->demandes as $d)
                    @php $td = $d->trajetLimousine(); @endphp
                    <li wire:key="dm{{ $d->id }}" class="flex flex-wrap items-center gap-4 border-b border-gray-100 px-5 py-3 last:border-0">
                        <div class="w-14 shrink-0 rounded-lg bg-sky-600 py-1.5 text-center text-white">
                            <p class="text-lg font-bold leading-none">{{ $d->date_course->format('d') }}</p>
                            <p class="text-[11px] uppercase">{{ $d->date_course->locale('fr')->translatedFormat('M') }}</p>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-gray-900">{{ $d->passager_nom }} <span class="text-sm font-normal text-gray-500">· via <b>{{ $d->apporteur?->nom }}</b></span></p>
                            <p class="flex flex-wrap items-center gap-x-3 text-sm text-gray-500">
                                <span><i class="bi bi-clock"></i> {{ Format::heure($d->heure) }}</span>
                                <span class="truncate"><i class="bi bi-signpost-split"></i> {{ $td->resume() }}</span>
                            </p>
                            @if ($d->remarque)<p class="mt-0.5 text-xs text-gray-600"><i class="bi bi-chat-left-text"></i> {{ $d->remarque }}</p>@endif
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="ouvrirRefus({{ $d->id }})" class="qp-bouton-clair"><i class="bi bi-x-lg"></i> Refuser</button>
                            <button type="button" wire:click="ouvrirAcceptation({{ $d->id }})" class="qp-bouton"><i class="bi bi-check2"></i> Accepter</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Réservations express à compléter --}}
    @if ($this->aCompleter->isNotEmpty())
        <section class="qp-carte mb-6 overflow-hidden border-s-4 border-s-amber-500" aria-labelledby="titre-express">
            <h2 id="titre-express" class="flex items-center gap-2 border-b border-qp-100 px-5 py-3 font-semibold text-qp-900">
                <i class="bi bi-lightning-charge-fill text-amber-500"></i> Réservations express à compléter
                <span class="rounded-full bg-amber-100 px-2 text-xs font-bold text-amber-900">{{ $this->aCompleter->count() }}</span>
            </h2>
            <ul>
                @foreach ($this->aCompleter as $r)
                    <li wire:key="ex{{ $r->id }}">
                        <a href="{{ route('limousine.fiche', $r) }}" wire:navigate class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-gray-100 px-5 py-2.5 text-sm transition last:border-0 hover:bg-qp-50/60">
                            <span class="w-28 font-semibold text-gray-900">{{ $r->date_reservation->format('d/m/Y') }}</span>
                            <span><i class="bi bi-clock"></i> {{ Format::heure($r->heure_debut) }}</span>
                            <span class="min-w-0 flex-1 truncate font-medium">{{ $r->nom_complet ?: 'Passager' }}@if ($r->apporteur) <span class="font-normal text-gray-500">· via {{ $r->apporteur->nom }}</span>@endif</span>
                            <span class="text-xs font-semibold text-amber-700">Compléter <i class="bi bi-chevron-right"></i></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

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
                        <p class="truncate font-medium text-gray-900">
                            {{ $r->noms_maries ?: $r->contratSalle?->noms_maries ?: $r->nom_complet }}
                            @if ($r->estExpress())<span class="ms-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900"><i class="bi bi-lightning-charge-fill"></i> Express</span>@endif
                            @if ($r->apporteur)<span class="ms-1 rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-bold text-sky-900">via {{ $r->apporteur->nom }}</span>@endif
                        </p>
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

    {{-- Fenêtre : accepter ou refuser une demande de partenaire --}}
    @if ($dm && $action)
        @teleport('body')
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-10" x-data @keydown.escape.window="$wire.fermer()">
            <div class="qp-carte w-full max-w-xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-demande">
                <h2 id="titre-demande" class="text-lg font-bold text-qp-900">{{ $action === 'accepter' ? 'Accepter la demande' : 'Refuser la demande' }}</h2>
                <div class="mt-3 rounded-lg bg-qp-50 p-3 text-sm text-qp-900">
                    <p class="font-semibold">{{ $dm->passager_nom }} · {{ $dm->passager_telephone }}</p>
                    <p>{{ ucfirst(Format::date($dm->date_course)) }} · prise en charge à {{ Format::heure($dm->heure) }}</p>
                    <p class="text-gray-600"><i class="bi bi-signpost-split"></i> {{ $dm->trajetLimousine()->resume() }}</p>
                    <p class="mt-1 text-xs text-gray-600">Demandé par <b>{{ $dm->apporteur?->nom }}</b> le {{ $dm->created_at?->format('d/m/Y à H\hi') }}</p>
                </div>
                @if ($action === 'accepter')
                    @if ($c = $this->conflitDemande)
                        <p class="mt-3 rounded-lg bg-red-50 p-3 text-sm font-medium text-red-700"><i class="bi bi-exclamation-triangle"></i> La voiture est déjà réservée à {{ Format::heure($c->heure_debut) }} ce jour-là : moins de {{ (int) config('queenpark.limousine.ecart_minutes') / 60 }} heures d'écart. Refusez, ou proposez une autre heure au partenaire.</p>
                    @endif
                    <form wire:submit="accepter" class="mt-4 space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="d-prix" class="qp-label">Prix ({{ config('queenpark.devise') }}) <span class="text-red-600">*</span></label>
                                <input wire:model="prix_total" id="d-prix" type="number" step="0.001" min="0" required class="qp-champ font-semibold">
                                @error('prix_total') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="d-avance" class="qp-label">Avance payée ({{ config('queenpark.devise') }})</label>
                                <input wire:model="avance" id="d-avance" type="number" step="0.001" min="0" required class="qp-champ">
                                @error('avance') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <p class="qp-label">Payé par</p>
                            <div class="flex gap-2">
                                @foreach (['passager' => 'Le passager', 'partenaire' => 'Le partenaire'] as $cle => $libelle)
                                    <label @class(['inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm font-semibold', 'border-marque-700 bg-marque-50 text-marque-900' => $paye_par === $cle, 'border-gray-200 text-gray-600' => $paye_par !== $cle])>
                                        <input type="radio" wire:model.live="paye_par" value="{{ $cle }}" class="sr-only"> {{ $libelle }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <p class="text-xs text-gray-500"><i class="bi bi-lightning-charge-fill text-amber-500"></i> La demande devient une réservation express (à compléter, sans contrat) et le chauffeur est prévenu.</p>
                        <div class="flex justify-end gap-3">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                            <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="accepter"><i class="bi bi-check2"></i> Accepter et réserver</button>
                        </div>
                    </form>
                @else
                    <form wire:submit="refuser" class="mt-4 space-y-4">
                        <div>
                            <label for="d-motif" class="qp-label">Motif (le partenaire le voit) <span class="text-red-600">*</span></label>
                            <textarea wire:model="motif_refus" id="d-motif" rows="3" maxlength="400" required class="qp-champ" placeholder="Ex. : la voiture n'est pas libre à cette heure, possible à 18h."></textarea>
                            @error('motif_refus') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex justify-end gap-3">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700" wire:loading.attr="disabled"><i class="bi bi-x-lg"></i> Refuser la demande</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
        @endteleport
    @endif
</div>
