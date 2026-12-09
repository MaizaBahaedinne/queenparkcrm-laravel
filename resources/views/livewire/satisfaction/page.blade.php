@php
    use App\Livewire\Satisfaction\Page;
    $r = $this->resume;
    $note = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', ' ');
    $couleur = fn ($pct) => $pct >= 80 ? 'bg-emerald-500' : ($pct >= 50 ? 'bg-amber-400' : 'bg-red-500');
    $nom = fn ($x) => $x->noms_maries ?: trim($x->nom_client.' '.$x->prenom_client) ?: '—';
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-star-fill text-qp-600"></i> Évaluation & satisfaction</h1>
            <p class="text-sm text-gray-500">Ce que les clients pensent de chaque salle et du service, et les photos montrées sur l'écran diaporama.</p>
            <a href="{{ route('diaporama') }}" target="_blank" rel="noopener" class="qp-bouton mt-3"><i class="bi bi-tv-fill"></i> Ouvrir l'écran TV (diaporama)</a>
        </div>
        <div class="flex flex-wrap gap-3">
            <div class="qp-carte min-w-36 px-4 py-2.5"><p class="text-xl font-bold text-qp-900 tabular-nums">{{ $r['evaluations'] }}</p><p class="text-xs text-gray-500">Évaluations de fin de soirée</p></div>
            <div class="qp-carte min-w-36 px-4 py-2.5"><p class="text-xl font-bold text-qp-900 tabular-nums">{{ $note($r['salle']) }} <span class="text-sm font-semibold text-amber-500">★</span> · {{ $note($r['service']) }} <span class="text-sm font-semibold text-amber-500">★</span></p><p class="text-xs text-gray-500">Moyenne salle · service (sur 5)</p></div>
            <div class="qp-carte min-w-36 px-4 py-2.5"><p class="text-xl font-bold text-qp-900 tabular-nums">{{ $r['diaporama'] }}</p><p class="text-xs text-gray-500">Photos sur l'écran TV</p></div>
            <div class="qp-carte min-w-36 px-4 py-2.5"><p class="text-xl font-bold tabular-nums {{ $r['reclamations'] ? 'text-red-600' : 'text-qp-900' }}">{{ $r['avis'] }} <span class="text-sm font-medium text-gray-500">· {{ $r['reclamations'] }} réclamation{{ $r['reclamations'] > 1 ? 's' : '' }}</span></p><p class="text-xs text-gray-500">Avis des mariés</p></div>
        </div>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif

    <div class="mb-5"><div class="inline-flex flex-wrap rounded-xl border border-qp-100 bg-surface p-1 shadow-sm" role="tablist" aria-label="Vue">
        @foreach (Page::ONGLETS as $cle => $libelle)
            <button type="button" wire:click="choisirOnglet('{{ $cle }}')" role="tab" aria-selected="{{ $onglet === $cle ? 'true' : 'false' }}"
                class="rounded-lg px-5 py-2 text-sm font-semibold transition {{ $onglet === $cle ? 'bg-marque-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}">
                <i class="bi {{ ['salles' => 'bi-bar-chart-line', 'evaluations' => 'bi-tv', 'avis' => 'bi-hearts'][$cle] }}"></i> {{ $libelle }}
            </button>
        @endforeach
    </div></div>

    @if ($onglet === 'salles')
        {{-- ───────────── Par salle ───────────── --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            @forelse ($parSalle as $s)
                <div wire:key="salle-{{ $s->id }}" class="qp-carte flex flex-col p-5">
                    <div class="mb-4 flex items-start justify-between gap-2">
                        <h2 class="text-lg font-bold text-qp-900 uppercase"><i class="bi bi-building text-qp-500"></i> {{ $s->nom }}</h2>
                        <span class="rounded-full bg-qp-50 px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-qp-800">{{ $s->total }} évaluation{{ $s->total > 1 ? 's' : '' }}</span>
                    </div>
                    @if ($s->total > 0)
                        @foreach (['salle' => ['Note salle', 'bi-building'], 'service' => ['Note service', 'bi-person-badge']] as $k => [$libelle, $icone])
                            @php $v = $s->{$k} !== null ? (float) $s->{$k} : null; $pct = $v !== null ? $v / 5 * 100 : 0; @endphp
                            <div class="mb-3">
                                <div class="mb-1 flex items-end justify-between text-sm">
                                    <span class="font-semibold text-gray-600"><i class="bi {{ $icone }}"></i> {{ $libelle }}</span>
                                    @if ($v !== null)<span><b class="text-base text-gray-900 tabular-nums">{{ number_format($pct, 0) }} %</b> <span class="text-xs text-gray-500">({{ $note($v) }} / 5)</span></span>@else<span class="text-xs text-gray-400 italic">Pas encore notée</span>@endif
                                </div>
                                <div class="h-2.5 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-label="{{ $libelle }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($pct) }}">
                                    <div class="h-full rounded-full {{ $couleur($pct) }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                        <button type="button" wire:click="voirSalle({{ $s->id }})" class="mt-auto self-start pt-2 text-sm font-semibold text-qp-700 hover:underline">Voir les évaluations <i class="bi bi-arrow-right"></i></button>
                    @else
                        <p class="py-4 text-center text-sm text-gray-500"><i class="bi bi-clock-history mb-1 block text-2xl text-gray-300"></i>Pas encore d'évaluation pour cette salle.</p>
                    @endif
                </div>
            @empty
                <div class="qp-carte col-span-full py-14 text-center text-gray-500">Aucune salle.</div>
            @endforelse
        </div>
    @elseif ($onglet === 'evaluations')
        {{-- ───────────── Évaluations & écran TV ───────────── --}}
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <label for="f-salle" class="text-sm font-semibold text-gray-600">Salle</label>
            <select wire:model.live="salle" id="f-salle" class="qp-champ w-auto">
                <option value="0">Toutes les salles</option>
                @foreach ($this->salles as $s)<option value="{{ $s->id }}">{{ $s->nom }}</option>@endforeach
            </select>
            <p class="text-xs text-gray-500"><i class="bi bi-info-circle"></i> Seules les évaluations avec une photo peuvent passer sur l'écran diaporama.</p>
        </div>
        @if ($evaluations->isEmpty())
            <div class="qp-carte py-14 text-center text-gray-500"><i class="bi bi-inbox mb-2 block text-4xl text-gray-300"></i>Aucune évaluation enregistrée.</div>
        @else
            <div class="qp-carte overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-qp-50 text-left text-xs font-semibold tracking-wide text-qp-800 uppercase">
                        <tr>
                            <th class="px-4 py-3">Salle & date</th>
                            <th class="px-4 py-3">Client / mariés</th>
                            <th class="px-4 py-3">Salle</th>
                            <th class="px-4 py-3">Service</th>
                            <th class="px-4 py-3">Remarque</th>
                            <th class="px-4 py-3 text-center">Écran TV</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($evaluations as $e)
                            <tr wire:key="eval-{{ $e->id }}" class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="rounded-full bg-marque-800 px-2.5 py-0.5 text-xs font-semibold text-white">{{ $e->salle ?? 'Salle inconnue' }}</span>
                                    <p class="mt-1 text-xs text-gray-500"><i class="bi bi-calendar-event"></i> {{ \Illuminate\Support\Carbon::parse($e->date_reservation)->format('d/m/Y') }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ Page::lienFiche($e) }}" wire:navigate class="font-semibold text-gray-900 hover:text-qp-700 hover:underline">{{ $nom($e) }}</a>
                                    @if (str_starts_with(mb_strtolower((string) $e->statut), 'annul'))<span class="ms-1 rounded bg-red-50 px-1.5 text-xs font-semibold text-red-700">Annulé</span>@endif
                                    <p class="text-xs text-gray-500">
                                        @if ($e->nom_receptionnaire)Reçu par {{ $e->nom_receptionnaire }}@if ($rel = \App\Services\JourJ\JourJService::RELATIONS[$e->relation_receptionnaire ?? ''] ?? null) ({{ mb_strtolower($rel) }})@endif · @endif
                                        {{ $e->ajoute_par ? 'noté par '.$e->ajoute_par.' · ' : '' }}{{ \Illuminate\Support\Carbon::parse($e->date_ajout)->format('d/m/Y') }}
                                    </p>
                                </td>
                                <td class="px-4 py-3"><x-qp.etoiles :note="$e->note_salle" /></td>
                                <td class="px-4 py-3"><x-qp.etoiles :note="$e->note_service" /></td>
                                <td class="max-w-xs px-4 py-3">
                                    @if (trim((string) $e->remarque) !== '')
                                        <p class="max-h-24 overflow-y-auto rounded-lg border border-gray-100 bg-gray-50 px-2.5 py-1.5 text-xs whitespace-pre-line text-gray-700"><i class="bi bi-chat-quote text-gray-400"></i> {{ $e->remarque }}</p>
                                    @else
                                        <span class="text-xs text-gray-400 italic">Aucune remarque</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @if ($e->a_photo)
                                        <div class="flex items-center justify-center gap-3">
                                            <a href="{{ route('satisfaction.photo', $e->id) }}" target="_blank" title="Voir la photo en grand">
                                                <img src="{{ route('satisfaction.photo', $e->id) }}" alt="Photo de la soirée de {{ $nom($e) }}" loading="lazy" class="size-12 rounded-lg border border-gray-200 object-cover">
                                            </a>
                                            @if ($e->afficher_diaporama)
                                                <button type="button" wire:click="diaporama({{ $e->id }}, false)" class="rounded-full bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700" aria-pressed="true" title="Cliquer pour retirer de l'écran"><i class="bi bi-tv-fill"></i> Montrée</button>
                                            @else
                                                <button type="button" wire:click="diaporama({{ $e->id }}, true)" class="rounded-full border border-gray-300 bg-surface px-3 py-1.5 text-xs font-semibold text-gray-600 hover:border-qp-400 hover:text-qp-800" aria-pressed="false" title="Cliquer pour montrer sur l'écran"><i class="bi bi-eye-slash"></i> Cachée</button>
                                            @endif
                                        </div>
                                    @else
                                        <span class="rounded-full border border-gray-200 bg-gray-50 px-3 py-1 text-xs text-gray-400"><i class="bi bi-camera-video-off"></i> Sans photo</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $evaluations->links() }}</div>
        @endif
    @else
        {{-- ───────────── Avis des mariés ───────────── --}}
        <label class="mb-4 inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-700">
            <input type="checkbox" wire:model.live="reclamations" class="size-4 rounded border-gray-300 text-qp-700"> Seulement les avis avec une réclamation
        </label>
        @if ($avis->isEmpty())
            <div class="qp-carte py-14 text-center text-gray-500"><i class="bi bi-hearts mb-2 block text-4xl text-gray-300"></i>{{ $reclamations ? 'Aucune réclamation.' : 'Aucun avis pour le moment.' }}</div>
        @else
            <div class="qp-carte overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-qp-50 text-left text-xs font-semibold tracking-wide text-qp-800 uppercase">
                        <tr>
                            <th class="px-4 py-3">Mariés</th>
                            <th class="px-4 py-3">Salle & date</th>
                            <th class="px-4 py-3">Salle</th>
                            <th class="px-4 py-3">Service</th>
                            <th class="px-4 py-3">Réclamation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($avis as $a)
                            <tr wire:key="avis-{{ $a->id_reservation }}" class="align-top hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <a href="{{ Page::lienFiche($a) }}" wire:navigate class="font-semibold text-gray-900 hover:text-qp-700 hover:underline">{{ $nom($a) }}</a>
                                    <p class="text-xs text-gray-500">Avis du {{ \Illuminate\Support\Carbon::parse($a->date_avis)->format('d/m/Y à H:i') }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $a->salle ?? '—' }}<p class="text-xs text-gray-500">{{ \Illuminate\Support\Carbon::parse($a->date_reservation)->format('d/m/Y') }}</p></td>
                                <td class="px-4 py-3"><x-qp.etoiles :note="$a->note_salle" /></td>
                                <td class="px-4 py-3"><x-qp.etoiles :note="$a->note_service" /></td>
                                <td class="max-w-md px-4 py-3">
                                    @if (trim((string) $a->reclamation) !== '')
                                        <p class="whitespace-pre-line text-red-700">{{ $a->reclamation }}</p>
                                        @if (auth()->user()->peutVoir('messages'))
                                            <a href="{{ route('messages.discussion', $a->id_reservation) }}" wire:navigate class="text-xs font-semibold text-qp-700 hover:underline">Répondre au client <i class="bi bi-chat-dots"></i></a>
                                        @elseif (auth()->user()->peutVoir('salle'))
                                            <a href="{{ route('contrats.fiche', $a->id_reservation) }}" wire:navigate class="text-xs font-semibold text-qp-700 hover:underline">Ouvrir le contrat <i class="bi bi-arrow-right"></i></a>
                                        @endif
                                    @else
                                        <span class="text-xs text-gray-400">Aucune</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $avis->links() }}</div>
        @endif
    @endif
</div>
