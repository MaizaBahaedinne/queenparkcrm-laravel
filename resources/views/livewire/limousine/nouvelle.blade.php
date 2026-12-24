@php use App\Support\Format; $c = $this->contrat; $devise = config('queenpark.devise'); $pre = $this->estPreReservation(); $express = $this->estExpress(); @endphp
<div class="w-full">
    @if ($c)
        <a href="{{ route('contrats.fiche', $c) }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Contrat n° {{ $c->numero ?? $c->id }}</a>
    @else
        <a href="{{ route('limousine') }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Planning de la limousine</a>
    @endif

    <div class="mt-2 mb-6">
        <h1 class="qp-titre">{{ $pre ? 'Pré-réservation limousine' : ($express ? 'Réservation express limousine' : 'Nouvelle réservation limousine') }}</h1>
        @if ($pre)<p class="mt-1 inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900"><i class="bi bi-hourglass-split"></i> Pré-réservation : sans avance, annulée après la date limite</p>@endif
        @if (! $c && ! $pre)
            {{-- Réservation complète ou express (dernière minute) --}}
            <div class="my-3 inline-flex flex-wrap rounded-lg border border-qp-200 bg-surface p-1" role="tablist" aria-label="Type de réservation">
                <button type="button" wire:click="$set('express', false)" role="tab" aria-selected="{{ $express ? 'false' : 'true' }}"
                        @class(['rounded-md px-4 py-1.5 text-sm font-semibold transition', 'bg-marque-800 text-white' => ! $express, 'text-qp-800 hover:bg-qp-50' => $express])>
                    <i class="bi bi-file-earmark-text me-1"></i> Réservation complète
                </button>
                <button type="button" wire:click="$set('express', true)" role="tab" aria-selected="{{ $express ? 'true' : 'false' }}"
                        @class(['rounded-md px-4 py-1.5 text-sm font-semibold transition', 'bg-amber-500 text-white' => $express, 'text-qp-800 hover:bg-qp-50' => ! $express])>
                    <i class="bi bi-lightning-charge-fill me-1"></i> Express (dernière minute)
                </button>
            </div>
            @if ($express)
                <p class="mb-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900"><i class="bi bi-lightning-charge-fill"></i> Express : seulement le passager (nom et téléphone), le trajet et le prix. La CIN et le reste se complètent après ; <b>pas de contrat tant que la réservation est express</b>.</p>
            @endif
        @endif
        <p class="text-sm text-gray-500"><i class="bi bi-car-front-fill"></i> {{ config('queenpark.limousine.voiture') }} · au moins {{ config('queenpark.limousine.ecart_minutes') / 60 }} heures entre deux courses le même jour.</p>
    </div>

    <form wire:submit="enregistrer" class="space-y-6">
        {{-- 1. Date et heure --}}
        <x-qp.section titre="1. Date et heure de départ" icone="bi-calendar-check">
            @if ($c)
                <div class="mb-4 rounded-lg bg-qp-50 p-4 text-sm text-qp-900">
                    <p class="font-semibold">{{ $c->noms_maries ?: $c->nom_complet }}</p>
                    <p>{{ ucfirst(Format::date($c->date_reservation)) }} · {{ $c->salle?->nom }} · {{ Format::heure($c->heure_debut) }} – {{ Format::heure($c->heure_fin) }}</p>
                    <p class="mt-1 text-xs text-gray-600">La date et le client sont ceux du contrat de salle.</p>
                </div>
            @endif
            <div class="grid gap-4 sm:grid-cols-3">
                @unless ($c)
                    <div>
                        <label for="date_reservation" class="qp-label">Date <span class="text-red-600">*</span></label>
                        <input wire:model.live="date_reservation" id="date_reservation" type="date" min="{{ today()->toDateString() }}" required class="qp-champ">
                        @error('date_reservation') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                @endunless
                <div>
                    <label for="heure_debut" class="qp-label">Heure de prise en charge (point 1) <span class="text-red-600">*</span></label>
                    <input wire:model="heure_debut" id="heure_debut" type="time" required class="qp-champ">
                    @error('heure_debut') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div @class(['sm:col-span-2' => $c])>
                    <p class="qp-label">Courses déjà prévues ce jour-là</p>
                    @if (! $date_reservation)
                        <p class="py-2.5 text-sm text-gray-400">Choisissez d'abord la date.</p>
                    @elseif ($this->coursesDuJour->isEmpty())
                        <p class="py-2.5 text-sm font-medium text-emerald-700"><i class="bi bi-check-circle"></i> Aucune : la limousine est libre toute la journée.</p>
                    @else
                        <ul class="space-y-1 py-1 text-sm">
                            @foreach ($this->coursesDuJour as $course)
                                <li wire:key="cj{{ $course->id }}" class="text-amber-800"><i class="bi bi-clock"></i> <b>{{ Format::heure($course->heure_debut) }}</b> · {{ $course->noms_maries ?: $course->contratSalle?->noms_maries ?: $course->nom_complet }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </x-qp.section>

        {{-- 2. Client externe (express : le passager seulement) et partenaire qui commande --}}
        @unless ($c)
            <x-qp.section :titre="$express ? '2. Le passager' : '2. Le client'" icone="bi-person-vcard">
                @if ($express)
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="prenom_client" class="qp-label">Prénom</label>
                            <input wire:model="prenom_client" id="prenom_client" type="text" maxlength="100" class="qp-champ" autocomplete="off">
                            @error('prenom_client') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="nom_client" class="qp-label">Nom <span class="text-red-600">*</span></label>
                            <input wire:model="nom_client" id="nom_client" type="text" maxlength="100" required class="qp-champ" autocomplete="off">
                            @error('nom_client') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="tel_passager" class="qp-label">Téléphone <span class="text-red-600">*</span></label>
                            <input wire:model="telephones.1.numero" id="tel_passager" type="tel" inputmode="tel" maxlength="20" required class="qp-champ" placeholder="22 123 456">
                            @error('telephones.1.numero') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @else
                    @include('livewire.partials.client-externe', ['pre' => $pre])
                @endif

                {{-- Commandé par un partenaire (hôtel, agence…) --}}
                <div class="mt-5 grid gap-4 border-t border-qp-100 pt-5 sm:grid-cols-3">
                    <div>
                        <label for="id_apporteur" class="qp-label">Commandé par un partenaire</label>
                        <select wire:model.live="id_apporteur" id="id_apporteur" class="qp-champ">
                            <option value="">Aucun (client direct)</option>
                            @foreach ($this->apporteurs as $a)
                                <option value="{{ $a->id }}">{{ $a->nom }}{{ $a->libelleType() ? ' · '.$a->libelleType() : '' }}</option>
                            @endforeach
                        </select>
                        @error('id_apporteur') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    @if ($id_apporteur !== '')
                        <div class="sm:col-span-2">
                            <p class="qp-label">Payé par</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach (['passager' => ['Le passager', 'bi-person'], 'partenaire' => ['Le partenaire', 'bi-building']] as $cle => [$libelle, $icone])
                                    <label @class(['inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm font-semibold', 'border-marque-700 bg-marque-50 text-marque-900' => $paye_par === $cle, 'border-gray-200 text-gray-600' => $paye_par !== $cle])>
                                        <input type="radio" wire:model.live="paye_par" value="{{ $cle }}" class="sr-only"><i class="bi {{ $icone }}"></i> {{ $libelle }}
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Prix normal. Le partenaire voit la réservation, le prix et le reste à payer dans son espace.</p>
                        </div>
                    @endif
                </div>
            </x-qp.section>
        @endunless

        {{-- 3. Trajet --}}
        <x-qp.section :titre="($c ? '2' : '3').'. Le trajet'" icone="bi-signpost-split">
            @include('livewire.limousine.partials.champs-trajet', ['arriveeFixe' => $c?->salle?->nom])
        </x-qp.section>

        {{-- 4. Prix --}}
        <x-qp.section :titre="($c ? '3' : '4').($pre ? '. Prix et date limite' : '. Prix et avance')" icone="bi-cash-coin" x-data="{ prix: $wire.entangle('prix_total'), avance: $wire.entangle('avance') }">
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="prix_total" class="qp-label">Prix total ({{ $devise }}) <span class="text-red-600">*</span></label>
                    <input x-model="prix" id="prix_total" type="number" step="0.001" min="0" required class="qp-champ font-semibold">
                    @error('prix_total') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                @if ($pre)
                <div class="sm:col-span-2">@include('livewire.partials.date-limite-pre')</div>
                @else
                <div>
                    <label for="avance" class="qp-label">Avance payée ({{ $devise }}) <span class="text-red-600">*</span></label>
                    <input x-model="avance" id="avance" type="number" step="0.001" min="0" required class="qp-champ font-semibold">
                    @error('avance') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <p class="qp-label">Reste à payer</p>
                    <p class="rounded-lg px-3 py-2.5 font-bold tabular-nums"
                       :class="(+avance || 0) > (+prix || 0) ? 'bg-red-50 text-red-700' : 'bg-qp-50 text-qp-900'"
                       x-text="(+avance || 0) > (+prix || 0) ? 'L\'avance dépasse le prix' : (Math.max(0, (+prix || 0) - (+avance || 0))).toLocaleString('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' {{ $devise }}'"></p>
                </div>
                @endif
            </div>
        </x-qp.section>

        @if ($errors->any())
            <p class="rounded-lg bg-red-50 p-3 text-sm font-medium text-red-700"><i class="bi bi-exclamation-circle me-1"></i> Le formulaire contient des erreurs : vérifiez les champs en rouge.</p>
        @endif

        <div class="flex justify-end gap-3">
            <a href="{{ $c ? route('contrats.fiche', $c) : route('limousine') }}" wire:navigate class="qp-bouton-clair">Annuler</a>
            <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer">
                <i class="bi bi-check2-circle"></i>
                <span wire:loading.remove wire:target="enregistrer">{{ $pre ? 'Enregistrer la pré-réservation' : ($express ? 'Réserver en express' : 'Réserver la limousine') }}</span>
                <span wire:loading wire:target="enregistrer">Enregistrement…</span>
            </button>
        </div>
    </form>

    @include('livewire.limousine.partials.carte')

    @include('livewire.partials.popup-client-cin')
</div>
