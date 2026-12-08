@php
    use App\Models\HistoriqueModification;
    use App\Support\{CouleursSalles, Format};
    $c = $this->contrat;
    $couleur = CouleursSalles::pour($c->salle?->nom);
    $encaisse = (float) $c->avance;
    $pourcentage = (float) $c->prix_total > 0 ? min(100, round($encaisse / (float) $c->prix_total * 100)) : 0;
    $peutModifier = $this->peutModifier();
@endphp
<div>
    <a href="{{ route('salles') }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Planning des salles</a>

    @if (session('succes'))
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            <i class="bi bi-check-circle me-1"></i> {{ session('succes') }}
        </div>
    @endif
    @if (session('erreur'))
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
            <i class="bi bi-exclamation-circle me-1"></i> {{ session('erreur') }}
        </div>
    @endif

    {{-- En-tête --}}
    <header class="mt-4 overflow-hidden rounded-2xl text-white shadow-sm {{ $c->estPreContrat() ? 'bg-slate-800' : 'bg-marque-800' }}">
        <div class="flex flex-wrap items-start justify-between gap-4 p-6">
            <div>
                <p class="text-sm uppercase tracking-widest text-white/70">
                    {{ $c->estPreContrat() ? 'Pré-réservation' : 'Contrat de salle' }} · N° {{ $c->numero ?? $c->id }}
                </p>
                <h1 class="mt-1 text-3xl font-bold">{{ $c->noms_maries ?: $c->nom_complet }}</h1>
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-white/85">
                    <span><i class="bi bi-calendar-heart me-1"></i>{{ ucfirst(Format::date($c->date_reservation)) }}</span>
                    <span><i class="bi bi-clock me-1"></i>{{ Format::heure($c->heure_debut) }} – {{ Format::heure($c->heure_fin) }}</span>
                    <span class="rounded px-2 text-sm font-semibold" style="background: {{ $couleur['fond'] }}; color: {{ $couleur['texte'] }}">{{ $c->salle?->nom ?? 'Salle inconnue' }}</span>
                    @if ($c->nombre_invites)<span><i class="bi bi-people me-1"></i>{{ $c->nombre_invites }} invités</span>@endif
                </div>
            </div>
            <div class="text-right text-sm text-white/70">
                <p>Créé par {{ $c->ajoute_par ?: '—' }}</p>
                <p>le {{ Format::date($c->date_creation, 'd/m/Y à H\hi') }}</p>
                <x-qp.lien-discussion :reservation="$c" />
            </div>
        </div>
        @if ($c->estAnnulee())
            <div class="flex flex-wrap items-center justify-between gap-2 bg-red-600 px-6 py-2 text-sm font-semibold">
                <span><i class="bi bi-x-octagon me-1"></i> {{ $c->estPreContrat() ? 'Pré-réservation annulée' : 'Contrat annulé' }}{{ $c->annule_par ? ' par '.$c->annule_par : '' }}{{ $c->motif_annulation ? ' : '.$c->motif_annulation : '' }}</span>
                @unless ($c->estPreContrat())
                    <span class="flex flex-wrap gap-2">
                        @if (auth()->user()->peutVoir('annulation'))
                            <a href="{{ route('annulations.feuille', $c) }}" target="_blank" class="rounded-lg bg-surface/90 px-3 py-1 text-red-700 hover:bg-surface"><i class="bi bi-printer"></i> Feuille d'annulation</a>
                        @endif
                        @if ($this->peutReprogrammer())
                            <a href="{{ route('annulations.reprogrammer', $c) }}" wire:navigate class="rounded-lg bg-surface/90 px-3 py-1 text-red-700 hover:bg-surface"><i class="bi bi-arrow-repeat"></i> Reprogrammer</a>
                        @endif
                    </span>
                @endunless
            </div>
            @if ($this->servicesGardes->isNotEmpty())
                <p class="bg-sky-100 px-6 py-2 text-sm text-sky-900">
                    <i class="bi bi-info-circle me-1"></i> <b>Services gardés</b> (devenus des contrats séparés) : {{ $this->servicesGardes->map->libelleService()->join(', ') }}.
                    Leur date, lieu et heure se changent sur leur propre page.
                </p>
            @endif
        @elseif ($c->estPreContrat())
            <p class="flex flex-wrap items-center justify-between gap-2 bg-amber-400 px-6 py-2 text-sm font-semibold text-amber-950">
                <span><i class="bi bi-hourglass-split me-1"></i> Date limite de paiement : {{ Format::date($c->date_limite, 'l j F Y') }} — la salle sera libérée ensuite.</span>
                @if ($c->delaiDepasse())
                    <span>Délai dépassé</span>
                @elseif (auth()->user()->peutVoirUne(['pre_reservation', 'salle']) && ! auth()->user()->estPartenaire())
                    <a href="{{ route('pre-reservations.valider', $c) }}" wire:navigate class="rounded-lg bg-surface/70 px-3 py-1 hover:bg-surface"><i class="bi bi-check2-circle"></i> Valider en contrat · date limite · annuler</a>
                @endif
            </p>
        @endif
    </header>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Paiements --}}
            <x-qp.section titre="Paiements" icone="bi-cash-coin">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><p class="text-sm text-gray-500">Prix total</p><p class="text-xl font-bold tabular-nums text-qp-900">{{ Format::montant($c->prix_total) }}</p></div>
                    <div><p class="text-sm text-gray-500">Encaissé</p><p class="text-xl font-bold tabular-nums text-emerald-700">{{ Format::montant($encaisse) }}</p></div>
                    <div><p class="text-sm text-gray-500">Reste</p><p class="text-xl font-bold tabular-nums {{ (float) $c->reste > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ Format::montant($c->reste) }}</p></div>
                </div>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-qp-100" role="progressbar" aria-valuenow="{{ $pourcentage }}" aria-valuemin="0" aria-valuemax="100" aria-label="Part encaissée">
                    <div class="h-full rounded-full bg-marque-700" style="width: {{ $pourcentage }}%"></div>
                </div>

                @if ($this->peutEncaisser())
                    <form wire:submit="encaisser" class="mt-5 flex flex-wrap items-start gap-3 rounded-xl bg-qp-50 p-4">
                        <div class="min-w-48 flex-1">
                            <label for="montant" class="qp-label">Nouveau paiement ({{ config('queenpark.devise') }})</label>
                            <input wire:model="montant" id="montant" type="number" step="0.001" min="0.001" max="{{ (float) $c->reste }}" required class="qp-champ font-semibold" placeholder="Ex. 500">
                            @error('montant') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="qp-bouton mt-7" wire:loading.attr="disabled" wire:target="encaisser"><i class="bi bi-plus-circle"></i> Encaisser</button>
                        <button type="button" wire:click="$set('montant', '{{ (float) $c->reste }}')" class="qp-bouton-clair mt-7">Solder ({{ Format::montant($c->reste) }})</button>
                    </form>
                @endif

                @if ($c->paiements->isNotEmpty())
                    <table class="mt-5 w-full text-sm">
                        <thead><tr class="border-b border-gray-100 text-left text-gray-500"><th class="py-2 font-medium">Date</th><th class="py-2 font-medium">Reçu par</th><th class="py-2 text-right font-medium">Montant</th></tr></thead>
                        <tbody>
                            @foreach ($c->paiements as $p)
                                <tr class="border-b border-gray-50 last:border-0" wire:key="p{{ $p->id }}">
                                    <td class="py-2">{{ Format::date($p->date_paiement, 'd/m/Y H\hi') }}</td>
                                    <td class="py-2 text-gray-600">{{ $p->recu_par ?: '—' }}</td>
                                    <td class="py-2 text-right font-semibold tabular-nums">{{ Format::montant($p->montant) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="mt-4 text-sm text-gray-500">Aucun paiement enregistré.</p>
                @endif
            </x-qp.section>

            {{-- Événement --}}
            <x-qp.section titre="L'événement" icone="bi-stars">
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-500">Type</dt><dd class="font-medium">{{ $c->typeEvenement() ?: '—' }}</dd></div>
                    <div><dt class="text-gray-500">Invités</dt><dd class="font-medium">{{ $c->nombre_invites ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-500">Options</dt>
                        <dd class="mt-1 flex flex-wrap gap-2">
                            @forelse ($c->optionsSalle() as $o)<span class="rounded-full bg-qp-50 px-2.5 py-0.5 text-xs font-semibold text-qp-800">{{ $o }}</span>@empty<span class="text-gray-400">Aucune</span>@endforelse
                        </dd>
                    </div>
                    <div class="sm:col-span-2"><dt class="text-gray-500">Comment le client a connu Queen Park</dt><dd class="font-medium">{{ $c->source_client ?: '—' }}</dd></div>
                </dl>
                @if ($peutModifier)
                    <button type="button" wire:click="modifierEvenement" class="qp-bouton-clair mt-5"><i class="bi bi-pencil"></i> Modifier salle, date, prix…</button>
                @endif
            </x-qp.section>

            {{-- Services liés --}}
            <x-qp.section titre="Services liés" icone="bi-gift">
                @forelse ($c->services as $s)
                    <div class="flex items-center justify-between gap-4 border-b border-gray-100 py-3 last:border-0" wire:key="srv{{ $s->id }}">
                        <div>
                            <a href="{{ $this->lienService($s) }}" wire:navigate class="font-medium text-qp-800 hover:underline {{ $s->estAnnulee() ? 'text-gray-400 line-through' : '' }}">{{ $s->libelleService() }} <i class="bi bi-box-arrow-up-right text-xs"></i></a>
                            <p class="text-sm text-gray-500">{{ Format::date($s->date_reservation, 'd/m/Y') }}@if (substr((string) $s->heure_debut, 0, 5) !== '00:00') · {{ Format::heure($s->heure_debut) }}@if ($s->heure_fin !== $s->heure_debut) – {{ Format::heure($s->heure_fin) }}@endif @endif</p>
                        </div>
                        <div class="ms-auto text-right text-sm">
                            <p class="font-semibold tabular-nums">{{ Format::montant($s->prix_total) }}</p>
                            @if ($s->estAnnulee())<p class="text-xs font-semibold text-red-600">Annulé</p>
                            @elseif ((float) $s->reste > 0)<p class="text-xs text-amber-700">Reste {{ Format::montant($s->reste) }}</p>
                            @else<p class="text-xs text-emerald-700">Payé</p>@endif
                        </div>
                        @if (auth()->user()->peutVoir('annulation') && ! auth()->user()->estPartenaire())
                            @if ($s->estAnnulee())
                                <a href="{{ route('annulations.feuille', $s) }}" target="_blank" class="rounded-lg p-2 text-red-700 hover:bg-red-50" title="Feuille d'annulation" aria-label="Feuille d'annulation"><i class="bi bi-file-earmark-x text-lg"></i></a>
                            @else
                                <button type="button" wire:click="ouvrirAnnulationService({{ $s->id }})" class="rounded-lg p-2 text-red-700 hover:bg-red-50" title="Annuler ce service" aria-label="Annuler ce service"><i class="bi bi-x-octagon text-lg"></i></button>
                            @endif
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Aucun service (limousine, troupe, artiste, photographe) n'est lié à ce contrat.</p>
                @endforelse
                @if ($ajouts = $this->servicesAAjouter())
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($ajouts as $type => [$libelle, $icone, $url])
                            <a href="{{ $url }}" wire:navigate class="qp-bouton-clair py-2"><i class="bi {{ $icone }}"></i> Ajouter {{ $libelle }}</a>
                        @endforeach
                    </div>
                @endif
            </x-qp.section>
        </div>

        <div class="space-y-6">
            {{-- Client --}}
            <x-qp.section titre="Client" icone="bi-person-vcard">
                <dl class="space-y-2.5 text-sm">
                    <div><dt class="text-gray-500">Nom</dt><dd class="font-medium">{{ $c->nom_complet ?: '—' }}</dd></div>
                    @if ($c->cin)<div><dt class="text-gray-500">CIN</dt><dd class="font-medium">{{ $c->cin }}@if ($c->date_delivrance) <span class="text-gray-500">· délivrée le {{ $c->date_delivrance->format('d/m/Y') }}</span>@endif</dd></div>@endif
                    @foreach (['telephone' => 'Téléphone 1', 'telephone2' => 'Téléphone 2', 'telephone3' => 'Téléphone 3'] as $champ => $label)
                        @if ($c->{$champ})<div><dt class="text-gray-500">{{ $label }}</dt><dd class="font-medium"><a href="tel:{{ preg_replace('/[^\d+]/', '', \App\Support\Telephone::decouper($c->{$champ})[0]) }}" class="hover:text-qp-700">{{ $c->{$champ} }}</a></dd></div>@endif
                    @endforeach
                    @if ($c->whatsapp)<div><dt class="text-gray-500">WhatsApp</dt><dd class="font-medium"><i class="bi bi-whatsapp text-emerald-600"></i> {{ $c->whatsapp }}</dd></div>@endif
                    @if ($c->email)<div><dt class="text-gray-500">E-mail</dt><dd class="break-all font-medium">{{ $c->email }}
                        @can('email')<a href="{{ route('emails', ['contrat' => $c->id]) }}" wire:navigate class="ms-1 whitespace-nowrap font-semibold text-qp-700 hover:underline"><i class="bi bi-envelope"></i> Écrire</a>@endcan</dd></div>@endif
                    @if ($c->adresse || $c->wilaya)<div><dt class="text-gray-500">Adresse</dt><dd class="font-medium">{{ collect([$c->adresse, $c->wilaya])->filter()->join(', ') }}</dd></div>@endif
                </dl>
                @if ($peutModifier)
                    <button type="button" wire:click="modifierClient" class="qp-bouton-clair mt-5 w-full"><i class="bi bi-pencil"></i> Modifier le client</button>
                @endif
            </x-qp.section>

            {{-- Jour J : équipe, entrées, évaluation & décharge, espace client --}}
            @unless ($c->estPreContrat())
                <livewire:salles.jour-j :contrat-id="$c->id" :key="'jour-j-'.$c->id" />
            @endunless

            {{-- Documents et actions --}}
            <x-qp.section titre="Documents & actions" icone="bi-file-earmark-text">
                @php $avanceMin = (float) config('queenpark.salles.avance_min_contrat'); @endphp
                @if (round((float) $c->avance, 3) >= $avanceMin)
                    <a href="{{ route('contrats.location', ['reservation' => $c, 'imprimer' => 1]) }}" target="_blank" class="qp-bouton w-full justify-center">
                        <i class="bi bi-printer"></i> Imprimer le contrat de location</a>
                    <a href="{{ route('contrats.location', $c) }}" target="_blank" class="mt-1 block text-center text-xs font-semibold text-qp-700 hover:underline">Voir avant d'imprimer</a>
                @else
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900"><i class="bi bi-hourglass-split"></i>
                        Le contrat de location s'imprime à partir de {{ number_format($avanceMin, 0, ',', ' ') }} TND d'avance.</p>
                @endif
                @if ($this->peutAnnuler())
                    <button type="button" wire:click="ouvrirAnnulation" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 bg-surface px-4 py-2.5 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                        <i class="bi bi-x-octagon"></i> Annuler le contrat
                    </button>
                @endif
            </x-qp.section>

            {{-- Historique --}}
            <x-qp.section titre="Historique" icone="bi-clock-history">
                <ol class="space-y-4 text-sm">
                    @forelse ($c->historique as $h)
                        <li wire:key="h{{ $h->id }}" class="border-l-2 border-qp-200 pl-3">
                            <p class="font-medium text-gray-900">{{ HistoriqueModification::texte($h->action) }}</p>
                            <p class="text-xs text-gray-500">{{ $h->modifie_par ?: '—' }} · {{ Format::date($h->date_modification, 'd/m/Y H\hi') }}</p>
                            @if ($h->details_ancien || $h->details_nouveau)
                                <div @class(['mt-1.5 grid gap-2 text-xs', 'grid-cols-2' => $h->details_ancien && $h->details_nouveau])>
                                    @if ($h->details_ancien)<p class="whitespace-pre-line rounded bg-red-50 p-2 text-red-800">{{ HistoriqueModification::texte($h->details_ancien) }}</p>@endif
                                    @if ($h->details_nouveau)<p class="whitespace-pre-line rounded bg-emerald-50 p-2 text-emerald-800">{{ HistoriqueModification::texte($h->details_nouveau) }}</p>@endif
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="text-gray-500">Aucune modification.</li>
                    @endforelse
                </ol>
            </x-qp.section>
        </div>
    </div>

    {{-- Fenêtres de modification --}}
    @if ($edition)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-10" x-data @keydown.escape.window="$wire.fermer()">
            <div class="qp-carte w-full max-w-2xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-edition">
                @if ($edition === 'client')
                    <h2 id="titre-edition" class="text-lg font-bold text-qp-900">Modifier le client</h2>
                    <form wire:submit="enregistrerClient" class="mt-5 grid gap-4 sm:grid-cols-2">
                        @foreach (['nom_client' => 'Nom', 'prenom_client' => 'Prénom', 'cin' => 'CIN'] as $champ => $label)
                            <div>
                                <label for="cl-{{ $champ }}" class="qp-label">{{ $label }}</label>
                                <input wire:model="client.{{ $champ }}" id="cl-{{ $champ }}" type="text" class="qp-champ">
                                @error('client.'.$champ) <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                        <div>
                            <label for="cl-date" class="qp-label">CIN délivrée le</label>
                            <input wire:model="client.date_delivrance" id="cl-date" type="date" class="qp-champ">
                            @error('client.date_delivrance') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="cl-adresse" class="qp-label">Adresse</label>
                            <input wire:model="client.adresse" id="cl-adresse" type="text" class="qp-champ">
                        </div>
                        <div>
                            <label for="cl-wilaya" class="qp-label">Wilaya</label>
                            <select wire:model="client.wilaya" id="cl-wilaya" class="qp-champ">
                                <option value="">—</option>
                                @foreach (config('queenpark.wilayas') as $w)<option>{{ $w }}</option>@endforeach
                            </select>
                        </div>
                        <x-qp.telephone :index="1" label="Téléphone 1" :obligatoire="true" />
                        <x-qp.telephone :index="2" label="Téléphone 2" exemple="La mère" />
                        <x-qp.telephone :index="3" label="Téléphone 3" exemple="Le père" />
                        <x-qp.whatsapp />
                        <x-qp.email modele="client.email" />
                        <div class="flex justify-end gap-3 sm:col-span-2">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                            <button type="submit" class="qp-bouton" wire:loading.attr="disabled">Enregistrer</button>
                        </div>
                    </form>
                @elseif ($edition === 'annulation' || $edition === 'annulation_service')
                    @php
                        $srv = $edition === 'annulation_service' ? $this->serviceEnCours : null;
                        $actifs = $c->services->reject->estAnnulee();
                    @endphp
                    <h2 id="titre-edition" class="text-lg font-bold text-red-700"><i class="bi bi-x-octagon"></i> {{ $srv ? 'Annuler le service' : 'Annuler le contrat' }}</h2>
                    <form wire:submit="{{ $srv ? 'annulerService' : 'annulerContrat' }}" class="mt-5 space-y-4"
                          wire:confirm="{{ $srv ? "Confirmer l'annulation définitive de ce service ?" : "Confirmer l'annulation définitive de ce contrat ?" }}">
                        <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            @if ($srv)
                                <b>{{ $srv->libelleService() }}</b> du <b>{{ Format::date($srv->date_reservation, 'd/m/Y') }}</b> sera annulé(e). La salle reste réservée.<br>
                                Montant déjà versé : <b>{{ Format::montant($srv->avance) }}</b> (non remboursable).
                            @else
                                La salle <b>{{ $c->salle?->nom }}</b> du <b>{{ Format::date($c->date_reservation, 'd/m/Y') }}</b> sera annulée et libérée.<br>
                                Montant déjà versé : <b>{{ Format::montant($c->avance) }}</b> (non remboursable).
                            @endif
                        </p>

                        @if (! $srv && $actifs->isNotEmpty())
                            <fieldset>
                                <legend class="qp-label">Services liés à cette salle</legend>
                                <p class="mb-2 text-xs text-gray-500">Coché = annulé avec la salle. Décoché = <b>gardé</b> : il devient un contrat séparé (date, lieu et heure à changer ensuite).</p>
                                <div class="divide-y divide-gray-100 rounded-lg border border-gray-200">
                                    @foreach ($actifs as $s)
                                        <label class="flex cursor-pointer items-center gap-3 px-3 py-2 text-sm" wire:key="sa{{ $s->id }}">
                                            <input type="checkbox" wire:model="services_annules" value="{{ $s->id }}" class="size-4 accent-red-700">
                                            <span class="flex-1 font-medium">{{ $s->libelleService() }}</span>
                                            <span class="text-xs text-gray-500">versé {{ Format::montant($s->avance) }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif

                        <div>
                            <label for="motif_choix" class="qp-label">Motif de l'annulation <span class="text-red-600">*</span> <span class="font-normal text-gray-500">/ سبب الإلغاء</span></label>
                            <select wire:model.live="motif_choix" id="motif_choix" required class="qp-champ">
                                <option value="">— Choisir un motif / اختر السبب —</option>
                                @foreach (\App\Services\Annulations\AnnulationService::motifs($srv?->type_service ?? 'salle') as $mo)<option>{{ $mo }}</option>@endforeach
                                <option value="autre">Autre — أخرى</option>
                            </select>
                            @error('motif_choix') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="motif_details" class="qp-label">{{ $motif_choix === 'autre' ? 'Motif' : 'Détails (facultatif)' }} @if ($motif_choix === 'autre')<span class="text-red-600">*</span>@endif</label>
                            <textarea wire:model="motif_details" id="motif_details" rows="2" maxlength="400" class="qp-champ" @if ($motif_choix === 'autre') required @endif
                                      placeholder="{{ $motif_choix === 'autre' ? 'Écrivez le motif / اكتب السبب' : 'Détails / تفاصيل' }}"></textarea>
                            @error('motif_details') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <p class="text-xs text-gray-500"><i class="bi bi-printer"></i> Ensuite, la feuille d'annulation s'ouvre pour être imprimée et signée par le client.</p>

                        <div class="flex justify-end gap-3">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Retour</button>
                            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-red-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-60" wire:loading.attr="disabled">
                                <i class="bi bi-x-octagon"></i> {{ $srv ? 'Annuler le service' : 'Annuler le contrat' }}
                            </button>
                        </div>
                    </form>
                @else
                    <h2 id="titre-edition" class="text-lg font-bold text-qp-900">Modifier l'événement</h2>
                    <form wire:submit="enregistrerEvenement" class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="ev-salle" class="qp-label">Salle</label>
                            <select wire:model="evenement.service_id" id="ev-salle" class="qp-champ">
                                @foreach ($this->salles as $s)<option value="{{ $s->id }}">{{ $s->nom }}{{ $s->active ? '' : ' (fermée)' }}</option>@endforeach
                            </select>
                            @error('evenement.service_id') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="ev-date" class="qp-label">Date</label>
                            <input wire:model="evenement.date_reservation" id="ev-date" type="date" class="qp-champ">
                            @error('evenement.date_reservation') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="ev-debut" class="qp-label">Début</label>
                                <input wire:model="evenement.heure_debut" id="ev-debut" type="time" class="qp-champ">
                            </div>
                            <div>
                                <label for="ev-fin" class="qp-label">Fin</label>
                                <input wire:model="evenement.heure_fin" id="ev-fin" type="time" class="qp-champ">
                            </div>
                            @error('evenement.heure_fin') <p class="qp-erreur col-span-2">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="ev-type" class="qp-label">Type d'événement</label>
                            <select wire:model="evenement.type_evenement" id="ev-type" class="qp-champ">
                                @foreach (collect(config('queenpark.types_evenement'))->push($evenement['type_evenement'] ?? '')->filter()->unique() as $t)<option>{{ $t }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ev-invites" class="qp-label">Invités</label>
                            <input wire:model="evenement.nombre_invites" id="ev-invites" type="number" min="1" max="{{ config('queenpark.salles.invites_max') }}" class="qp-champ">
                            @error('evenement.nombre_invites') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="ev-maries" class="qp-label">Noms des mariés</label>
                            <input wire:model="evenement.noms_maries" id="ev-maries" type="text" class="qp-champ">
                            @error('evenement.noms_maries') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <fieldset class="sm:col-span-2">
                            <legend class="qp-label">Options</legend>
                            <div class="flex flex-wrap gap-3">
                                @foreach (collect(config('queenpark.options_salle'))->merge($evenement['options'] ?? [])->unique() as $o)
                                    <label class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm has-checked:border-marque-600 has-checked:bg-qp-50">
                                        <input type="checkbox" wire:model="evenement.options" value="{{ $o }}" class="size-4 accent-marque-800"> {{ $o }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div>
                            <label for="ev-prix" class="qp-label">Prix total ({{ config('queenpark.devise') }})</label>
                            <input wire:model="evenement.prix_total" id="ev-prix" type="number" step="0.001" min="0" class="qp-champ font-semibold">
                            <p class="mt-1 text-xs text-gray-500">Déjà encaissé : {{ Format::montant($encaisse) }}</p>
                            @error('evenement.prix_total') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="ev-source" class="qp-label">Source</label>
                            <select wire:model="evenement.source_client" id="ev-source" class="qp-champ">
                                <option value="">—</option>
                                @foreach (collect(config('queenpark.sources_client'))->push($evenement['source_client'] ?? '')->filter()->unique() as $s)<option>{{ $s }}</option>@endforeach
                            </select>
                        </div>
                        @if ($c->services->isNotEmpty())
                            <p class="rounded-lg bg-qp-50 p-3 text-xs text-qp-800 sm:col-span-2"><i class="bi bi-info-circle"></i> La date et les noms des mariés seront aussi changés sur les services liés.</p>
                        @endif
                        <div class="flex justify-end gap-3 sm:col-span-2">
                            <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                            <button type="submit" class="qp-bouton" wire:loading.attr="disabled">Enregistrer</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
