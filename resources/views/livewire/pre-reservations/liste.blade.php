@php
    use App\Services\Salles\PreReservationService;
    use App\Support\{CouleursSalles, Format};
    $chiffres = $this->chiffres;
    $cartes = [
        'en_cours' => ['En cours', 'Encore valables', 'bi-hourglass-split', 'emerald'],
        'depasse' => ['Délai passé', 'Salle libérée automatiquement', 'bi-calendar-x', 'slate'],
        'annule_manuel' => ['Annulées', 'Annulées à la main', 'bi-x-octagon', 'red'],
        'tout' => ['Toutes', match (true) { $annee === 'a_venir' => 'Fêtes de '.now()->year.' et après', ctype_digit($annee) => 'Fêtes en '.$annee, default => 'Toutes les années' }, 'bi-collection', 'qp'],
    ];
    $teintes = [
        'emerald' => ['fond' => 'bg-emerald-50', 'texte' => 'text-emerald-700', 'anneau' => 'ring-emerald-500'],
        'slate' => ['fond' => 'bg-slate-100', 'texte' => 'text-slate-700', 'anneau' => 'ring-slate-500'],
        'red' => ['fond' => 'bg-red-50', 'texte' => 'text-red-700', 'anneau' => 'ring-red-500'],
        'qp' => ['fond' => 'bg-qp-50', 'texte' => 'text-qp-800', 'anneau' => 'ring-marque-600'],
    ];
    $liste = $this->preReservations;
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre">Pré-réservations</h1>
            <p class="text-sm text-gray-500">Salles bloquées en attendant l'avance. Passé la date limite, la salle est libérée.</p>
        </div>
        @can('gerer')
            @can('salle')
                <a href="{{ route('salles.nouveau', ['type' => 'pre_contrat']) }}" wire:navigate class="qp-bouton"><i class="bi bi-plus-lg"></i> Nouvelle pré-réservation</a>
            @endcan
        @endcan
    </div>

    {{-- Chiffres, cliquables pour filtrer --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" role="tablist" aria-label="Filtrer par état">
        @foreach ($cartes as $cle => [$titre, $sousTitre, $icone, $teinte])
            @php $t = $teintes[$teinte]; $actif = $etat === $cle; @endphp
            <button type="button" wire:click="filtrer('{{ $cle }}')" role="tab" aria-selected="{{ $actif ? 'true' : 'false' }}"
                    @class(['qp-carte p-5 text-left transition hover:shadow-md', 'ring-2 '.$t['anneau'] => $actif, 'opacity-80 hover:opacity-100' => ! $actif])>
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-gray-600">{{ $titre }}</p>
                    <span class="flex size-9 items-center justify-center rounded-lg {{ $t['fond'] }} {{ $t['texte'] }}"><i class="bi {{ $icone }}"></i></span>
                </div>
                <p class="mt-2 text-3xl font-bold tabular-nums {{ $t['texte'] }}">{{ $chiffres[$cle] }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ $sousTitre }}</p>
            </button>
        @endforeach
    </div>

    <div class="qp-carte mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-qp-100 px-5 py-4">
            <h2 class="font-semibold text-qp-900">{{ $cartes[$etat][0] }} <span class="ms-1 text-sm font-normal text-gray-500">({{ $liste->total() }})</span></h2>
            <div class="flex flex-wrap items-center gap-3">
                <label class="text-sm text-gray-600">Année de la fête
                    <select wire:model.live="annee" class="qp-champ ms-2 inline-block w-auto py-1.5">
                        <option value="a_venir">{{ now()->year }} et +</option>
                        <option value="toutes">Toutes</option>
                        @foreach ($this->annees as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
                    </select>
                </label>
                <div class="relative">
                    <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"></i>
                    <input wire:model.live.debounce.300ms="recherche" type="search" placeholder="Client, téléphone, salle, date (jj/mm/aaaa)…"
                           aria-label="Rechercher" class="qp-champ w-72 py-1.5 pl-9">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-qp-50/60 text-left text-xs font-semibold tracking-wide text-gray-500 uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-3">Fête</th>
                        <th scope="col" class="px-5 py-3">Salle</th>
                        <th scope="col" class="px-5 py-3">Client</th>
                        <th scope="col" class="px-5 py-3 text-right">Prix convenu</th>
                        <th scope="col" class="px-5 py-3">Reçu par</th>
                        <th scope="col" class="px-5 py-3">Date limite</th>
                        <th scope="col" class="px-5 py-3 text-right"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($liste as $r)
                        @php
                            $etatLigne = $r->etatPreReservation();
                            $couleur = CouleursSalles::pour($r->salle?->nom);
                            $ouverte = $etatLigne === 'en_cours';
                            $joursRestants = $r->date_limite ? (int) today()->diffInDays($r->date_limite, false) : null;
                        @endphp
                        <tr wire:key="pr{{ $r->id }}" @class(['transition hover:bg-qp-50/50', 'bg-gray-50/60 text-gray-500' => ! $ouverte])>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <p class="font-semibold {{ $ouverte ? 'text-gray-900' : '' }}">{{ ucfirst(Format::date($r->date_reservation, 'D j M Y')) }}</p>
                                <p class="text-xs text-gray-500"><i class="bi bi-clock"></i> {{ Format::heure($r->heure_debut) }} – {{ Format::heure($r->heure_fin) }} · N° {{ $r->numero ?? $r->id }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <span class="rounded px-2 py-0.5 text-xs font-semibold whitespace-nowrap" style="background: {{ $couleur['fond'] }}; color: {{ $couleur['texte'] }}">{{ $r->salle?->nom ?? 'Salle inconnue' }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium {{ $ouverte ? 'text-gray-900' : '' }}">{{ $r->nom_complet ?: '—' }}</p>
                                @if ($r->telephone)
                                    <a href="tel:{{ preg_replace('/[^\d+]/', '', \App\Support\Telephone::decouper($r->telephone)[0]) }}" class="text-xs text-qp-700 hover:underline"><i class="bi bi-telephone"></i> {{ $r->telephone }}</a>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-semibold whitespace-nowrap tabular-nums">{{ Format::montant($r->prix_total) }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $r->ajoute_par ?: '—' }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                @if ($etatLigne === 'en_cours')
                                    @if ($r->date_limite)
                                        <p class="font-semibold text-gray-900">{{ Format::date($r->date_limite, 'd/m/Y') }}</p>
                                        <span @class([
                                            'mt-0.5 inline-block rounded-full px-2 py-0.5 text-xs font-semibold',
                                            'bg-red-100 text-red-700' => $joursRestants <= 1,
                                            'bg-amber-100 text-amber-800' => $joursRestants > 1 && $joursRestants <= 3,
                                            'bg-emerald-100 text-emerald-700' => $joursRestants > 3,
                                        ])>{{ PreReservationService::delaiRestant($r) }}</span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600">Sans date limite</span>
                                    @endif
                                @elseif ($etatLigne === 'depasse')
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700"><i class="bi bi-calendar-x"></i> Délai passé le {{ Format::date($r->date_limite, 'd/m/Y') }}</span>
                                @else
                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700" title="{{ $r->motif_annulation }}"><i class="bi bi-x-circle"></i> Annulée{{ $r->annule_par ? ' par '.$r->annule_par : '' }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @if ($ouverte)
                                    <a href="{{ route('pre-reservations.valider', $r) }}" wire:navigate class="qp-bouton px-3 py-1.5"><i class="bi bi-pencil-square"></i> Gérer</a>
                                @else
                                    <a href="{{ route('contrats.fiche', $r) }}" wire:navigate class="qp-bouton-clair px-3 py-1.5"><i class="bi bi-eye"></i> Voir</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-gray-500">
                                <i class="bi bi-search mb-2 block text-3xl text-marque-300"></i>
                                {{ $recherche !== '' ? 'Aucun résultat pour « '.$recherche.' ».' : 'Aucune pré-réservation dans cette catégorie.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($liste->hasPages())
            <div class="border-t border-qp-100 px-5 py-3">{{ $liste->links() }}</div>
        @endif
    </div>
</div>
