@php
    use App\Support\{Format, TrajetLimousine};
    $p = $this->partenaire();
    $r = $this->resume;
    $liste = $this->reservations->filter(fn ($x) => $vue === 'passe' ? $x->date_reservation->lt(today()) : $x->date_reservation->gte(today()));
    $liste = $vue === 'passe' ? $liste->sortByDesc(fn ($x) => $x->date_reservation->format('Ymd').$x->heure_debut) : $liste;
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-gray-500">{{ ucfirst(now()->locale('fr')->translatedFormat('l d F Y')) }}</p>
            <h1 class="qp-titre">Bonjour, {{ $p->contact ?: $p->nom }}</h1>
        </div>
        <a href="{{ route('apporteur.demande') }}" wire:navigate class="qp-bouton"><i class="bi bi-plus-lg"></i> Demander une limousine</a>
    </div>

    @if (session('succes'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    {{-- La voiture en direct, dès que le chauffeur démarre la course --}}
    @foreach ($this->coursesDuJour as $c)
        <livewire:apporteur.course-limousine :limo-id="$c->id" :key="'course-'.$c->id" />
    @endforeach

    {{-- Chiffres --}}
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="qp-carte p-4"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Courses à venir</p><p class="mt-1 text-2xl font-bold text-qp-900">{{ $r['a_venir'] }}</p></div>
        <div class="qp-carte p-4"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">À payer par vous</p><p @class(['mt-1 text-2xl font-bold', 'text-amber-700' => $r['a_payer'] > 0, 'text-emerald-700' => $r['a_payer'] <= 0])>{{ Format::montant($r['a_payer']) }}</p></div>
        <div class="qp-carte p-4"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Reste à payer (tout)</p><p class="mt-1 text-2xl font-bold text-qp-900">{{ Format::montant($r['reste']) }}</p></div>
    </div>

    {{-- Demandes en attente ou refusées --}}
    @if ($this->demandes->isNotEmpty())
        <section class="qp-carte overflow-hidden" aria-labelledby="titre-demandes">
            <h2 id="titre-demandes" class="border-b border-qp-100 px-5 py-3 font-semibold text-qp-900"><i class="bi bi-inbox"></i> Mes demandes</h2>
            @foreach ($this->demandes as $d)
                <div wire:key="d{{ $d->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-gray-100 px-5 py-3 text-sm last:border-0">
                    <span class="w-28 font-semibold text-gray-900">{{ $d->date_course->format('d/m/Y') }}</span>
                    <span class="w-12 text-gray-600">{{ Format::heure($d->heure) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="font-medium">{{ $d->passager_nom }}</span>
                        <span class="block truncate text-xs text-gray-500"><i class="bi bi-signpost-split"></i> {{ $d->trajetLimousine()->resume() }}</span>
                        @if ($d->statut === 'refusee' && $d->motif_refus)<span class="block text-xs text-red-700"><i class="bi bi-chat-left-text"></i> {{ $d->motif_refus }}</span>@endif
                    </span>
                    @if ($d->statut === 'en_attente')
                        <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-bold text-sky-800"><i class="bi bi-hourglass-split"></i> En attente de réponse</span>
                        <button type="button" wire:click="annulerDemande({{ $d->id }})" wire:confirm="Annuler cette demande ?" class="text-xs font-semibold text-red-700 hover:underline">Annuler</button>
                    @else
                        <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-800"><i class="bi bi-x-circle"></i> Refusée</span>
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    {{-- Réservations --}}
    <section class="qp-carte overflow-hidden" aria-labelledby="titre-reservations">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-qp-100 px-5 py-3">
            <h2 id="titre-reservations" class="font-semibold text-qp-900"><i class="bi bi-car-front-fill"></i> Mes réservations</h2>
            <div class="inline-flex rounded-lg border border-qp-200 bg-surface p-1" role="tablist">
                @foreach (['avenir' => 'À venir', 'passe' => 'Passées'] as $cle => $libelle)
                    <button type="button" wire:click="choisirVue('{{ $cle }}')" role="tab" aria-selected="{{ $vue === $cle ? 'true' : 'false' }}"
                            @class(['rounded-md px-3 py-1 text-sm font-semibold transition', 'bg-marque-800 text-white' => $vue === $cle, 'text-qp-800 hover:bg-qp-50' => $vue !== $cle])>{{ $libelle }}</button>
                @endforeach
            </div>
        </div>
        @forelse ($liste as $x)
            @php
                $t = TrajetLimousine::depuis($x);
                $paye = min((float) $x->avance, (float) $x->prix_total);
                $reste = max(0, round((float) $x->prix_total - (float) $x->avance, 3));
            @endphp
            <article wire:key="r{{ $x->id }}" @class(['flex flex-wrap items-center gap-4 border-b border-gray-100 px-5 py-3 last:border-0', 'opacity-60' => $x->estAnnulee()])>
                <div @class(['w-14 shrink-0 rounded-lg py-1.5 text-center text-white', 'bg-marque-800' => ! $x->estAnnulee(), 'bg-gray-400' => $x->estAnnulee()])>
                    <p class="text-lg font-bold leading-none">{{ $x->date_reservation->format('d') }}</p>
                    <p class="text-[11px] uppercase">{{ $x->date_reservation->locale('fr')->translatedFormat('M') }}</p>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-medium text-gray-900">{{ $x->nom_complet ?: 'Passager' }}
                        @if ($x->estAnnulee())<span class="ms-1 rounded-full bg-red-100 px-2 text-[11px] font-bold text-red-800">Annulée</span>
                        @else<span class="ms-1 rounded-full bg-emerald-100 px-2 text-[11px] font-bold text-emerald-800">Confirmée</span>@endif
                    </p>
                    <p class="flex flex-wrap items-center gap-x-3 text-sm text-gray-500">
                        <span><i class="bi bi-clock"></i> {{ Format::heure($x->heure_debut) }}</span>
                        <span class="truncate"><i class="bi bi-signpost-split"></i> {{ $t->resume() }}</span>
                    </p>
                </div>
                <div class="basis-full ps-[4.5rem] text-sm sm:basis-auto sm:ps-0 sm:text-right">
                    <p class="font-semibold tabular-nums text-gray-900">{{ Format::montant($x->prix_total) }}</p>
                    <p class="text-xs text-gray-500">Payé {{ Format::montant($paye) }} · par le {{ $x->paye_par === 'partenaire' ? 'partenaire' : 'passager' }}</p>
                    @unless ($x->estAnnulee())
                        <p @class(['text-xs font-semibold', 'text-amber-700' => $reste > 0, 'text-emerald-700' => $reste <= 0])>{{ $reste > 0 ? 'Reste '.Format::montant($reste) : 'Tout payé' }}</p>
                    @endunless
                </div>
            </article>
        @empty
            <p class="px-5 py-10 text-center text-sm text-gray-500">{{ $vue === 'passe' ? 'Aucune course passée.' : 'Aucune course à venir.' }}</p>
        @endforelse
    </section>
</div>
