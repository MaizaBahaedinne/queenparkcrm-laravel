@php
    use App\Services\Salles\PreReservationService;
    use App\Support\{CouleursSalles, Format};
    $p = $this->pre;
    $ouverte = $this->estOuverte();
    $couleur = CouleursSalles::pour($p->salle?->nom);
    $occupant = $ouverte ? $this->occupant : null;
@endphp
<div>
    <a href="{{ route('pre-reservations') }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Pré-réservations</a>

    @if (session('succes'))
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            <i class="bi bi-check-circle me-1"></i> {{ session('succes') }}
        </div>
    @endif

    {{-- En-tête --}}
    <header class="mt-4 overflow-hidden rounded-2xl bg-slate-800 text-white shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4 p-6">
            <div>
                <p class="text-sm tracking-widest text-white/70 uppercase">Pré-réservation · N° {{ $p->numero ?? $p->id }}</p>
                <h1 class="mt-1 text-3xl font-bold">{{ $p->noms_maries ?: $p->nom_complet }}</h1>
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-white/85">
                    <span><i class="bi bi-calendar-heart me-1"></i>{{ ucfirst(Format::date($p->date_reservation)) }}</span>
                    <span><i class="bi bi-clock me-1"></i>{{ Format::heure($p->heure_debut) }} – {{ Format::heure($p->heure_fin) }}</span>
                    <span class="rounded px-2 text-sm font-semibold" style="background: {{ $couleur['fond'] }}; color: {{ $couleur['texte'] }}">{{ $p->salle?->nom ?? 'Salle inconnue' }}</span>
                    <span><i class="bi bi-tag me-1"></i>{{ Format::montant($p->prix_total) }}</span>
                </div>
            </div>
            <div class="text-right text-sm text-white/70">
                <p>Reçue par {{ $p->ajoute_par ?: '—' }}</p>
                <p>le {{ Format::date($p->date_creation, 'd/m/Y à H\hi') }}</p>
            </div>
        </div>
        @if ($ouverte)
            <div class="flex flex-wrap items-center justify-between gap-3 bg-amber-400 px-6 py-2.5 text-sm font-semibold text-amber-950">
                <span>
                    <i class="bi bi-hourglass-split me-1"></i>
                    @if ($p->date_limite)
                        Date limite pour l'avance : {{ Format::date($p->date_limite, 'l j F Y') }} · {{ PreReservationService::delaiRestant($p) }}
                    @else
                        Pas de date limite
                    @endif
                </span>
                <span class="flex flex-wrap items-center gap-2">
                    @include('livewire.partials.statut-impression', ['r' => $p])
                    <a href="{{ route('pre-reservations.fiche', $p) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js('Fiche de pré-réservation'), url: $el.href })" class="rounded-lg bg-surface/70 px-3 py-1 hover:bg-surface"><i class="bi bi-file-earmark-text"></i> Fiche</a>
                    <button type="button" wire:click="ouvrirDate" class="rounded-lg bg-surface/70 px-3 py-1 hover:bg-surface"><i class="bi bi-calendar-heart"></i> Changer la date</button>
                    <button type="button" wire:click="ouvrirDateLimite" class="rounded-lg bg-surface/70 px-3 py-1 hover:bg-surface"><i class="bi bi-calendar-event"></i> Changer la date limite</button>
                    <button type="button" wire:click="ouvrirAnnulation" class="rounded-lg bg-red-700 px-3 py-1 text-white hover:bg-red-800"><i class="bi bi-x-octagon"></i> Annuler la pré-réservation</button>
                </span>
            </div>
        @else
            <p class="bg-red-600 px-6 py-2 text-sm font-semibold">
                <i class="bi bi-lock me-1"></i>
                {{ $p->etatPreReservation() === 'depasse' ? 'Délai passé : la salle a été libérée.' : 'Pré-réservation annulée'.($p->annule_par ? ' par '.$p->annule_par : '').'.' }}
                {{ $p->motif_annulation && $p->motif_annulation !== PreReservationService::MOTIF_EXPIRATION ? 'Motif : '.$p->motif_annulation : '' }}
            </p>
        @endif
    </header>

    @if (! $ouverte)
        <div class="qp-carte mt-6 p-8 text-center">
            <i class="bi bi-lock text-4xl text-marque-300"></i>
            <p class="mt-3 font-semibold text-qp-900">Cette pré-réservation est clôturée : elle ne peut plus être validée.</p>
            <p class="mt-1 text-sm text-gray-500">Si le client revient, créez un nouveau contrat (la salle doit être encore libre).</p>
            <div class="mt-5 flex flex-wrap justify-center gap-3">
                <a href="{{ route('contrats.fiche', $p) }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-eye"></i> Voir la fiche</a>
                @can('gerer')
                    @can('salle')
                        <a href="{{ route('salles.nouveau', ['type' => 'contrat', 'date' => $p->date_reservation?->toDateString()]) }}" wire:navigate class="qp-bouton"><i class="bi bi-plus-lg"></i> Nouveau contrat ce jour-là</a>
                    @endcan
                @endcan
            </div>
        </div>
    @else
        <div class="mt-6">
            <h2 class="text-xl font-bold text-qp-900">Valider en contrat officiel</h2>
            <p class="text-sm text-gray-500">Complétez la fiche du client et saisissez l'avance reçue. Salle, date et prix peuvent encore changer.</p>
        </div>

        <form wire:submit="enregistrer" class="mt-4 space-y-6">
            <x-qp.section titre="1. Salle et horaire" icone="bi-geo-alt">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <label for="service_id" class="qp-label">Salle <span class="text-red-600">*</span></label>
                        <select wire:model.live="service_id" id="service_id" required class="qp-champ">
                            @foreach ($this->salles as $s)<option value="{{ $s->id }}">{{ $s->nom }}{{ $s->active ? '' : ' (fermée)' }}</option>@endforeach
                        </select>
                        @error('service_id') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="date_reservation" class="qp-label">Date <span class="text-red-600">*</span></label>
                        <input wire:model.live.blur="date_reservation" id="date_reservation" type="date" min="{{ today()->toDateString() }}" required class="qp-champ">
                        @error('date_reservation') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="heure_debut" class="qp-label">Début <span class="text-red-600">*</span></label>
                        <input wire:model.live.blur="heure_debut" id="heure_debut" type="time" required class="qp-champ">
                        @error('heure_debut') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="heure_fin" class="qp-label">Fin <span class="text-red-600">*</span></label>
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
                @endif
            </x-qp.section>

            <div class="grid gap-6 2xl:grid-cols-2">
                @include('livewire.salles.partials.champs-evenement', ['pre' => false])
                @include('livewire.salles.partials.champs-client', ['pre' => false])
            </div>

            @include('livewire.salles.partials.champs-prix', ['pre' => false])

            @error('general') <p class="qp-erreur">{{ $message }}</p> @enderror
            @if ($errors->any())
                <p class="rounded-lg bg-red-50 p-3 text-sm font-medium text-red-700"><i class="bi bi-exclamation-circle me-1"></i> Le formulaire contient des erreurs : vérifiez les champs en rouge.</p>
            @endif

            <div class="flex justify-end gap-3">
                <a href="{{ route('pre-reservations') }}" wire:navigate class="qp-bouton-clair">Retour</a>
                <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer">
                    <i class="bi bi-check2-circle"></i>
                    <span wire:loading.remove wire:target="enregistrer">Valider le contrat</span>
                    <span wire:loading wire:target="enregistrer">Enregistrement…</span>
                </button>
            </div>
        </form>
    @endif

    {{-- Fenêtres : date limite, annulation --}}
    @if ($fenetre)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-16" x-data @keydown.escape.window="$wire.fermer()">
            <div class="qp-carte w-full max-w-md p-6" role="dialog" aria-modal="true" aria-labelledby="titre-fenetre">
                @if ($fenetre === 'date')
                    @php $occ = $this->occupantNouvelleDate; @endphp
                    <h2 id="titre-fenetre" class="text-lg font-bold text-qp-900">Changer la date</h2>
                    <p class="mt-1 text-sm text-gray-500">Même salle ({{ $p->salle?->nom ?? '—' }}). La pré-réservation reste une pré-réservation.</p>
                    <form wire:submit="enregistrerDate" class="mt-5 space-y-3">
                        <div>
                            <label for="nd-date" class="qp-label">Nouvelle date</label>
                            <input wire:model.live.blur="nouvelleDate.date" id="nd-date" type="date" min="{{ today()->toDateString() }}" required class="qp-champ">
                            @error('nouvelleDate.date') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="nd-debut" class="qp-label">Début</label>
                                <input wire:model.live.blur="nouvelleDate.debut" id="nd-debut" type="time" required class="qp-champ">
                                @error('nouvelleDate.debut') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="nd-fin" class="qp-label">Fin</label>
                                <input wire:model.live.blur="nouvelleDate.fin" id="nd-fin" type="time" required class="qp-champ">
                                @error('nouvelleDate.fin') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        @if ($occ)
                            <p class="rounded-lg bg-red-50 p-3 text-sm font-medium text-red-700" role="alert">
                                <i class="bi bi-exclamation-triangle me-1"></i> Salle déjà prise : {{ $occ->noms_maries ?: $occ->nom_complet }},
                                {{ Format::heure($occ->heure_debut) }} – {{ Format::heure($occ->heure_fin) }} ({{ $occ->estPreContrat() ? 'pré-réservation' : 'contrat' }} n° {{ $occ->numero ?? $occ->id }}).
                            </p>
                        @endif
                        @if ($p->date_limite)
                            <p class="text-xs text-gray-500">Date limite actuelle : {{ Format::date($p->date_limite, 'd/m/Y') }} (ramenée au jour de la fête si elle tombe après).</p>
                        @endif
                        <div class="mt-6 flex justify-end gap-3">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Fermer</button>
                            <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrerDate">Enregistrer</button>
                        </div>
                    </form>
                @elseif ($fenetre === 'date_limite')
                    <h2 id="titre-fenetre" class="text-lg font-bold text-qp-900">Changer la date limite</h2>
                    <p class="mt-1 text-sm text-gray-500">Dernier jour pour verser l'avance. Ensuite, la salle est libérée.</p>
                    <form wire:submit="enregistrerDateLimite" class="mt-5">
                        <label for="nouvelle_date_limite" class="qp-label">Nouvelle date limite</label>
                        <input wire:model="nouvelle_date_limite" id="nouvelle_date_limite" type="date" min="{{ today()->toDateString() }}" max="{{ $p->date_reservation?->toDateString() }}" required class="qp-champ">
                        <p class="mt-1 text-xs text-gray-500">Entre aujourd'hui et le jour de la fête ({{ Format::date($p->date_reservation, 'd/m/Y') }}).</p>
                        @error('nouvelle_date_limite') <p class="qp-erreur">{{ $message }}</p> @enderror
                        <div class="mt-6 flex justify-end gap-3">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Fermer</button>
                            <button type="submit" class="qp-bouton">Enregistrer</button>
                        </div>
                    </form>
                @else
                    <h2 id="titre-fenetre" class="text-lg font-bold text-red-700">Annuler la pré-réservation ?</h2>
                    <p class="mt-1 text-sm text-gray-600">La salle {{ $p->salle?->nom }} sera libérée le {{ Format::date($p->date_reservation, 'd/m/Y') }}. Cette action ne peut pas être défaite.</p>
                    <form wire:submit="annuler" class="mt-5">
                        <label for="motif" class="qp-label">Motif (facultatif)</label>
                        <textarea wire:model="motif" id="motif" rows="3" maxlength="500" placeholder="Ex. le client a choisi une autre date" class="qp-champ"></textarea>
                        @error('motif') <p class="qp-erreur">{{ $message }}</p> @enderror
                        <div class="mt-6 flex justify-end gap-3">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Garder</button>
                            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-red-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-800" wire:loading.attr="disabled" wire:target="annuler">
                                <i class="bi bi-x-octagon"></i> Annuler la pré-réservation
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

    @include('livewire.partials.popup-client-cin')
</div>
