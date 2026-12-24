@php use App\Support\Format; @endphp
<div>
    <a href="{{ route('limousine') }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Planning de la limousine</a>

    <div class="mt-2 mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre">Partenaires de la limousine</h1>
            <p class="text-sm text-gray-500">Hôtels, agences, organisateurs… qui réservent pour leurs clients. Chacun a son espace (numéro + code) pour envoyer ses demandes et suivre ses réservations.</p>
        </div>
        @if ($this->peutGerer())
            <button type="button" wire:click="ouvrirFormulaire" class="qp-bouton"><i class="bi bi-plus-lg"></i> Nouveau partenaire</button>
        @endif
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    <div class="qp-carte overflow-hidden">
        @forelse ($this->partenaires as $p)
            <a href="{{ route('limousine.partenaire', $p) }}" wire:navigate wire:key="ap{{ $p->id }}"
               @class(['flex flex-wrap items-center gap-x-5 gap-y-1 border-b border-gray-100 px-5 py-3 transition last:border-0 hover:bg-qp-50/60', 'opacity-60' => ! $p->actif])>
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-marque-100 text-marque-800"><i class="bi bi-building"></i></span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-gray-900">{{ $p->nom }}
                        @if ($p->libelleType())<span class="ms-1 text-xs font-normal text-gray-500">{{ $p->libelleType() }}</span>@endif
                        @unless ($p->actif)<span class="ms-1 rounded-full bg-gray-200 px-2 text-[11px] font-semibold text-gray-700">Inactif</span>@endunless
                    </p>
                    <p class="text-sm text-gray-500"><i class="bi bi-telephone"></i> +216 {{ $p->telephoneLisible() }}@if ($p->contact) · {{ $p->contact }}@endif</p>
                </div>
                @if ($p->demandes_attente)
                    <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-bold text-sky-800"><i class="bi bi-inbox-fill"></i> {{ $p->demandes_attente }} demande(s)</span>
                @endif
                <span class="text-sm text-gray-600">{{ $p->nb_courses }} course(s){{ $p->a_venir ? ' · '.$p->a_venir.' à venir' : '' }}</span>
                <span @class(['w-32 text-right text-sm font-semibold', 'text-amber-700' => $p->reste_total > 0, 'text-emerald-700' => $p->reste_total <= 0])>
                    {{ $p->reste_total > 0 ? 'Reste '.Format::montant($p->reste_total) : 'Tout payé' }}
                </span>
                <i class="bi bi-chevron-right text-gray-300"></i>
            </a>
        @empty
            <p class="px-5 py-10 text-center text-sm text-gray-500">Aucun partenaire pour l'instant.</p>
        @endforelse
    </div>

    @include('livewire.limousine.partials.formulaire-apporteur')
</div>
