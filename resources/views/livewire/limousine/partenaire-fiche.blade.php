@php
    use App\Support\Format;
    $p = $this->apporteur;
    $actives = $this->reservations->reject(fn ($r) => $r->estAnnulee());
    $total = (float) $actives->sum('prix_total');
    $paye = (float) $actives->sum(fn ($r) => min((float) $r->avance, (float) $r->prix_total));
    $reste = max(0, round($total - $paye, 3));
    $message = "Bonjour, voici votre accès à l'espace partenaire Queen Park pour réserver la limousine et suivre vos courses :\n"
        .$p->lienDirect()."\n\nOu sur ".route('apporteur.connexion')." avec votre numéro ".$p->telephoneLisible().' et le code '.$p->codeLisible().'.';
@endphp
<div>
    <a href="{{ route('limousine.partenaires') }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Partenaires de la limousine</a>

    @if (session('succes'))
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    <header class="mt-4 flex flex-wrap items-start justify-between gap-4 rounded-2xl bg-marque-800 p-6 text-white shadow-sm">
        <div>
            <p class="text-sm uppercase tracking-widest text-white/70">Partenaire{{ $p->libelleType() ? ' · '.$p->libelleType() : '' }}</p>
            <h1 class="mt-1 text-3xl font-bold">{{ $p->nom }}</h1>
            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-white/85">
                <span><i class="bi bi-telephone me-1"></i>+216 {{ $p->telephoneLisible() }}</span>
                @if ($p->contact)<span><i class="bi bi-person me-1"></i>{{ $p->contact }}</span>@endif
                @if ($p->email)<span><i class="bi bi-envelope me-1"></i>{{ $p->email }}</span>@endif
                @unless ($p->actif)<span class="rounded bg-white/20 px-2 text-sm font-semibold">Inactif</span>@endunless
            </div>
        </div>
        @if ($this->peutGerer())
            <button type="button" wire:click="ouvrirFormulaire({{ $p->id }})" class="rounded-lg bg-white/15 px-3 py-1.5 text-sm font-semibold hover:bg-white/25"><i class="bi bi-pencil"></i> Modifier</button>
        @endif
    </header>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            {{-- Chiffres --}}
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="qp-carte p-4"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Courses</p><p class="mt-1 text-2xl font-bold text-qp-900">{{ $actives->count() }}</p></div>
                <div class="qp-carte p-4"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Payé</p><p class="mt-1 text-2xl font-bold text-emerald-700">{{ Format::montant($paye) }}</p></div>
                <div class="qp-carte p-4"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Reste à payer</p><p @class(['mt-1 text-2xl font-bold', 'text-amber-700' => $reste > 0, 'text-emerald-700' => $reste <= 0])>{{ Format::montant($reste) }}</p></div>
            </div>

            {{-- Réservations --}}
            <x-qp.section titre="Réservations" icone="bi-car-front-fill">
                @forelse ($this->reservations as $r)
                    @php $resteR = max(0, round((float) $r->prix_total - (float) $r->avance, 3)); @endphp
                    <a href="{{ route('limousine.fiche', $r) }}" wire:navigate wire:key="r{{ $r->id }}"
                       @class(['flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-gray-100 py-2.5 text-sm last:border-0 hover:bg-qp-50/60', 'opacity-60' => $r->estAnnulee()])>
                        <span class="w-24 font-semibold text-gray-900">{{ $r->date_reservation->format('d/m/Y') }}</span>
                        <span class="w-12 text-gray-600">{{ Format::heure($r->heure_debut) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="font-medium text-gray-900">{{ $r->nom_complet ?: '—' }}</span>
                            @if ($r->estExpress())<span class="ms-1 rounded-full bg-amber-100 px-2 text-[11px] font-bold text-amber-900">Express</span>@endif
                            @if ($r->estAnnulee())<span class="ms-1 rounded-full bg-red-100 px-2 text-[11px] font-bold text-red-800">Annulée</span>@endif
                            <span class="block text-xs text-gray-500">payé par le {{ $r->paye_par === 'partenaire' ? 'partenaire' : 'passager' }}</span>
                        </span>
                        <span class="text-right">
                            <span class="block tabular-nums">{{ Format::montant($r->prix_total) }}</span>
                            <span @class(['block text-xs font-semibold', 'text-amber-700' => $resteR > 0 && ! $r->estAnnulee(), 'text-emerald-700' => $resteR <= 0])>
                                {{ $r->estAnnulee() ? '—' : ($resteR > 0 ? 'Reste '.Format::montant($resteR) : 'Payé') }}
                            </span>
                        </span>
                    </a>
                @empty
                    <p class="py-4 text-center text-sm text-gray-500">Aucune réservation pour ce partenaire.</p>
                @endforelse
            </x-qp.section>

            {{-- Demandes --}}
            <x-qp.section titre="Demandes envoyées depuis son espace" icone="bi-inbox">
                @forelse ($this->demandes as $d)
                    <div wire:key="d{{ $d->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-gray-100 py-2.5 text-sm last:border-0">
                        <span class="w-24 font-semibold text-gray-900">{{ $d->date_course->format('d/m/Y') }}</span>
                        <span class="w-12 text-gray-600">{{ Format::heure($d->heure) }}</span>
                        <span class="min-w-[10rem] flex-1">{{ $d->passager_nom }}</span>
                        <span @class(['rounded-full px-2 text-[11px] font-bold', 'bg-sky-100 text-sky-800' => $d->statut === 'en_attente', 'bg-emerald-100 text-emerald-800' => $d->statut === 'acceptee', 'bg-red-100 text-red-800' => $d->statut === 'refusee', 'bg-gray-100 text-gray-700' => $d->statut === 'annulee'])>{{ $d->libelleStatut() }}</span>
                        @if ($d->id_reservation)<a href="{{ route('limousine.fiche', $d->id_reservation) }}" wire:navigate class="text-xs font-semibold text-qp-700 hover:underline">Réservation</a>@endif
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-gray-500">Aucune demande.</p>
                @endforelse
            </x-qp.section>
        </div>

        {{-- Accès à son espace --}}
        <div class="space-y-6">
            <x-qp.section titre="Accès à son espace" icone="bi-key">
                <p class="text-sm text-gray-600">Sur <b>{{ route('apporteur.connexion') }}</b> avec :</p>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-500">Numéro</dt><dd class="font-semibold">+216 {{ $p->telephoneLisible() }}</dd></div>
                    <div class="flex items-center justify-between"><dt class="text-gray-500">Code</dt><dd class="font-mono text-xl font-bold tracking-widest text-marque-800">{{ $p->codeLisible() }}</dd></div>
                    @if ($p->derniere_connexion)
                        <div class="flex justify-between"><dt class="text-gray-500">Dernière connexion</dt><dd>{{ $p->derniere_connexion->format('d/m/Y H:i') }}</dd></div>
                    @else
                        <div class="flex justify-between"><dt class="text-gray-500">Dernière connexion</dt><dd class="text-gray-400">Jamais connecté</dd></div>
                    @endif
                </dl>
                <div class="mt-4 space-y-2">
                    <a href="https://wa.me/216{{ $p->telephone }}?text={{ rawurlencode($message) }}" target="_blank" rel="noopener" class="qp-bouton w-full justify-center"><i class="bi bi-whatsapp"></i> Envoyer l'accès par WhatsApp</a>
                    <button type="button" x-data="{ copie: false }" x-on:click="navigator.clipboard.writeText(@js($p->lienDirect())); copie = true; setTimeout(() => copie = false, 2000)" class="qp-bouton-clair w-full justify-center">
                        <i class="bi" :class="copie ? 'bi-check2' : 'bi-link-45deg'"></i> <span x-text="copie ? 'Lien copié' : 'Copier le lien direct'"></span>
                    </button>
                    @if ($this->peutGerer())
                        <button type="button" wire:click="nouveauCode" wire:confirm="Donner un nouveau code ? L'ancien code et l'ancien lien ne marcheront plus." class="w-full rounded-lg px-3 py-2 text-xs font-semibold text-qp-700 hover:bg-qp-50"><i class="bi bi-arrow-repeat"></i> Nouveau code</button>
                    @endif
                </div>
            </x-qp.section>
            @if ($p->notes)
                <x-qp.section titre="Notes" icone="bi-sticky">
                    <p class="whitespace-pre-line text-sm text-gray-700">{{ $p->notes }}</p>
                </x-qp.section>
            @endif
        </div>
    </div>

    @include('livewire.limousine.partials.formulaire-apporteur')
</div>
