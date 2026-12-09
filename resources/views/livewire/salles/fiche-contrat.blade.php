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
    $puce = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-bold whitespace-nowrap transition hover:shadow-sm';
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

    {{-- ═══ En-tête (disposition de l'ancien voir_contrat.php) ═══ --}}
    <header class="relative overflow-hidden rounded-2xl border-b-[5px] border-[#d4af37] px-4 pt-16 pb-6 text-center text-white shadow-sm sm:px-6 lg:pt-7 {{ $c->estPreContrat() ? 'bg-slate-800' : 'bg-marque-900' }}">
        <a href="{{ route('salles') }}" wire:navigate class="absolute top-4 left-4 inline-flex items-center gap-1.5 rounded-full border border-white/70 px-3 py-1 text-xs font-bold text-white transition hover:bg-white/10">
            <i class="bi bi-arrow-left"></i> Retour au planning</a>

        @unless ($c->estPreContrat())
            <div class="mx-auto mb-5 w-full max-w-xs lg:absolute lg:top-4 lg:right-4 lg:mb-0 lg:w-44">
                <livewire:salles.jour-j :contrat-id="$c->id" affichage="entete" :key="'jour-j-'.$c->id" />
            </div>
        @endunless

        <p class="text-xs font-extrabold tracking-[0.2em] text-[#d4af37] uppercase">{{ $c->estPreContrat() ? 'Pré-réservation' : 'Contrat salle' }}</p>
        <p class="mt-1.5"><span class="rounded-full bg-white/15 px-3 py-0.5 text-xs font-bold tabular-nums">N° {{ $c->numero ?? $c->id }}</span></p>
        <h1 class="mt-1 font-serif text-3xl font-bold sm:text-4xl">🏰 {{ $c->salle?->nom ?? 'Salle inconnue' }}</h1>
        <p class="mt-2 text-white/80">Date : <strong class="font-extrabold text-white">{{ ucfirst(Format::date($c->date_reservation)) }}</strong></p>
        @if ($c->noms_maries)<p class="mt-1 text-lg font-bold">👩‍❤️‍👨 {{ $c->noms_maries }}</p>@endif
        <div class="mt-3 flex flex-wrap items-center justify-center gap-2 text-sm font-semibold">
            @if ($annule)
                <span class="rounded-full bg-red-600 px-3 py-1">{{ $c->estPreContrat() ? 'Pré-réservation annulée' : 'Contrat annulé' }}</span>
            @elseif ($c->estPreContrat())
                <span class="rounded-full bg-amber-400 px-3 py-1 text-amber-950">Pré-réservation</span>
            @else
                <span class="rounded-full bg-emerald-600 px-3 py-1">Contrat enregistré</span>
            @endif
            <span class="rounded-full bg-white/20 px-3 py-1"><i class="bi bi-person-check-fill"></i> Créé par : {{ ucfirst($c->ajoute_par ?: '—') }}</span>
            <span class="text-xs font-normal text-white/60">le {{ Format::date($c->date_creation, 'd/m/Y à H\hi') }}</span>
        </div>
        <div class="mt-2 flex justify-center [&_a]:text-white"><x-qp.lien-discussion :reservation="$c" /></div>

        @if ($equipe->isNotEmpty())
            <div class="mt-5 flex flex-wrap items-center justify-center gap-3 border-t border-white/15 pt-4">
                <span class="text-sm font-bold text-amber-300"><i class="bi bi-people-fill"></i> Équipe :</span>
                @foreach ($equipe as $srv)
                    @php $photo = PersonnelService::urlPhoto($srv->photo); @endphp
                    <div class="w-14 text-center" title="{{ $srv->nom }}" wire:key="eq-{{ $srv->id }}">
                        @if ($photo)
                            <img src="{{ $photo }}" alt="" class="mx-auto size-9 rounded-full border-2 border-white object-cover shadow-sm">
                        @else
                            <span class="mx-auto flex size-9 items-center justify-center rounded-full border-2 border-white bg-marque-600 text-xs font-bold uppercase">{{ mb_substr($srv->nom, 0, 2) }}</span>
                        @endif
                        <p class="mt-1 truncate text-[0.65rem] font-bold text-white/85">{{ ucfirst($srv->nom) }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($evaluation && ($evaluation->note_salle || $evaluation->note_service))
            <div class="mt-3 flex flex-wrap justify-center gap-x-6 gap-y-1">
                @if ($evaluation->note_salle)<span><span class="me-2 text-xs font-bold text-white/60 uppercase">Note salle :</span><x-qp.etoiles :note="$evaluation->note_salle" class="text-lg" /></span>@endif
                @if ($evaluation->note_service)<span><span class="me-2 text-xs font-bold text-white/60 uppercase">Note service :</span><x-qp.etoiles :note="$evaluation->note_service" class="text-lg" /></span>@endif
            </div>
        @endif
    </header>

    {{-- Bandeaux d'état --}}
    @if ($annule)
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white">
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
            <p class="mt-2 rounded-xl bg-sky-100 px-5 py-2.5 text-sm text-sky-900">
                <i class="bi bi-info-circle me-1"></i> <b>Salle annulée, services gardés</b> (contrats séparés) : {{ $this->servicesGardes->map->libelleService()->join(', ') }}.
                Leur date, lieu et heure se changent sur leur propre page.
            </p>
        @endif
    @elseif ($c->estPreContrat())
        <p class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-amber-400 px-5 py-2.5 text-sm font-semibold text-amber-950">
            <span><i class="bi bi-hourglass-split me-1"></i> Date limite de paiement : {{ Format::date($c->date_limite, 'l j F Y') }} — la salle sera libérée ensuite.</span>
            @if ($c->delaiDepasse())
                <span>Délai dépassé</span>
            @elseif (auth()->user()->peutVoirUne(['pre_reservation', 'salle']) && ! auth()->user()->estPartenaire())
                <a href="{{ route('pre-reservations.valider', $c) }}" wire:navigate class="rounded-lg bg-surface/70 px-3 py-1 hover:bg-surface"><i class="bi bi-check2-circle"></i> Valider en contrat · date limite · annuler</a>
            @endif
        </p>
    @endif

    {{-- ═══ Ajouter au contrat ═══ --}}
    @unless ($annule)
        @php $types = ['limousine' => ['Limousine', '🚗'], 'troupe' => ['Troupe', '🎸'], 'prestation' => ['Prestation', '✨'], 'photographe' => ['Photographe', '📷']]; @endphp
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2 rounded-xl border border-trait bg-surface px-4 py-3 shadow-sm">
            <span class="me-2 text-sm font-bold text-gray-500">Ajouter au contrat :</span>
            @foreach ($types as $type => [$libelle, $emoji])
                @php $present = $c->services->contains(fn ($s) => $s->type_service === $type && ! $s->estAnnulee()); @endphp
                @if (isset($ajouts[$type]))
                    <a href="{{ $ajouts[$type][2] }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-lg border-2 border-gray-200 bg-surface px-4 py-1.5 text-sm font-bold text-gray-700 transition hover:-translate-y-0.5 hover:border-[#d4af37]">
                        @if ($present)<i class="bi bi-check-circle-fill text-emerald-600"></i>@else<span aria-hidden="true">{{ $emoji }}</span>@endif {{ $libelle }}@if ($present) <i class="bi bi-plus text-gray-400" title="En ajouter un autre"></i>@endif</a>
                @elseif ($present)
                    <span class="inline-flex items-center gap-1.5 rounded-lg border-2 border-emerald-500 bg-emerald-50 px-4 py-1.5 text-sm font-bold text-emerald-800"><i class="bi bi-check-circle-fill"></i> {{ $libelle }}</span>
                @endif
            @endforeach
        </div>
    @endunless

    {{-- ═══ Services supplémentaires inclus ═══ --}}
    @if ($c->services->isNotEmpty())
        <section class="mt-5" aria-labelledby="titre-services">
            <h2 id="titre-services" class="mb-2 text-sm font-bold tracking-wide text-gray-500 uppercase"><i class="bi bi-plus-square-fill me-1"></i> Services supplémentaires inclus</h2>
            <div class="overflow-x-auto rounded-lg border border-trait bg-surface">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-bold tracking-wide text-gray-600 uppercase">
                        <tr class="border-b-2 border-trait">
                            <th class="px-3 py-2">Service</th><th class="px-3 py-2">Horaires / infos</th><th class="px-3 py-2">Description</th><th class="px-3 py-2">Options</th>
                            <th class="px-3 py-2 text-center text-red-600">Reste (TND)</th><th class="px-3 py-2 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($c->services as $s)
                            @php
                                $o = json_decode((string) $s->options_choisies, true);
                                $o = is_array($o) ? $o : [];
                                $d = DetailsService::depuis($s);
                                $srvAnnule = $s->estAnnulee();
                            @endphp
                            <tr class="border-b border-trait font-semibold last:border-0 {{ $srvAnnule ? 'opacity-60' : '' }}" wire:key="srv{{ $s->id }}">
                                @switch ($s->type_service)
                                    @case ('limousine')
                                        @php $t = TrajetLimousine::depuis($s); @endphp
                                        <td class="px-3 py-2"><span aria-hidden="true">🚗</span> {{ $t->voiture }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap"><i class="bi bi-clock text-gray-400"></i> {{ Format::heure($s->heure_debut) }}</td>
                                        <td class="px-3 py-2">
                                            <div class="flex flex-wrap items-center gap-1">
                                                @foreach ($t->etapes as $e)
                                                    <a href="{{ $carte($e['nom'], $e['coords']) }}" target="_blank" rel="noopener" class="{{ $puce }} {{ $e['coords'] ? 'border-sky-500 text-sky-700' : 'border-gray-400 text-gray-600' }}" title="Ouvrir dans Maps"><i class="bi {{ $e['coords'] ? 'bi-geo-alt-fill' : 'bi-geo-alt' }}"></i> {{ $e['nom'] }}</a>
                                                    <i class="bi bi-arrow-right text-xs text-gray-400"></i>
                                                @endforeach
                                                <a href="{{ $t->lienArrivee() ?: $carte($t->arrivee ?: 'Queen Park') }}" target="_blank" rel="noopener" class="{{ $puce }} border-sky-600 bg-sky-600 text-white"><i class="bi bi-flag-fill"></i> {{ $t->arrivee ?: 'Queen Park' }}</a>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2">
                                            @if ($t->aRetour)
                                                <span class="rounded bg-sky-600 px-1.5 py-0.5 text-xs text-white">Retour : oui</span>
                                                @if ($t->retour['nom'])<a href="{{ $carte($t->retour['nom'], $t->retour['coords']) }}" target="_blank" rel="noopener" class="{{ $puce }} mt-1 border-cyan-500 text-cyan-700"><i class="bi bi-arrow-return-left"></i> {{ $t->retour['nom'] }}</a>@endif
                                            @else
                                                <span class="rounded border border-gray-200 px-1.5 py-0.5 text-xs text-gray-500">Retour : non</span>
                                            @endif
                                        </td>
                                        @break
                                    @case ('troupe')
                                        <td class="px-3 py-2"><span aria-hidden="true">🎸</span> {{ $o['nom_troupe'] ?? 'Troupe' }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap"><i class="bi bi-clock text-gray-400"></i> {{ Format::heure($s->heure_debut) }} – {{ Format::heure($s->heure_fin) }}</td>
                                        <td class="px-3 py-2">@if ($d->musiciens)<i class="bi bi-people-fill text-gray-400"></i> {{ $d->musiciens }} musiciens @else <span class="text-gray-400">—</span>@endif</td>
                                        <td class="px-3 py-2">@if ($d->chanteurs)<span class="rounded bg-gray-800 px-1.5 py-0.5 text-xs text-white" aria-hidden="true">🎤</span> {{ implode(', ', $d->chanteurs) }}@else<span class="text-gray-400">—</span>@endif</td>
                                        @break
                                    @case ('prestation')
                                        <td class="px-3 py-2"><span aria-hidden="true">✨</span> Prestation artistique</td>
                                        <td class="px-3 py-2 whitespace-nowrap"><i class="bi bi-box-arrow-in-right text-gray-400"></i> Entrée : {{ Format::heure($s->heure_debut) }}</td>
                                        <td class="px-3 py-2 text-base font-bold">{{ $d->artiste ?: '—' }}</td>
                                        <td class="px-3 py-2">@unless ($srvAnnule)<span class="rounded bg-amber-400 px-1.5 py-0.5 text-xs text-amber-950">Confirmé</span>@endunless</td>
                                        @break
                                    @case ('photographe')
                                        <td class="px-3 py-2"><span aria-hidden="true">📷</span> Photographe</td>
                                        <td class="px-3 py-2 whitespace-nowrap"><i class="bi bi-calendar-check text-gray-400"></i> Date du mariage</td>
                                        <td class="px-3 py-2 text-base font-bold"><i class="bi bi-camera-fill text-slate-500"></i> {{ $d->pack ?: '—' }}</td>
                                        <td class="px-3 py-2">@unless ($srvAnnule)<span class="rounded bg-slate-500 px-1.5 py-0.5 text-xs text-white">Confirmé</span>@endunless</td>
                                        @break
                                    @default
                                        <td class="px-3 py-2" colspan="4">{{ $s->libelleService() }}</td>
                                @endswitch
                                <td class="px-3 py-2 text-center text-base font-bold tabular-nums">
                                    @if ($srvAnnule)<span class="rounded bg-red-600 px-2 py-0.5 text-xs text-white">Annulé</span>
                                    @elseif ((float) $s->reste <= 0.0005)<span class="rounded bg-emerald-600 px-2 py-0.5 text-xs text-white"><i class="bi bi-check-circle-fill"></i> Payé</span>
                                    @else<span class="text-red-600">{{ Format::montant($s->reste, false) }}</span>@endif
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex justify-center gap-1">
                                        @if (! $srvAnnule && (float) $s->reste > 0.0005)
                                            <a href="{{ $this->lienService($s) }}" wire:navigate class="rounded-lg border border-emerald-500 px-2 py-1 text-emerald-700 hover:bg-emerald-50" title="Ajouter un paiement (sur la fiche du service)" aria-label="Paiement {{ $s->libelleService() }}"><i class="bi bi-cash"></i></a>
                                        @endif
                                        <a href="{{ $this->lienService($s) }}" wire:navigate class="rounded-lg border border-qp-400 px-2 py-1 text-qp-700 hover:bg-qp-50" title="Détails / modifier" aria-label="Détails {{ $s->libelleService() }}"><i class="bi bi-box-arrow-up-right"></i></a>
                                        @if (auth()->user()->peutVoir('annulation') && ! auth()->user()->estPartenaire())
                                            @if ($srvAnnule)
                                                <a href="{{ route('annulations.feuille', $s) }}" target="_blank" class="rounded-lg border border-red-400 px-2 py-1 text-red-700 hover:bg-red-50" title="Feuille d'annulation" aria-label="Feuille d'annulation"><i class="bi bi-file-earmark-x"></i></a>
                                            @else
                                                <button type="button" wire:click="ouvrirAnnulationService({{ $s->id }})" class="rounded-lg border border-red-400 px-2 py-1 text-red-700 hover:bg-red-50" title="Annuler ce service" aria-label="Annuler ce service"><i class="bi bi-x-octagon"></i></button>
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

    {{-- ═══ Les 3 cartes : Client · Détails salle · Finance ═══ --}}
    @php
        $ligne = 'flex justify-between gap-3 py-1 text-sm';
        $etiquette = 'font-semibold text-gray-500';
        $valeur = 'text-right font-bold text-gray-900';
        $titreCarte = 'mb-3 flex items-center justify-between gap-2 border-b-2 border-gray-100 pb-2.5';
        $titre = 'flex-1 text-center text-[0.95rem] font-extrabold tracking-wide text-gray-800 uppercase';
        $boutonIcone = 'rounded-lg p-1.5 text-lg transition';
    @endphp
    <div class="mt-5 grid gap-4 lg:grid-cols-3">
        {{-- Client --}}
        <section class="qp-carte flex flex-col border-t-4 border-t-sky-400 p-4" aria-labelledby="carte-client">
            <div class="{{ $titreCarte }}">
                <span class="w-8"></span>
                <h2 id="carte-client" class="{{ $titre }}"><i class="bi bi-person-vcard-fill text-sky-500"></i> Client</h2>
                @if ($peutModifier)
                    <button type="button" wire:click="modifierClient" class="{{ $boutonIcone }} text-sky-600 hover:bg-sky-50" title="Modifier le client" aria-label="Modifier le client"><i class="bi bi-pencil-square"></i></button>
                @else<span class="w-8"></span>@endif
            </div>
            <div class="{{ $ligne }}"><span class="{{ $etiquette }}">CIN :</span><span class="{{ $valeur }}">{{ $c->cin ?: '---' }}</span></div>
            <div class="{{ $ligne }}"><span class="{{ $etiquette }}">Délivrée le :</span><span class="{{ $valeur }}">{{ $c->date_delivrance?->format('d/m/Y') ?? '---' }}</span></div>
            <div class="{{ $ligne }}"><span class="{{ $etiquette }}">Nom et prénom :</span><span class="{{ $valeur }} text-qp-700">{{ $c->nom_complet ?: '---' }}</span></div>
            @foreach (['telephone' => 'Tél 1', 'telephone2' => 'Tél 2', 'telephone3' => 'Tél 3'] as $champ => $label)
                @if ($c->{$champ} || $champ === 'telephone')
                    <div class="{{ $ligne }}"><span class="{{ $etiquette }}">{{ $label }} :</span>
                        <span class="{{ $valeur }}">@if ($c->{$champ})<a href="tel:{{ preg_replace('/[^\d+]/', '', \App\Support\Telephone::decouper($c->{$champ})[0]) }}" class="hover:text-qp-700">{{ $c->{$champ} }}</a>@else --- @endif</span></div>
                @endif
            @endforeach
            <div class="mt-1 flex flex-col py-1 text-sm"><span class="{{ $etiquette }} mb-0.5">Adresse & wilaya :</span>
                <span class="font-bold text-gray-900">{{ $c->adresse ?: '---' }}@if ($c->wilaya) – <span class="text-sky-600">{{ $c->wilaya }}</span>@endif</span></div>
            @if ($c->whatsapp)
                <div class="{{ $ligne }}"><span class="{{ $etiquette }}"><i class="bi bi-whatsapp text-emerald-600"></i> WhatsApp :</span><span class="{{ $valeur }}">{{ $c->whatsapp }}</span></div>
            @endif
            @if ($c->email)
                <div class="{{ $ligne }}"><span class="{{ $etiquette }}">E-mail :</span>
                    <span class="{{ $valeur }} break-all">{{ $c->email }}@can('email') <a href="{{ route('emails', ['contrat' => $c->id]) }}" wire:navigate class="ms-1 whitespace-nowrap text-qp-700 hover:underline"><i class="bi bi-envelope"></i> Écrire</a>@endcan</span></div>
            @endif
        </section>

        {{-- Détails salle --}}
        <section class="qp-carte flex flex-col border-t-4 border-t-[#d4af37] p-4" aria-labelledby="carte-salle">
            <div class="{{ $titreCarte }}">
                @if ($annule && ! $c->estPreContrat() && auth()->user()->peutVoir('annulation'))
                    <a href="{{ route('annulations.feuille', $c) }}" target="_blank" class="{{ $boutonIcone }} text-red-600 hover:bg-red-50" title="Feuille d'annulation (à signer)" aria-label="Feuille d'annulation"><i class="bi bi-file-earmark-x"></i></a>
                @elseif ($this->peutAnnuler())
                    <button type="button" wire:click="ouvrirAnnulation" class="{{ $boutonIcone }} text-red-600 hover:bg-red-50" title="Annuler le contrat" aria-label="Annuler le contrat"><i class="bi bi-x-octagon"></i></button>
                @else<span class="w-8"></span>@endif
                <h2 id="carte-salle" class="{{ $titre }}"><i class="bi bi-stars text-amber-500"></i> Détails salle @if ($annule)<span class="ms-1 rounded bg-red-600 px-1.5 py-0.5 align-middle text-xs text-white normal-case">Annulé</span>@endif</h2>
                @if ($peutModifier)
                    <button type="button" wire:click="modifierEvenement" class="{{ $boutonIcone }} text-amber-600 hover:bg-amber-50" title="Modifier salle, date, prix…" aria-label="Modifier la salle"><i class="bi bi-pencil-square"></i></button>
                @else<span class="w-8"></span>@endif
            </div>
            <div class="{{ $ligne }}"><span class="{{ $etiquette }}">Espace :</span><span class="{{ $valeur }}">{{ $c->salle?->nom ?? '---' }}</span></div>
            <div class="{{ $ligne }}"><span class="{{ $etiquette }}">Date :</span><span class="{{ $valeur }}">{{ $c->date_reservation->format('d/m/Y') }}</span></div>
            <div class="{{ $ligne }}"><span class="{{ $etiquette }}">Horaires :</span><span class="{{ $valeur }} text-emerald-700">{{ Format::heure($c->heure_debut) }} ➔ {{ Format::heure($c->heure_fin) }}</span></div>
            <div class="{{ $ligne }}"><span class="{{ $etiquette }}">Type d'événement :</span><span class="rounded bg-sky-200 px-2 py-0.5 text-xs font-bold text-sky-950">{{ $c->typeEvenement() ?: 'Non spécifié' }}</span></div>
            <div class="{{ $ligne }}"><span class="{{ $etiquette }}">Les mariés :</span><span class="{{ $valeur }} text-red-600">{{ $c->noms_maries ?: '---' }}</span></div>
            <div class="{{ $ligne }}"><span class="{{ $etiquette }}">Invités :</span><span class="{{ $valeur }}">{{ $c->nombre_invites ?: 0 }} personnes</span></div>

            <p class="{{ $etiquette }} mt-2 mb-1 border-b border-gray-100 pb-1 text-sm">Options choisies :</p>
            @forelse ($c->optionsSalle() as $opt)
                <p class="mb-1 text-sm font-bold"><i class="bi bi-check-circle-fill me-1 text-emerald-600"></i> {{ $opt }}</p>
            @empty
                <p class="mb-2 text-sm text-gray-400">Aucune option</p>
            @endforelse

            <div class="mt-auto border-t border-amber-300/60 pt-3">
                <p class="text-sm font-bold text-gray-800"><i class="bi bi-megaphone-fill me-1 text-amber-500"></i> D'où avez-vous connu Queen Park ? :</p>
                @if ($c->source_client)
                    <p class="mt-1 font-extrabold text-qp-700">{{ $c->source_client }}</p>
                @else
                    <p class="mt-1 text-sm text-gray-400">Non renseigné (لم يتم التعمير)</p>
                @endif
            </div>
        </section>

        {{-- Finance (salle) --}}
        <section class="qp-carte flex flex-col border-t-4 border-t-emerald-500 p-4" aria-labelledby="carte-finance" x-data="{ payer: {{ $errors->has('montant') ? 'true' : 'false' }} }">
            <div class="{{ $titreCarte }}">
                <span class="w-8"></span>
                <h2 id="carte-finance" class="{{ $titre }}"><i class="bi bi-wallet2 text-emerald-600"></i> Finance (salle)</h2>
                <span class="w-8"></span>
            </div>
            <div class="mb-3 flex items-center justify-between border-b border-gray-100 pb-2">
                <span class="{{ $etiquette }}">Prix total :</span>
                <span class="text-lg font-extrabold whitespace-nowrap text-gray-900 tabular-nums">{{ Format::montant($c->prix_total) }}</span>
            </div>

            <div class="mb-3 flex flex-1 justify-between gap-2 border-b border-gray-100 pb-3">
                <div class="min-w-0 flex-1">
                    <p class="mb-2 font-semibold text-gray-800">Avance payée :</p>
                    <ul class="space-y-1 text-xs">
                        @if ($avanceCreation > 0)
                            <li class="flex items-center justify-between gap-2 border-b border-gray-50 pb-1 text-gray-500">
                                <span class="min-w-0"><i class="bi bi-person-fill me-1 text-qp-500"></i>{{ ucfirst($c->ajoute_par ?: '—') }} <span class="block ps-4 text-[0.65rem]">{{ Format::date($c->date_creation, 'd/m/y') }} · création</span></span>
                                <span class="font-bold whitespace-nowrap text-emerald-700 tabular-nums">+{{ Format::montant($avanceCreation, false) }}</span>
                            </li>
                        @endif
                        @foreach ($paiements as $p)
                            <li class="flex items-center justify-between gap-2 border-b border-gray-50 pb-1 text-gray-500" wire:key="p{{ $p->id }}">
                                <span class="min-w-0"><i class="bi bi-person-fill me-1 text-qp-500"></i>{{ ucfirst(explode('@', (string) $p->recu_par)[0] ?: '—') }} <span class="block ps-4 text-[0.65rem]">{{ Format::date($p->date_paiement, 'd/m/y H:i') }}</span></span>
                                <span class="font-bold whitespace-nowrap text-emerald-700 tabular-nums">+{{ Format::montant($p->montant, false) }}</span>
                            </li>
                        @endforeach
                        @if ($avanceCreation <= 0 && $paiements->isEmpty())
                            <li class="text-gray-400">Aucun paiement.</li>
                        @endif
                    </ul>
                </div>
                <div class="flex shrink-0 flex-col justify-center gap-2 border-l-2 border-dashed border-gray-200 pl-3 text-right">
                    <p class="text-lg font-extrabold whitespace-nowrap text-emerald-600 tabular-nums">{{ Format::montant($encaisse) }}</p>
                    @if ($this->peutEncaisser())
                        <button type="button" @click="payer = ! payer" class="inline-flex items-center justify-center gap-1 rounded-lg bg-emerald-600 px-2 py-1 text-xs font-bold text-white shadow-sm hover:bg-emerald-700" :aria-expanded="payer"><i class="bi bi-plus-lg"></i> Ajouter</button>
                    @endif
                    @if (round($encaisse, 3) >= $avanceMin)
                        <a href="{{ route('contrats.location', ['reservation' => $c, 'imprimer' => 1]) }}" target="_blank" class="inline-flex items-center justify-center gap-1 rounded-lg bg-gray-900 px-2 py-1 text-xs font-bold text-amber-400 shadow-sm hover:bg-black" title="Imprimer le contrat (A4 paysage)"><i class="bi bi-file-earmark-text-fill"></i> Contrat</a>
                        <a href="{{ route('contrats.location', $c) }}" target="_blank" class="text-center text-[0.7rem] font-semibold text-qp-700 hover:underline">Voir avant d'imprimer</a>
                    @else
                        <p class="text-center text-[0.7rem] leading-tight text-gray-500" title="Le contrat apparaît quand l'avance atteint {{ number_format($avanceMin, 0, ',', ' ') }} TND">
                            <i class="bi bi-lock-fill"></i> Contrat dès {{ number_format($avanceMin, 0, ',', ' ') }} TND d'avance<br>(manque {{ Format::montant($avanceMin - $encaisse) }})</p>
                    @endif
                </div>
            </div>

            @if ($this->peutEncaisser())
                <form wire:submit="encaisser" x-show="payer" x-cloak class="mb-3 rounded-xl bg-emerald-50 p-3">
                    <label for="montant" class="qp-label">Nouveau paiement ({{ config('queenpark.devise') }})</label>
                    <div class="flex gap-2">
                        <input wire:model="montant" id="montant" type="number" step="0.001" min="0.001" max="{{ (float) $c->reste }}" required class="qp-champ font-semibold" placeholder="Ex. 500">
                        <button type="submit" class="qp-bouton shrink-0" wire:loading.attr="disabled" wire:target="encaisser"><i class="bi bi-check-lg"></i> Encaisser</button>
                    </div>
                    @error('montant') <p class="qp-erreur">{{ $message }}</p> @enderror
                    <button type="button" wire:click="$set('montant', '{{ (float) $c->reste }}')" class="mt-1.5 text-xs font-semibold text-emerald-800 hover:underline">Solder ({{ Format::montant($c->reste) }})</button>
                </form>
            @endif

            <div class="mt-auto rounded-lg border border-red-200 bg-gray-50 p-2 text-center">
                <p class="text-xs font-semibold tracking-wide text-red-600 uppercase">Reste à payer</p>
                <p class="text-xl font-extrabold whitespace-nowrap tabular-nums {{ (float) $c->reste > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ Format::montant($c->reste) }}</p>
            </div>
        </section>
    </div>

    {{-- ═══ Historique des modifications (replié) ═══ --}}
    <section class="mt-5" x-data="{ ouvert: false }" aria-labelledby="titre-historique">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 id="titre-historique" class="font-bold text-gray-600"><i class="bi bi-clock-history"></i> Historique des modifications <span class="text-sm font-normal text-gray-400">({{ $c->historique->count() }})</span></h2>
            <button type="button" @click="ouvert = ! ouvert" class="qp-bouton-clair py-1.5 text-sm" :aria-expanded="ouvert" aria-controls="historique"><i class="bi bi-chevron-expand"></i> Afficher / masquer</button>
        </div>
        <div id="historique" x-show="ouvert" x-cloak class="overflow-x-auto rounded-2xl bg-surface shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-900 text-center text-white">
                    <tr>
                        <th class="w-[15%] px-2 py-3">Date & heure</th><th class="w-[15%] py-3">Modifié par</th><th class="w-[20%] py-3">Action</th>
                        <th class="w-[25%] py-3 text-amber-300"><i class="bi bi-arrow-left-circle"></i> Ancien (avant)</th><th class="w-[25%] py-3 text-sky-300"><i class="bi bi-arrow-right-circle"></i> Nouveau (après)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($c->historique as $h)
                        <tr class="border-b border-trait" wire:key="h{{ $h->id }}">
                            <td class="px-2 py-2 text-center font-bold text-gray-500">{{ Format::date($h->date_modification, 'd/m/Y à H:i') }}</td>
                            <td class="py-2 text-center"><span class="rounded-full bg-gray-500 px-2 py-0.5 text-xs text-white"><i class="bi bi-person-fill"></i> {{ ucfirst(explode('@', (string) $h->modifie_par)[0] ?: '—') }}</span></td>
                            <td class="py-2 text-center font-bold text-gray-900">{{ HistoriqueModification::texte($h->action) }}</td>
                            @if ($h->details_ancien || $h->details_nouveau)
                                <td class="border-r-2 border-gray-200 bg-red-50 px-2 py-2 leading-relaxed whitespace-pre-line text-red-700">{{ $h->details_ancien ? HistoriqueModification::texte($h->details_ancien) : '---' }}</td>
                                <td class="bg-emerald-50 px-2 py-2 leading-relaxed font-bold whitespace-pre-line text-emerald-700">{{ $h->details_nouveau ? HistoriqueModification::texte($h->details_nouveau) : '---' }}</td>
                            @else
                                <td colspan="2" class="bg-gray-50 py-2 text-center text-xs text-gray-400"><i class="bi bi-info-circle"></i> Détails non disponibles</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center font-bold text-gray-400"><i class="bi bi-shield-check mb-2 block text-2xl"></i> Aucune modification n'a été effectuée sur ce contrat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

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
