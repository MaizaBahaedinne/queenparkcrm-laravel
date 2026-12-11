{{-- En-tête d'une page de l'espace client qui porte sur un contrat : titre + choix du contrat (s'il y en a plusieurs). --}}
@php
    $liste = $this->mesContrats();
    $ouvert = $liste->firstWhere('id', auth('client')->user()->id_reservation);
    $nomContrat = fn ($r) => ($r->noms_maries ?: trim($r->prenom_client.' '.$r->nom_client) ?: 'Contrat').' · '
        .\App\Support\Format::service($r->type_service).($r->salle ? ' '.$r->salle->nom : '').' · '.$r->date_reservation->format('d/m/Y');
@endphp
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <a href="{{ route('client.accueil') }}" wire:navigate class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Accueil</a>
        <h1 class="mt-1 text-2xl font-bold text-qp-900"><i class="bi {{ $icone }} me-1"></i> {{ $titre }}</h1>
    </div>
    @if ($liste->count() > 1)
        <div class="w-full sm:w-auto">
            <label for="choix-contrat" class="qp-label">Contrat</label>
            <select id="choix-contrat" class="qp-champ sm:min-w-80" x-on:change="$wire.choisirContrat(+$event.target.value)">
                @foreach ($liste as $r)
                    <option value="{{ $r->id }}" @selected($ouvert?->id === $r->id)>{{ $nomContrat($r) }}</option>
                @endforeach
            </select>
        </div>
    @elseif ($ouvert)
        <p class="text-sm text-gray-500">{{ $nomContrat($ouvert) }}</p>
    @endif
</div>
