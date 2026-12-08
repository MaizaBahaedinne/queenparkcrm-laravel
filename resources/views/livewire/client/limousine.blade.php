@php
    use App\Support\Format;
    use App\Support\TrajetLimousine;
    $positions = collect(range(0, $nbPoints - 1))->map(fn ($i) => ($trajet->etapes[$i]['coords'] ?? '') !== '' ? array_map('floatval', explode(',', $trajet->etapes[$i]['coords'])) : null)->all();
    $lienArrivee = $trajet->lienArrivee();
@endphp
<div class="space-y-6">
    <a href="{{ route('client.accueil') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Mon contrat</a>

    @if (session('succes'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
    @endif
    @if (session('erreur'))
        <p class="rounded-lg bg-red-50 px-4 py-3 font-semibold text-red-800" role="alert"><i class="bi bi-exclamation-triangle"></i> {{ session('erreur') }}</p>
    @endif

    <section class="qp-carte p-6" data-positions="{{ json_encode($positions) }}" x-data="positionLimousine({ positions: JSON.parse($el.dataset.positions) })">
        <h1 class="text-lg font-bold text-qp-900"><i class="bi bi-car-front-fill me-1"></i> Trajet de la limousine</h1>
        <p class="text-sm text-gray-500">{{ $trajet->voiture }} · {{ ucfirst(Format::date($this->limousine->date_reservation)) }} · {{ Format::heure($this->limousine->heure_debut) }}</p>

        <p class="mt-4 text-sm font-semibold">1. Quel point ? <span class="font-normal text-gray-500" dir="rtl" lang="ar">(اختاروا النقطة)</span></p>
        <div class="mt-2 grid grid-cols-2 gap-2" role="radiogroup" aria-label="Point du trajet">
            @for ($i = 0; $i < $nbPoints; $i++)
                @php $p = $trajet->etapes[$i] ?? null; @endphp
                <label wire:key="point-{{ $i }}" class="cursor-pointer rounded-xl border-2 p-3 has-focus-visible:ring-2 has-focus-visible:ring-qp-400" x-bind:class="point === {{ $i }} ? 'border-marque-700 bg-qp-50' : 'border-gray-200'">
                    <input type="radio" name="point" value="{{ $i }}" x-model.number="point" class="sr-only">
                    <span class="block font-bold">Point {{ $i + 1 }}</span>
                    <span class="block text-sm break-words text-gray-500">{{ $p && $p['nom'] !== '' ? $p['nom'] : 'À ajouter' }}</span>
                    @if ($p && $p['coords'] !== '')<span class="text-xs font-semibold text-emerald-700"><i class="bi bi-check-circle-fill"></i> Localisation enregistrée</span>@endif
                </label>
            @endfor
        </div>

        <p class="mt-5 text-sm font-semibold">2. Où ? <span class="font-normal text-gray-500" dir="rtl" lang="ar">(حطّوا البلاصة)</span></p>
        <button type="button" x-on:click="maPosition()" x-bind:disabled="recherche" class="qp-bouton-clair mt-2 w-full justify-center"><i class="bi bi-geo-fill"></i> Je suis sur place : utiliser ma position</button>
        <p class="mt-2 text-sm text-gray-500" role="status" x-text="info"></p>
        <div wire:ignore x-ref="carte" class="relative z-0 mt-2 h-80 rounded-xl bg-gray-100"></div>
        <button type="button" x-on:click="enregistrer()" x-bind:disabled="lat === null || envoi" class="qp-bouton mt-4 w-full justify-center py-3 disabled:opacity-50">
            <i class="bi bi-check-lg"></i> Enregistrer ce point</button>
    </section>

    <section class="qp-carte p-6 text-sm">
        <div class="flex justify-between gap-4">
            <span class="text-gray-500">Arrivée</span>
            <span class="text-right font-semibold">{{ $trajet->arrivee ?: 'Queen Park' }}
                @if ($lienArrivee)<a href="{{ $lienArrivee }}" target="_blank" rel="noopener" class="block text-xs font-normal text-qp-700 hover:underline"><i class="bi bi-geo-alt-fill"></i> Voir sur la carte</a>@endif</span>
        </div>
    </section>
</div>
