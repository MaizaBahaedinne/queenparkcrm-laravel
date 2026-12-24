@php
    use App\Models\HistoriqueModification;
    use App\Services\Annulations\AnnulationService;
    use App\Support\{Format, Telephone, TrajetLimousine};
    $l = $this->limo;
    $parent = $l->contratSalle;
    $t = $this->trajetActuel;
    $encaisse = (float) $l->avance;
    $pourcentage = (float) $l->prix_total > 0 ? min(100, round($encaisse / (float) $l->prix_total * 100)) : 0;
    $peutModifier = $this->peutModifier();
    $nomsMaries = $this->infoClient('noms_maries');
@endphp
<div>
    @unless ($dansFenetre)
    <a href="{{ $parent ? route('contrats.fiche', $parent) : route('limousine') }}" wire:navigate class="text-sm text-qp-700 hover:underline">
        <i class="bi bi-arrow-left"></i> {{ $parent ? 'Contrat de salle n° '.($parent->numero ?? $parent->id) : 'Planning de la limousine' }}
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

    {{-- En-tête --}}
    <header class="relative isolate mt-4 overflow-hidden rounded-2xl bg-marque-800 text-white shadow-sm">
        <x-qp.fond-hero :reservation="$l" />
        <div class="flex flex-wrap items-start justify-between gap-4 p-6">
            <div>
                <p class="text-sm uppercase tracking-widest text-white/70">Limousine · N° {{ $l->numero ?? $l->id }}</p>
                <h1 class="mt-1 text-3xl font-bold">{{ $nomsMaries ?: trim($this->infoClient('prenom_client').' '.$this->infoClient('nom_client')) }}</h1>
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-white/85">
                    <span><i class="bi bi-calendar-heart me-1"></i>{{ ucfirst(Format::date($l->date_reservation)) }}</span>
                    <span><i class="bi bi-clock me-1"></i>Prise en charge à {{ Format::heure($l->heure_debut) }}</span>
                    <span><i class="bi bi-car-front-fill me-1"></i>{{ $t->voiture }}</span>
                    @if ($parent)<span class="rounded bg-white/15 px-2 text-sm font-semibold"><i class="bi bi-link-45deg"></i> {{ $parent->salle?->nom }}</span>@endif
                    @if ($l->apporteur)<span class="rounded bg-white/15 px-2 text-sm font-semibold"><i class="bi bi-building"></i> via {{ $l->apporteur->nom }}</span>@endif
                </div>
            </div>
            <div class="text-right text-sm text-white/70">
                <p>Créé par {{ $l->ajoute_par ?: '—' }}</p>
                @if ($l->date_creation)<p>le {{ Format::date($l->date_creation, 'd/m/Y à H\hi') }}</p>@endif
                <x-qp.lien-discussion :reservation="$l" />
            </div>
        </div>
        @if ($l->estAnnulee())
            <div class="flex flex-wrap items-center justify-between gap-2 bg-red-600 px-6 py-2 text-sm font-semibold">
                <span><i class="bi bi-x-octagon me-1"></i> Réservation annulée{{ $l->annule_par ? ' par '.$l->annule_par : '' }}{{ $l->motif_annulation ? ' : '.$l->motif_annulation : '' }}</span>
                @if (auth()->user()->peutVoir('annulation'))
                    <a href="{{ route('annulations.feuille', $l) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js("Feuille d'annulation"), url: $el.href })" class="rounded-lg bg-surface/90 px-3 py-1 text-red-700 hover:bg-surface"><i class="bi bi-printer"></i> Feuille d'annulation</a>
                @endif
            </div>
        @endif
        @include('livewire.partials.bandeau-pre-reservation', ['r' => $l])
        @if ($l->estExpress() && ! $l->estAnnulee())
            <div class="flex flex-wrap items-center justify-between gap-2 bg-amber-500 px-6 py-2 text-sm font-semibold text-amber-950">
                <span><i class="bi bi-lightning-charge-fill me-1"></i> Réservation express · à compléter : pas de contrat tant qu'elle est express.</span>
                @if ($peutModifier)
                    <button type="button" wire:click="completerReservation" class="rounded-lg bg-white/90 px-3 py-1 text-amber-900 hover:bg-white"><i class="bi bi-person-check"></i> Compléter la réservation</button>
                @endif
            </div>
        @endif
    </header>

    @if (\App\Livewire\Limousine\Suivi::visible(auth()->user(), $l))
        <livewire:limousine.suivi :limo-id="$l->id" :key="'suivi-'.$l->id" />
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Trajet --}}
            <x-qp.section titre="Le trajet" icone="bi-signpost-split">
                @php
                    $ci = $this->carteItineraire;
                    $pts = collect($ci['points']);
                    $parEtape = $pts->where('type', 'etape')->keyBy('index');
                    $ptArrivee = $pts->firstWhere('type', 'arrivee');
                    $ptRetour = $pts->firstWhere('type', 'retour');
                    $ptDepart = $pts->firstWhere('type', 'depart');
                @endphp
                @if ($ptDepart && $ptDepart['depart'])
                    <p class="mb-3 text-sm text-gray-500"><i class="bi bi-house-door"></i> Départ de Queen Park à <b class="text-gray-800">{{ $ptDepart['depart'] }}</b></p>
                @endif
                <ol class="relative space-y-4 border-l-2 border-qp-200 pl-6">
                    @forelse ($t->etapes as $i => $e)
                        <li class="relative">
                            <span class="absolute -left-[33px] inline-flex size-6 items-center justify-center rounded-full bg-marque-800 text-xs font-bold text-white">{{ $i + 1 }}</span>
                            @if ($pe = $parEtape[$i] ?? null)
                                <p class="text-xs text-gray-500"><span class="me-1 inline-block h-1 w-4 rounded align-middle" style="background: {{ $pe['couleur'] }}"></span>{{ $pe['trajet'] }}</p>
                            @endif
                            <p class="font-medium text-gray-900">{{ $e['nom'] }}</p>
                            @if ($pe && $pe['arrivee'])
                                <p class="text-sm text-gray-600"><i class="bi bi-clock text-marque-700"></i> {{ $loop->first ? 'Prise en charge à' : 'Arrivée ≈' }} <b>{{ $pe['arrivee'] }}</b> · repart à <b>{{ $pe['depart'] }}</b></p>
                            @endif
                            @if ($lien = TrajetLimousine::lien($e['coords']))
                                <a href="{{ $lien }}" target="_blank" rel="noopener" class="text-sm text-qp-700 hover:underline"><i class="bi bi-geo-alt-fill"></i> Ouvrir dans Google Maps</a>
                            @elseif ($z = TrajetLimousine::zone($e))
                                <a href="{{ $z['lien'] }}" target="_blank" rel="noopener" class="text-sm text-amber-700 hover:underline" title="Pas de point précis : zone géographique"><i class="bi bi-bullseye"></i> Zone : {{ $z['zone'] }}</a>
                            @else
                                <p class="text-xs text-gray-400">Pas de point sur la carte</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-sm text-gray-500">Aucune adresse de départ.</li>
                    @endforelse
                    <li class="relative">
                        <span class="absolute -left-[33px] inline-flex size-6 items-center justify-center rounded-full bg-emerald-600 text-xs text-white"><i class="bi bi-flag-fill"></i></span>
                        @if ($ptArrivee)
                            <p class="text-xs text-gray-500"><span class="me-1 inline-block h-1 w-4 rounded align-middle" style="background: {{ $ptArrivee['couleur'] }}"></span>{{ $ptArrivee['trajet'] }}</p>
                        @endif
                        <p class="font-medium text-gray-900">Arrivée : {{ $t->arrivee ?: 'Queen Park' }}</p>
                        @if ($ptArrivee && $ptArrivee['arrivee'])
                            <p class="text-sm text-gray-600"><i class="bi bi-clock text-emerald-700"></i> Arrivée estimée à <b>{{ $ptArrivee['arrivee'] }}</b></p>
                        @endif
                        @if ($lien = $t->lienArrivee())
                            <a href="{{ $lien }}" target="_blank" rel="noopener" class="text-sm text-qp-700 hover:underline"><i class="bi bi-geo-alt-fill"></i> Queen Park dans Google Maps</a>
                        @elseif ($lien = TrajetLimousine::lien($t->arriveeLieu['coords'] ?? ''))
                            <a href="{{ $lien }}" target="_blank" rel="noopener" class="text-sm text-qp-700 hover:underline"><i class="bi bi-geo-alt-fill"></i> Ouvrir dans Google Maps</a>
                        @elseif ($z = TrajetLimousine::zone($t->arriveeLieu + ['nom' => $t->arrivee]))
                            <a href="{{ $z['lien'] }}" target="_blank" rel="noopener" class="text-sm text-amber-700 hover:underline" title="Pas de point précis : zone géographique"><i class="bi bi-bullseye"></i> Zone : {{ $z['zone'] }}</a>
                        @endif
                    </li>
                    @if ($t->aRetour)
                        <li class="relative">
                            <span class="absolute -left-[33px] inline-flex size-6 items-center justify-center rounded-full bg-sky-600 text-xs text-white"><i class="bi bi-arrow-return-left"></i></span>
                            <p class="font-medium text-gray-900">Retour : {{ $t->retour['nom'] ?: 'à préciser' }}</p>
                            @if ($t->heureTransfert)
                                <p class="text-sm font-semibold text-amber-700"><i class="bi bi-clock"></i> Départ du transfert à {{ $t->heureTransfert }}@if ($ptRetour && $ptRetour['arrivee']) · arrivée ≈ {{ $ptRetour['arrivee'] }}@endif</p>
                            @endif
                            @if ($ptRetour)
                                <p class="text-xs text-gray-500"><span class="me-1 inline-block h-1 w-4 rounded align-middle" style="background: {{ $ptRetour['couleur'] }}"></span>{{ $ptRetour['trajet'] }}</p>
                            @endif
                            @if ($lien = TrajetLimousine::lien($t->retour['coords']))
                                <a href="{{ $lien }}" target="_blank" rel="noopener" class="text-sm text-qp-700 hover:underline"><i class="bi bi-geo-alt-fill"></i> Ouvrir dans Google Maps</a>
                            @elseif ($t->retour['nom'] !== '' && ($z = TrajetLimousine::zone($t->retour)))
                                <a href="{{ $z['lien'] }}" target="_blank" rel="noopener" class="text-sm text-amber-700 hover:underline" title="Pas de point précis : zone géographique"><i class="bi bi-bullseye"></i> Zone : {{ $z['zone'] }}</a>
                            @endif
                        </li>
                    @endif
                </ol>
                @if ($ci['complet'])
                    <div class="mt-5">
                        <div wire:ignore wire:key="carte-itineraire-{{ md5(json_encode($ci)) }}" x-data="carteItineraire(@js($ci))"
                             class="overflow-hidden rounded-xl border border-gray-200">
                            <div x-ref="carte" class="relative isolate z-0 h-[26rem] w-full" role="img" aria-label="Carte de l'itinéraire de la limousine"></div>
                        </div>
                        <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500">
                            <span><span class="me-1 inline-block h-0.5 w-5 border-t-2 border-dashed border-gray-400 align-middle"></span>Queen Park → point 1 (voiture vide)</span>
                            <span>Une couleur par tronçon du cortège</span>
                            @if ($ptRetour)<span><span class="me-1 inline-block h-1 w-5 rounded bg-sky-600 align-middle"></span>Retour (pointillés)</span>@endif
                            <span>Heures estimées{{ $ci['estime'] ? " (sans le service de routes : estimation à vol d'oiseau)" : '' }}, {{ config('queenpark.limousine.itineraire.arret_minutes') }} min comptées à chaque arrêt{{ $ci['approx'] ? ' · certains lieux sont placés au centre de leur ville' : '' }}.</span>
                        </p>
                    </div>
                @elseif ($ci['manquants'])
                    <p class="mt-5 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800"><i class="bi bi-map"></i> Carte indisponible : lieu introuvable ({{ implode(', ', $ci['manquants']) }}).</p>
                @endif
                @if ($it = $t->itineraire)
                    <div class="mt-5 flex flex-wrap items-center gap-2 rounded-lg bg-marque-50 px-4 py-3 text-sm text-marque-950">
                        <i class="bi bi-speedometer2 text-marque-700"></i>
                        <span><b class="tabular-nums">{{ number_format((float) $it['km'], 1, ',', ' ') }} km</b> · <b>{{ \App\Services\Limousine\CalculItineraire::duree((int) $it['minutes']) }}</b> au total</span>
                        <span class="text-gray-500">(aller {{ number_format((float) $it['aller_km'], 1, ',', ' ') }} km, {{ \App\Services\Limousine\CalculItineraire::duree((int) $it['aller_minutes']) }} avec {{ $it['arrets'] }} arrêt(s)@if ($it['retour_km'] !== null) · retour {{ number_format((float) $it['retour_km'], 1, ',', ' ') }} km, {{ \App\Services\Limousine\CalculItineraire::duree((int) $it['retour_minutes']) }}@endif — départ et retour à Queen Park compris{{ ! empty($it['estime']) ? ', estimation' : '' }})</span>
                    </div>
                @endif
                @if ($peutModifier)
                    <button type="button" wire:click="modifierTrajet" class="qp-bouton-clair mt-5"><i class="bi bi-pencil"></i> Modifier {{ $parent ? "l'heure" : 'la date, l\'heure' }}, le trajet, le prix…</button>
                @endif
            </x-qp.section>

            {{-- Paiements --}}
            <x-qp.section titre="Paiements" icone="bi-cash-coin">
                @include('livewire.partials.paiements', ['r' => $l])
            </x-qp.section>
        </div>

        <div class="space-y-6">
            {{-- Client --}}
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
                    @if ($l->estExpress())
                        <button type="button" wire:click="completerReservation" class="qp-bouton mt-5 w-full"><i class="bi bi-person-check"></i> Compléter la réservation</button>
                    @else
                        <button type="button" wire:click="modifierClient" class="qp-bouton-clair mt-5 w-full"><i class="bi bi-pencil"></i> Modifier le client</button>
                    @endif
                @endif
                @unless ($parent)
                    <div class="mt-5 border-t border-qp-100 pt-4 text-sm">
                        <p class="text-gray-500">Commandé par</p>
                        @if ($l->apporteur)
                            <p class="font-medium"><i class="bi bi-building text-qp-700"></i> <a href="{{ route('limousine.partenaire', $l->apporteur) }}" wire:navigate class="hover:underline">{{ $l->apporteur->nom }}</a></p>
                            <p class="text-xs text-gray-500">Payé par le {{ $l->paye_par === 'partenaire' ? 'partenaire' : 'passager' }}</p>
                        @else
                            <p class="font-medium">Client direct</p>
                        @endif
                        @if ($peutModifier)
                            <button type="button" wire:click="modifierPartenaire" class="mt-2 text-xs font-semibold text-qp-700 hover:underline"><i class="bi bi-pencil"></i> Changer</button>
                        @endif
                    </div>
                @endunless
            </x-qp.section>

            {{-- Documents et annulation --}}
            <x-qp.section titre="Documents" icone="bi-printer">
                <ul class="space-y-1 text-sm">
                    @if ($l->estExpress())
                    <li class="rounded-lg bg-amber-50 px-2 py-1.5 text-amber-900"><i class="bi bi-lightning-charge-fill"></i> Contrat disponible après avoir complété la réservation.</li>
                    @else
                    <li><a href="{{ route('limousine.contrat', $l) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js('Contrat de la limousine'), url: $el.href })" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-qp-800 hover:bg-qp-50"><i class="bi bi-file-earmark-text"></i> Contrat de location de la limousine</a></li>
                    @endif
                    @if ($l->paiements->isNotEmpty() || $encaisse > 0)
                        <li><a href="{{ route('limousine.recu', $l) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js('Reçu de paiement'), url: $el.href })" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-qp-800 hover:bg-qp-50"><i class="bi bi-receipt"></i> Reçu de paiement</a></li>
                    @endif
                </ul>
                @if ($this->peutAnnuler())
                    <button type="button" wire:click="ouvrirAnnulation" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 bg-surface px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                        <i class="bi bi-x-octagon"></i> Annuler la limousine
                    </button>
                @endif
            </x-qp.section>

            {{-- Historique --}}
            <x-qp.section titre="Historique" icone="bi-clock-history">
                @include('livewire.partials.historique', ['r' => $l])
            </x-qp.section>
        </div>
    </div>

    {{-- Fenêtres --}}
    @if ($edition)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-10" x-data @keydown.escape.window="$wire.fermer()">
            <div class="qp-carte w-full max-w-3xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-edition">
                @if ($edition === 'trajet')
                    <h2 id="titre-edition" class="text-lg font-bold text-qp-900">Modifier la réservation</h2>
                    <form wire:submit="enregistrerTrajet" class="mt-5 space-y-5">
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label for="m-date" class="qp-label">Date</label>
                                @if ($parent)
                                    <p class="rounded-lg bg-gray-50 px-3 py-2.5 text-sm">{{ $l->date_reservation->format('d/m/Y') }} <span class="text-xs text-gray-500">(celle du contrat)</span></p>
                                @else
                                    <input wire:model.live="date_reservation" id="m-date" type="date" required class="qp-champ">
                                    @error('date_reservation') <p class="qp-erreur">{{ $message }}</p> @enderror
                                @endif
                            </div>
                            <div>
                                <label for="m-heure" class="qp-label">Heure de prise en charge (point 1)</label>
                                <input wire:model="heure_debut" id="m-heure" type="time" required class="qp-champ">
                                @error('heure_debut') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="m-prix" class="qp-label">Prix total ({{ config('queenpark.devise') }})</label>
                                <input wire:model="prix_total" id="m-prix" type="number" step="0.001" min="0" required class="qp-champ font-semibold">
                                <p class="mt-1 text-xs text-gray-500">Déjà encaissé : {{ Format::montant($encaisse) }}</p>
                                @error('prix_total') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        @if ($this->coursesDuJour->isNotEmpty())
                            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900"><i class="bi bi-info-circle"></i> Autres courses ce jour-là :
                                {{ $this->coursesDuJour->map(fn ($c) => Format::heure($c->heure_debut).' ('.($c->noms_maries ?: $c->contratSalle?->noms_maries ?: $c->nom_complet).')')->join(', ') }}</p>
                        @endif
                        @include('livewire.limousine.partials.champs-trajet', ['arriveeFixe' => $parent?->salle?->nom, 'prefixeId' => 'm-'])
                        <div class="flex justify-end gap-3">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                            <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrerTrajet">Enregistrer</button>
                        </div>
                    </form>
                @elseif ($edition === 'client')
                    @include('livewire.partials.modal-client-service', ['completion' => $completion])
                @elseif ($edition === 'partenaire')
                    <h2 id="titre-edition" class="text-lg font-bold text-qp-900">Commandé par</h2>
                    <form wire:submit="enregistrerPartenaire" class="mt-5 space-y-4">
                        <div>
                            <label for="p-apporteur" class="qp-label">Partenaire</label>
                            <select wire:model.live="id_apporteur" id="p-apporteur" class="qp-champ">
                                <option value="">Aucun (client direct)</option>
                                @foreach ($this->apporteurs as $a)
                                    <option value="{{ $a->id }}">{{ $a->nom }}</option>
                                @endforeach
                            </select>
                            @error('id_apporteur') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        @if ($id_apporteur !== '')
                            <div>
                                <p class="qp-label">Payé par</p>
                                <div class="flex gap-2">
                                    @foreach (['passager' => 'Le passager', 'partenaire' => 'Le partenaire'] as $cle => $libelle)
                                        <label @class(['inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm font-semibold', 'border-marque-700 bg-marque-50 text-marque-900' => $paye_par === $cle, 'border-gray-200 text-gray-600' => $paye_par !== $cle])>
                                            <input type="radio" wire:model.live="paye_par" value="{{ $cle }}" class="sr-only"> {{ $libelle }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div class="flex justify-end gap-3">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                            <button type="submit" class="qp-bouton" wire:loading.attr="disabled">Enregistrer</button>
                        </div>
                    </form>
                @else
                    @include('livewire.partials.modal-annulation-service', ['r' => $l, 'titreAnnulation' => 'Annuler la limousine', 'resumeAnnulation' => ucfirst(Format::date($l->date_reservation)).' · prise en charge à '.Format::heure($l->heure_debut).'. Le créneau sera libéré.'])
                @endif
            </div>
        </div>
    @endif

    @include('livewire.limousine.partials.carte')
</div>
