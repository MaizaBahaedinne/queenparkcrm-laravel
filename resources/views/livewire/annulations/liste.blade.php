@php
    use App\Support\{CouleursSalles, Format};
    $chiffres = $this->chiffres;
    $onglets = [
        'tous' => ['Tous', 'bi-collection'], 'salle' => ['Salles', 'bi-building'], 'limousine' => ['Limousine', 'bi-car-front-fill'],
        'troupe' => ['Troupe', 'bi-music-note-beamed'], 'prestation' => ['Prestation', 'bi-mic-fill'], 'photographe' => ['Photographe', 'bi-camera-fill'],
    ];
    $liste = $this->annulations;
@endphp
<div>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-qp-900">Annulations</h1>
        <p class="text-sm text-gray-500">Contrats et services annulés. Les arrhes ne sont pas remboursées : la feuille d'annulation est à faire signer au client.</p>
    </div>

    <div class="mb-4 flex flex-wrap gap-2" role="tablist" aria-label="Filtrer par service">
        @foreach ($onglets as $cle => [$label, $icone])
            <button type="button" wire:click="filtrer('{{ $cle }}')" role="tab" aria-selected="{{ $type === $cle ? 'true' : 'false' }}"
                    @class(['inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm font-semibold transition',
                        'border-qp-800 bg-qp-800 text-white' => $type === $cle,
                        'border-qp-200 bg-white text-qp-800 hover:bg-qp-50' => $type !== $cle])>
                <i class="bi {{ $icone }}"></i> {{ $label }}
                <span @class(['rounded-full px-2 text-xs tabular-nums', 'bg-white/20' => $type === $cle, 'bg-qp-50' => $type !== $cle])>{{ $chiffres[$cle] }}</span>
            </button>
        @endforeach
    </div>

    <div class="qp-carte">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-qp-100 px-5 py-4">
            <h2 class="font-semibold text-qp-900">{{ $onglets[$type][0] === 'Tous' ? 'Toutes les annulations' : 'Annulations · '.$onglets[$type][0] }} <span class="ms-1 text-sm font-normal text-gray-500">({{ $liste->total() }})</span></h2>
            <div class="relative">
                <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"></i>
                <input wire:model.live.debounce.300ms="recherche" type="search" placeholder="Nom, CIN, téléphone, date (jj/mm/aaaa), motif, n°…"
                       aria-label="Rechercher" class="qp-champ w-80 py-1.5 pl-9">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-qp-50/60 text-left text-xs font-semibold tracking-wide text-gray-500 uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-3">Client</th>
                        <th scope="col" class="px-5 py-3">Date prévue</th>
                        <th scope="col" class="px-5 py-3">Service</th>
                        <th scope="col" class="px-5 py-3 text-right">Versé</th>
                        <th scope="col" class="px-5 py-3">Motif</th>
                        <th scope="col" class="px-5 py-3">Annulé par</th>
                        <th scope="col" class="px-5 py-3 text-right"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($liste as $r)
                        @php
                            [$lien, $ancien] = $this->lienFiche($r);
                            $nom = $r->nom_complet ?: $r->contratSalle?->nom_complet;
                            $couleur = CouleursSalles::pour($r->salle?->nom);
                        @endphp
                        <tr wire:key="a{{ $r->id }}" class="transition hover:bg-qp-50/50">
                            <td class="px-5 py-3">
                                <p class="font-semibold text-gray-900">{{ $nom ?: '—' }}</p>
                                <p class="text-xs text-gray-500">
                                    {{ $r->noms_maries ?: $r->contratSalle?->noms_maries }}
                                    @if ($r->telephone)· <i class="bi bi-telephone"></i> {{ $r->telephone }}@endif
                                </p>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <p class="font-medium text-gray-900">{{ Format::date($r->date_reservation, 'd/m/Y') }}</p>
                                <p class="text-xs text-gray-500">{{ Format::service($r->type_service) }} N° {{ $r->numero ?? $r->id }}</p>
                            </td>
                            <td class="px-5 py-3">
                                @if ($r->type_service === 'salle')
                                    <span class="rounded px-2 py-0.5 text-xs font-semibold whitespace-nowrap" style="background: {{ $couleur['fond'] }}; color: {{ $couleur['texte'] }}">{{ $r->salle?->nom ?? 'Salle' }}</span>
                                @else
                                    <span class="rounded bg-gray-100 px-2 py-0.5 text-xs font-semibold whitespace-nowrap text-gray-700">{{ $r->libelleService() }}</span>
                                    @if ($r->id_contrat_salle)<p class="mt-0.5 text-xs text-gray-500">lié au contrat salle</p>@endif
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-semibold whitespace-nowrap tabular-nums">{{ Format::montant($r->avance) }}</td>
                            <td class="max-w-xs px-5 py-3">
                                <p class="line-clamp-2 text-gray-700" title="{{ $r->motif_annulation }}">{{ $r->motif_annulation ?: '—' }}</p>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $r->annule_par ?: '—' }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ $lien }}" @if ($ancien) target="_blank" rel="noopener" @else wire:navigate @endif class="qp-bouton-clair px-3 py-1.5"><i class="bi bi-eye"></i> Voir</a>
                                <a href="{{ route('annulations.feuille', $r) }}" target="_blank" class="qp-bouton-clair px-3 py-1.5 text-red-700"><i class="bi bi-printer"></i> Feuille</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-gray-500">
                                <i class="bi {{ $recherche !== '' ? 'bi-search' : 'bi-check-circle' }} mb-2 block text-3xl text-qp-300"></i>
                                {{ $recherche !== '' ? 'Aucun résultat pour « '.$recherche.' ».' : 'Aucune annulation.' }}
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
