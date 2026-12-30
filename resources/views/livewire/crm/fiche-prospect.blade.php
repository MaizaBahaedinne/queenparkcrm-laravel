@php
    use App\Support\Format;
    $p = $prospect;
    $statuts = config('queenpark.crm.statuts');
    $typesEchange = config('queenpark.crm.echanges');
    $s = $p->infosStatut();
    $etapes = array_keys($statuts);
    $rang = array_search($p->statut, $etapes, true);
@endphp
<div>
    <a href="{{ route('crm.prospects') }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Prospects</a>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="qp-titre">{{ $p->nomComplet() }}</h1>
            <p class="text-sm text-gray-500">Ajouté le {{ $p->created_at?->format('d/m/Y') }}@if ($p->cree_par) par {{ $p->cree_par }}@endif</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <span class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-semibold {{ $s['classes'] }}"><i class="bi {{ $s['icone'] }}"></i> {{ $s['label'] }}</span>
            <button type="button" wire:click="modifier" class="qp-bouton-clair"><i class="bi bi-pencil"></i> Modifier</button>
        </div>
    </div>

    @if (session('succes'))
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    {{-- Parcours : un clic change le statut --}}
    <div class="qp-carte relative z-10 mt-5 p-4">
        <p class="mb-3 text-xs font-semibold tracking-wide text-gray-500 uppercase">Parcours</p>
        <div class="flex flex-wrap gap-2">
            @foreach ($statuts as $cle => $st)
                @php $fait = $cle !== 'perdu' && $p->statut !== 'perdu' && $rang !== false && array_search($cle, $etapes, true) <= $rang; @endphp
                <button type="button" wire:click="statut('{{ $cle }}')" @disabled($p->statut === $cle) @class([
                    'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-semibold transition',
                    $st['classes'].' border-transparent ring-2 ring-offset-1 ring-marque-600' => $p->statut === $cle,
                    $st['classes'].' border-transparent opacity-80 hover:opacity-100' => $p->statut !== $cle && $fait,
                    'border-gray-200 bg-surface text-gray-500 hover:bg-gray-50' => $p->statut !== $cle && ! $fait,
                ])>
                    <i class="bi {{ $st['icone'] }}"></i> {{ $st['label'] }}
                    @if ($cle === 'contacte' && $p->contact_resultat && $fait)
                        <span @class(['rounded-full px-2 py-0.5 text-xs', 'bg-emerald-600 text-white' => $p->contact_resultat === 'repondu', 'bg-red-600 text-white' => $p->contact_resultat !== 'repondu'])>{{ config('queenpark.crm.resultats_contact.'.$p->contact_resultat) }}</span>
                    @endif
                </button>
            @endforeach
        </div>
        {{-- Détail de chaque étape franchie --}}
        @php
            $crm = config('queenpark.crm');
            $details = array_filter([
                $p->date_visite ? ['bi-geo-alt', 'Visite', ucfirst(Format::date($p->date_visite)).' à '.$p->date_visite->format('H:i')] : null,
                $p->devis_canal ? ['bi-file-earmark-text', 'Devis envoyé', ($crm['canaux_devis'][$p->devis_canal] ?? $p->devis_canal).($p->devis_envoye_le ? ' le '.$p->devis_envoye_le->format('d/m/Y') : '').' · '.$p->devis_detail] : null,
                $p->statut === 'perdu' && $p->motif_perte ? ['bi-x-circle', 'Raison', $p->motif_perte] : null,
            ]);
        @endphp
        @if ($details)
            <dl class="mt-4 grid gap-2 border-t border-gray-100 pt-3 text-sm sm:grid-cols-2">
                @foreach ($details as [$ico, $lib, $val])
                    <div class="flex gap-2"><dt class="shrink-0 text-gray-500"><i class="bi {{ $ico }}"></i> {{ $lib }} :</dt><dd class="font-medium whitespace-pre-line text-gray-800">{{ $val }}</dd></div>
                @endforeach
            </dl>
        @endif

        {{-- Agent en charge : désigné par la direction --}}
        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3 text-sm">
            <span class="text-gray-500"><i class="bi bi-person-check"></i> Agent en charge :</span>
            @if ($this->peutDesigner)
                {{-- Choix de l'agent : avatar et nom --}}
                <div class="relative" x-data="{ ouvert: false }" x-on:click.outside="ouvert = false" x-on:keydown.escape="ouvert = false">
                    <button type="button" x-on:click="ouvert = ! ouvert" class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-surface py-1 ps-1 pe-3 font-semibold text-gray-800 hover:bg-gray-50" aria-haspopup="listbox" :aria-expanded="ouvert">
                        @if ($agentEnCharge)
                            @include('livewire.crm.partials.avatar-agent', ['a' => $agentEnCharge])
                            {{ $agentEnCharge->nom }}
                        @else
                            <span class="inline-flex size-7 items-center justify-center rounded-full bg-gray-100 text-gray-400"><i class="bi bi-person"></i></span>
                            <span class="font-normal text-gray-500">Choisir l'agent</span>
                        @endif
                        <i class="bi bi-chevron-down text-xs text-gray-400"></i>
                    </button>
                    <ul x-show="ouvert" x-cloak x-transition class="absolute z-20 mt-1 max-h-72 w-64 overflow-y-auto rounded-xl border border-gray-100 bg-surface p-1 shadow-lg" role="listbox" aria-label="Agent en charge">
                        @foreach ($this->agents as $a)
                            <li wire:key="agent-{{ $a->id }}">
                                <button type="button" role="option" aria-selected="{{ (int) $agent === $a->id ? 'true' : 'false' }}" x-on:click="ouvert = false; $wire.set('agent', '{{ $a->id }}')"
                                    @class(['flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-left hover:bg-qp-50', 'bg-qp-50 font-semibold' => (int) $agent === $a->id])>
                                    @include('livewire.crm.partials.avatar-agent', ['a' => $a]) {{ $a->nom }}
                                </button>
                            </li>
                        @endforeach
                        @if ($agentEnCharge)
                            <li class="mt-1 border-t border-gray-100 pt-1">
                                <button type="button" x-on:click="ouvert = false; $wire.set('agent', '')" class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-left text-gray-500 hover:bg-gray-50"><i class="bi bi-x-circle"></i> Retirer l'agent</button>
                            </li>
                        @endif
                    </ul>
                </div>
            @elseif ($agentEnCharge)
                <span class="inline-flex items-center gap-2 font-semibold text-gray-800">@include('livewire.crm.partials.avatar-agent', ['a' => $agentEnCharge]) {{ $agentEnCharge->nom }}</span>
            @else
                <b class="text-gray-500">Non désigné</b>
            @endif
            @error('agent') <p class="qp-erreur w-full">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-3">
        <div class="space-y-5">
            {{-- Informations --}}
            <section class="qp-carte p-5">
                <h2 class="mb-3 font-semibold text-qp-900"><i class="bi bi-person-vcard"></i> Contact & projet</h2>
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                    <dt class="text-gray-500">Téléphone</dt>
                    <dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $p->telephone) }}" class="font-semibold text-qp-800 hover:underline">{{ $p->telephone }}</a>@if ($p->telephone2)<br><a href="tel:{{ preg_replace('/[^\d+]/', '', $p->telephone2) }}" class="text-qp-800 hover:underline">{{ $p->telephone2 }}</a>@endif</dd>
                    @if ($p->email)
                        <dt class="text-gray-500">E-mail</dt>
                        <dd class="break-all">{{ $p->email }}
                            @can('email')<a href="{{ route('emails', ['prospect' => $p->id]) }}" wire:navigate class="ms-1 whitespace-nowrap font-semibold text-qp-700 hover:underline"><i class="bi bi-envelope"></i> Écrire</a>@endcan</dd>
                    @endif
                    <dt class="text-gray-500">Source</dt><dd>{{ $p->source ?: '—' }}</dd>
                    <dt class="text-gray-500">Wilaya</dt><dd>{{ $p->wilaya ?: '—' }}</dd>
                    <dt class="text-gray-500">Événement</dt><dd>{{ $p->type_evenement ?: '—' }}</dd>
                    <dt class="text-gray-500">Date souhaitée</dt><dd>{{ $p->date_souhaitee ? ucfirst(Format::date($p->date_souhaitee)) : '—' }}</dd>
                    <dt class="text-gray-500">Salle</dt><dd>{{ $p->salle?->nom ?: '—' }}</dd>
                    <dt class="text-gray-500">Invités</dt><dd>{{ $p->nombre_invites ?: '—' }}</dd>
                    <dt class="text-gray-500">Budget</dt><dd>{{ $p->budget ? Format::montant($p->budget) : '—' }}</dd>
                    <dt class="text-gray-500">Relance</dt>
                    <dd>@if ($p->date_relance && $p->estOuvert())<span @class(['font-semibold', 'text-red-600' => $p->date_relance->lte(today())])><i class="bi bi-alarm"></i> {{ $p->date_relance->format('d/m/Y') }}</span>@else — @endif</dd>
                </dl>
                @if ($p->notes)
                    <p class="mt-3 whitespace-pre-line rounded-lg bg-gray-50 p-3 text-sm text-gray-700">{{ $p->notes }}</p>
                @endif
            </section>

            {{-- Pré-réservation (devis) --}}
            <section class="qp-carte p-5">
                <h2 class="mb-3 font-semibold text-qp-900"><i class="bi bi-file-earmark-text"></i> Pré-réservation (devis)</h2>
                @if ($reservation)
                    <a href="{{ route('contrats.fiche', $reservation) }}" wire:navigate class="block rounded-lg border border-qp-100 p-3 hover:bg-qp-50">
                        <p class="font-semibold text-qp-800">Salle N° {{ $reservation->numero ?: $reservation->id }} · {{ $reservation->date_reservation?->format('d/m/Y') }}</p>
                        <p class="text-sm text-gray-600">
                            @if ($reservation->estAnnulee()) <span class="text-red-600">Annulée</span>
                            @elseif ($reservation->estPreContrat()) Pré-réservation · limite {{ $reservation->date_limite?->format('d/m/Y') }}
                            @else <span class="font-semibold text-emerald-700">Contrat signé</span> @endif
                            · {{ Format::montant($reservation->prix_total) }}
                        </p>
                    </a>
                @elseif ($p->estOuvert())
                    @if (auth()->user()->can('gerer') && auth()->user()->can('salle'))
                        <a href="{{ $this->lienDevis() }}" wire:navigate class="qp-bouton w-full justify-center"><i class="bi bi-file-earmark-plus"></i> Créer la pré-réservation (devis)</a>
                        <p class="mt-2 text-xs text-gray-500">Le formulaire est rempli avec ce prospect ; il reste à choisir l'horaire, la salle et le prix.</p>
                    @else
                        <p class="text-sm text-gray-500">Pas encore de pré-réservation. (Créer une pré-réservation demande l'accès aux salles.)</p>
                    @endif
                @else
                    <p class="text-sm text-gray-500">Aucune.</p>
                @endif
            </section>

            {{-- Même numéro de téléphone : client, pré-réservations, réservations, autres prospects --}}
            @php $dossier = $this->dossier; $libService = ['salle' => 'Salle', 'limousine' => 'Limousine', 'troupe' => 'Troupe', 'photographe' => 'Photographe', 'prestation' => 'Artiste']; @endphp
            <section class="qp-carte p-5" aria-labelledby="titre-dossier">
                <h2 id="titre-dossier" class="mb-1 font-semibold text-qp-900"><i class="bi bi-telephone-inbound"></i> Ce numéro chez Queen Park</h2>
                @if (! $dossier['numeros'])
                    <p class="text-sm text-gray-500">Numéro non reconnu (8 chiffres attendus) : rien à rapprocher.</p>
                @else
                    <p class="mb-3 text-xs text-gray-500">{{ implode(' · ', array_map(fn ($n) => trim(chunk_split($n, 2, ' ')), $dossier['numeros'])) }}</p>

                    {{-- Client (contrats signés) --}}
                    @if ($c = $dossier['client'])
                        <a href="{{ route('crm.clients', ['q' => $dossier['numeros'][0]]) }}" wire:navigate class="block rounded-lg border border-emerald-200 bg-emerald-50 p-3 hover:bg-emerald-100">
                            <p class="font-semibold text-emerald-900"><i class="bi bi-person-check-fill"></i> Déjà client : {{ $c->nom }}</p>
                            <p class="text-sm text-emerald-800">{{ $c->nb }} contrat{{ $c->nb > 1 ? 's' : '' }}@if ($c->ca > 0) · {{ Format::montant($c->ca) }}@endif @if ($c->reste > 0) · reste {{ Format::montant($c->reste) }}@endif</p>
                        </a>
                    @else
                        <p class="rounded-lg bg-gray-50 p-3 text-sm text-gray-600"><i class="bi bi-person"></i> Pas encore client.</p>
                    @endif

                    @foreach (['pre' => 'Pré-réservations', 'reservations' => 'Réservations'] as $cle => $titreListe)
                        @if ($dossier[$cle]->isNotEmpty())
                            <p class="mt-4 mb-1 text-xs font-semibold tracking-wide text-gray-500 uppercase">{{ $titreListe }} ({{ $dossier[$cle]->count() }})</p>
                            <ul class="divide-y divide-gray-100">
                                @foreach ($dossier[$cle] as $r)
                                    <li wire:key="dossier-{{ $r->id }}">
                                        <a href="{{ $this->lienReservation($r) }}" wire:navigate class="flex items-center justify-between gap-2 py-2 text-sm hover:text-qp-700">
                                            <span class="min-w-0">
                                                <b>{{ $libService[$r->type_service] ?? ucfirst($r->type_service) }} N° {{ $r->numero ?: $r->id }}</b>
                                                · {{ $r->date_reservation?->format('d/m/Y') }}@if ($r->salle) · {{ $r->salle->nom }}@endif
                                                @if ((int) $p->id_reservation === $r->id)<span class="ms-1 rounded-full bg-qp-100 px-2 py-0.5 text-xs font-semibold text-qp-800">reliée</span>@endif
                                            </span>
                                            @if ($r->estAnnulee())<span class="shrink-0 text-xs font-semibold text-red-600">Annulée</span>
                                            @else<span class="shrink-0 text-xs text-gray-500 tabular-nums">{{ Format::montant($r->prix_total) }}</span>@endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endforeach

                    @if ($dossier['prospects']->isNotEmpty())
                        <p class="mt-4 mb-1 text-xs font-semibold tracking-wide text-gray-500 uppercase">Autres demandes de ce numéro ({{ $dossier['prospects']->count() }})</p>
                        <ul class="divide-y divide-gray-100">
                            @foreach ($dossier['prospects'] as $autre)
                                @php $sa = $autre->infosStatut(); @endphp
                                <li wire:key="autre-{{ $autre->id }}">
                                    <a href="{{ route('crm.prospects.fiche', $autre) }}" wire:navigate class="flex items-center justify-between gap-2 py-2 text-sm hover:text-qp-700">
                                        <span>{{ $autre->nomComplet() }} · {{ $autre->created_at?->format('d/m/Y') }}</span>
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold {{ $sa['classes'] }}">{{ $sa['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </section>
        </div>

        {{-- Échanges --}}
        <section class="qp-carte p-5 xl:col-span-2">
            <h2 class="mb-3 font-semibold text-qp-900"><i class="bi bi-chat-left-dots"></i> Échanges</h2>
            @if ($p->estOuvert())
                <form wire:submit="ajouterEchange" class="mb-5 space-y-3 rounded-xl bg-qp-50/60 p-4">
                    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Type d'échange">
                        @foreach (['appel', 'whatsapp', 'visite', 'note'] as $t)
                            <label @class(['inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1 text-sm font-semibold',
                                'border-marque-800 bg-marque-800 text-white' => $typeEchange === $t, 'border-gray-200 bg-surface text-gray-700' => $typeEchange !== $t])>
                                <input type="radio" wire:model.live="typeEchange" value="{{ $t }}" class="sr-only"><i class="bi {{ $typesEchange[$t]['icone'] }}"></i> {{ $typesEchange[$t]['label'] }}
                            </label>
                        @endforeach
                    </div>
                    <div>
                        <label for="texte-echange" class="sr-only">Compte rendu</label>
                        <textarea id="texte-echange" wire:model="texteEchange" rows="2" maxlength="2000" class="qp-champ" placeholder="Ce qui a été dit, ce qu'il attend…"></textarea>
                        @error('texteEchange') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <label for="relance" class="qp-label">Prochaine relance</label>
                            <input id="relance" type="date" wire:model="relance" min="{{ today()->toDateString() }}" class="qp-champ w-auto">
                            @error('relance') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="qp-bouton" wire:loading.attr="disabled"><i class="bi bi-plus-lg"></i> Noter l'échange</button>
                    </div>
                </form>
            @endif

            <ol class="relative space-y-4 border-l-2 border-qp-100 ps-5">
                @forelse ($echanges as $e)
                    @php $te = $typesEchange[$e->type] ?? $typesEchange['note']; @endphp
                    <li wire:key="e-{{ $e->id }}" class="relative">
                        <span class="absolute -left-[31px] flex size-6 items-center justify-center rounded-full bg-surface text-xs text-qp-700 ring-2 ring-qp-100"><i class="bi {{ $te['icone'] }}"></i></span>
                        <p class="text-xs text-gray-500"><b class="text-gray-700">{{ $te['label'] }}</b> · {{ $e->created_at?->format('d/m/Y H:i') }}@if ($e->par) · {{ $e->par }}@endif</p>
                        <p @class(['mt-0.5 whitespace-pre-line text-sm', 'text-gray-500 italic' => $e->type === 'statut', 'text-gray-800' => $e->type !== 'statut'])>{{ $e->texte }}</p>
                    </li>
                @empty
                    <li class="text-sm text-gray-500">Aucun échange.</li>
                @endforelse
            </ol>
        </section>
    </div>

    {{-- Estimation des coûts --}}
    @php
        $c = $this->calcul;
        $ch = $this->choixEstimation;
        $peutModifier = auth()->user()->can('gerer');
        $groupes = ['salle' => 'Salle', 'animation' => 'Animation', 'services' => 'Services', 'autres' => 'Autres', 'remise' => 'Remise'];
    @endphp
    <section class="qp-carte mt-5 p-5" id="estimation">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="font-semibold text-qp-900"><i class="bi bi-calculator"></i> Estimation des coûts</h2>
                <p class="text-xs text-gray-500">Calculée avec les tarifs : grille tarifaire des salles, troupe, artistes, packs photo. La limousine et les autres lignes se saisissent à la main.</p>
            </div>
            @if ($peutModifier)
                <button type="button" wire:click="recalculerEstimation" wire:confirm="Repartir de la demande du client ? Vos changements non enregistrés seront perdus." class="qp-bouton-clair px-3 py-1.5 text-sm"><i class="bi bi-arrow-counterclockwise"></i> Repartir de la demande</button>
            @endif
        </div>

        <div class="grid gap-6 xl:grid-cols-[3fr_2fr]">
            {{-- Choix --}}
            <fieldset @disabled(! $peutModifier) class="space-y-5">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="est-salle" class="qp-label">Salle</label>
                        <select id="est-salle" wire:model.live="estimation.salle" class="qp-champ">
                            <option value="">— Choisir —</option>
                            @foreach ($this->salles as $sa)<option value="{{ $sa->id }}">{{ $sa->nom }}</option>@endforeach
                        </select>
                        @error('estimation.salle') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="est-date" class="qp-label">Date</label>
                        <input id="est-date" type="date" wire:model.live.blur="estimation.date" class="qp-champ">
                        @if ($c['saison'])
                            <p class="mt-1"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ \App\Services\Tarifs\GrilleTarifaire::classes($c['saison']->couleur) }}">{{ $c['saison']->nom }}</span></p>
                        @elseif ($estimation['date'] !== '')
                            <p class="mt-1 text-xs text-amber-700"><i class="bi bi-exclamation-triangle"></i> Date hors saison dans la grille tarifaire.</p>
                        @endif
                        @error('estimation.date') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <p class="qp-label">Formules</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($ch['formules'] as $f)
                            <label wire:key="est-f-{{ $f->id }}" class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 px-3 py-1.5 text-sm has-checked:border-marque-700 has-checked:bg-marque-50">
                                <input type="checkbox" wire:model.live="estimation.formules" value="{{ $f->id }}" class="rounded text-marque-700">
                                <span><b>{{ $f->nom }}</b> <span class="text-xs text-gray-500">{{ Format::heure($f->heure_debut) }} → {{ Format::heure($f->heure_fin) }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <p class="qp-label">Options de la salle</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($ch['options'] as $o)
                            <label wire:key="est-o-{{ $loop->index }}" class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 px-3 py-1.5 text-sm has-checked:border-marque-700 has-checked:bg-marque-50">
                                <input type="checkbox" wire:model.live="estimation.options" value="{{ $o }}" class="rounded text-marque-700"> {{ $o }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="est-musiciens" class="qp-label">Troupe</label>
                        <select id="est-musiciens" wire:model.live="estimation.musiciens" class="qp-champ">
                            <option value="">Sans troupe</option>
                            @foreach ($ch['musiciens'] as $t)<option value="{{ $t->nombre }}">{{ $t->nombre }} musiciens · {{ Format::montant($t->prix) }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="est-pack" class="qp-label">Photographe</label>
                        <select id="est-pack" wire:model.live="estimation.pack" class="qp-champ">
                            <option value="">Sans photographe</option>
                            @foreach ($ch['packs'] as $pk)<option value="{{ $pk->id }}">{{ $pk->nom }} · {{ Format::montant($pk->prix) }}</option>@endforeach
                        </select>
                    </div>
                </div>

                {{-- Chanteurs de la troupe (si une troupe est choisie) et artistes : choisis sur leur photo, par ordre alphabétique --}}
                @php
                    $nomAffiche = fn (string $n) => $n === mb_strtolower($n) ? mb_convert_case($n, MB_CASE_TITLE) : $n;
                    $vignettes = array_filter([
                        $estimation['musiciens'] !== '' && $ch['chanteurs']->isNotEmpty() ? ['chanteurs', 'Chanteurs de la troupe', 'bi-music-note-beamed', $ch['chanteurs'], 'chanteur'] : null,
                        $ch['artistes']->isNotEmpty() ? ['artistes', 'Artistes', 'bi-mic', $ch['artistes'], 'artiste'] : null,
                    ]);
                @endphp
                @foreach ($vignettes as [$cle, $titre, $icone, $liste, $dossier])
                    <div wire:key="est-vignettes-{{ $cle }}">
                        <div class="flex items-baseline justify-between gap-2">
                            <p class="qp-label"><i class="bi {{ $icone }}"></i> {{ $titre }}</p>
                            <p class="text-xs text-gray-500">{{ count($estimation[$cle]) ? count($estimation[$cle]).' choisi'.(count($estimation[$cle]) > 1 ? 's' : '') : 'Aucun choisi' }}</p>
                        </div>
                        <div class="grid max-h-[22rem] grid-cols-[repeat(auto-fill,minmax(6.5rem,1fr))] gap-2 overflow-y-auto rounded-lg border border-gray-200 bg-gray-50/60 p-2">
                            @foreach ($liste as $x)
                                @php $photo = \App\Services\Tarifs\PhotoArtiste::url($x->photo); $nom = $nomAffiche((string) $x->nom); @endphp
                                <label wire:key="est-{{ $cle }}-{{ $x->id }}" title="{{ $nom }}"
                                    class="group relative cursor-pointer overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md has-checked:border-marque-600 has-checked:ring-2 has-checked:ring-marque-600">
                                    <input type="checkbox" wire:model.live="estimation.{{ $cle }}" value="{{ $x->id }}" class="peer sr-only">
                                    <span class="block aspect-[4/5] overflow-hidden bg-marque-50">
                                        @if ($photo)
                                            <img src="{{ $photo }}" alt="" loading="lazy" class="size-full object-cover object-top transition group-hover:scale-105">
                                        @else
                                            <span class="flex size-full items-center justify-center text-2xl font-light text-marque-400">{{ collect(explode(' ', \App\Services\Vitrine\SiteVitrine::nomPropre($nom)))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->join('') }}</span>
                                        @endif
                                    </span>
                                    <span class="absolute top-1.5 right-1.5 hidden size-6 items-center justify-center rounded-full bg-marque-700 text-white shadow peer-checked:flex"><i class="bi bi-check-lg"></i></span>
                                    <span class="block px-2 py-1.5">
                                        <span class="block truncate text-xs font-medium text-gray-900">{{ $nom }}</span>
                                        <span class="block text-[11px] text-gray-500 tabular-nums">{{ Format::montant($x->prix) }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                            <input type="checkbox" class="rounded text-marque-700" @checked($estimation['limousine'] !== '')
                                wire:click="$set('estimation.limousine', {{ $estimation['limousine'] !== '' ? "''" : "'0'" }})"> Limousine
                        </label>
                        @if ($estimation['limousine'] !== '')
                            <input type="number" step="0.001" min="0" wire:model.live.debounce.500ms="estimation.limousine" class="qp-champ mt-1" placeholder="Prix selon le trajet" aria-label="Prix de la limousine">
                            @error('estimation.limousine') <p class="qp-erreur">{{ $message }}</p> @enderror
                        @endif
                    </div>
                    <div>
                        <label for="est-remise" class="qp-label">Remise</label>
                        <input id="est-remise" type="number" step="0.001" min="0" wire:model.live.debounce.500ms="estimation.remise" class="qp-champ" placeholder="0">
                        @error('estimation.remise') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <p class="qp-label">Autres lignes</p>
                    <div class="space-y-2">
                        @foreach ($estimation['lignes'] as $i => $l)
                            <div wire:key="est-l-{{ $i }}" class="grid grid-cols-[1fr_9rem_auto] items-start gap-2">
                                <div><input wire:model.live.debounce.500ms="estimation.lignes.{{ $i }}.libelle" class="qp-champ" maxlength="100" placeholder="Ex. Décoration florale" aria-label="Libellé">@error("estimation.lignes.$i.libelle") <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                                <div><input type="number" step="0.001" wire:model.live.debounce.500ms="estimation.lignes.{{ $i }}.montant" class="qp-champ" placeholder="Montant" aria-label="Montant">@error("estimation.lignes.$i.montant") <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                                <button type="button" wire:click="retirerLigne({{ $i }})" class="pt-2 text-gray-400 hover:text-red-600" title="Retirer"><i class="bi bi-trash"></i></button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" wire:click="ajouterLigne" class="mt-2 text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-plus-lg"></i> Ajouter une ligne</button>
                </div>
            </fieldset>

            {{-- Détail --}}
            <div class="self-start rounded-xl border border-qp-100 bg-qp-50/40 p-4 xl:sticky xl:top-4" wire:loading.class="opacity-60">
                @if ($c['lignes'] === [])
                    <p class="text-sm text-gray-500">Choisissez au moins une formule ou un service.</p>
                @else
                    <table class="w-full text-sm">
                        @foreach (collect($c['lignes'])->groupBy('groupe') as $groupe => $lignes)
                            <tbody wire:key="est-g-{{ $groupe }}">
                                <tr><th colspan="2" class="pt-3 pb-1 text-left text-xs font-semibold tracking-wide text-gray-500 uppercase first:pt-0">{{ $groupes[$groupe] ?? $groupe }}</th></tr>
                                @foreach ($lignes as $l)
                                    <tr class="border-t border-qp-100/70 align-top">
                                        <td class="py-1.5 pe-3">
                                            <span class="font-medium text-gray-900">{{ $l['libelle'] }}</span>
                                            @if ($l['detail'] !== '')<span @class(['block text-xs', 'text-amber-700' => $l['montant'] === null, 'text-gray-500' => $l['montant'] !== null])>{{ $l['detail'] }}</span>@endif
                                        </td>
                                        <td @class(['py-1.5 text-right whitespace-nowrap tabular-nums', 'text-emerald-700' => ($l['montant'] ?? 0) < 0, 'text-amber-700 italic' => $l['montant'] === null])>{{ $l['montant'] === null ? 'à préciser' : Format::montant($l['montant']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                        <tfoot>
                            <tr class="border-t-2 border-qp-300">
                                <th class="pt-3 text-left text-base text-qp-900">Total estimé</th>
                                <td class="pt-3 text-right text-xl font-bold whitespace-nowrap text-qp-900 tabular-nums">{{ Format::montant($c['total']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                    @if ($c['manquants'])
                        <p class="mt-2 text-xs text-amber-700"><i class="bi bi-exclamation-triangle"></i> {{ $c['manquants'] }} élément{{ $c['manquants'] > 1 ? 's' : '' }} à préciser, non compté{{ $c['manquants'] > 1 ? 's' : '' }} dans le total.</p>
                    @endif
                    @if ($p->budget)
                        @php $ecart = round((float) $p->budget - $c['total'], 3); @endphp
                        <p @class(['mt-2 rounded-lg px-3 py-2 text-sm font-medium', 'bg-emerald-50 text-emerald-800' => $ecart >= 0, 'bg-red-50 text-red-700' => $ecart < 0])>
                            Budget du client : {{ Format::montant($p->budget) }} ·
                            {{ $ecart >= 0 ? 'reste '.Format::montant($ecart) : 'dépasse de '.Format::montant(-$ecart) }}
                        </p>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2" x-data="{ copie: false }">
                        <button type="button" class="qp-bouton-clair px-3 py-1.5 text-sm"
                            x-on:click="navigator.clipboard.writeText(@js($this->texteEstimation())).then(() => { copie = true; setTimeout(() => copie = false, 2000) })">
                            <i class="bi" :class="copie ? 'bi-check2' : 'bi-clipboard'"></i> <span x-text="copie ? 'Copié' : 'Copier le détail'">Copier le détail</span>
                        </button>
                    </div>
                @endif
                @if ($peutModifier)
                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-qp-100 pt-3">
                        <p class="text-xs text-gray-500">
                            @if ($estimationModifiee) <span class="font-semibold text-amber-700">Modifications non enregistrées</span>
                            @elseif ($p->estimation) Enregistrée sur la fiche
                            @else Proposition d'après la demande @endif
                        </p>
                        <button type="button" wire:click="enregistrerEstimation" class="qp-bouton px-3 py-1.5 text-sm" wire:loading.attr="disabled" wire:target="enregistrerEstimation"><i class="bi bi-check-lg"></i> Enregistrer</button>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Détail de l'étape choisie dans le parcours --}}
    @if ($etapeOuverte)
        @php $crm = config('queenpark.crm'); $st = $crm['statuts'][$etapeOuverte]; @endphp
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-16" x-on:keydown.escape.window="$wire.fermerEtape()">
            <form wire:submit="confirmerEtape" class="qp-carte w-full max-w-lg p-6" role="dialog" aria-modal="true" aria-labelledby="titre-etape">
                <h2 id="titre-etape" class="text-lg font-bold text-qp-900"><i class="bi {{ $st['icone'] }}"></i> {{ $st['label'] }}</h2>

                @if ($etapeOuverte === 'contacte')
                    <fieldset class="mt-4">
                        <legend class="qp-label">La personne a-t-elle répondu ?</legend>
                        <div class="mt-1 flex flex-wrap gap-2">
                            @foreach ($crm['resultats_contact'] as $cle => $lib)
                                <label @class(['inline-flex cursor-pointer items-center gap-2 rounded-lg border px-4 py-2 text-sm font-semibold', 'border-marque-600 bg-marque-50 text-marque-900' => $resultat === $cle, 'border-gray-200' => $resultat !== $cle])>
                                    <input type="radio" wire:model.live="resultat" value="{{ $cle }}" class="text-marque-700"> {{ $lib }}
                                </label>
                            @endforeach
                        </div>
                        @error('resultat') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </fieldset>
                @elseif ($etapeOuverte === 'visite')
                    <label for="visite" class="qp-label mt-4">Date et heure du rendez-vous</label>
                    <input type="datetime-local" id="visite" wire:model="visite" class="qp-champ">
                    <p class="mt-1 text-xs text-gray-500">Le prospect apparaît dans les relances le jour du rendez-vous.</p>
                    @error('visite') <p class="qp-erreur">{{ $message }}</p> @enderror
                @elseif ($etapeOuverte === 'devis')
                    <fieldset class="mt-4">
                        <legend class="qp-label">Envoyé</legend>
                        <div class="mt-1 flex flex-wrap gap-2">
                            @foreach ($crm['canaux_devis'] as $cle => $lib)
                                <label @class(['inline-flex cursor-pointer items-center gap-2 rounded-lg border px-4 py-2 text-sm font-semibold', 'border-marque-600 bg-marque-50 text-marque-900' => $canal === $cle, 'border-gray-200' => $canal !== $cle])>
                                    <input type="radio" wire:model.live="canal" value="{{ $cle }}" class="text-marque-700"> {{ $lib }}
                                </label>
                            @endforeach
                        </div>
                        @error('canal') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </fieldset>
                    <label for="detail" class="qp-label mt-4">Détail du devis (montant, formule, options…)</label>
                    <textarea id="detail" wire:model="detail" rows="4" maxlength="2000" class="qp-champ"></textarea>
                    @error('detail') <p class="qp-erreur">{{ $message }}</p> @enderror
                @elseif ($etapeOuverte === 'perdu')
                    <label for="motif" class="qp-label mt-4">Pourquoi ?</label>
                    <select id="motif" wire:model.live="motif" class="qp-champ">
                        <option value="">— Choisir —</option>
                        @foreach ($crm['motifs_perte'] as $m)<option>{{ $m }}</option>@endforeach
                    </select>
                    @error('motif') <p class="qp-erreur">{{ $message }}</p> @enderror
                    @if ($motif === 'Autre')
                        <label for="precision" class="qp-label mt-3">Précisez</label>
                        <input type="text" id="precision" wire:model="precision" maxlength="200" class="qp-champ">
                        @error('precision') <p class="qp-erreur">{{ $message }}</p> @enderror
                    @endif
                @elseif ($etapeOuverte === 'gagne')
                    <p class="mt-2 text-sm text-gray-600">Le prospect est gagné quand sa réservation existe : créez-la, ou rattachez une réservation déjà faite.</p>
                    @if (auth()->user()->can('gerer') && auth()->user()->can('salle'))
                        <div class="mt-4 grid gap-2 sm:grid-cols-2">
                            <a href="{{ $this->lienGagne('contrat') }}" wire:navigate class="qp-bouton justify-center"><i class="bi bi-file-earmark-check"></i> Créer le contrat</a>
                            <a href="{{ $this->lienGagne('pre_contrat') }}" wire:navigate class="qp-bouton-clair justify-center"><i class="bi bi-hourglass-split"></i> Créer la pré-réservation</a>
                        </div>
                    @endif
                    @if ($reservation && ! $reservation->estAnnulee())
                        <button type="button" wire:click="rattacher({{ $reservation->id }})" class="mt-3 flex w-full items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-left text-sm hover:bg-emerald-100">
                            <span><b>{{ $reservation->estPreContrat() ? 'Pré-réservation' : 'Contrat' }} Salle N° {{ $reservation->numero ?: $reservation->id }}</b> déjà reliée · {{ $reservation->date_reservation?->format('d/m/Y') }}</span>
                            <span class="font-semibold text-emerald-800">Gagné</span>
                        </button>
                    @endif
                    <label for="recherche-resa" class="qp-label mt-4">Rattacher une réservation existante</label>
                    <input type="search" id="recherche-resa" wire:model.live.debounce.300ms="rechercheReservation" class="qp-champ" placeholder="N° de contrat, nom, téléphone, mariés…" autocomplete="off">
                    @error('rechercheReservation') <p class="qp-erreur">{{ $message }}</p> @enderror
                    <ul class="mt-2 divide-y divide-gray-100">
                        @foreach ($this->reservationsTrouvees as $r)
                            <li wire:key="resa-{{ $r->id }}" class="flex items-center justify-between gap-3 py-2 text-sm">
                                <span class="min-w-0">
                                    <b>{{ $r->estPreContrat() ? 'Pré-réservation' : 'Contrat' }} N° {{ $r->numero ?: $r->id }}</b> · {{ $r->date_reservation?->format('d/m/Y') }}<br>
                                    <span class="text-gray-500">{{ $r->noms_maries ?: trim($r->prenom_client.' '.$r->nom_client) }}</span>
                                </span>
                                <button type="button" wire:click="rattacher({{ $r->id }})" class="qp-bouton-clair shrink-0 py-1 text-sm">Rattacher</button>
                            </li>
                        @endforeach
                    </ul>
                    @if (mb_strlen(trim($rechercheReservation)) >= 2 && $this->reservationsTrouvees->isEmpty())
                        <p class="mt-2 text-sm text-gray-500">Aucune réservation trouvée.</p>
                    @endif
                @endif

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="fermerEtape" class="qp-bouton-clair">{{ $etapeOuverte === 'gagne' ? 'Fermer' : 'Annuler' }}</button>
                    @if ($etapeOuverte !== 'gagne')<button type="submit" class="qp-bouton">Enregistrer</button>@endif
                </div>
            </form>
        </div>
    @endif

    @include('livewire.crm.partials.formulaire', ['titre' => 'Modifier le prospect'])
</div>
