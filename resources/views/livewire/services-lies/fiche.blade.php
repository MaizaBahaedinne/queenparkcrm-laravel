@php
    use App\Support\{Format, Telephone};
    $s = $this->service;
    $parent = $s->contratSalle;
    $d = $this->detailsActuels;
    $conf = config("queenpark.services_lies.{$s->type_service}");
    $peutModifier = $this->peutModifier();
    $nomsMaries = $this->infoClient('noms_maries');
    $heures = match ($conf['heures']) {
        'debut_fin' => Format::heure($s->heure_debut).' – '.Format::heure($s->heure_fin),
        'debut' => 'Entrée à '.Format::heure($s->heure_debut),
        default => $parent ? 'Soirée '.Format::heure($parent->heure_debut).' – '.Format::heure($parent->heure_fin) : null,
    };
@endphp
<div>
    @unless ($dansFenetre)
    <a href="{{ $parent ? route('contrats.fiche', $parent) : route($s->type_service) }}" wire:navigate class="text-sm text-qp-700 hover:underline">
        <i class="bi bi-arrow-left"></i> {{ $parent ? 'Contrat de salle n° '.($parent->numero ?? $parent->id) : 'Planning · '.$conf['label'] }}
    </a>
    @endunless

    @if (session('succes'))
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            <i class="bi bi-check-circle me-1"></i> {{ session('succes') }}
        </div>
    @endif
    @if (session('erreur'))
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}
        </div>
    @endif

    <header class="relative isolate mt-4 overflow-hidden rounded-2xl bg-marque-800 text-white shadow-sm">
        <x-qp.fond-hero :reservation="$s" />
        <div class="flex flex-wrap items-start justify-between gap-4 p-6">
            <div>
                <p class="text-sm uppercase tracking-widest text-white/70"><i class="bi {{ $conf['icone'] }}"></i> {{ $conf['titre'] }} · N° {{ $s->numero ?? $s->id }}</p>
                <h1 class="mt-1 text-3xl font-bold">{{ $nomsMaries ?: trim($this->infoClient('prenom_client').' '.$this->infoClient('nom_client')) }}</h1>
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-white/85">
                    <span><i class="bi bi-calendar-heart me-1"></i>{{ ucfirst(Format::date($s->date_reservation)) }}</span>
                    @if ($heures)<span><i class="bi bi-clock me-1"></i>{{ $heures }}</span>@endif
                    <span><i class="bi bi-geo-alt me-1"></i>{{ $d->lieuAffiche($parent) }}</span>
                </div>
            </div>
            <div class="text-right text-sm text-white/70">
                <p>Créé par {{ $s->ajoute_par ?: '—' }}</p>
                @if ($s->date_creation)<p>le {{ Format::date($s->date_creation, 'd/m/Y à H\hi') }}</p>@endif
                <x-qp.lien-discussion :reservation="$s" />
            </div>
        </div>
        @if ($s->estAnnulee())
            <div class="flex flex-wrap items-center justify-between gap-2 bg-red-600 px-6 py-2 text-sm font-semibold">
                <span><i class="bi bi-x-octagon me-1"></i> Réservation annulée{{ $s->annule_par ? ' par '.$s->annule_par : '' }}{{ $s->motif_annulation ? ' : '.$s->motif_annulation : '' }}</span>
                @if (auth()->user()->peutVoir('annulation'))
                    <a href="{{ route('annulations.feuille', $s) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js("Feuille d'annulation"), url: $el.href })" class="rounded-lg bg-surface/90 px-3 py-1 text-red-700 hover:bg-surface"><i class="bi bi-printer"></i> Feuille d'annulation</a>
                @endif
            </div>
        @endif
        @include('livewire.partials.bandeau-pre-reservation', ['r' => $s])
    </header>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-qp.section :titre="$conf['titre']" :icone="$conf['icone']">
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    @if ($s->type_service === 'troupe')
                        <div><dt class="text-gray-500">Troupe</dt><dd class="font-medium">{{ config('queenpark.services_lies.troupe.nom_troupe') }}</dd></div>
                        <div><dt class="text-gray-500">Musiciens</dt><dd class="font-medium">{{ $d->musiciens ?? '—' }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-gray-500">Chanteurs</dt>
                            <dd class="mt-1 flex flex-wrap gap-2">
                                @forelse ($d->chanteurs as $ch)<span class="rounded-full bg-qp-50 px-2.5 py-0.5 text-xs font-semibold text-qp-800"><i class="bi bi-mic-fill"></i> {{ $ch }}</span>@empty<span class="text-gray-500">Instrumental (aucun chanteur)</span>@endforelse
                            </dd>
                        </div>
                    @elseif ($s->type_service === 'prestation')
                        <div><dt class="text-gray-500">Artiste</dt><dd class="font-medium">{{ $d->artiste ?: '—' }}</dd></div>
                    @else
                        <div><dt class="text-gray-500">Pack</dt><dd class="font-medium">{{ $d->pack ?: '—' }}</dd></div>
                    @endif
                    <div><dt class="text-gray-500">Lieu</dt><dd class="font-medium">{{ $d->lieuAffiche($parent) }}</dd></div>
                </dl>
                @if ($peutModifier)
                    <button type="button" wire:click="modifierDetails" class="qp-bouton-clair mt-5"><i class="bi bi-pencil"></i> Modifier {{ $parent ? '' : 'la date, ' }}les détails, le prix…</button>
                @endif
            </x-qp.section>

            @if ($s->type_service === 'troupe')
                <x-qp.section titre="Programme de scène" icone="bi-music-note-list">
                    @if ($this->programme->isEmpty())
                        <p class="text-sm text-gray-500">Pas encore de programme : heures de passage des chanteurs, de l'extra, pauses techniques.</p>
                    @endif
                    <div class="-mt-3">@include('livewire.partials.programme-scene', ['programme' => $this->programme])</div>
                    @if ($peutModifier)
                        <button type="button" x-on:click="$dispatch('ouvrir-programme', { id: {{ $s->id }} })" class="qp-bouton-clair mt-4">
                            <i class="bi bi-clock-history"></i> {{ $this->programme->isNotEmpty() ? 'Modifier le programme de scène' : 'Organiser le programme de scène' }}
                        </button>
                    @endif
                </x-qp.section>
                @if ($peutModifier)
                    <livewire:partenaire.programme :key="'programme-scene-'.$s->id" />
                @endif
            @endif

            <x-qp.section titre="Paiements" icone="bi-cash-coin">
                @include('livewire.partials.paiements', ['r' => $s])
            </x-qp.section>
        </div>

        <div class="space-y-6">
            <x-qp.section titre="Client" icone="bi-person-vcard">
                @if ($parent)
                    <p class="mb-3 rounded-lg bg-qp-50 p-3 text-xs text-qp-800"><i class="bi bi-link-45deg"></i> Client du contrat de salle :
                        @if ($dansFenetre)<button type="button" x-on:click="$dispatch('fermer-service')" class="font-semibold underline">le modifier sur le contrat</button>@else<a href="{{ route('contrats.fiche', $parent) }}" wire:navigate class="font-semibold underline">le modifier sur le contrat</a>@endif.</p>
                @endif
                <dl class="space-y-2.5 text-sm">
                    <div><dt class="text-gray-500">Nom</dt><dd class="font-medium">{{ trim($this->infoClient('prenom_client').' '.$this->infoClient('nom_client')) ?: '—' }}</dd></div>
                    @if ($nomsMaries)<div><dt class="text-gray-500">Mariés</dt><dd class="font-medium">{{ $nomsMaries }}</dd></div>@endif
                    @if ($cin = $this->infoClient('cin'))<div><dt class="text-gray-500">CIN</dt><dd class="font-medium">{{ $cin }}</dd></div>@endif
                    @foreach (['telephone' => 'Téléphone 1', 'telephone2' => 'Téléphone 2', 'telephone3' => 'Téléphone 3'] as $champ => $label)
                        @if ($tel = $this->infoClient($champ))<div><dt class="text-gray-500">{{ $label }}</dt><dd class="font-medium"><a href="tel:{{ preg_replace('/[^\d+]/', '', Telephone::decouper($tel)[0]) }}" class="hover:text-qp-700">{{ $tel }}</a></dd></div>@endif
                    @endforeach
                    @if ($wa = $this->infoClient('whatsapp'))<div><dt class="text-gray-500">WhatsApp</dt><dd class="font-medium"><i class="bi bi-whatsapp text-emerald-600"></i> {{ $wa }}</dd></div>@endif
                    @if ($adr = $this->infoClient('adresse'))<div><dt class="text-gray-500">Adresse</dt><dd class="font-medium">{{ $adr }}</dd></div>@endif
                </dl>
                @if ($peutModifier && ! $parent)
                    <button type="button" wire:click="modifierClient" class="qp-bouton-clair mt-5 w-full"><i class="bi bi-pencil"></i> Modifier le client</button>
                @endif
            </x-qp.section>

            <x-qp.section titre="Documents" icone="bi-printer">
                <ul class="space-y-1 text-sm">
                    @php $titreContrat = ['troupe' => 'Contrat de prestation de la troupe', 'prestation' => 'Contrat de prestation de l\'artiste', 'photographe' => 'Contrat du photographe'][$s->type_service] ?? 'Contrat'; @endphp
                    <li><a href="{{ route('services.contrat', $s) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js($titreContrat), url: $el.href })" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-qp-800 hover:bg-qp-50"><i class="bi bi-file-earmark-text"></i> {{ $titreContrat }}</a></li>
                    <li><a href="{{ route('services.recu', $s) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js('Reçu de paiement'), url: $el.href })" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-qp-800 hover:bg-qp-50"><i class="bi bi-receipt"></i> Reçu de paiement</a></li>
                </ul>
                @if ($this->peutAnnuler())
                    <button type="button" wire:click="ouvrirAnnulation" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 bg-surface px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                        <i class="bi bi-x-octagon"></i> Annuler la réservation
                    </button>
                @endif
            </x-qp.section>

            <x-qp.section titre="Historique" icone="bi-clock-history">
                @include('livewire.partials.historique', ['r' => $s])
            </x-qp.section>
        </div>
    </div>

    @if ($edition)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-10" x-data @keydown.escape.window="$wire.fermer()">
            <div class="qp-carte w-full max-w-3xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-edition">
                @if ($edition === 'details')
                    <h2 id="titre-edition" class="text-lg font-bold text-qp-900">Modifier la réservation</h2>
                    <form wire:submit="enregistrerDetails" class="mt-5 space-y-5">
                        <div class="sm:max-w-xs">
                            <label for="m-date" class="qp-label">Date</label>
                            @if ($parent)
                                <p class="rounded-lg bg-gray-50 px-3 py-2.5 text-sm">{{ $s->date_reservation->format('d/m/Y') }} <span class="text-xs text-gray-500">(celle du contrat)</span></p>
                            @else
                                <input wire:model.live="date_reservation" id="m-date" type="date" required class="qp-champ">
                                @error('date_reservation') <p class="qp-erreur">{{ $message }}</p> @enderror
                            @endif
                        </div>
                        @if ($this->autresDuJour->isNotEmpty())
                            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900"><i class="bi bi-info-circle"></i> Déjà réservé ce jour-là :
                                {{ $this->autresDuJour->map(fn ($a) => \App\Support\DetailsService::depuis($a)->resume().' ('.($a->noms_maries ?: $a->contratSalle?->noms_maries ?: $a->nom_complet).')')->join(' · ') }}</p>
                        @endif
                        @include('livewire.services-lies.partials.champs-details', ['lieuContrat' => $parent?->salle?->nom, 'prefixeId' => 'm-'])
                        <p class="text-xs text-gray-500">Déjà encaissé : {{ Format::montant($s->avance) }}</p>
                        <div class="flex justify-end gap-3">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                            <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrerDetails">Enregistrer</button>
                        </div>
                    </form>
                @elseif ($edition === 'client')
                    @include('livewire.partials.modal-client-service')
                @else
                    @include('livewire.partials.modal-annulation-service', ['r' => $s, 'titreAnnulation' => 'Annuler la réservation',
                        'resumeAnnulation' => $conf['titre'].' · '.ucfirst(Format::date($s->date_reservation)).' · '.$d->resume().'.'])
                @endif
            </div>
        </div>
    @endif
</div>
