@php
    use App\Models\HistoriqueModification;
    use App\Services\Equipe\PersonnelService;
    use App\Support\{DetailsService, Format, TrajetLimousine};
    $c = $this->contrat;
    $encaisse = (float) $c->avance;
    $peutModifier = $this->peutModifier();
    $annule = $c->estAnnulee();
    $ajouts = $this->servicesAAjouter();
    // Paiements de la salle, du plus ancien au plus récent ; l'avance donnée à la création vient en premier.
    $paiements = $c->paiements->sortBy([['date_paiement', 'asc'], ['id', 'asc']]);
    $avanceCreation = round($encaisse - (float) $c->paiements->sum('montant'), 3);
    $avanceMin = (float) config('queenpark.salles.avance_min_contrat');
    $carte = fn (string $nom, string $coords = '') => $coords !== '' ? TrajetLimousine::lien($coords) : 'https://www.google.com/maps?q='.urlencode($nom);
    $puce = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-semibold whitespace-nowrap transition hover:shadow-sm';
    $icones = ['limousine' => ['bi-car-front-fill', 'text-red-500'], 'troupe' => ['bi-music-note-beamed', 'text-pink-500'], 'prestation' => ['bi-mic-fill', 'text-amber-500'], 'photographe' => ['bi-camera-fill', 'text-slate-500']];
    $statut = $annule ? [$c->estPreContrat() ? 'Pré-réservation annulée' : 'Contrat annulé', 'bg-red-500/90', 'bi-x-octagon-fill']
        : ($c->estPreContrat() ? ['Pré-réservation', 'bg-amber-400 text-amber-950', 'bi-hourglass-split'] : ['Contrat confirmé', 'bg-emerald-500/90', 'bi-patch-check-fill']);
@endphp
<div>
    @if (session('succes'))
        <div class="mb-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-center text-sm font-semibold text-emerald-800" role="status">
            <i class="bi bi-check-circle me-1"></i> {{ session('succes') }}
        </div>
    @endif
    @if (session('erreur'))
        <div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-center text-sm font-semibold text-red-800" role="alert">
            <i class="bi bi-exclamation-circle me-1"></i> {{ session('erreur') }}
        </div>
    @endif

    {{-- ═══ En-tête ═══ --}}
    @php $boutonHero = 'inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20'; @endphp
    <header class="relative isolate overflow-hidden rounded-2xl border-b-4 border-[#d4af37] text-white shadow-lg {{ $c->estPreContrat() ? 'bg-slate-800' : 'bg-marque-900' }}">
        <x-qp.fond-hero :reservation="$c" />
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_left,rgb(135_82_157/0.5),transparent_60%),radial-gradient(ellipse_at_bottom_right,rgb(212_175_55/0.12),transparent_55%)]" aria-hidden="true"></div>

        {{-- Barre du haut : retour · statut et numéro --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-3 sm:px-7">
            <a href="{{ route('salles') }}" wire:navigate class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20">
                <i class="bi bi-arrow-left"></i> Planning des salles</a>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-semibold {{ $statut[1] }}"><i class="bi {{ $statut[2] }}"></i> {{ $statut[0] }}</span>
                <span class="rounded-full bg-white/10 px-3 py-1 font-semibold ring-1 ring-white/20 tabular-nums">N° {{ $c->numero ?? $c->id }}</span>
                <button type="button" x-on:click="$dispatch('ouvrir-affiche')" class="inline-flex items-center gap-1.5 rounded-full bg-[#d4af37] px-3 py-1 font-semibold text-gray-900 shadow-sm transition hover:bg-[#e6c45a]" title="Affiche des mariés pour l'écran de la salle"><i class="bi bi-image"></i> Écran d'accueil</button>
                @if ($peutModifier)
                    <button type="button" wire:click="modifierEvenement" class="{{ $boutonHero }}" title="Modifier la salle, la date, le prix…"><i class="bi bi-pencil-square"></i> Modifier</button>
                @endif
                @if ($annule && ! $c->estPreContrat() && auth()->user()->peutVoir('annulation'))
                    <a href="{{ route('annulations.feuille', $c) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js("Feuille d'annulation"), url: $el.href })" class="{{ $boutonHero }} text-[#fecaca]" title="Feuille d'annulation (à signer)"><i class="bi bi-file-earmark-x"></i> Feuille d'annulation</a>
                @elseif ($this->peutAnnuler())
                    <button type="button" wire:click="ouvrirAnnulation" class="{{ $boutonHero }} text-[#fecaca] hover:!bg-red-500/30" title="Annuler le contrat"><i class="bi bi-x-octagon"></i> Annuler</button>
                @endif
            </div>
        </div>

        <div class="grid gap-6 p-5 sm:p-7 lg:grid-cols-2 lg:gap-8">
            {{-- Gauche : identité du contrat --}}
            <div class="flex flex-col text-center lg:text-left">
                <p class="flex flex-wrap items-center justify-center gap-2 text-[0.7rem] font-semibold tracking-[0.25em] text-[#d4af37] uppercase lg:justify-start">
                    {{ $c->estPreContrat() ? 'Pré-réservation' : 'Contrat de location' }}
                    <span class="rounded-full bg-[#d4af37]/15 px-2.5 py-0.5 tracking-wider text-[#f0d77a] ring-1 ring-[#d4af37]/40">{{ $c->typeEvenement() ?: 'Événement non précisé' }}</span>
                </p>
                <h1 class="mt-2 font-serif text-3xl leading-tight font-bold sm:text-[2.6rem]">{{ $c->salle?->nom ?? 'Salle inconnue' }}</h1>
                @if ($c->noms_maries)
                    <p class="mt-1.5 inline-flex items-center justify-center gap-2 text-lg font-medium text-white/95 lg:justify-start"><i class="bi bi-heart-fill text-sm text-pink-300" aria-hidden="true"></i> {{ $c->noms_maries }}</p>
                @endif

                <dl class="mt-5 grid grid-cols-3 divide-x divide-white/15 rounded-xl bg-white/[0.07] ring-1 ring-white/15">
                    <div class="px-3 py-3 sm:px-4">
                        <dt class="text-[0.65rem] font-semibold tracking-wider text-white/55 uppercase"><i class="bi bi-calendar-event"></i> Date</dt>
                        <dd class="mt-0.5 text-sm font-semibold sm:text-base">{{ ucfirst(Format::date($c->date_reservation, 'l j F Y')) }}</dd>
                    </div>
                    <div class="px-3 py-3 sm:px-4">
                        <dt class="text-[0.65rem] font-semibold tracking-wider text-white/55 uppercase"><i class="bi bi-clock"></i> Horaires</dt>
                        <dd class="mt-0.5 text-sm font-semibold tabular-nums sm:text-base">{{ Format::heure($c->heure_debut) }} – {{ Format::heure($c->heure_fin) }}</dd>
                    </div>
                    <div class="px-3 py-3 sm:px-4">
                        <dt class="text-[0.65rem] font-semibold tracking-wider text-white/55 uppercase"><i class="bi bi-people"></i> Invités</dt>
                        <dd class="mt-0.5 text-sm font-semibold tabular-nums sm:text-base">{{ $c->nombre_invites ?: '—' }}</dd>
                    </div>
                </dl>

                <div class="mt-3 grid gap-2 text-sm sm:grid-cols-[1fr_auto] sm:items-start">
                    <div class="flex flex-wrap items-center justify-center gap-1.5 lg:justify-start">
                        <span class="text-[0.65rem] font-semibold tracking-wider text-white/55 uppercase"><i class="bi bi-ui-checks"></i> Options</span>
                        @forelse ($c->optionsSalle() as $opt)
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-400/15 px-2.5 py-0.5 text-xs font-semibold text-[#a7f3d0] ring-1 ring-emerald-300/30"><i class="bi bi-check2"></i> {{ $opt }}</span>
                        @empty
                            <span class="text-xs text-white/50">Aucune option</span>
                        @endforelse
                    </div>
                    <p class="text-xs text-white/70"><i class="bi bi-megaphone text-[#d4af37]"></i> Connu via <span class="font-semibold text-white">{{ $c->source_client ?: 'non renseigné' }}</span></p>
                </div>

                <div class="mt-auto flex flex-wrap items-center justify-center gap-x-3 gap-y-2 pt-4 lg:justify-between">
                    <span class="text-xs text-white/60"><i class="bi bi-person-check"></i> Enregistré{{ $c->ajoute_par ? ' par '.ucfirst($c->ajoute_par) : '' }} le {{ Format::date($c->date_creation, 'd/m/Y à H\hi') }}</span>
                    <span class="[&_a]:!text-white"><x-qp.lien-discussion :reservation="$c" /></span>
                </div>
            </div>

            {{-- Droite : jour J --}}
            <div class="flex flex-col rounded-xl bg-white/[0.06] p-4 ring-1 ring-white/15">
                <p class="mb-3 flex items-center gap-2 text-[0.7rem] font-semibold tracking-[0.2em] text-[#d4af37] uppercase"><i class="bi bi-stars"></i> Jour J</p>
                @if ($c->estPreContrat())
                    <p class="text-sm text-white/70">Disponible une fois la pré-réservation validée en contrat.</p>
                @else
                    <livewire:salles.jour-j :contrat-id="$c->id" affichage="entete" :key="'jour-j-'.$c->id" />
                @endif

                @if ($equipe->isNotEmpty() || ($evaluation && ($evaluation->note_salle || $evaluation->note_service)))
                    <div class="mt-4 grid gap-4 border-t border-white/10 pt-4 sm:grid-cols-[1fr_auto]">
                        @if ($equipe->isNotEmpty())
                            <div class="space-y-2.5">
                                @foreach (\App\Services\JourJ\JourJService::parCategorie($equipe) as $categorie => $groupe)
                                    <div wire:key="eq-cat-{{ $categorie }}">
                                        <p class="mb-1.5 text-[0.65rem] font-semibold tracking-wider text-white/55 uppercase">{{ $categorie }} <span class="font-normal">({{ $groupe->count() }})</span></p>
                                        <ul class="flex flex-wrap gap-1.5">
                                            @foreach ($groupe as $srv)
                                                @php $photo = PersonnelService::urlPhoto($srv->photo); @endphp
                                                <li class="inline-flex items-center gap-1.5 rounded-full bg-white/10 py-0.5 ps-0.5 pe-2.5 ring-1 ring-white/15" wire:key="eq-{{ $srv->id }}">
                                                    @if ($photo)
                                                        <img src="{{ $photo }}" alt="" class="size-6 rounded-full object-cover">
                                                    @else
                                                        <span class="flex size-6 items-center justify-center rounded-full bg-marque-600 text-[0.6rem] font-bold uppercase">{{ mb_substr($srv->nom, 0, 2) }}</span>
                                                    @endif
                                                    <span class="text-xs font-medium text-white">{{ ucfirst($srv->nom) }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        @if ($evaluation && ($evaluation->note_salle || $evaluation->note_service))
                            <div>
                                <p class="mb-2 text-[0.65rem] font-semibold tracking-wider text-white/55 uppercase">Satisfaction</p>
                                <div class="space-y-1 text-sm">
                                    @if ($evaluation->note_salle)<p class="flex items-center justify-between gap-3"><span class="text-white/75">Salle</span> <x-qp.etoiles :note="$evaluation->note_salle" /></p>@endif
                                    @if ($evaluation->note_service)<p class="flex items-center justify-between gap-3"><span class="text-white/75">Service</span> <x-qp.etoiles :note="$evaluation->note_service" /></p>@endif
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </header>

    {{-- Bandeaux d'état --}}
    @if ($annule)
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white">
            <span><i class="bi bi-x-octagon me-1"></i> {{ $c->estPreContrat() ? 'Pré-réservation annulée' : 'Contrat annulé' }}{{ $c->annule_par ? ' par '.$c->annule_par : '' }}{{ $c->motif_annulation ? ' — motif : '.$c->motif_annulation : '' }}</span>
            @unless ($c->estPreContrat())
                <span class="flex flex-wrap gap-2">
                    @if (auth()->user()->peutVoir('annulation'))
                        <a href="{{ route('annulations.feuille', $c) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js("Feuille d'annulation"), url: $el.href })" class="rounded-lg bg-surface/90 px-3 py-1 text-red-700 hover:bg-surface"><i class="bi bi-printer"></i> Feuille d'annulation</a>
                    @endif
                    @if ($this->peutReprogrammer())
                        <a href="{{ route('annulations.reprogrammer', $c) }}" wire:navigate class="rounded-lg bg-surface/90 px-3 py-1 text-red-700 hover:bg-surface"><i class="bi bi-arrow-repeat"></i> Reprogrammer</a>
                    @endif
                </span>
            @endunless
        </div>
        @if ($this->servicesGardes->isNotEmpty())
            <p class="mt-2 rounded-xl bg-sky-100 px-5 py-2.5 text-sm text-sky-900">
                <i class="bi bi-info-circle me-1"></i> <b>Salle annulée, services conservés</b> (contrats séparés) : {{ $this->servicesGardes->map->libelleService()->join(', ') }}.
                Leur date, lieu et horaire se modifient depuis leur propre fiche.
            </p>
        @endif
    @elseif ($c->estPreContrat())
        <p class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-amber-400 px-5 py-2.5 text-sm font-semibold text-amber-950">
            <span><i class="bi bi-hourglass-split me-1"></i> Date limite de paiement : {{ Format::date($c->date_limite, 'l j F Y') }}. Passé ce délai, la salle sera libérée.</span>
            @if ($c->delaiDepasse())
                <span>Délai dépassé</span>
            @elseif (auth()->user()->peutVoirUne(['pre_reservation', 'salle']) && ! auth()->user()->estPartenaire())
                <a href="{{ route('pre-reservations.valider', $c) }}" wire:navigate class="rounded-lg bg-surface/70 px-3 py-1 hover:bg-surface"><i class="bi bi-check2-circle"></i> Valider en contrat · date limite · annuler</a>
            @endif
        </p>
    @endif

    {{-- ═══ Ajouter un service ═══ --}}
    @unless ($annule)
        @php $types = ['limousine' => 'Limousine', 'troupe' => 'Troupe', 'prestation' => 'Artiste prestation', 'photographe' => 'Photographe']; @endphp
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2 rounded-xl border border-trait bg-surface px-4 py-3 shadow-sm">
            <span class="me-2 text-sm font-semibold text-gray-500">Ajouter un service</span>
            @foreach ($types as $type => $libelle)
                @php $present = $c->services->contains(fn ($s) => $s->type_service === $type && ! $s->estAnnulee()); [$icone, $couleur] = $icones[$type]; @endphp
                @if (isset($ajouts[$type]))
                    <a href="{{ $ajouts[$type][2] }}" wire:navigate class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-surface px-4 py-2 text-sm font-semibold text-gray-700 transition hover:-translate-y-0.5 hover:border-[#d4af37] hover:shadow-sm">
                        <i class="bi {{ $icone }} {{ $couleur }}"></i> {{ $libelle }}
                        @if ($present)<span class="rounded-full bg-emerald-100 px-1.5 text-[0.65rem] font-bold text-emerald-700" title="Déjà ajouté — vous pouvez en ajouter un autre">✓ +</span>@else<i class="bi bi-plus-lg text-xs text-gray-400"></i>@endif
                    </a>
                @elseif ($present)
                    <span class="inline-flex items-center gap-2 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-800"><i class="bi bi-check-circle-fill"></i> {{ $libelle }}</span>
                @endif
            @endforeach
        </div>
    @endunless

    {{-- ═══ Services associés ═══ --}}
    @if ($c->services->isNotEmpty())
        <section class="mt-5" aria-labelledby="titre-services">
            <h2 id="titre-services" class="mb-2 text-sm font-semibold tracking-wide text-gray-500 uppercase"><i class="bi bi-grid-1x2 me-1"></i> Services associés au contrat</h2>
            <div class="overflow-x-auto rounded-xl border border-trait bg-surface shadow-sm">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-[0.7rem] font-semibold tracking-wider text-gray-500 uppercase">
                        <tr class="border-b border-trait">
                            <th class="px-4 py-2.5">Service</th><th class="px-4 py-2.5">Horaire</th><th class="px-4 py-2.5">Détails</th><th class="px-4 py-2.5">Options</th>
                            <th class="px-4 py-2.5 text-right">Reste à payer</th><th class="px-4 py-2.5"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($c->services as $s)
                            @php
                                $o = json_decode((string) $s->options_choisies, true);
                                $o = is_array($o) ? $o : [];
                                $d = DetailsService::depuis($s);
                                $srvAnnule = $s->estAnnulee();
                                [$icone, $couleur] = $icones[$s->type_service] ?? ['bi-gift', 'text-qp-500'];
                                $nomService = match ($s->type_service) {
                                    'limousine' => TrajetLimousine::depuis($s)->voiture,
                                    'troupe' => $o['nom_troupe'] ?? 'Troupe',
                                    'prestation' => 'Artiste prestation',
                                    'photographe' => 'Photographe',
                                    default => $s->libelleService(),
                                };
                            @endphp
                            <tr class="border-b border-trait align-middle last:border-0 {{ $srvAnnule ? 'opacity-60' : '' }}" wire:key="srv{{ $s->id }}">
                                <td class="px-4 py-3">
                                    <span class="flex items-center gap-2.5 font-semibold text-gray-900">
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-gray-100"><i class="bi {{ $icone }} {{ $couleur }}"></i></span>
                                        <span class="{{ $srvAnnule ? 'line-through' : '' }}">{{ $nomService }}</span>
                                    </span>
                                </td>
                                @switch ($s->type_service)
                                    @case ('limousine')
                                        @php $t = TrajetLimousine::depuis($s); @endphp
                                        <td class="px-4 py-3 whitespace-nowrap text-gray-700">Départ {{ Format::heure($s->heure_debut) }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap items-center gap-1">
                                                @foreach ($t->etapes as $e)
                                                    <a href="{{ $carte($e['nom'], $e['coords']) }}" target="_blank" rel="noopener" class="{{ $puce }} {{ $e['coords'] ? 'border-sky-400 text-sky-700' : 'border-gray-300 text-gray-600' }}" title="Ouvrir dans Google Maps"><i class="bi {{ $e['coords'] ? 'bi-geo-alt-fill' : 'bi-geo-alt' }}"></i> {{ $e['nom'] }}</a>
                                                    <i class="bi bi-chevron-right text-[0.6rem] text-gray-400" aria-hidden="true"></i>
                                                @endforeach
                                                <a href="{{ $t->lienArrivee() ?: $carte($t->arrivee ?: 'Queen Park') }}" target="_blank" rel="noopener" class="{{ $puce }} border-sky-600 bg-sky-600 text-white" title="Arrivée"><i class="bi bi-flag-fill"></i> {{ $t->arrivee ?: 'Queen Park' }}</a>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($t->aRetour)
                                                <p class="text-xs font-semibold text-sky-700">Avec retour</p>
                                                @if ($t->retour['nom'])<a href="{{ $carte($t->retour['nom'], $t->retour['coords']) }}" target="_blank" rel="noopener" class="{{ $puce }} mt-1 border-cyan-400 text-cyan-700"><i class="bi bi-arrow-return-left"></i> {{ $t->retour['nom'] }}</a>@endif
                                            @else
                                                <span class="text-xs text-gray-400">Sans retour</span>
                                            @endif
                                        </td>
                                        @break
                                    @case ('troupe')
                                        <td class="px-4 py-3 whitespace-nowrap text-gray-700 tabular-nums">{{ Format::heure($s->heure_debut) }} – {{ Format::heure($s->heure_fin) }}</td>
                                        <td class="px-4 py-3 text-gray-700">{{ $d->musiciens ? $d->musiciens.' musiciens' : '—' }}</td>
                                        <td class="px-4 py-3">
                                            @if ($d->chanteurs)
                                                <ul class="flex flex-wrap gap-x-3 gap-y-1.5">
                                                    @foreach ($d->chanteurs as $ch)
                                                        <li class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-800"><x-qp.avatar-artiste :nom="$ch" type="chanteur" taille="size-7" /> {{ $ch }}</li>
                                                    @endforeach
                                                </ul>
                                            @else<span class="text-gray-400">—</span>@endif
                                        </td>
                                        @break
                                    @case ('prestation')
                                        <td class="px-4 py-3 whitespace-nowrap text-gray-700">Entrée {{ Format::heure($s->heure_debut) }}</td>
                                        <td class="px-4 py-3">
                                            @if ($d->artiste)
                                                <span class="inline-flex items-center gap-2 font-semibold text-gray-900"><x-qp.avatar-artiste :nom="$d->artiste" type="artiste" taille="size-9" /> {{ $d->artiste }}</span>
                                            @else<span class="text-gray-400">—</span>@endif
                                        </td>
                                        <td class="px-4 py-3">@unless ($srvAnnule)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Confirmé</span>@endunless</td>
                                        @break
                                    @case ('photographe')
                                        <td class="px-4 py-3 whitespace-nowrap text-gray-700">Toute la soirée</td>
                                        <td class="px-4 py-3 font-semibold text-gray-900">{{ $d->pack ? 'Pack '.$d->pack : '—' }}</td>
                                        <td class="px-4 py-3">@unless ($srvAnnule)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">Confirmé</span>@endunless</td>
                                        @break
                                    @default
                                        <td class="px-4 py-3" colspan="3">{{ Format::date($s->date_reservation, 'd/m/Y') }}</td>
                                @endswitch
                                <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums">
                                    @if ($srvAnnule)<span class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700">Annulé</span>
                                    @elseif ((float) $s->reste <= 0.0005)<span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-700"><i class="bi bi-check-circle-fill"></i> Soldé</span>
                                    @else<span class="text-red-600">{{ Format::montant($s->reste) }}</span>@endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        @if (! $srvAnnule && (float) $s->reste > 0.0005)
                                            <button type="button" wire:click="ouvrirService({{ $s->id }})" class="qp-bouton-icone text-emerald-700" title="Encaisser" aria-label="Encaisser — {{ $s->libelleService() }}"><i class="bi bi-cash-coin"></i></button>
                                        @endif
                                        <button type="button" wire:click="ouvrirService({{ $s->id }})" class="qp-bouton-icone text-qp-700" title="Détails, modifier, documents" aria-label="Ouvrir — {{ $s->libelleService() }}"><i class="bi bi-pencil-square"></i></button>
                                        @if (auth()->user()->peutVoir('annulation') && ! auth()->user()->estPartenaire())
                                            @if ($srvAnnule)
                                                <a href="{{ route('annulations.feuille', $s) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js("Feuille d'annulation"), url: $el.href })" class="qp-bouton-icone text-red-600" title="Feuille d'annulation" aria-label="Feuille d'annulation"><i class="bi bi-file-earmark-x"></i></a>
                                            @else
                                                <button type="button" wire:click="ouvrirAnnulationService({{ $s->id }})" class="qp-bouton-icone text-red-600" title="Annuler ce service" aria-label="Annuler ce service"><i class="bi bi-x-octagon"></i></button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- ═══ Les 3 cartes : Client · Documents · Paiements ═══ --}}
    @php
        $ligne = 'flex items-baseline justify-between gap-4 py-1.5 text-sm';
        $etiquette = 'shrink-0 text-gray-500';
        $valeur = 'text-right font-semibold text-gray-900';
        $titreCarte = 'mb-3 flex items-center justify-between gap-2 border-b border-gray-100 pb-3';
        $titre = 'flex-1 text-center text-sm font-bold tracking-wider text-gray-800 uppercase';
        $boutonIcone = 'qp-bouton-icone';
    @endphp
    <div class="mt-5 grid gap-4 lg:grid-cols-3">
        {{-- Client --}}
        <section class="qp-carte flex flex-col border-t-4 border-t-sky-400 p-5" aria-labelledby="carte-client">
            <div class="{{ $titreCarte }}">
                <span class="w-9"></span>
                <h2 id="carte-client" class="{{ $titre }}"><i class="bi bi-person-vcard text-sky-500"></i> Client</h2>
                @if ($peutModifier)
                    <button type="button" wire:click="modifierClient" class="{{ $boutonIcone }} text-sky-600" title="Modifier le client" aria-label="Modifier le client"><i class="bi bi-pencil-square"></i></button>
                @else<span class="w-9"></span>@endif
            </div>
            <dl class="divide-y divide-gray-50">
                <div class="{{ $ligne }}"><dt class="{{ $etiquette }}">Nom complet</dt><dd class="{{ $valeur }} text-qp-700">{{ $c->nom_complet ?: '—' }}</dd></div>
                <div class="{{ $ligne }}"><dt class="{{ $etiquette }}">CIN</dt><dd class="{{ $valeur }} tabular-nums">{{ $c->cin ?: '—' }}</dd></div>
                <div class="{{ $ligne }}"><dt class="{{ $etiquette }}">Délivrée le</dt><dd class="{{ $valeur }} tabular-nums">{{ $c->date_delivrance?->format('d/m/Y') ?? '—' }}</dd></div>
                @foreach (['telephone' => 'Téléphone', 'telephone2' => 'Téléphone 2', 'telephone3' => 'Téléphone 3'] as $champ => $label)
                    @if ($c->{$champ} || $champ === 'telephone')
                        <div class="{{ $ligne }}"><dt class="{{ $etiquette }}">{{ $label }}</dt>
                            <dd class="{{ $valeur }} tabular-nums">@if ($c->{$champ})<a href="tel:{{ preg_replace('/[^\d+]/', '', \App\Support\Telephone::decouper($c->{$champ})[0]) }}" class="hover:text-qp-700"><i class="bi bi-telephone me-1 text-gray-400"></i>{{ $c->{$champ} }}</a>@else — @endif</dd></div>
                    @endif
                @endforeach
                @if ($c->whatsapp)
                    <div class="{{ $ligne }}"><dt class="{{ $etiquette }}">WhatsApp</dt><dd class="{{ $valeur }} tabular-nums"><i class="bi bi-whatsapp me-1 text-emerald-600"></i>{{ $c->whatsapp }}</dd></div>
                @endif
                @if ($c->email)
                    <div class="{{ $ligne }}"><dt class="{{ $etiquette }}">E-mail</dt>
                        <dd class="{{ $valeur }} break-all">{{ $c->email }}@can('email') <a href="{{ route('emails', ['contrat' => $c->id]) }}" wire:navigate class="ms-1 whitespace-nowrap text-qp-700 hover:underline"><i class="bi bi-envelope"></i> Écrire</a>@endcan</dd></div>
                @endif
                <div class="{{ $ligne }}"><dt class="{{ $etiquette }}">Adresse</dt><dd class="{{ $valeur }}">{{ $c->adresse ?: '—' }}</dd></div>
                <div class="{{ $ligne }}"><dt class="{{ $etiquette }}">Gouvernorat</dt><dd class="{{ $valeur }} text-sky-700">{{ $c->wilaya ?: '—' }}</dd></div>
                @if ($usageEsp = $this->usageEspace)
                    @php $pagesVues = collect($usageEsp['pages'])->take(3)->map(fn ($n, $p) => (\App\Services\EspaceClient\Journal::PAGES[$p][0] ?? $p).' ('.$n.')')->join(', '); @endphp
                    <div class="{{ $ligne }}"><dt class="{{ $etiquette }}">Espace client</dt>
                        <dd class="{{ $valeur }}">
                            @if ($usageEsp['derniere'])
                                <span class="font-semibold text-emerald-700"><i class="bi bi-phone me-1"></i>Vu {{ $usageEsp['derniere']->locale('fr')->diffForHumans() }}</span>
                                <span class="block text-xs text-gray-500">{{ $usageEsp['visites'] }} jour(s) de visite{{ $pagesVues ? ' · '.$pagesVues : '' }}</span>
                                @if ($usageEsp['envois'] || $usageEsp['ouvertures'])<span class="block text-xs text-gray-500"><i class="bi bi-envelope-heart"></i> {{ $usageEsp['envois'] }} invitation(s) envoyée(s) · ouverte(s) {{ $usageEsp['ouvertures'] }} fois</span>@endif
                            @else
                                <span class="text-gray-500"><i class="bi bi-phone me-1"></i>Jamais ouvert</span>
                            @endif
                        </dd></div>
                @endif
                @foreach ($this->prospectsLies as $pl)
                    @php $spl = $pl->infosStatut(); @endphp
                    <div class="{{ $ligne }}" wire:key="prospect-lie-{{ $pl->id }}"><dt class="{{ $etiquette }}">Prospect CRM</dt>
                        <dd class="{{ $valeur }}"><a href="{{ route('crm.prospects.fiche', $pl) }}" wire:navigate class="text-qp-700 hover:underline"><i class="bi bi-bullseye me-1"></i>{{ $pl->nomComplet() }}</a>
                            <span class="ms-1 rounded-full px-2 py-0.5 text-xs font-semibold {{ $spl['classes'] }}">{{ $spl['label'] }}</span></dd></div>
                @endforeach
            </dl>
        </section>

        {{-- Documents à imprimer : contrat, reçu, devis, facture --}}
        @php
            $contratPret = round($encaisse, 3) >= $avanceMin;
            $docs = [
                'recu' => ['Reçu de paiement', 'bi-receipt', 'text-emerald-600 bg-emerald-50', 'Encaissements de la salle', true],
                'devis' => ['Devis', 'bi-file-earmark-ruled', 'text-sky-600 bg-sky-50', 'Salle et services associés', true],
                'facture' => ['Facture', 'bi-file-earmark-check', 'text-qp-700 bg-qp-50',
                    $c->estPreContrat() ? 'Après validation du contrat' : ($facture ? $facture->reference().' · émise le '.$facture->emise_le->format('d/m/Y') : 'Sur demande du client'),
                    $facture !== null],
            ];
            $tuileDoc = 'flex flex-col justify-between gap-3 rounded-xl p-3.5 ring-1';
            $actionDoc = 'inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-semibold transition';
        @endphp
        <section class="qp-carte flex flex-col border-t-4 border-t-[#d4af37] p-5" aria-labelledby="carte-documents">
            <div class="{{ $titreCarte }}">
                <span class="w-9"></span>
                <h2 id="carte-documents" class="{{ $titre }}"><i class="bi bi-folder2-open text-amber-500"></i> Documents</h2>
                <span class="w-9"></span>
            </div>
            <div class="grid flex-1 grid-cols-2 gap-2.5">
                {{-- Contrat de location --}}
                <div class="{{ $tuileDoc }} {{ $contratPret ? 'bg-marque-900 text-white ring-marque-900' : 'bg-gray-50 ring-gray-200' }}">
                    <div class="flex items-start gap-2.5">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $contratPret ? 'bg-white/10 text-amber-300' : 'bg-gray-200 text-gray-500' }}"><i class="bi {{ $contratPret ? 'bi-file-earmark-text' : 'bi-lock' }} text-lg"></i></span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold">Contrat</p>
                            <p class="text-[0.7rem] leading-snug {{ $contratPret ? 'text-white/60' : 'text-gray-500' }}">
                                @if ($contratPret) A4 paysage, à signer
                                @else <span title="Le contrat s'imprime à partir de {{ number_format($avanceMin, 0, ',', ' ') }} TND d'avance">Contrat dès {{ number_format($avanceMin, 0, ',', ' ') }} TND d'avance (manque {{ Format::montant($avanceMin - $encaisse) }})</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    @if ($contratPret)
                        <div class="flex flex-wrap gap-1.5">
                            <a href="{{ route('contrats.location', ['reservation' => $c, 'imprimer' => 1]) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: 'Contrat de location', url: @js(route('contrats.location', $c)), imprimer: true, apres: { libelle: 'Passer à la remise au client', url: @js(route('contrats.remise', $c)) } })" class="{{ $actionDoc }} bg-amber-400 text-gray-900 hover:bg-amber-300" title="Imprimer le contrat (A4 paysage)"><i class="bi bi-printer"></i> Imprimer</a>
                            <a href="{{ route('contrats.location', $c) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: 'Contrat de location', url: $el.href })" class="{{ $actionDoc }} text-white/80 hover:bg-white/10" title="Aperçu avant impression"><i class="bi bi-eye"></i> Aperçu</a>
                            <a href="{{ route('contrats.remise', $c) }}" wire:navigate class="{{ $actionDoc }} {{ $remise?->terminee_le ? 'text-emerald-300' : 'text-white/80' }} hover:bg-white/10" title="{{ $remise?->terminee_le ? 'Remise faite le '.$remise->terminee_le->format('d/m/Y').' par '.$remise->terminee_par : 'Checklist à faire avec le client après la signature' }}"><i class="bi {{ $remise?->terminee_le ? 'bi-check2-all' : 'bi-list-check' }}"></i> Remise</a>
                        </div>
                    @endif
                </div>

                @foreach ($docs as $doc => [$nom, $icone, $couleur, $sousTitre, $dispo])
                    <div class="{{ $tuileDoc }} {{ $dispo ? 'bg-surface ring-gray-200' : 'bg-gray-50 ring-gray-200' }}" wire:key="doc-{{ $doc }}">
                        <div class="flex items-start gap-2.5">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $dispo ? $couleur : 'bg-gray-200 text-gray-500' }}"><i class="bi {{ $dispo ? $icone : 'bi-lock' }} text-lg"></i></span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-900">{{ $nom }}</p>
                                <p class="text-[0.7rem] leading-snug text-gray-500">{{ $sousTitre }}</p>
                            </div>
                        </div>
                        @if ($doc === 'facture' && ! $facture && ! $c->estPreContrat() && $this->peutModifier())
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" wire:click="etablirFacture" wire:confirm="Établir la facture de ce contrat ? Elle reçoit le numéro suivant de l'année et ses montants ne changeront plus."
                                        class="{{ $actionDoc }} bg-marque-700 text-white hover:bg-marque-800"><i class="bi bi-file-earmark-plus"></i> Établir la facture</button>
                            </div>
                        @endif
                        @if ($dispo)
                            <div class="flex flex-wrap gap-1.5">
                                <a href="{{ route('contrats.document', ['reservation' => $c, 'document' => $doc, 'imprimer' => 1]) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js($nom), url: @js(route('contrats.document', ['reservation' => $c, 'document' => $doc])), imprimer: true })" class="{{ $actionDoc }} bg-marque-700 text-white hover:bg-marque-800" title="Imprimer : {{ mb_strtolower($nom) }}"><i class="bi bi-printer"></i> Imprimer</a>
                                <a href="{{ route('contrats.document', ['reservation' => $c, 'document' => $doc]) }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js($nom), url: $el.href })" class="{{ $actionDoc }} text-qp-700 hover:bg-qp-50"><i class="bi bi-eye"></i> Aperçu</a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Paiements de la salle --}}
        <section class="qp-carte flex flex-col border-t-4 border-t-emerald-500 p-5" aria-labelledby="carte-finance" x-data="{ payer: {{ $errors->has('montant') ? 'true' : 'false' }} }">
            <div class="{{ $titreCarte }}">
                <span class="w-9"></span>
                <h2 id="carte-finance" class="{{ $titre }}"><i class="bi bi-wallet2 text-emerald-600"></i> Paiements</h2>
                <span class="w-9"></span>
            </div>
            <div class="{{ $ligne }} border-b border-gray-100 pb-3">
                <span class="{{ $etiquette }}">Prix total de la salle</span>
                <span class="text-lg font-bold whitespace-nowrap text-gray-900 tabular-nums">{{ Format::montant($c->prix_total) }}</span>
            </div>

            <div class="my-3 flex flex-1 justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="mb-2 text-xs font-semibold tracking-wider text-gray-500 uppercase">Encaissements</p>
                    <ul class="space-y-1.5 text-xs">
                        @if ($avanceCreation > 0)
                            <li class="flex items-start justify-between gap-2 text-gray-600">
                                <span class="min-w-0"><i class="bi bi-person me-1 text-qp-500"></i>{{ ucfirst($c->ajoute_par ?: '—') }} <span class="block ps-4 text-[0.65rem] text-gray-400">{{ Format::date($c->date_creation, 'd/m/Y') }} · à la réservation</span></span>
                                <span class="font-semibold whitespace-nowrap text-emerald-700 tabular-nums">+ {{ Format::montant($avanceCreation, false) }}</span>
                            </li>
                        @endif
                        @foreach ($paiements as $p)
                            <li class="flex items-start justify-between gap-2 text-gray-600" wire:key="p{{ $p->id }}">
                                <span class="min-w-0"><i class="bi bi-person me-1 text-qp-500"></i>{{ ucfirst(explode('@', (string) $p->recu_par)[0] ?: '—') }} <span class="block ps-4 text-[0.65rem] text-gray-400">{{ Format::date($p->date_paiement, 'd/m/Y à H:i') }}</span></span>
                                <span class="font-semibold whitespace-nowrap text-emerald-700 tabular-nums">+ {{ Format::montant($p->montant, false) }}</span>
                            </li>
                        @endforeach
                        @if ($avanceCreation <= 0 && $paiements->isEmpty())
                            <li class="text-gray-400">Aucun encaissement.</li>
                        @endif
                    </ul>
                </div>
                <div class="flex shrink-0 flex-col justify-center gap-2 border-l border-dashed border-gray-200 pl-3 text-right">
                    <p class="text-[0.65rem] font-semibold tracking-wider text-gray-500 uppercase">Total encaissé</p>
                    <p class="-mt-1.5 text-lg font-bold whitespace-nowrap text-emerald-600 tabular-nums">{{ Format::montant($encaisse) }}</p>
                    @if ($this->peutEncaisser())
                        <button type="button" @click="payer = ! payer" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700" :aria-expanded="payer"><i class="bi bi-plus-lg"></i> Encaisser</button>
                    @endif
                </div>
            </div>

            @if ($this->peutEncaisser())
                <form wire:submit="encaisser" x-show="payer" x-cloak class="mb-3 rounded-xl bg-emerald-50 p-3">
                    <label for="montant" class="qp-label">Montant encaissé ({{ config('queenpark.devise') }})</label>
                    <div class="flex gap-2">
                        <input wire:model="montant" id="montant" type="number" step="0.001" min="0.001" max="{{ (float) $c->reste }}" required class="qp-champ font-semibold" placeholder="Ex. 500">
                        <button type="submit" class="qp-bouton shrink-0" wire:loading.attr="disabled" wire:target="encaisser"><i class="bi bi-check-lg"></i> Valider</button>
                    </div>
                    @error('montant') <p class="qp-erreur">{{ $message }}</p> @enderror
                    <button type="button" wire:click="$set('montant', '{{ (float) $c->reste }}')" class="mt-1.5 text-xs font-semibold text-emerald-800 hover:underline">Solder le reste ({{ Format::montant($c->reste) }})</button>
                </form>
            @endif

            <div class="mt-auto rounded-xl p-3 text-center {{ (float) $c->reste > 0 ? 'bg-red-50 ring-1 ring-red-100' : 'bg-emerald-50 ring-1 ring-emerald-100' }}">
                <p class="text-[0.65rem] font-semibold tracking-wider uppercase {{ (float) $c->reste > 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ (float) $c->reste > 0 ? 'Reste à payer' : 'Salle soldée' }}</p>
                <p class="text-xl font-bold whitespace-nowrap tabular-nums {{ (float) $c->reste > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ Format::montant($c->reste) }}</p>
            </div>
        </section>
    </div>

    {{-- ═══ Préparation du mariage remplie par le couple dans son espace client ═══ --}}
    @if ($preparation)
        @php
            $prep = (array) $preparation->donnees;
            $faits = array_intersect_key(\App\Models\PreparationMariage::CHECKLIST, array_flip((array) ($prep['checklist'] ?? [])));
        @endphp
        <section class="qp-carte mt-5 border-t-4 border-t-pink-400 p-5" x-data="{ ouvert: {{ $preparation->vu_equipe_a ? 'false' : 'true' }} }" aria-labelledby="titre-preparation">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="titre-preparation" class="font-semibold text-qp-900"><i class="bi bi-clipboard-heart me-1 text-pink-500"></i> Préparation du mariage
                    <span class="text-sm font-normal text-gray-500">· mise à jour le {{ $preparation->updated_at?->format('d/m/Y à H:i') }} · checklist {{ $preparation->avancement() }} %</span>
                    @unless ($preparation->vu_equipe_a)<span class="qp-badge ms-1 bg-pink-100 text-pink-800">Nouveau</span>@endunless
                </h2>
                <div class="flex gap-2">
                    @unless ($preparation->vu_equipe_a)
                        <button type="button" wire:click="preparationVue" class="qp-bouton-clair text-xs"><i class="bi bi-eye"></i> Marquer comme vue</button>
                    @endunless
                    <button type="button" x-on:click="ouvert = ! ouvert" class="qp-bouton-clair text-xs" x-bind:aria-expanded="ouvert"><span x-text="ouvert ? 'Replier' : 'Voir'"></span></button>
                </div>
            </div>
            <div x-show="ouvert" x-cloak class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                @foreach (\App\Models\PreparationMariage::CHAMPS as $cle => [$libelle, $type])
                    @continue(trim((string) ($prep[$cle] ?? '')) === '')
                    <div @class(['sm:col-span-2 lg:col-span-3' => $type === 'long'])>
                        <p class="text-xs font-semibold text-gray-500">{{ $libelle }}</p>
                        <p class="whitespace-pre-line text-gray-900">{{ $prep[$cle] }}</p>
                    </div>
                @endforeach
                @if ($faits)
                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="text-xs font-semibold text-gray-500">Déjà prêt</p>
                        <p class="text-gray-900">@foreach ($faits as $l)<span class="me-1 mb-1 inline-block rounded-full bg-emerald-50 px-2 py-0.5 text-xs text-emerald-800"><i class="bi bi-check2"></i> {{ $l }}</span>@endforeach</p>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ═══ Historique des modifications (replié) ═══ --}}
    <section class="mt-5" x-data="{ ouvert: false }" aria-labelledby="titre-historique">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 id="titre-historique" class="text-sm font-semibold tracking-wide text-gray-500 uppercase"><i class="bi bi-clock-history me-1"></i> Historique des modifications <span class="font-normal normal-case text-gray-400">({{ $c->historique->count() }})</span></h2>
            <button type="button" @click="ouvert = ! ouvert" class="qp-bouton-clair py-1.5 text-sm" :aria-expanded="ouvert" aria-controls="historique">
                <i class="bi" :class="ouvert ? 'bi-chevron-up' : 'bi-chevron-down'"></i> <span x-text="ouvert ? 'Masquer' : 'Afficher'">Afficher</span></button>
        </div>
        <div id="historique" x-show="ouvert" x-cloak class="overflow-x-auto rounded-xl bg-surface shadow-sm ring-1 ring-trait">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-[0.7rem] font-semibold tracking-wider text-gray-500 uppercase">
                    <tr class="border-b border-trait">
                        <th class="w-[15%] px-4 py-2.5">Date</th><th class="w-[13%] px-4 py-2.5">Par</th><th class="w-[22%] px-4 py-2.5">Modification</th>
                        <th class="w-[25%] px-4 py-2.5">Avant</th><th class="w-[25%] px-4 py-2.5">Après</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($c->historique as $h)
                        <tr class="border-b border-trait align-top last:border-0" wire:key="h{{ $h->id }}">
                            <td class="px-4 py-2.5 whitespace-nowrap text-gray-500 tabular-nums">{{ Format::date($h->date_modification, 'd/m/Y H:i') }}</td>
                            <td class="px-4 py-2.5 font-medium text-gray-700">{{ ucfirst(explode('@', (string) $h->modifie_par)[0] ?: '—') }}</td>
                            <td class="px-4 py-2.5 font-semibold text-gray-900">{{ HistoriqueModification::texte($h->action) }}</td>
                            @if ($h->details_ancien || $h->details_nouveau)
                                <td class="px-4 py-2.5 whitespace-pre-line"><span class="block rounded-lg bg-red-50 px-2 py-1 text-red-800">{{ $h->details_ancien ? HistoriqueModification::texte($h->details_ancien) : '—' }}</span></td>
                                <td class="px-4 py-2.5 whitespace-pre-line"><span class="block rounded-lg bg-emerald-50 px-2 py-1 text-emerald-800">{{ $h->details_nouveau ? HistoriqueModification::texte($h->details_nouveau) : '—' }}</span></td>
                            @else
                                <td colspan="2" class="px-4 py-2.5 text-xs text-gray-400">—</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-gray-400"><i class="bi bi-shield-check mb-1 block text-2xl"></i> Aucune modification sur ce contrat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- ═══ Planning de la soirée : tous les services ═══ --}}
    <x-qp.planning-soiree :planning="$planning" class="mt-5" />
    @unless ($c->estPreContrat() || $c->estAnnulee())
        <div class="mt-3"><livewire:salles.distribution :contrat-id="$c->id" :key="'distribution-'.$c->id" /></div>
    @endunless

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
                            <input wire:model="evenement.noms_maries" x-noms-maries id="ev-maries" type="text" maxlength="150" placeholder="Prénom &amp; Prénom" class="qp-champ">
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

    {{-- ═══ Fiche d'un service associé, dans une fenêtre ═══ --}}
    @if ($serviceOuvert && ($srvOuvert = $c->services->firstWhere('id', $serviceOuvert)))
        <div class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-marque-950/50 p-2 backdrop-blur-sm sm:p-6" wire:key="fenetre-service-{{ $srvOuvert->id }}"
             x-data x-on:keydown.escape.window="if (! document.querySelector('[aria-labelledby=titre-document]') && Date.now() - (window.qpDocumentFermeA || 0) > 300) $wire.fermerService()" role="dialog" aria-modal="true" aria-label="{{ $srvOuvert->libelleService() }}">
            <div class="relative w-full max-w-6xl rounded-2xl bg-fond p-4 shadow-2xl sm:p-6">
                <button type="button" wire:click="fermerService" class="qp-bouton-icone absolute top-3 right-3 z-10 bg-surface shadow" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                @if ($srvOuvert->type_service === 'limousine')
                    <livewire:limousine.fiche :reservation="$srvOuvert" :dans-fenetre="true" :key="'fiche-srv-'.$srvOuvert->id" />
                @else
                    <livewire:services-lies.fiche :reservation="$srvOuvert" :dans-fenetre="true" :key="'fiche-srv-'.$srvOuvert->id" />
                @endif
            </div>
        </div>
    @endif

    {{-- ═══ Écran d'accueil : affiche des mariés (image couchée 1920 × 1080, l'écran de la salle est vertical) ═══ --}}
    @once
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&family=El+Messiri:wght@500;700&family=Cormorant+Garamond:ital,wght@1,400&display=swap">
    @endonce
    <div wire:ignore x-data="afficheEcran(@js($this->affiche()), @js(asset('js/affiche-maries.js').'?v='.filemtime(public_path('js/affiche-maries.js'))))"
         x-on:ouvrir-affiche.window="ouvrir()" x-on:keydown.escape.window="ouvert = false">
        <template x-if="ouvert">
            <div class="fixed inset-0 z-[70] flex items-center justify-center bg-marque-950/60 p-3 backdrop-blur-sm" x-on:click.self="ouvert = false"
                 role="dialog" aria-modal="true" aria-labelledby="titre-affiche">
                <div class="w-full max-w-[min(92vw,140vh)] overflow-hidden rounded-2xl bg-surface shadow-2xl">
                    <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 px-4 py-3">
                        <h2 id="titre-affiche" class="font-bold text-gray-900"><i class="bi bi-image text-[#d4af37]"></i> Écran d'accueil</h2>
                        <button type="button" x-on:click="telecharger()" x-bind:disabled="! pret" class="qp-bouton ms-auto"><i class="bi bi-cloud-arrow-down-fill"></i> Télécharger l'image</button>
                        <button type="button" x-on:click="ouvert = false" class="qp-bouton-icone" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <div class="bg-gray-300 p-3">
                        <canvas x-init="dessiner($el)" width="1920" height="1080" class="block h-auto w-full bg-white" aria-label="Aperçu de l'affiche"></canvas>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
