@php
    use App\Livewire\Crm\Clients;
    use App\Services\Crm\BaseClients;
    use App\Support\Format;
    $s = $this->statistiques;
    $evolution = $s['nouveaux_avant'] > 0 ? round(100 * ($s['nouveaux'] - $s['nouveaux_avant']) / $s['nouveaux_avant']) : null;
    $maxAnnee = max(1, max($s['par_annee']));
    $date = fn (?string $d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : null;
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre">Clients</h1>
            <p class="text-sm text-gray-500">Tous vos clients, tirés des contrats signés : une personne = un CIN ou un téléphone, même sur plusieurs contrats.</p>
        </div>
        <button type="button" wire:click="exporter" class="qp-bouton-clair"><i class="bi bi-download"></i> Exporter (Excel)</button>
    </div>

    {{-- ───────────── Statistiques ───────────── --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="qp-carte p-4">
            <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase"><i class="bi bi-people"></i> Clients</p>
            <p class="mt-1 text-3xl font-bold text-qp-900 tabular-nums">{{ number_format($s['total'], 0, ',', ' ') }}</p>
            <p class="mt-1 text-sm text-gray-600"><b>{{ $s['nouveaux'] }}</b> nouveaux en {{ date('Y') }}
                @if ($evolution !== null)<span class="{{ $evolution >= 0 ? 'text-emerald-700' : 'text-red-700' }} font-semibold">({{ $evolution >= 0 ? '+' : '' }}{{ $evolution }} % sur {{ date('Y') - 1 }})</span>@endif</p>
        </div>
        <div class="qp-carte p-4">
            <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase"><i class="bi bi-heart"></i> Clients fidèles</p>
            <p class="mt-1 text-3xl font-bold text-qp-900 tabular-nums">{{ $s['fideles'] }}</p>
            <p class="mt-1 text-sm text-gray-600">{{ $s['total'] ? round(100 * $s['fideles'] / $s['total']) : 0 }} % ont signé 2 contrats ou plus</p>
        </div>
        <div class="qp-carte p-4">
            <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase"><i class="bi bi-calendar-event"></i> Fête à venir</p>
            <p class="mt-1 text-3xl font-bold text-qp-900 tabular-nums">{{ $s['a_venir'] }}</p>
            <p class="mt-1 text-sm text-gray-600">Reste à encaisser : <b>{{ Format::montant($s['reste']) }}</b></p>
        </div>
        <div class="qp-carte p-4">
            <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase"><i class="bi bi-cash-stack"></i> Panier moyen</p>
            <p class="mt-1 text-3xl font-bold text-qp-900 tabular-nums">{{ Format::montant($s['panier']) }}</p>
            <p class="mt-1 text-sm text-gray-600">par client · total {{ Format::montant($s['ca']) }}</p>
        </div>
    </div>

    <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        @foreach ([['Source', 'bi-megaphone', $s['sources']], ['Wilaya', 'bi-geo-alt', $s['wilayas']], ["Type d'événement", 'bi-stars', $s['evenements']], ['Services pris', 'bi-bag-check', $s['services']]] as [$titre, $icone, $lignes])
            <div class="qp-carte p-4">
                <h2 class="mb-3 text-sm font-bold text-qp-900"><i class="bi {{ $icone }}"></i> {{ $titre }}</h2>
                <ul class="space-y-2 text-sm">
                    @forelse ($lignes as $l)
                        <li>
                            <div class="flex justify-between gap-2"><span class="truncate {{ in_array($l['libelle'], ['Non renseigné', 'Autres'], true) ? 'text-gray-400' : 'text-gray-700' }}">{{ $l['libelle'] }}</span>
                                <span class="shrink-0 tabular-nums text-gray-500">{{ $l['n'] }} · <b class="text-qp-800">{{ $l['pc'] }} %</b></span></div>
                            <div class="mt-1 h-1.5 rounded-full bg-qp-50"><div class="h-1.5 rounded-full bg-marque-700" style="width: {{ min(100, $l['pc']) }}%"></div></div>
                        </li>
                    @empty
                        <li class="text-gray-400">Pas encore de données</li>
                    @endforelse
                </ul>
            </div>
        @endforeach
        <div class="qp-carte p-4">
            <h2 class="mb-3 text-sm font-bold text-qp-900"><i class="bi bi-graph-up"></i> Nouveaux clients par année</h2>
            <div class="flex h-32 items-end gap-2" role="img" aria-label="Nouveaux clients par année">
                @foreach ($s['par_annee'] as $a => $n)
                    <div class="flex flex-1 flex-col items-center gap-1">
                        <span class="text-xs font-semibold tabular-nums text-gray-700">{{ $n }}</span>
                        <div class="w-full rounded-t {{ $a === (int) date('Y') ? 'bg-marque-700' : 'bg-qp-200' }}" style="height: {{ max(2, round(88 * $n / $maxAnnee)) }}px"></div>
                        <span class="text-xs text-gray-500">{{ $a }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ───────────── Liste ───────────── --}}
    <div class="mt-6 flex flex-wrap gap-2" role="tablist" aria-label="Filtrer les clients">
        @foreach (Clients::FILTRES as $cle => [$label, $icone])
            <button type="button" wire:click="$set('filtre', '{{ $cle }}')" role="tab" aria-selected="{{ $filtre === $cle ? 'true' : 'false' }}" @class([
                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-semibold transition',
                'border-marque-800 bg-marque-800 text-white' => $filtre === $cle,
                'border-gray-200 bg-surface text-gray-700 hover:bg-gray-50' => $filtre !== $cle,
            ])>
                <i class="bi {{ $icone }}"></i> {{ $label }}
                <span class="rounded-full bg-black/10 px-1.5 text-xs tabular-nums">{{ $compteurs[$cle] }}</span>
            </button>
        @endforeach
    </div>

    <div class="qp-carte mt-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-qp-100 px-5 py-4">
            <h2 class="font-semibold text-qp-900">{{ Clients::FILTRES[$filtre][0] ?? 'Tous' }} <span class="ms-1 text-sm font-normal text-gray-500">({{ $clients->total() }})</span></h2>
            <div class="flex flex-wrap items-center gap-2">
                <select wire:model.live="tri" aria-label="Trier" class="qp-champ w-auto py-1.5">
                    @foreach (Clients::TRIS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
                <div class="relative">
                    <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"></i>
                    <input wire:model.live.debounce.300ms="recherche" type="search" placeholder="Nom, téléphone, CIN, e-mail…" aria-label="Rechercher un client" class="qp-champ w-64 py-1.5 pl-9">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-qp-50/60 text-left text-xs font-semibold tracking-wide text-gray-500 uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-3">Client</th>
                        <th scope="col" class="px-5 py-3">Contrats</th>
                        <th scope="col" class="hidden px-5 py-3 md:table-cell">Fêtes</th>
                        <th scope="col" class="px-5 py-3 text-right">Total</th>
                        <th scope="col" class="px-5 py-3 text-right">Reste</th>
                        <th scope="col" class="hidden px-5 py-3 lg:table-cell">Source</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                @forelse ($clients as $c)
                    @php $tel = \App\Services\EspaceClient\ContratsClient::normaliser($c->whatsapp ?: $c->telephone); @endphp
                    <tbody wire:key="c-{{ $c->id }}" x-data="{ ouvert: false }" class="border-t border-gray-100">
                        <tr class="cursor-pointer hover:bg-qp-50/40" @click="ouvert = ! ouvert">
                            <td class="px-5 py-3">
                                <p class="font-semibold text-qp-800">{{ $c->nom }}
                                    @if ($c->nb >= 2)<span class="ms-1 rounded-full bg-pink-50 px-1.5 py-0.5 text-xs text-pink-700" title="Client fidèle"><i class="bi bi-heart-fill"></i> {{ $c->nb }}</span>@endif</p>
                                <p class="text-xs text-gray-500"><i class="bi bi-telephone"></i> {{ $c->telephone ?: '—' }}@if ($c->wilaya) · {{ $c->wilaya }}@endif @if ($c->email) · {{ $c->email }}@endif</p>
                            </td>
                            <td class="px-5 py-3 tabular-nums">
                                {{ $c->nb }} contrat{{ $c->nb > 1 ? 's' : '' }}
                                @if ($c->nb_annules)<span class="block text-xs text-red-600">{{ $c->nb_annules }} annulé{{ $c->nb_annules > 1 ? 's' : '' }}</span>@endif
                            </td>
                            <td class="hidden px-5 py-3 md:table-cell">
                                @if ($c->prochaine)<span class="font-semibold text-emerald-700"><i class="bi bi-calendar-event"></i> {{ $date($c->prochaine) }}</span>@endif
                                @if ($c->derniere)<span class="block text-xs text-gray-500">Dernière : {{ $date($c->derniere) }}</span>@endif
                            </td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums whitespace-nowrap">{{ Format::montant($c->ca) }}</td>
                            <td class="px-5 py-3 text-right tabular-nums whitespace-nowrap {{ $c->reste > 0 ? 'font-semibold text-amber-700' : 'text-gray-400' }}">{{ $c->reste > 0 ? Format::montant($c->reste) : 'Payé' }}</td>
                            <td class="hidden px-5 py-3 text-gray-600 lg:table-cell">{{ $c->source ? html_entity_decode($c->source) : '—' }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap" @click.stop>
                                @if ($c->telephone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $c->telephone) }}" class="px-1.5 text-gray-500 hover:text-qp-800" title="Appeler"><i class="bi bi-telephone"></i></a>@endif
                                @if ($tel)<a href="https://wa.me/216{{ $tel }}" target="_blank" rel="noopener" class="px-1.5 text-gray-500 hover:text-emerald-700" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
                                @if ($c->email)
                                    @can('email')<a href="{{ route('emails', ['contrat' => $c->id_recent]) }}" wire:navigate class="px-1.5 text-gray-500 hover:text-qp-800" title="Écrire un e-mail"><i class="bi bi-envelope"></i></a>@endcan
                                @endif
                                <button type="button" @click="ouvert = ! ouvert" class="px-1.5 text-gray-500 hover:text-qp-800" :aria-expanded="ouvert" title="Voir les contrats"><i class="bi bi-chevron-down transition" :class="ouvert && 'rotate-180'"></i></button>
                            </td>
                        </tr>
                        <tr x-show="ouvert" x-cloak class="bg-qp-50/30">
                            <td colspan="7" class="px-5 pt-1 pb-4">
                                <div class="mb-2 flex flex-wrap gap-x-6 gap-y-1 text-xs text-gray-600">
                                    @if ($c->cin)<span><b>CIN :</b> {{ $c->cin }}</span>@endif
                                    @if ($c->telephone2)<span><b>Tél. 2 :</b> {{ $c->telephone2 }}</span>@endif
                                    <span><b>Payé :</b> {{ Format::montant($c->paye) }}</span>
                                    @if ($c->depuis)<span><b>Client depuis :</b> {{ BaseClients::depuis($c->depuis) }}</span>@endif
                                    @if ($c->services)<span><b>Services :</b> {{ collect($c->services)->map(fn ($t) => Format::service($t))->join(', ') }}</span>@endif
                                </div>
                                <ul class="divide-y divide-gray-100 rounded-lg border border-gray-100 bg-surface">
                                    @foreach ($c->contrats as $k)
                                        <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 {{ $k->annule ? 'text-gray-400 line-through' : '' }}">
                                            <a href="{{ route('contrats.fiche', $k->id) }}" wire:navigate class="font-semibold text-qp-800 hover:underline">
                                                {{ $k->type_service === 'salle' ? 'Salle '.$k->salle : Format::service($k->type_service) }} · {{ $date($k->date_reservation) }}</a>
                                            <span class="text-xs">{{ $k->type_evenement }}@if ($k->noms_maries) · {{ $k->noms_maries }}@endif</span>
                                            <span class="tabular-nums">{{ $k->annule ? 'Annulé' : Format::montant($k->total).($k->reste > 0 ? ' · reste '.Format::montant($k->reste) : ' · payé') }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                        </tr>
                    </tbody>
                @empty
                    <tbody><tr><td colspan="7" class="px-5 py-10 text-center text-gray-500">Aucun client{{ $recherche !== '' ? ' pour « '.$recherche.' »' : '' }}.</td></tr></tbody>
                @endforelse
            </table>
        </div>
        @if ($clients->hasPages())
            <div class="border-t border-qp-100 px-5 py-3">{{ $clients->links() }}</div>
        @endif
    </div>
</div>
