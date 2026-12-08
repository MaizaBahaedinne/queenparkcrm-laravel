@php
    use App\Support\Format;
    $c = $this->contrat;
    $occupant = $this->occupant;
@endphp
<div>
    <a href="{{ route('contrats.fiche', $c) }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Contrat n° {{ $c->numero ?? $c->id }}</a>

    <div class="mt-2 mb-6">
        <h1 class="text-2xl font-bold text-qp-900">Reprogrammer le contrat n° {{ $c->numero ?? $c->id }}</h1>
        <p class="text-sm text-gray-500">Le contrat annulé est réactivé sur une nouvelle date. Le client, les paiements et l'historique sont conservés.</p>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <form wire:submit="enregistrer" class="space-y-6 xl:col-span-2">
            <x-qp.section titre="Nouvelle date, salle et horaire" icone="bi-calendar2-plus">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <label for="service_id" class="qp-label">Salle</label>
                        <select wire:model.live="service_id" id="service_id" required class="qp-champ">
                            @foreach ($this->salles as $s)<option value="{{ $s->id }}">{{ $s->nom }}{{ $s->active ? '' : ' (fermée)' }}</option>@endforeach
                        </select>
                        @error('service_id') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="date_reservation" class="qp-label">Nouvelle date</label>
                        <input wire:model.live.blur="date_reservation" id="date_reservation" type="date" min="{{ today()->toDateString() }}" required class="qp-champ">
                        @error('date_reservation') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="heure_debut" class="qp-label">Début</label>
                        <input wire:model.live.blur="heure_debut" id="heure_debut" type="time" required class="qp-champ">
                        @error('heure_debut') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="heure_fin" class="qp-label">Fin</label>
                        <input wire:model.live.blur="heure_fin" id="heure_fin" type="time" required class="qp-champ">
                        @error('heure_fin') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </div>
                @if ($occupant)
                    <p class="mt-4 rounded-lg bg-red-50 p-3 text-sm font-medium text-red-700" role="alert">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Salle déjà prise sur cet horaire : {{ $occupant->noms_maries ?: $occupant->nom_complet }},
                        {{ Format::heure($occupant->heure_debut) }} – {{ Format::heure($occupant->heure_fin) }}
                        ({{ $occupant->estPreContrat() ? 'pré-réservation' : 'contrat' }} n° {{ $occupant->numero ?? $occupant->id }}).
                    </p>
                @elseif ($date_reservation && $heure_debut && $heure_fin && ! $errors->has('service_id'))
                    <p class="mt-4 text-sm font-medium text-emerald-700"><i class="bi bi-check-circle"></i> La salle est libre sur cet horaire.</p>
                @endif
            </x-qp.section>

            <x-qp.section titre="Événement et prix" icone="bi-stars">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="type_evenement" class="qp-label">Type d'événement</label>
                        <select wire:model="type_evenement" id="type_evenement" required class="qp-champ">
                            <option value="">— Choisir —</option>
                            @foreach (config('queenpark.types_evenement') as $t)<option>{{ $t }}</option>@endforeach
                        </select>
                        @error('type_evenement') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="prix_total" class="qp-label">Prix total ({{ config('queenpark.devise') }})</label>
                        <input wire:model="prix_total" id="prix_total" type="number" step="0.001" min="{{ $this->encaisse }}" required class="qp-champ font-semibold">
                        <p class="mt-1 text-xs text-gray-500">Déjà encaissé : {{ Format::montant($this->encaisse) }} (minimum)</p>
                        @error('prix_total') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <fieldset class="sm:col-span-2">
                        <legend class="qp-label">Options</legend>
                        <div class="flex flex-wrap gap-3">
                            @foreach (config('queenpark.options_salle') as $o)
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm has-checked:border-qp-600 has-checked:bg-qp-50">
                                    <input type="checkbox" wire:model="options" value="{{ $o }}" class="size-4 accent-qp-800"> {{ $o }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
            </x-qp.section>

            @error('general') <p class="qp-erreur">{{ $message }}</p> @enderror
            <div class="flex justify-end gap-3">
                <a href="{{ route('contrats.fiche', $c) }}" wire:navigate class="qp-bouton-clair">Retour</a>
                <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer">
                    <i class="bi bi-arrow-repeat"></i>
                    <span wire:loading.remove wire:target="enregistrer">Réactiver le contrat</span>
                    <span wire:loading wire:target="enregistrer">Enregistrement…</span>
                </button>
            </div>
        </form>

        <aside class="space-y-6">
            <x-qp.section titre="Contrat annulé" icone="bi-x-octagon">
                <dl class="space-y-2.5 text-sm">
                    <div><dt class="text-gray-500">Client</dt><dd class="font-medium">{{ $c->nom_complet ?: '—' }}</dd></div>
                    <div><dt class="text-gray-500">Mariés</dt><dd class="font-medium">{{ $c->noms_maries ?: '—' }}</dd></div>
                    <div><dt class="text-gray-500">Date prévue</dt><dd class="font-medium">{{ ucfirst(Format::date($c->date_reservation)) }} · {{ $c->salle?->nom }}</dd></div>
                    <div><dt class="text-gray-500">Motif</dt><dd class="font-medium">{{ $c->motif_annulation ?: '—' }}</dd></div>
                    <div><dt class="text-gray-500">Annulé par</dt><dd class="font-medium">{{ $c->annule_par ?: '—' }}</dd></div>
                    <div><dt class="text-gray-500">Encaissé</dt><dd class="font-semibold text-emerald-700">{{ Format::montant($this->encaisse) }}</dd></div>
                </dl>
            </x-qp.section>
            <x-qp.section titre="Services réactivés avec la salle" icone="bi-gift">
                @forelse ($this->servicesReactives as $s)
                    <p class="text-sm"><i class="bi bi-arrow-repeat text-qp-600"></i> {{ $s->libelleService() }}</p>
                @empty
                    <p class="text-sm text-gray-500">Aucun : seuls les services annulés en même temps que la salle sont réactivés.</p>
                @endforelse
            </x-qp.section>
        </aside>
    </div>
</div>
