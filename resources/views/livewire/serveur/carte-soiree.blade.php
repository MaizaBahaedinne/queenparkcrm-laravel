{{-- Une soirée de l'espace serveur. Variables : $r, $profil, $avatar, $nomCouple, $demandes (notes importantes par soirée), $vedette (événement du jour). --}}
@php
    use App\Support\Format;
    $vedette ??= false;
    $chef = $profil === 'chef';
    $equipe = $r->equipeServeurs;
    $options = collect($r->optionsSalle());
    $demandes ??= collect();
@endphp
<article wire:key="soiree-{{ $r->id }}{{ $vedette ? '-jour' : '' }}"
         @class(['flex flex-col overflow-hidden rounded-2xl border bg-surface shadow-sm sm:flex-row',
             'border-[#C3A477]/60 ring-1 ring-[#C3A477]/40' => $vedette, 'border-trait' => ! $vedette])>
    <div class="flex flex-1 gap-4 p-4 sm:p-5">
        <x-qp.date-tuile :date="$r->date_reservation" />
        <div class="min-w-0 flex-1">
            <h3 class="truncate text-lg font-semibold text-gray-900">{{ $nomCouple($r) }}</h3>
            <div class="mt-1.5 flex flex-wrap gap-1.5 text-xs font-semibold">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-slate-700"><i class="bi bi-clock"></i> {{ Format::heure($r->heure_debut) ?: '--:--' }} – {{ Format::heure($r->heure_fin) ?: '--:--' }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-marque-50 px-2.5 py-1 text-marque-800"><i class="bi bi-geo-alt"></i> {{ $r->salle?->nom ?? 'Salle' }}</span>
                @if ($r->nombre_invites)<span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-2.5 py-1 text-sky-800"><i class="bi bi-people"></i> {{ $r->nombre_invites }} invités</span>@endif
                @if ($r->estPreContrat())<span class="rounded-full bg-amber-50 px-2.5 py-1 text-amber-800">Pré-réservation (pas encore confirmée)</span>@endif
            </div>
            @if ($options->isNotEmpty())
                <p class="mt-2 flex flex-wrap gap-1">
                    @foreach ($options as $o)
                        <span class="rounded-full border border-trait px-2 py-0.5 text-xs text-slate-600">{{ $o }}</span>
                    @endforeach
                </p>
            @endif
            @if ($chef && ! $r->estPreContrat())
                <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-sm" aria-label="Équipe">
                    @foreach ($equipe as $s)
                        <span @class(['inline-flex items-center gap-1.5 rounded-full border py-0.5 ps-0.5 pe-2.5 text-xs font-medium text-gray-800 capitalize',
                            'border-[#C3A477]/60 bg-[#C3A477]/10' => $s->est_chef ?? false, 'border-trait' => ! ($s->est_chef ?? false)])>
                            {!! $avatar($s, 'size-6 text-[10px]') !!} {{ $s->nom }}
                            @if ($s->est_chef ?? false)<i class="bi bi-star-fill text-[10px] text-[#a8884f]" title="Chef d'équipe, toujours présent"></i>@endif
                        </span>
                    @endforeach
                    @if ($equipe->every(fn ($s) => $s->est_chef ?? false))
                        <span class="text-sm font-semibold text-red-700"><i class="bi bi-exclamation-circle"></i> Équipe non choisie</span>
                    @endif
                </div>
            @endif
            <x-qp.demandes-importantes :demandes="$demandes->get($r->id, collect())" :regler="$chef && $r->date_reservation->isToday()" />
        </div>
    </div>
    <div class="flex shrink-0 flex-row items-center justify-center gap-2 border-t border-trait p-3 sm:w-48 sm:flex-col sm:border-t-0 sm:border-s">
        @if ($chef && ! $r->estPreContrat())
            <button type="button" wire:click="ouvrirEquipe({{ $r->id }})" class="qp-bouton-clair w-full justify-center"><i class="bi bi-person-lines-fill"></i> Équipe</button>
        @endif
        @if ($profil === 'personnel')
            <span class="w-full rounded-full border border-trait px-3 py-2 text-center text-sm text-slate-500"><i class="bi bi-lock"></i> Accès restreint</span>
        @elseif (! $r->estPreContrat())
            <a href="{{ route('serveur.soiree', $r) }}" wire:navigate class="qp-bouton w-full justify-center"><i class="bi bi-box-arrow-in-right"></i> Ouvrir</a>
        @endif
    </div>
</article>
