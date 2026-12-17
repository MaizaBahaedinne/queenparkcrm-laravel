@php
    use App\Support\DetailsService;
    use App\Support\Telephone;
    use App\Support\TrajetLimousine;
    use Illuminate\Support\Carbon;

    $moisCourts = ['JAN', 'FÉV', 'MAR', 'AVR', 'MAI', 'JUIN', 'JUIL', 'AOÛ', 'SEP', 'OCT', 'NOV', 'DÉC'];
    $passe = $this->passe();
    $jour = $this->dateCherchee;
    $dt = fn ($v) => number_format((float) $v, 0, ',', ' ').' DT';
    $heure = fn (?string $h) => $h && substr($h, 0, 5) !== '00:00' ? substr($h, 0, 5) : null;
    $lienTel = fn (string $t) => 'tel:'.preg_replace('/[^0-9+]/', '', Telephone::decouper($t)[0] ?: $t);
    $badge = 'inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold';
    $ongletActif = fn (string $v) => $jour === null && $this->vue === $v;
@endphp
<div class="space-y-5" x-data="{
        message: '',
        gps(id, cible, index, nom) {
            if (! navigator.geolocation) { alert('La géolocalisation n\'est pas prise en charge par ce navigateur.'); return; }
            if (! confirm('Enregistrer votre position GPS actuelle pour « ' + nom + ' » ?\n\nLa prochaine fois, ce lieu s\'ouvrira directement sur la carte.')) return;
            navigator.geolocation.getCurrentPosition(
                (p) => this.$wire.enregistrerPosition(id, cible, index, p.coords.latitude, p.coords.longitude),
                () => alert('Impossible de récupérer votre position. Vérifiez que le GPS est activé et autorisé pour ce site.'),
                { enableHighAccuracy: true },
            );
        },
    }"
    x-on:position-enregistree.window="message = 'Position enregistrée pour « ' + $event.detail.nom + ' » : le lieu s\'ouvre maintenant dans Maps.'; setTimeout(() => message = '', 5000)"
    x-on:position-refusee.window="alert('Position GPS invalide.')">

    {{-- Bienvenue --}}
    <header class="relative overflow-hidden rounded-2xl bg-marque-800 px-5 py-7 text-center text-white shadow-sm">
        <div class="pointer-events-none absolute -top-16 -right-16 size-48 rounded-full bg-white/5"></div>
        <div class="pointer-events-none absolute -bottom-20 -left-10 size-56 rounded-full bg-white/5"></div>
        <h1 class="relative text-2xl font-bold">Bienvenue, {{ ucfirst(auth()->user()->nom) }} 👋</h1>
        <p class="relative mt-3 inline-flex items-center gap-1.5 rounded-full border border-amber-300/70 bg-amber-300/10 px-4 py-1.5 text-sm font-semibold text-[#fde68a]">
            <i class="bi bi-star-fill"></i> Partenaire Queen Park
        </p>
    </header>

    <p x-show="message" x-cloak x-transition class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> <span x-text="message"></span></p>

    {{-- 🚘 Limousine : la course du jour, en direct --}}
    @if ($service === 'limousine' && $this->coursesDuJour->isNotEmpty())
        <section class="space-y-3" aria-label="Courses du jour">
            @foreach ($this->coursesDuJour as $course)
                <livewire:partenaire.course-limousine :limo-id="$course->id" :key="'course-'.$course->id" />
            @endforeach
        </section>
    @endif

    {{-- Planning : onglets + recherche d'une date --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 font-bold text-gray-900"><i class="bi bi-calendar-check text-marque-700"></i> Planning des événements</h2>
        <div class="inline-flex rounded-lg border border-qp-200 bg-surface p-1 text-sm shadow-sm" role="tablist">
            @foreach (['avenir' => 'À venir', 'passe' => 'Passé'] + ($this->avecStat() ? ['stat' => 'Stat'] : []) as $v => $libelle)
                <button type="button" wire:click="choisirVue('{{ $v }}')" role="tab" aria-selected="{{ $ongletActif($v) ? 'true' : 'false' }}"
                        @class(['rounded-md px-3 py-1.5 font-semibold transition', 'bg-marque-800 text-white' => $ongletActif($v), 'text-slate-600 hover:bg-marque-50' => ! $ongletActif($v)])>
                    @if ($v === 'stat')<i class="bi bi-bar-chart-fill"></i>@endif {{ $libelle }}
                </button>
            @endforeach
        </div>
    </div>

    @if ($this->vue !== 'stat' || $jour)
        <div class="flex flex-wrap items-center gap-2">
            <label for="recherche-date" class="text-sm font-semibold text-gray-500"><i class="bi bi-search"></i> Rechercher une date :</label>
            <input type="date" id="recherche-date" wire:model.live.debounce.600ms="date" class="qp-champ w-auto max-w-48 py-1.5">
            @if ($jour)
                <button type="button" wire:click="effacerDate" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-x-lg"></i> Effacer</button>
                <span class="rounded-full bg-marque-50 px-3 py-1 text-sm font-semibold text-marque-800 ring-1 ring-marque-200">Le {{ $jour->format('d/m/Y') }}</span>
            @elseif ($this->date !== '')
                <span class="text-sm font-bold text-red-600">Date invalide</span>
            @endif
        </div>
    @endif

    @if ($this->vue === 'stat' && ! $jour)
        {{-- 📊 Stat --}}
        @php
            $stat = $this->stat;
            $nbTotal = array_sum(array_column($stat['groupes'], 'nb'));
            $montantTotal = array_sum(array_column($stat['groupes'], 'total'));
        @endphp
        <section class="qp-carte p-4 sm:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
                <span class="me-1 font-semibold text-gray-500"><i class="bi bi-calendar3"></i> Année :</span>
                @foreach (['tout' => 'Toutes'] + array_combine($this->annees, $this->annees) as $a => $libelle)
                    <button type="button" wire:click="choisirAnnee('{{ $a }}')" wire:key="annee-{{ $a }}"
                            @class(['rounded-md px-3 py-1 font-semibold transition', 'bg-marque-800 text-white' => ($stat['annee'] ?? 'tout') == $a, 'border border-qp-200 bg-surface text-slate-600 hover:bg-marque-50' => ($stat['annee'] ?? 'tout') != $a])>{{ $libelle }}</button>
                @endforeach
            </div>
            <h3 class="mb-3 font-bold text-gray-900">
                <i class="bi bi-bar-chart-fill text-marque-700"></i>
                {{ $service === 'troupe' ? 'Fêtes par nombre de musiciens' : 'Fêtes par pack' }} — {{ $stat['annee'] ?? 'toutes les années' }}
                <span class="text-sm font-normal text-gray-500">(annulées non comptées)</span>
            </h3>
            @if ($stat['groupes'] === [])
                <p class="py-6 text-center text-gray-500">Aucune fête.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-marque-50 text-left text-marque-900">
                            <tr>
                                <th class="px-3 py-2">{{ $service === 'troupe' ? 'Musiciens' : 'Pack' }}</th>
                                <th class="px-3 py-2 text-center">Nombre de fêtes</th>
                                <th class="w-1/3 px-3 py-2"></th>
                                <th class="px-3 py-2 text-right">Montant total</th>
                                <th class="px-3 py-2 text-right">Reste à payer</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($stat['groupes'] as $g)
                                <tr wire:key="stat-{{ $loop->index }}">
                                    <td class="px-3 py-2 font-bold">{{ $g['nom'] }}</td>
                                    <td class="px-3 py-2 text-center text-lg font-extrabold">{{ $g['nb'] }}</td>
                                    <td class="px-3 py-2"><div class="h-2 rounded-full bg-marque-50"><div class="h-2 rounded-full bg-marque-600" style="width: {{ $nbTotal ? round($g['nb'] * 100 / $nbTotal) : 0 }}%"></div></div></td>
                                    <td class="px-3 py-2 text-right">{{ $dt($g['total']) }}</td>
                                    <td @class(['px-3 py-2 text-right font-bold', 'text-red-600' => $g['reste'] > 0.0005, 'text-emerald-600' => $g['reste'] <= 0.0005])>{{ $g['reste'] > 0.0005 ? $dt($g['reste']) : 'Payé' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-marque-50 font-extrabold">
                            <tr><td class="px-3 py-2">Total</td><td class="px-3 py-2 text-center text-lg">{{ $nbTotal }}</td><td></td><td class="px-3 py-2 text-right">{{ $dt($montantTotal) }}</td><td></td></tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </section>
    @elseif ($this->fetes->isEmpty())
        <div class="qp-carte py-12 text-center text-gray-500">
            <i class="bi bi-calendar-x mb-3 block text-5xl opacity-50"></i>
            <p class="text-lg font-bold">{{ $jour ? 'Aucun événement le '.$jour->format('d/m/Y').'.' : ($passe ? 'Aucun événement passé pour vous.' : 'Aucun événement à venir pour vous.') }}</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($this->fetes as $r)
                @php
                    $contrat = $r->contratSalle;
                    $date = Carbon::parse($r->date_reservation);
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
                @endphp
                <article wire:key="fete-{{ $r->id }}"
                         @class(['flex flex-col items-stretch gap-4 rounded-xl border border-qp-100 bg-surface p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:flex-row sm:items-center sm:border-l-[5px] sm:px-5',
                             'sm:border-l-marque-700' => ! $passe, 'opacity-75 sm:border-l-slate-400' => $passe])>
                    <div class="flex shrink-0 items-baseline justify-center gap-2 border-b border-qp-100 pb-3 text-center sm:block sm:min-w-20 sm:border-r sm:border-b-0 sm:pr-5 sm:pb-0">
                        <div @class(['text-4xl leading-none font-black', 'text-marque-800' => ! $passe, 'text-slate-500' => $passe])>{{ $date->format('d') }}</div>
                        <div class="mt-1 text-sm font-extrabold text-slate-500">{{ $moisCourts[$date->month - 1] }}</div>
                        <div class="text-xs font-bold text-slate-400">{{ $date->year }}</div>
                    </div>

                    <div class="min-w-0 flex-1 text-center sm:text-left">
                        <p class="mb-2 text-lg font-extrabold text-gray-900"><i class="bi bi-suit-heart-fill me-1 text-rose-500"></i> {{ $couple }}</p>
                        <div class="flex flex-wrap items-center justify-center gap-1.5 sm:justify-start">
                            <span class="me-1 text-sm font-bold text-amber-600"><i class="bi bi-clock-fill"></i> {{ $horaire }}</span>
                            <span @class([$badge, 'bg-marque-700 text-white' => ! $passe, 'bg-slate-400 text-white' => $passe])><i class="bi bi-shop"></i> {{ $lieu }}</span>

                            @if ($service === 'troupe')
                                <span class="{{ $badge }} bg-marque-100 text-marque-900"><i class="bi bi-music-note-list"></i> {{ $details->musiciens ?: '?' }} Musiciens</span>
                                @if ($details->chanteurs)
                                    <span class="{{ $badge }} bg-amber-100 text-amber-900"><i class="bi bi-mic-fill"></i> {{ implode(' + ', $details->chanteurs) }}</span>
                                @else
                                    <span class="{{ $badge }} bg-slate-100 text-slate-600"><i class="bi bi-music-note"></i> Instrumental</span>
                                @endif
                                @if ($r->extra_artiste)
                                    <span class="{{ $badge }} bg-rose-600 text-white shadow-sm"><i class="bi bi-person-star"></i> Extra : {{ $r->extra_artiste }}</span>
                                @endif
                            @elseif ($service === 'photographe')
                                <span class="{{ $badge }} bg-slate-500 text-white"><i class="bi bi-camera-fill"></i> {{ $details->pack ?: 'Pack Standard' }}</span>
                            @elseif ($service === 'prestation')
                                <span class="{{ $badge }} bg-marque-100 text-marque-900"><i class="bi bi-person-video3"></i> {{ $details->artiste ?: 'Artiste à préciser' }}</span>
                                @if ($invites = $r->nombre_invites ?: $contrat?->nombre_invites)
                                    <span class="{{ $badge }} bg-sky-100 text-sky-900"><i class="bi bi-people-fill"></i> {{ $invites }} Invités</span>
                                @endif
                                <span class="{{ $badge }} bg-amber-100 text-amber-900"><i class="bi bi-stars"></i> {{ ($r->noms_maries ?: $contrat?->noms_maries) ? 'Mariage' : 'Réception' }}</span>
                            @endif

                            @if (in_array($service, ['photographe', 'limousine'], true))
                                @forelse ($service === 'limousine' ? array_slice($telephones, 0, 1) : $telephones as $tel)
                                    <a href="{{ $lienTel($tel) }}" class="{{ $badge }} border border-marque-200 bg-marque-50 text-marque-800 transition hover:scale-105 hover:bg-marque-100" title="Appeler le client"><i class="bi bi-telephone-outbound-fill"></i> {{ $tel }}</a>
                                @empty
                                    <span class="{{ $badge }} border border-slate-200 bg-slate-50 text-slate-500"><i class="bi bi-telephone-x-fill"></i> Non renseigné</span>
                                @endforelse
                            @endif
                        </div>

                        @if ($service === 'photographe' && $contrat && ($options = $contrat->optionsSalle()))
                            <div class="mt-2 flex flex-wrap justify-center gap-1 sm:justify-start">
                                @foreach ($options as $opt)
                                    @php($o = mb_strtolower($opt))
                                    <span class="inline-flex size-7 items-center justify-center rounded-full border border-qp-100 bg-surface text-sm shadow-sm" title="{{ $opt }}">{{ str_contains($o, 'cuisine') ? '🍴' : (str_contains($o, 'table') || str_contains($o, 'contrat') ? '📝' : (str_contains($o, 'homme') || str_contains($o, 'femme') ? '👫' : '✅')) }}</span>
                                @endforeach
                            </div>
                        @endif

                        @if ($service === 'limousine')
                            @php($trajet = TrajetLimousine::depuis($r))
                            <div class="mt-3 rounded-lg border border-qp-100 bg-qp-50/60 p-2 text-left">
                                <div class="flex flex-wrap items-center gap-1">
                                    @foreach ($trajet->etapes as $i => $etape)
                                        @continue($etape['nom'] === '')
                                        @if ($lien = TrajetLimousine::lien($etape['coords']))
                                            <a href="{{ $lien }}" target="_blank" rel="noopener" class="{{ $badge }} bg-marque-700 text-white shadow-sm hover:bg-marque-800" title="Ouvrir dans Maps"><i class="bi bi-geo-alt-fill"></i> {{ $etape['nom'] }}</a>
                                        @else
                                            <span class="{{ $badge }} border border-qp-200 bg-surface text-gray-800">
                                                @if ($z = TrajetLimousine::zone($etape))
                                                    <a href="{{ $z['lien'] }}" target="_blank" rel="noopener" class="text-amber-700 hover:underline" title="Pas de point précis · zone : {{ $z['zone'] }}"><i class="bi bi-bullseye"></i> {{ $etape['nom'] }}</a>
                                                @else
                                                    {{ $etape['nom'] }}
                                                @endif
                                                <button type="button" x-on:click="gps({{ $r->id }}, 'etape', {{ $i }}, @js($etape['nom']))" class="ms-1 inline-flex size-6 items-center justify-center rounded-full border border-red-500 text-red-600 transition hover:scale-110 hover:bg-red-600 hover:text-white" title="Enregistrer ma position GPS" aria-label="Enregistrer ma position GPS pour {{ $etape['nom'] }}"><i class="bi bi-crosshair"></i></button>
                                            </span>
                                        @endif
                                        <i class="bi bi-arrow-right text-xs text-gray-400"></i>
                                    @endforeach
                                    @php($lienArrivee = $trajet->lienArrivee())
                                    <a @if ($lienArrivee) href="{{ $lienArrivee }}" target="_blank" rel="noopener" title="Ouvrir dans Maps" @endif class="{{ $badge }} bg-marque-950 text-white"><i class="bi bi-flag-fill text-amber-300"></i> {{ $trajet->arrivee ?: 'Queen Park' }}</a>
                                </div>
                                @if ($it = $trajet->itineraire)
                                    <p class="mt-2 text-xs font-semibold text-marque-800"><i class="bi bi-speedometer2"></i> {{ number_format((float) $it['km'], 1, ',', ' ') }} km · {{ \App\Services\Limousine\CalculItineraire::duree((int) $it['minutes']) }} (départ et retour à Queen Park compris)</p>
                                @endif
                                @if ($trajet->aRetour && $trajet->retour['nom'] !== '')
                                    <div class="mt-2 flex flex-wrap items-center gap-2 border-t border-qp-100 pt-2">
                                        <span class="text-xs font-bold text-gray-500">Retour{{ $trajet->heureTransfert ? ' à '.$trajet->heureTransfert : '' }} :</span>
                                        @if ($lien = TrajetLimousine::lien($trajet->retour['coords']))
                                            <a href="{{ $lien }}" target="_blank" rel="noopener" class="{{ $badge }} bg-amber-300 text-amber-950 shadow-sm hover:bg-amber-400"><i class="bi bi-arrow-return-left"></i> {{ $trajet->retour['nom'] }}</a>
                                        @else
                                            <span class="{{ $badge }} border border-qp-200 bg-surface text-gray-800">
                                                @if ($z = TrajetLimousine::zone($trajet->retour))
                                                    <a href="{{ $z['lien'] }}" target="_blank" rel="noopener" class="text-amber-700 hover:underline" title="Pas de point précis · zone : {{ $z['zone'] }}"><i class="bi bi-arrow-return-left"></i> {{ $trajet->retour['nom'] }}</a>
                                                @else
                                                    <i class="bi bi-arrow-return-left"></i> {{ $trajet->retour['nom'] }}
                                                @endif
                                                <button type="button" x-on:click="gps({{ $r->id }}, 'retour', 0, @js($trajet->retour['nom']))" class="ms-1 inline-flex size-6 items-center justify-center rounded-full border border-red-500 text-red-600 transition hover:scale-110 hover:bg-red-600 hover:text-white" title="Enregistrer ma position GPS" aria-label="Enregistrer ma position GPS pour {{ $trajet->retour['nom'] }}"><i class="bi bi-crosshair"></i></button>
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($avecPrix)
                        <div class="shrink-0 sm:pl-3">
                            <span @class(['inline-flex w-full items-center justify-center gap-1.5 rounded-full px-5 py-2 font-extrabold whitespace-nowrap text-white sm:w-auto', 'bg-emerald-600' => $reste <= 0.0005, 'bg-red-600' => $reste > 0.0005])
                                  title="{{ $reste <= 0.0005 ? 'Payé' : 'Reste à payer : '.$dt($reste) }}">
                                <i class="bi {{ $reste <= 0.0005 ? 'bi-check-circle-fill' : 'bi-hourglass-split' }}"></i> {{ $dt($r->prix_total) }}
                            </span>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</div>
