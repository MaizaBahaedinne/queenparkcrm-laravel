@php
    use App\Support\LienReservation;
    $nom = fn ($x) => $x->noms_maries ?: trim($x->prenom_client.' '.$x->nom_client) ?: '—';
    $aFaire = $duJour->whereNull('date_regle');
    $faites = $duJour->whereNotNull('date_regle');
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-qp-900"><i class="bi bi-chat-heart text-qp-600"></i> Messages clients</h1>
            <p class="text-sm text-gray-500">Les discussions avec les mariés depuis leur espace client. {{ $nonLus ? $nonLus.' message'.($nonLus > 1 ? 's' : '').' non lu'.($nonLus > 1 ? 's' : '').'.' : 'Tout est lu.' }}</p>
        </div>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    @if ($duJour->isNotEmpty())
        <section class="mb-6 rounded-2xl border {{ $aFaire->isNotEmpty() ? 'border-red-200 bg-red-50' : 'border-emerald-200 bg-emerald-50' }} p-4" aria-labelledby="titre-jour">
            <h2 id="titre-jour" class="mb-2 text-sm font-bold {{ $aFaire->isNotEmpty() ? 'text-red-800' : 'text-emerald-800' }}"><i class="bi bi-pin-angle-fill"></i> Demandes importantes — événements d'aujourd'hui</h2>
            <ul class="space-y-2">
                @foreach ($aFaire as $d)
                    <li wire:key="jour-{{ $d->id }}" class="flex flex-wrap items-center gap-3 rounded-xl bg-white px-3 py-2 shadow-sm">
                        <a href="{{ route('messages.discussion', $d->id_reservation) }}" wire:navigate class="min-w-0 flex-1 hover:underline">
                            <b class="text-gray-900">{{ $nom($d) }}</b> <span class="text-xs text-gray-500">{{ $d->salle ?: (LienReservation::TYPES[$d->type_service] ?? '') }} · {{ substr((string) $d->heure_debut, 0, 5) }}</span>
                            <span class="block text-sm text-gray-700">{{ $d->note_rappel ?: (\Illuminate\Support\Str::limit(trim($d->message), 90) ?: 'Photo / vidéo') }}</span>
                        </a>
                        <button type="button" wire:click="regler({{ $d->id }})" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-emerald-700"><i class="bi bi-check-lg"></i> C'est bon</button>
                    </li>
                @endforeach
                @foreach ($faites as $d)
                    <li wire:key="fait-{{ $d->id }}" class="text-sm text-emerald-900"><i class="bi bi-check2-circle"></i> <b>{{ $nom($d) }}</b> « {{ \Illuminate\Support\Str::limit(trim($d->note_rappel ?: $d->message) ?: 'Photo / vidéo', 70) }} » — fait par <b>{{ $d->regle_par }}</b> à {{ \Illuminate\Support\Carbon::parse($d->date_regle)->format('H:i') }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-xl border border-qp-100 bg-white p-1 shadow-sm" role="tablist" aria-label="Discussions">
            @foreach ([false => 'À traiter', true => 'Toutes les discussions'] as $valeur => $libelle)
                <button type="button" wire:click="voir({{ $valeur ? 'true' : 'false' }})" role="tab" aria-selected="{{ $tous === (bool) $valeur ? 'true' : 'false' }}"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tous === (bool) $valeur ? 'bg-qp-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}">{{ $libelle }}</button>
            @endforeach
        </div>
        <div class="relative min-w-64 flex-1 sm:max-w-sm">
            <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"></i>
            <input type="search" wire:model.live.debounce.400ms="recherche" placeholder="Mariés, client, N°, téléphone…" aria-label="Rechercher une discussion" class="qp-champ pl-9">
        </div>
    </div>

    @if ($discussions->isEmpty())
        <div class="qp-carte py-14 text-center text-gray-500"><i class="bi bi-inbox mb-2 block text-4xl text-gray-300"></i>
            {{ $recherche !== '' ? 'Aucune discussion trouvée.' : ($tous ? 'Aucune discussion.' : 'Rien à traiter. 👍') }}</div>
    @else
        <div class="space-y-2">
            @foreach ($discussions as $d)
                @php
                    $bord = $d->importants ? 'border-l-red-600' : ($d->non_lus ? 'border-l-amber-500' : 'border-l-gray-300');
                    $m = $d->dernier;
                    $apercu = $m ? (trim((string) $m->message) !== '' ? \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $m->message), 120) : ($m->fichiers_count ? '📎 photo / vidéo' : '')) : '';
                @endphp
                <a wire:key="disc-{{ $d->id_reservation }}" href="{{ route('messages.discussion', $d->id_reservation) }}" wire:navigate
                   class="qp-carte flex items-center gap-4 border-l-4 {{ $bord }} px-4 py-3 transition hover:-translate-y-px hover:shadow-md">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-baseline justify-between gap-2">
                            <b class="truncate text-gray-900">{{ $nom($d) }}</b>
                            <span class="text-xs whitespace-nowrap text-gray-500">{{ \Illuminate\Support\Carbon::parse($d->derniere)->format('d/m H:i') }}</span>
                        </div>
                        <p class="text-xs text-gray-500">{{ LienReservation::numero($d->type_service, $d->numero, $d->id_reservation) }}{{ $d->salle ? ' · '.$d->salle : '' }} · {{ \Illuminate\Support\Carbon::parse($d->date_reservation)->format('d/m/Y') }}
                            @if (str_starts_with(mb_strtolower((string) $d->statut), 'annul'))<span class="ms-1 rounded bg-red-50 px-1.5 font-semibold text-red-700">Annulé</span>@endif</p>
                        <p class="truncate text-sm text-gray-600">@if ($m && $m->auteur === 'admin')<b>Vous :</b> @endif{{ $apercu }}</p>
                    </div>
                    <div class="flex flex-col items-end gap-1 text-xs whitespace-nowrap">
                        @if ($d->non_lus)<span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-semibold text-amber-800">{{ $d->non_lus }} non lu{{ $d->non_lus > 1 ? 's' : '' }}</span>@endif
                        @if ($d->importants)<span class="rounded-full bg-red-600 px-2.5 py-0.5 font-semibold text-white"><i class="bi bi-pin-angle-fill"></i> {{ $d->importants }}</span>@endif
                        <span class="text-gray-400">{{ $d->nb }} message{{ $d->nb > 1 ? 's' : '' }}</span>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-4">{{ $discussions->links() }}</div>
    @endif
</div>
