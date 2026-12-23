{{-- Une fête d'un partenaire (troupe, limousine, photographe, artiste). Variables : $r, $service, $passe, $vedette (événement du jour). --}}
@php
    use App\Support\DetailsService;
    use App\Support\Telephone;
    use App\Support\TrajetLimousine;

    $vedette ??= false;
    $dt = fn ($v) => number_format((float) $v, 0, ',', ' ').' DT';
    $heure = fn (?string $h) => $h && substr($h, 0, 5) !== '00:00' ? substr($h, 0, 5) : null;
    $lienTel = fn (string $t) => 'tel:'.preg_replace('/[^0-9+]/', '', Telephone::decouper($t)[0] ?: $t);
    $badge = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold';

    $contrat = $r->contratSalle;
    $details = DetailsService::depuis($r);
    $couple = $r->noms_maries ?: ($contrat?->noms_maries ?: (trim($r->prenom_client.' '.$r->nom_client) ?: 'Client'));
    $lieu = $service === 'limousine' ? ($contrat?->salle?->nom ?: 'Queen Park') : $details->lieuAffiche($contrat);
    $debut = $heure($r->heure_debut);
    $fin = $heure($r->heure_fin);
    $horaire = $debut ? $debut.($fin ? ' - '.$fin : '') : 'À définir';
    if ($service === 'photographe' && $heure($contrat?->heure_debut)) {
        $horaire = $heure($contrat->heure_debut).($heure($contrat->heure_fin) ? ' → '.$heure($contrat->heure_fin) : '');
    }
    $telephones = array_values(array_unique(array_filter(array_map('trim', [
        (string) ($r->telephone ?: $contrat?->telephone), (string) ($r->telephone2 ?: $contrat?->telephone2),
    ]))));
    $avecPrix = in_array($service, ['troupe', 'photographe'], true);
    $reste = max(0, round((float) $r->reste, 3));
    $iconeOption = function (string $opt): string {
        $o = mb_strtolower($opt);

        return match (true) {
            str_contains($o, 'cuisine') => 'bi-egg-fried',
            str_contains($o, 'table') || str_contains($o, 'contrat') => 'bi-pencil-square',
            str_contains($o, 'homme') || str_contains($o, 'femme') => 'bi-people-fill',
            default => 'bi-check2-circle',
        };
    };
@endphp
<article wire:key="fete-{{ $r->id }}{{ $vedette ? '-jour' : '' }}"
         @class(['flex flex-col gap-4 rounded-2xl border bg-surface p-4 shadow-sm transition sm:flex-row sm:items-center sm:p-5',
             'border-[#C3A477]/60 ring-1 ring-[#C3A477]/40' => $vedette,
             'border-trait hover:shadow-md' => ! $vedette,
             'opacity-75' => $passe])>
    <div class="flex items-center gap-4 sm:contents">
        <x-qp.date-tuile :date="$r->date_reservation" :passe="$passe" />
        <p class="min-w-0 flex-1 text-lg font-semibold text-gray-900 sm:hidden">{{ $couple }}</p>
    </div>

    <div class="min-w-0 flex-1">
        <p class="mb-2 hidden text-lg font-semibold text-gray-900 sm:block">{{ $couple }}</p>
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="{{ $badge }} bg-slate-100 text-slate-700"><i class="bi bi-clock"></i> {{ $horaire }}</span>
            <span class="{{ $badge }} bg-marque-50 text-marque-800"><i class="bi bi-geo-alt"></i> {{ $lieu }}</span>

            @if ($service === 'troupe')
                <span class="{{ $badge }} bg-marque-50 text-marque-800"><i class="bi bi-music-note-list"></i> {{ $details->musiciens ?: '?' }} Musiciens</span>
                @if (! $details->chanteurs)
                    <span class="{{ $badge }} bg-slate-100 text-slate-600"><i class="bi bi-music-note"></i> Instrumental</span>
                @endif
                @if ($r->extra_artiste)
                    <span class="{{ $badge }} bg-rose-50 text-rose-700"><i class="bi bi-person-star"></i> Extra : {{ $r->extra_artiste }}</span>
                @endif
            @elseif ($service === 'photographe')
                <span class="{{ $badge }} bg-slate-100 text-slate-700"><i class="bi bi-camera"></i> {{ $details->pack ?: 'Pack Standard' }}</span>
            @elseif ($service === 'prestation')
                <span class="{{ $badge }} bg-marque-50 text-marque-800"><i class="bi bi-person-video3"></i> {{ $details->artiste ?: 'Artiste à préciser' }}</span>
                @if ($invites = $r->nombre_invites ?: $contrat?->nombre_invites)
                    <span class="{{ $badge }} bg-sky-50 text-sky-800"><i class="bi bi-people"></i> {{ $invites }} Invités</span>
                @endif
                <span class="{{ $badge }} bg-amber-50 text-amber-800"><i class="bi bi-stars"></i> {{ ($r->noms_maries ?: $contrat?->noms_maries) ? 'Mariage' : 'Réception' }}</span>
            @endif

            @if (in_array($service, ['photographe', 'limousine'], true))
                @forelse ($service === 'limousine' ? array_slice($telephones, 0, 1) : $telephones as $tel)
                    <a href="{{ $lienTel($tel) }}" class="{{ $badge }} border border-marque-200 bg-surface text-marque-800 transition hover:bg-marque-50" title="Appeler le client"><i class="bi bi-telephone"></i> {{ $tel }}</a>
                @empty
                    <span class="{{ $badge }} bg-slate-100 text-slate-500"><i class="bi bi-telephone-x"></i> Non renseigné</span>
                @endforelse
            @endif
        </div>

        {{-- Troupe : les chanteurs de la soirée, avec leur photo --}}
        @if ($service === 'troupe' && $details->chanteurs)
            <div class="mt-3 flex flex-wrap items-center gap-2" aria-label="Chanteurs">
                @foreach ($details->chanteurs as $nom)
                    <span class="inline-flex items-center gap-2 rounded-full border border-trait bg-surface py-0.5 ps-0.5 pe-3 text-sm font-medium text-gray-800">
                        <x-qp.avatar-artiste :nom="$nom" taille="size-7" fond="bg-marque-100 text-marque-800" class="ring-0" />
                        {{ $nom }}
                    </span>
                @endforeach
                <span class="sr-only">{{ implode(' + ', $details->chanteurs) }}</span>
            </div>
        @endif

        {{-- Troupe : programme de scène (heures de passage, pauses techniques) --}}
        @if ($service === 'troupe')
            @php $programme ??= collect(); @endphp
            @if ($programme->isNotEmpty())
                @php $finProg = $programme->last(); $finProg = date('H:i', strtotime($finProg->heure_debut) + 60 * $finProg->duree); @endphp
                <div class="mt-3 rounded-2xl border border-trait bg-surface p-3">
                    <p class="mb-2 flex items-center justify-between text-xs font-semibold tracking-wide text-slate-500 uppercase">
                        <span><i class="bi bi-music-note-list text-marque-700"></i> Programme de scène</span>
                        <span class="font-normal tracking-normal normal-case tabular-nums">{{ substr($programme->first()->heure_debut, 0, 5) }} → {{ $finProg }}</span>
                    </p>
                    <ol class="divide-y divide-trait" aria-label="Programme de scène">
                        @foreach ($programme as $p)
                            @php
                                [$libP, $icoP] = \App\Services\Troupe\ProgrammeScene::TYPES[$p->type] ?? [ucfirst($p->type), 'bi-dot'];
                                $sansNomP = \App\Services\Troupe\ProgrammeScene::sansNom($p->type);
                            @endphp
                            <li @class(['flex items-center gap-3 py-1.5 text-sm', 'text-slate-400' => $p->type === 'pause', 'text-slate-700' => $p->type !== 'pause'])>
                                <span class="w-11 shrink-0 font-semibold text-marque-900 tabular-nums">{{ substr($p->heure_debut, 0, 5) }}</span>
                                <i class="bi {{ $icoP }} shrink-0 {{ $p->type === 'pause' ? '' : 'text-marque-700' }}"></i>
                                <span class="min-w-0 flex-1 truncate">
                                    @if ($sansNomP)
                                        {{ $libP }}
                                    @else
                                        <b class="font-semibold text-slate-800">{{ $p->nom }}</b> <span class="text-xs text-slate-400">{{ mb_strtolower($libP) }}</span>
                                    @endif
                                </span>
                                <span class="shrink-0 text-xs text-slate-400 tabular-nums">{{ $p->duree }} min</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
            @unless ($passe)
                <button type="button" x-on:click="$dispatch('ouvrir-programme', { id: {{ $r->id }} })" class="mt-3 inline-flex items-center gap-1.5 rounded-full border border-marque-200 bg-surface px-3 py-1.5 text-sm font-semibold text-marque-800 transition hover:bg-marque-50">
                    <i class="bi bi-clock-history"></i> {{ $programme->isNotEmpty() ? 'Modifier le programme de scène' : 'Organiser le programme de scène' }}
                </button>
            @endunless
        @endif

        @if ($service === 'photographe' && $contrat && ($options = $contrat->optionsSalle()))
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($options as $opt)
                    <span class="inline-flex items-center gap-1 rounded-full border border-trait px-2 py-0.5 text-xs text-slate-600" title="{{ $opt }}"><i class="bi {{ $iconeOption($opt) }} text-marque-700"></i> {{ $opt }}</span>
                @endforeach
            </div>
        @endif

        @if ($service === 'limousine')
            @php($trajet = TrajetLimousine::depuis($r))
            <div class="mt-3 rounded-xl border border-trait bg-qp-50/60 p-2.5">
                <div class="flex flex-wrap items-center gap-1">
                    @foreach ($trajet->etapes as $i => $etape)
                        @continue($etape['nom'] === '')
                        @if ($lien = TrajetLimousine::lien($etape['coords']))
                            <a href="{{ $lien }}" target="_blank" rel="noopener" class="{{ $badge }} bg-marque-700 text-white hover:bg-marque-800" title="Ouvrir dans Maps"><i class="bi bi-geo-alt-fill"></i> {{ $etape['nom'] }}</a>
                        @else
                            <span class="{{ $badge }} border border-qp-200 bg-surface text-gray-800">
                                @if ($z = TrajetLimousine::zone($etape))
                                    <a href="{{ $z['lien'] }}" target="_blank" rel="noopener" class="text-amber-700 hover:underline" title="Pas de point précis · zone : {{ $z['zone'] }}"><i class="bi bi-bullseye"></i> {{ $etape['nom'] }}</a>
                                @else
                                    {{ $etape['nom'] }}
                                @endif
                                <button type="button" x-on:click="gps({{ $r->id }}, 'etape', {{ $i }}, @js($etape['nom']))" class="ms-1 inline-flex size-6 items-center justify-center rounded-full border border-red-500 text-red-600 transition hover:bg-red-600 hover:text-white" title="Enregistrer ma position GPS" aria-label="Enregistrer ma position GPS pour {{ $etape['nom'] }}"><i class="bi bi-crosshair"></i></button>
                            </span>
                        @endif
                        <i class="bi bi-arrow-right text-xs text-gray-400"></i>
                    @endforeach
                    @php($lienArrivee = $trajet->lienArrivee())
                    <a @if ($lienArrivee) href="{{ $lienArrivee }}" target="_blank" rel="noopener" title="Ouvrir dans Maps" @endif class="{{ $badge }} bg-marque-950 text-white"><i class="bi bi-flag-fill text-[#C3A477]"></i> {{ $trajet->arrivee ?: 'Queen Park' }}</a>
                </div>
                @if ($it = $trajet->itineraire)
                    <p class="mt-2 text-xs font-semibold text-marque-800"><i class="bi bi-speedometer2"></i> {{ number_format((float) $it['km'], 1, ',', ' ') }} km · {{ \App\Services\Limousine\CalculItineraire::duree((int) $it['minutes']) }} (départ et retour à Queen Park compris)</p>
                @endif
                @if ($trajet->aRetour && $trajet->retour['nom'] !== '')
                    <div class="mt-2 flex flex-wrap items-center gap-2 border-t border-trait pt-2">
                        <span class="text-xs font-bold text-gray-500">Retour{{ $trajet->heureTransfert ? ' à '.$trajet->heureTransfert : '' }} :</span>
                        @if ($lien = TrajetLimousine::lien($trajet->retour['coords']))
                            <a href="{{ $lien }}" target="_blank" rel="noopener" class="{{ $badge }} bg-amber-300 text-amber-950 hover:bg-amber-400"><i class="bi bi-arrow-return-left"></i> {{ $trajet->retour['nom'] }}</a>
                        @else
                            <span class="{{ $badge }} border border-qp-200 bg-surface text-gray-800">
                                @if ($z = TrajetLimousine::zone($trajet->retour))
                                    <a href="{{ $z['lien'] }}" target="_blank" rel="noopener" class="text-amber-700 hover:underline" title="Pas de point précis · zone : {{ $z['zone'] }}"><i class="bi bi-arrow-return-left"></i> {{ $trajet->retour['nom'] }}</a>
                                @else
                                    <i class="bi bi-arrow-return-left"></i> {{ $trajet->retour['nom'] }}
                                @endif
                                <button type="button" x-on:click="gps({{ $r->id }}, 'retour', 0, @js($trajet->retour['nom']))" class="ms-1 inline-flex size-6 items-center justify-center rounded-full border border-red-500 text-red-600 transition hover:bg-red-600 hover:text-white" title="Enregistrer ma position GPS" aria-label="Enregistrer ma position GPS pour {{ $trajet->retour['nom'] }}"><i class="bi bi-crosshair"></i></button>
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <x-qp.demandes-importantes :demandes="$demandes ?? collect()" />
    </div>

    @if ($avecPrix)
        <div class="shrink-0 sm:ps-2">
            <span @class(['inline-flex w-full items-center justify-center gap-1.5 rounded-full px-4 py-2 text-sm font-bold whitespace-nowrap sm:w-auto',
                    'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $reste <= 0.0005, 'bg-red-50 text-red-700 ring-1 ring-red-200' => $reste > 0.0005])
                  title="{{ $reste <= 0.0005 ? 'Payé' : 'Reste à payer : '.$dt($reste) }}">
                <i class="bi {{ $reste <= 0.0005 ? 'bi-check-circle-fill' : 'bi-hourglass-split' }}"></i> {{ $dt($r->prix_total) }}
            </span>
        </div>
    @endif
</article>
