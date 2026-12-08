@php
    use App\Livewire\Statistiques\Tableau;
    use App\Services\Statistiques\StatistiquesService;
    $d = $this->donnees;
    $periode = $this->periode();
    $nomsMois = StatistiquesService::nomsMois();
    $sousTitres = [
        'salles' => 'Salles : argent payé, reste, masrouf serveurs, salaires du personnel. Les annulations sont comptées à part.',
        'comptes' => 'Comptes : contrats de salle de chaque compte (selon la date de la fête) et 1ère avance, annulés compris.',
        'prestataires' => "Prestataires : nombre d'événements. Les annulations ne sont pas comptées.",
    ];
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4 print:hidden">
        <div>
            <h1 class="text-2xl font-bold text-qp-900"><i class="bi bi-bar-chart-fill text-qp-600"></i> Statistiques</h1>
            <p class="text-sm text-gray-500">{{ $sousTitres[$vue] }}</p>
        </div>
        <button type="button" onclick="window.print()" class="qp-bouton"><i class="bi bi-printer"></i> Imprimer</button>
    </div>

    {{-- En-tête imprimé --}}
    <div class="mb-4 hidden text-center print:block">
        <h1 class="text-xl font-bold">Queen Park — Statistiques · {{ Tableau::VUES[$vue][0] }}</h1>
        <p class="text-sm">Période : <b>{{ $periode }}</b> · imprimé le {{ now()->format('d/m/Y à H:i') }}</p>
    </div>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="inline-flex rounded-xl border border-qp-100 bg-white p-1 shadow-sm" role="tablist" aria-label="Vue">
            @foreach (Tableau::VUES as $cle => [$libelle, $icone])
                <button type="button" wire:click="choisirVue('{{ $cle }}')" role="tab" aria-selected="{{ $vue === $cle ? 'true' : 'false' }}"
                    class="rounded-lg px-5 py-2 text-sm font-semibold transition {{ $vue === $cle ? 'bg-qp-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}"><i class="bi {{ $icone }}"></i> {{ $libelle }}</button>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <label class="text-sm text-gray-600">Année
                <select wire:model.live="annee" class="qp-champ ms-2 inline-block w-auto py-1.5">
                    <option value="tout">Toutes les années</option>
                    @foreach ($this->listeAnnees as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm text-gray-600">Mois
                <select wire:model.live="mois" class="qp-champ ms-2 inline-block w-auto py-1.5">
                    <option value="0">Toute l'année</option>
                    @foreach ($nomsMois as $m => $nom)<option value="{{ $m }}">{{ $nom }}</option>@endforeach
                </select>
            </label>
            @if ($vue === 'prestataires')
                <span class="rounded-full bg-qp-800 px-3 py-1.5 text-sm font-semibold text-white">{{ $d['total'] }} événement{{ $d['total'] > 1 ? 's' : '' }}</span>
            @endif
        </div>
    </div>

    <div wire:loading.class="opacity-60" wire:target="choisirVue, annee, mois, basculerComparaison">
        @include('livewire.statistiques.partials.'.$vue, ['d' => $d, 'periode' => $periode, 'nomsMois' => $nomsMois])
    </div>
</div>
