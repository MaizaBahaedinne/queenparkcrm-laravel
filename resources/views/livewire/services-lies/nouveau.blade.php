@php
    use App\Support\{DetailsService, Format};
    $c = $this->contrat;
    $conf = config("queenpark.services_lies.$type");
    $devise = config('queenpark.devise');
    $pre = $this->estPreReservation();
@endphp
<div class="w-full">
    @if ($c)
        <a href="{{ route('contrats.fiche', $c) }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Contrat n° {{ $c->numero ?? $c->id }}</a>
    @else
        <a href="{{ route($type) }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Planning · {{ $conf['label'] }}</a>
    @endif

    <h1 class="mt-2 text-2xl font-bold text-qp-900"><i class="bi {{ $conf['icone'] }} text-qp-600"></i> {{ $pre ? 'Pré-réservation' : 'Nouvelle réservation' }} · {{ $conf['titre'] }}</h1>
    @if ($pre)<p class="mt-1 inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900"><i class="bi bi-hourglass-split"></i> Pré-réservation : sans avance, annulée après la date limite</p>@endif
    <div class="mb-6"></div>

    <form wire:submit="enregistrer" class="space-y-6">
        <x-qp.section titre="1. Date" icone="bi-calendar-check">
            @if ($c)
                <div class="rounded-lg bg-qp-50 p-4 text-sm text-qp-900">
                    <p class="font-semibold">{{ $c->noms_maries ?: $c->nom_complet }}</p>
                    <p>{{ ucfirst(Format::date($c->date_reservation)) }} · {{ $c->salle?->nom }} · {{ Format::heure($c->heure_debut) }} – {{ Format::heure($c->heure_fin) }}</p>
                    <p class="mt-1 text-xs text-gray-600">La date et le client sont ceux du contrat de salle.</p>
                </div>
            @else
                <div class="sm:max-w-xs">
                    <label for="date_reservation" class="qp-label">Date <span class="text-red-600">*</span></label>
                    <input wire:model.live="date_reservation" id="date_reservation" type="date" min="{{ today()->toDateString() }}" required class="qp-champ">
                    @error('date_reservation') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            @endif
            @if ($this->autresDuJour->isNotEmpty())
                <p class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900"><i class="bi bi-info-circle"></i> Déjà réservé ce jour-là :
                    {{ $this->autresDuJour->map(fn ($s) => trim(($type !== 'photographe' ? Format::heure($s->heure_debut).' ' : '').DetailsService::depuis($s)->resume().' ('.($s->noms_maries ?: $s->contratSalle?->noms_maries ?: $s->nom_complet).')'))->join(' · ') }}</p>
            @endif
        </x-qp.section>

        @unless ($c)
            <x-qp.section titre="2. Le client" icone="bi-person-vcard">
                @include('livewire.partials.client-externe', ['pre' => $pre])
            </x-qp.section>
        @endunless

        <x-qp.section :titre="($c ? '2' : '3').'. '.$conf['titre']" :icone="$conf['icone']">
            @include('livewire.services-lies.partials.champs-details', ['lieuContrat' => $c?->salle?->nom])
        </x-qp.section>

        <x-qp.section :titre="($c ? '3' : '4').($pre ? '. Date limite de paiement' : '. Avance')" icone="bi-cash-coin">
            <div class="grid gap-4 sm:grid-cols-3">
                @if ($pre)
                <div class="sm:col-span-2">@include('livewire.partials.date-limite-pre')</div>
                @else
                <div>
                    <label for="avance" class="qp-label">Avance payée ({{ $devise }}) <span class="text-red-600">*</span></label>
                    <input wire:model.live.debounce.400ms="avance" id="avance" type="number" step="0.001" min="0" required class="qp-champ font-semibold">
                    @error('avance') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <p class="qp-label">Reste à payer</p>
                    @php $reste = (float) $prix_total - (float) $avance; @endphp
                    <p @class(['rounded-lg px-3 py-2.5 font-bold tabular-nums', 'bg-red-50 text-red-700' => $reste < 0, 'bg-qp-50 text-qp-900' => $reste >= 0])>
                        {{ $reste < 0 ? "L'avance dépasse le prix" : Format::montant(max(0, $reste)) }}
                    </p>
                </div>
                @endif
            </div>
        </x-qp.section>

        @if ($errors->any())
            <p class="rounded-lg bg-red-50 p-3 text-sm font-medium text-red-700"><i class="bi bi-exclamation-circle me-1"></i> Le formulaire contient des erreurs : vérifiez les champs en rouge.</p>
        @endif

        <div class="flex justify-end gap-3">
            <a href="{{ $c ? route('contrats.fiche', $c) : route($type) }}" wire:navigate class="qp-bouton-clair">Annuler</a>
            <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer">
                <i class="bi bi-check2-circle"></i>
                <span wire:loading.remove wire:target="enregistrer">{{ $pre ? 'Enregistrer la pré-réservation' : 'Enregistrer la réservation' }}</span>
                <span wire:loading wire:target="enregistrer">Enregistrement…</span>
            </button>
        </div>
    </form>

    @include('livewire.partials.popup-client-cin')
</div>
