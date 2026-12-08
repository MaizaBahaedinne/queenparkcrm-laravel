@php
    use App\Support\CouleursSalles;
    use App\Support\Format;
    $moisNoms = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    $joursCourts = ['DIM', 'LUN', 'MAR', 'MER', 'JEU', 'VEN', 'SAM'];
    $annees = $this->annees;
    $lundi = $this->lundi;
    $iconesServices = [
        'limousine' => ['bi-car-front-fill', 'Limousine'], 'troupe' => ['bi-music-note-beamed', 'Troupe musicale'],
        'prestation' => ['bi-stars', 'Prestation artiste'], 'photographe' => ['bi-camera-fill', 'Photographe'],
    ];
@endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold text-qp-900"><i class="bi bi-speedometer2 text-qp-600"></i> Tableau de bord</h1>
        <span class="text-sm text-gray-500"><i class="bi bi-calendar3"></i> Aujourd'hui : {{ today()->format('d/m/Y') }}</span>
    </div>

    {{-- 📌 Demandes importantes des clients pour aujourd'hui et demain --}}
    @foreach ($demandes as $d)
        <div @class(['mb-3 rounded-xl border-l-[6px] p-4 shadow-sm',
            'border-red-500 bg-red-50 text-red-900' => $d['couleur'] === 'rouge',
            'border-amber-500 bg-amber-50 text-amber-900' => $d['couleur'] === 'orange'])>
            <p class="mb-2 font-bold"><i class="bi bi-pin-angle-fill"></i> {{ $d['libelle'] }} ({{ $d['jour']->format('d/m') }}) — demande(s) importante(s) des clients à ne pas oublier</p>
            @foreach ($d['liste'] as $m)
                <div class="mb-1 flex flex-wrap items-baseline gap-x-2 text-sm" wire:key="dem-{{ $m->id }}">
                    <a href="{{ $this->lienDemande($m) }}" wire:navigate class="font-bold underline-offset-2 hover:underline">{{ $m->noms_maries ?: trim($m->prenom_client.' '.$m->nom_client) }}</a>
                    <span class="text-xs opacity-70">{{ $m->salle ?? Format::service($m->type_service) }} · {{ Format::heure($m->heure_debut) }}</span>
                    <span>— @if ($m->note_rappel)<b>{{ $m->note_rappel }}</b> · @endif<span class="opacity-75">« {{ Str::limit(trim($m->message) ?: 'photo / vidéo jointe', 140) }} »</span></span>
                </div>
            @endforeach
        </div>
    @endforeach

    {{-- 📊 Cartes du haut --}}
    <div class="mb-5 grid gap-4 md:grid-cols-3">
        <div class="relative overflow-hidden rounded-2xl bg-qp-800 p-5 text-white shadow-sm">
            <i class="bi bi-bar-chart-fill pointer-events-none absolute right-4 top-3 text-7xl opacity-20"></i>
            <p class="text-xs font-bold uppercase tracking-wide opacity-75">Total global (tous)</p>
            <p class="mb-3 text-5xl font-bold tabular-nums">{{ $cartes['total'] }}</p>
            <div class="relative flex items-center justify-between rounded-xl bg-white p-2 shadow-sm">
                <select wire:model.live="annee" aria-label="Année du total" class="cursor-pointer border-0 bg-transparent py-1 text-sm font-bold text-qp-800 focus:ring-0">
                    @foreach ($annees as $y)
                        <option value="{{ $y }}">Année {{ $y }}</option>
                    @endforeach
                </select>
                <span class="rounded-full bg-qp-800 px-3 py-1 font-bold tabular-nums">{{ $cartes['total_annee'] }}</span>
            </div>
        </div>

        @foreach ([['Clients uniques', $cartes['clients'], 'bg-[#2ecc71]', 'bi-people-fill'], ['Annulations', $cartes['annulations'], 'bg-[#e74c3c]', 'bi-x-octagon']] as [$titre, $valeurs, $fond, $icone])
            <div class="flex items-center justify-between rounded-2xl {{ $fond }} p-5 text-white shadow-sm" x-data="{ an: 'tout', v: @js($valeurs) }">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide opacity-75">{{ $titre }}</p>
                    <p class="mb-2 text-5xl font-bold tabular-nums" x-text="v[an] ?? 0">{{ $valeurs['tout'] }}</p>
                    <select x-model="an" aria-label="Année : {{ $titre }}" class="w-48 cursor-pointer rounded-lg border-0 bg-white py-1 text-sm font-bold text-slate-800 shadow-sm">
                        <option value="tout">Toutes les années</option>
                        @foreach ($annees as $y)
                            <option value="{{ $y }}">Année {{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <i class="bi {{ $icone }} text-6xl opacity-50"></i>
            </div>
        @endforeach
    </div>

    {{-- 🗓️ Planning de la semaine --}}
    <section class="qp-carte mb-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-4 py-3">
            <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900">
                <i class="bi bi-calendar4-week text-xl text-qp-600"></i>
                Planning ({{ $lundi->format('d/m') }} - {{ $lundi->copy()->addDays(6)->format('d/m/Y') }})
            </h2>
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center overflow-hidden rounded-lg border border-gray-300 text-sm">
                    <label for="date-planning" class="bg-amber-100 px-2 py-1.5 font-bold text-amber-900"><i class="bi bi-calendar-search"></i> Date</label>
                    <input id="date-planning" type="date" wire:model.live="datePlanning" class="border-0 py-1 text-sm font-bold focus:ring-0">
                    @if ($datePlanning)
                        <button type="button" wire:click="$set('datePlanning', '')" class="px-2 text-gray-500 hover:text-gray-900" title="Effacer"><i class="bi bi-x-lg"></i></button>
                    @endif
                </div>
                <div class="flex overflow-hidden rounded-lg border border-gray-300 text-sm">
                    <button type="button" wire:click="changerSemaine(-1)" class="px-3 py-1.5 hover:bg-gray-100"><i class="bi bi-chevron-left"></i> Précédent</button>
                    <button type="button" wire:click="changerSemaine(0)" @class(['border-x border-gray-300 px-3 py-1.5', 'bg-qp-800 font-bold text-white' => $semaine === 0, 'hover:bg-gray-100' => $semaine !== 0])>Aujourd'hui</button>
                    <button type="button" wire:click="changerSemaine(1)" class="px-3 py-1.5 hover:bg-gray-100">Suivant <i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto bg-gray-50 p-2" wire:loading.class="opacity-60" wire:target="changerSemaine,datePlanning">
            <div class="grid min-w-[900px] grid-cols-7 gap-2">
                @foreach ($jours as $date => $fetes)
                    @php
                        $jour = \Illuminate\Support\Carbon::parse($date);
                        $recherche = $datePlanning === $date;
                    @endphp
                    <div wire:key="jour-{{ $date }}" @class(['flex min-h-[350px] flex-col rounded bg-white',
                        'border-[3px] border-amber-500 shadow-[0_0_0_4px_rgba(245,158,11,.18)]' => $recherche, 'border border-gray-200' => ! $recherche])>
                        @if ($recherche)
                            <div class="bg-amber-100 py-1 text-center text-xs font-bold text-amber-800"><i class="bi bi-search"></i> Date recherchée</div>
                        @endif
                        @if ($jour->isToday())
                            <div class="rounded-t border-b-4 border-emerald-400 bg-qp-800 py-2 text-center text-white">
                                <p class="text-xs font-bold tracking-wider">{{ $joursCourts[$jour->dayOfWeek] }}</p>
                                <p class="my-1 text-3xl font-bold leading-none">{{ $jour->format('d') }}</p>
                                <p class="text-[11px]">{{ $moisNoms[$jour->month - 1] }}</p>
                            </div>
                        @else
                            <div class="rounded-t border-b border-gray-200 py-2 text-center">
                                <p class="text-xs font-bold tracking-wider text-gray-900">{{ $joursCourts[$jour->dayOfWeek] }}</p>
                                <p class="my-1 text-2xl font-bold leading-none">{{ $jour->format('d') }}</p>
                                <p class="text-[11px] text-gray-500">{{ $moisNoms[$jour->month - 1] }}</p>
                            </div>
                        @endif

                        <div class="flex-1 p-2">
                            @forelse ($fetes as $r)
                                @php
                                    $estPre = $r->estPreContrat();
                                    $c = $estPre ? ['fond' => '#1e293b', 'bord' => '#000000', 'texte' => '#ffffff'] : CouleursSalles::pour($r->salle?->nom);
                                    $options = collect($r->optionsSalle())->map(fn ($o) => mb_strtolower($o));
                                @endphp
                                <a href="{{ $this->lienFete($r) }}" wire:navigate wire:key="fete-{{ $r->id }}"
                                    class="mb-2.5 block rounded-md border-l-4 p-2.5 transition hover:-translate-y-0.5 hover:shadow-md hover:brightness-95"
                                    style="background-color: {{ $c['fond'] }}; border-left-color: {{ $c['bord'] }};">
                                    <div class="mb-1 flex items-start justify-between">
                                        <span class="text-xs font-semibold {{ $estPre ? 'text-white' : 'text-gray-600' }}">
                                            <i class="bi bi-clock" style="color: {{ $estPre ? '#ffffff' : $c['bord'] }}"></i> {{ Format::heure($r->heure_debut) }}
                                        </span>
                                        <span class="flex gap-1 text-sm">
                                            @if ($options->contains(fn ($o) => str_contains($o, 'cuisine')))<span title="Cuisine">🍳</span>@endif
                                            @if ($options->contains(fn ($o) => str_contains($o, 'table')))<span title="Table contrat">📜</span>@endif
                                            @if ($options->contains(fn ($o) => str_contains($o, 'séparés') || str_contains($o, 'hommes') || str_contains($o, 'femmes')))<span title="Hommes / Femmes séparés">👥</span>@endif
                                        </span>
                                    </div>
                                    <div class="flex items-end justify-between gap-1">
                                        <div class="min-w-0">
                                            <p class="mb-1 truncate text-[15px] font-bold {{ $estPre ? 'text-white' : 'text-gray-900' }}">{{ $r->noms_maries ?: ($r->nom_complet ?: 'Mariage') }}</p>
                                            <p class="truncate text-xs font-bold uppercase" style="color: {{ $estPre ? '#adb5bd' : $c['bord'] }}">
                                                <i class="bi bi-house-door-fill"></i> {{ $estPre ? 'PRÉ-CONTRAT' : mb_strtoupper($r->salle?->nom ?? 'Salle') }}
                                            </p>
                                        </div>
                                        <div class="flex shrink-0 flex-col items-end gap-1 text-sm text-red-600">
                                            @foreach ($iconesServices as $type => [$icone, $titre])
                                                @if (in_array($type, $r->services_lies, true))
                                                    <i class="bi {{ $icone }}" title="{{ $titre }}"></i>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="mt-14 flex flex-col items-center text-gray-400">
                                    <span class="mb-2 rounded-lg border-2 border-gray-200 bg-gray-50 px-3 py-2"><i class="bi bi-calendar-x text-lg"></i></span>
                                    <span class="text-xs">Aucun événement</span>
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Quatre petits tableaux : l'année se change sans recharger la page --}}
    <div class="mb-5 grid gap-4 md:grid-cols-2 xl:grid-cols-4" x-data="{ d: @js($donnees), mois: @js($moisNoms) }">
        {{-- 1. Source clients --}}
        <section class="qp-carte overflow-hidden" x-data="{ an: '{{ $annee }}' }">
            <div class="flex items-center justify-between bg-gray-900 px-4 py-2.5 font-bold text-white">
                <span><i class="bi bi-pie-chart-fill"></i> Source clients</span>
                @include('livewire.personnel.partials.choix-annee', ['annees' => $annees, 'label' => 'Année : source clients'])
            </div>
            <ul class="max-h-[230px] divide-y divide-gray-100 overflow-y-auto">
                <template x-for="s in (d.sources[an] || [])" :key="s.source">
                    <li class="flex items-center justify-between gap-2 px-4 py-3">
                        <span class="truncate font-semibold text-gray-600" x-text="s.source" :title="s.source"></span>
                        <span class="rounded-full bg-cyan-500 px-2.5 py-0.5 font-bold text-white" x-text="s.total"></span>
                    </li>
                </template>
                <li x-show="!(d.sources[an] || []).length" class="px-4 py-6 text-center text-sm text-gray-500">Aucune donnée pour cette année.</li>
            </ul>
        </section>

        {{-- 2. Performance des salles --}}
        <section class="qp-carte overflow-hidden" x-data="{ an: '{{ $annee }}' }">
            <div class="flex items-center justify-between bg-qp-800 px-4 py-2.5 font-bold text-white">
                <span><i class="bi bi-graph-up-arrow"></i> Performance</span>
                @include('livewire.personnel.partials.choix-annee', ['annees' => $annees, 'label' => 'Année : performance des salles'])
            </div>
            <div class="max-h-[230px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="sticky top-0 bg-gray-50 text-left"><tr><th class="px-4 py-2">Salle</th><th class="px-4 py-2 text-center">Contrats</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="s in (d.salles[an] || [])" :key="s.nom">
                            <tr class="hover:bg-gray-50">
                                <td class="max-w-[150px] truncate px-4 py-2 font-bold text-gray-900" x-text="s.nom" :title="s.nom"></td>
                                <td class="px-4 py-2 text-center"><span class="rounded-full bg-gray-900 px-2.5 py-0.5 text-xs font-bold text-white" x-text="s.total"></span></td>
                            </tr>
                        </template>
                        <tr x-show="!(d.salles[an] || []).length"><td colspan="2" class="px-4 py-4 text-center text-gray-500">Aucune donnée pour cette année.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 3. Pré-réservations --}}
        <section class="qp-carte flex flex-col overflow-hidden">
            <div class="bg-amber-400 px-4 py-2.5 font-bold text-gray-900"><i class="bi bi-clock-history"></i> Pré-réservations</div>
            <ul class="divide-y divide-gray-100">
                <li class="flex items-center justify-between px-4 py-3">
                    <span class="font-semibold text-gray-600"><i class="bi bi-check-circle-fill text-emerald-600"></i> En cours (valides)</span>
                    <span class="rounded-full bg-emerald-600 px-2.5 py-0.5 font-bold text-white">{{ $pre['valides'] }}</span>
                </li>
                <li class="flex items-center justify-between px-4 py-3">
                    <span class="font-semibold text-gray-600"><i class="bi bi-x-circle-fill text-red-600"></i> Expirées (annulées)</span>
                    <span class="rounded-full bg-red-600 px-2.5 py-0.5 font-bold text-white">{{ $pre['expirees'] }}</span>
                </li>
                <li class="flex items-center justify-between bg-gray-50 px-4 py-3">
                    <span class="font-bold text-gray-900">Total global</span>
                    <span class="rounded-full bg-gray-900 px-2.5 py-0.5 font-bold text-white">{{ $pre['valides'] + $pre['expirees'] }}</span>
                </li>
            </ul>
            @can('pre_reservation')
                <div class="mt-auto border-t border-gray-100 p-3">
                    <a href="{{ route('pre-reservations') }}" wire:navigate class="block rounded-full border border-gray-900 py-1.5 text-center text-sm font-bold text-gray-900 hover:bg-gray-900 hover:text-white">Voir la liste</a>
                </div>
            @endcan
        </section>

        {{-- 4. Pics de vente : contrats signés chaque mois, du plus au moins vendu --}}
        <section class="qp-carte overflow-hidden" x-data="{ an: '{{ $anneePics }}' }">
            <div class="flex items-center justify-between bg-red-600 px-4 py-2.5 font-bold text-white">
                <span><i class="bi bi-fire"></i> Pics de vente</span>
                @include('livewire.personnel.partials.choix-annee', ['annees' => $anneesPics, 'label' => 'Année : pics de vente'])
            </div>
            <div class="max-h-[230px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="sticky top-0 bg-gray-50 text-left text-xs uppercase text-gray-500"><tr><th class="px-4 py-2">Mois</th><th class="px-4 py-2 text-center">Contrats</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="(l, i) in (d.pics[an] || [])" :key="l.mois">
                            <tr>
                                <td class="px-4 py-2">
                                    <span class="block rounded border px-2 py-1 font-bold"
                                        :class="i === 0 ? 'border-red-200 bg-red-50 text-red-600' : (i === 1 ? 'border-amber-300 bg-amber-50 text-gray-900' : 'border-gray-200 bg-gray-50 text-gray-500')">
                                        <i class="bi" :class="i === 0 ? 'bi-fire' : (i === 1 ? 'bi-2-circle-fill' : 'hidden')"></i>
                                        <span x-text="mois[l.mois - 1]"></span>
                                    </span>
                                    <div class="mt-1 h-1 rounded bg-gray-100"><div class="h-1 rounded" :class="i === 0 ? 'bg-red-600' : 'bg-gray-400'" :style="`width: ${Math.round(l.total / d.pics[an][0].total * 100)}%`"></div></div>
                                </td>
                                <td class="px-4 py-2 text-center text-base font-bold" :class="i < 2 ? 'text-emerald-600' : 'text-gray-500'" x-text="l.total"></td>
                            </tr>
                        </template>
                        <tr x-show="!(d.pics[an] || []).length"><td colspan="2" class="px-4 py-4 text-center text-gray-500">Aucun contrat créé cette année</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 5. Évolution mensuelle des contrats --}}
        <section class="qp-carte md:col-span-2 xl:col-span-3" wire:ignore
            x-data="graphiqueContrats({ donnees: d.mensuel, choix: '{{ in_array($annee, $anneesGraphique, true) ? $annee : 'tout' }}' })">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-3">
                <h2 class="text-lg font-bold text-gray-900"><i class="bi bi-bar-chart-line-fill text-qp-600"></i> Évolution mensuelle des contrats</h2>
                <select x-model="choix" aria-label="Année du graphique" class="w-48 cursor-pointer rounded-lg border-0 bg-gray-100 py-1 text-sm font-bold text-qp-800">
                    <option value="tout">Toutes les années</option>
                    @foreach ($anneesGraphique as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="p-3">
                <div class="relative h-80 w-full"><canvas x-ref="toile" aria-label="Évolution mensuelle des contrats" role="img"></canvas></div>
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    <template x-for="s in series" :key="s.cle">
                        <button type="button" class="rounded-full px-3 py-1 text-sm font-bold text-white" :style="`background: ${s.couleur}`"
                            x-on:click="ouvrir(s.cle, choix, 0)" x-text="`${s.label} : ${totaux[s.cle]}`"></button>
                    </template>
                </div>
                <p class="mt-2 text-center text-xs text-gray-500"><i class="bi bi-hand-index"></i> Cliquez sur une barre ou un total pour voir la liste des contrats</p>
            </div>
        </section>

        {{-- 6. Origine (wilayas) --}}
        <section class="qp-carte overflow-hidden" x-data="{ an: '{{ $annee }}' }">
            <div class="flex items-center justify-between bg-cyan-500 px-4 py-3 font-bold text-white">
                <span><i class="bi bi-geo-alt-fill text-gray-900"></i> Origine (wilayas)</span>
                @include('livewire.personnel.partials.choix-annee', ['annees' => $annees, 'label' => 'Année : origine des clients'])
            </div>
            <ul class="max-h-[330px] divide-y divide-gray-100 overflow-y-auto">
                <template x-for="w in (d.wilayas[an] || [])" :key="w.wilaya">
                    <li class="px-4 py-3">
                        <div class="mb-2 flex items-center justify-between gap-2 text-sm">
                            <span class="font-bold text-gray-900"><i class="bi bi-geo-fill text-cyan-500"></i> <span x-text="w.wilaya"></span></span>
                            <span class="rounded-full border border-gray-200 bg-gray-50 px-2 py-0.5 text-xs font-bold"><span x-text="`${w.pourcentage}%`"></span> <span class="text-gray-500" x-text="`(${w.total})`"></span></span>
                        </div>
                        <div class="h-1.5 rounded-full bg-gray-100"><div class="h-1.5 rounded-full bg-cyan-500" :style="`width: ${w.pourcentage}%`"></div></div>
                    </li>
                </template>
                <li x-show="!(d.wilayas[an] || []).length" class="px-4 py-6 text-center text-sm text-gray-500">Aucune donnée géographique pour cette année.</li>
            </ul>
        </section>
    </div>

    {{-- Liste des contrats d'une barre du graphique --}}
    @if ($liste)
        @php
            $serie = ['paye' => ['Contrats payés', '#198754'], 'attente' => ['Contrats pas encore payés', '#fd7e14'], 'annule' => ['Contrats annulés', '#dc3545']][$liste['statut']];
            $periode = $liste['annee'] === 'tout' ? 'toutes les années' : ($liste['mois'] ? $moisNoms[$liste['mois'] - 1].' '.$liste['annee'] : $liste['annee']);
        @endphp
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-qp-950/50 p-4 sm:py-10" x-on:keydown.escape.window="$wire.fermerListe()" wire:click.self="fermerListe">
            <div class="qp-carte w-full max-w-6xl" role="dialog" aria-modal="true" aria-labelledby="titre-liste">
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                    <h2 id="titre-liste" class="text-lg font-bold text-gray-900">
                        <span class="mr-2 inline-block size-3 rounded-sm" style="background: {{ $serie[1] }}"></span>{{ $serie[0] }} — {{ $periode }}
                    </h2>
                    <button type="button" wire:click="fermerListe" class="text-xl text-gray-500 hover:text-gray-900" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                </div>
                @if (! $contrats)
                    <p class="p-10 text-center text-gray-500">Aucun contrat.</p>
                @else
                    <div class="max-h-[70vh] overflow-auto">
                        <table class="w-full text-sm">
                            <thead class="sticky top-0 bg-gray-50 text-left">
                                <tr><th class="px-3 py-2">N°</th><th class="px-3 py-2">Date de la fête</th><th class="px-3 py-2">Client</th><th class="px-3 py-2">Salle</th>
                                    <th class="px-3 py-2 text-right">Prix</th><th class="px-3 py-2 text-right">Payé</th><th class="px-3 py-2 text-right">Reste</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($contrats as $l)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 py-2"><a href="{{ $l['lien'] }}" wire:navigate class="font-bold text-qp-700 hover:underline">{{ $l['numero'] }}</a></td>
                                        <td class="px-3 py-2">{{ $l['date'] }}</td>
                                        <td class="px-3 py-2">{{ $l['client'] }}@if ($l['maries'])<br><small class="text-gray-500">{{ $l['maries'] }}</small>@endif</td>
                                        <td class="px-3 py-2">{{ $l['salle'] }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums">{{ Format::montant($l['prix'], false) }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums text-emerald-700">{{ Format::montant($l['paye'], false) }}</td>
                                        <td @class(['px-3 py-2 text-right font-bold tabular-nums', 'text-red-600' => $l['reste'] > 0, 'text-gray-400' => $l['reste'] <= 0])>{{ Format::montant($l['reste'], false) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="sticky bottom-0 bg-gray-50 font-bold">
                                <tr>
                                    <td colspan="4" class="px-3 py-2">{{ count($contrats) }} contrat(s)</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ Format::montant(array_sum(array_column($contrats, 'prix')), false) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums text-emerald-700">{{ Format::montant(array_sum(array_column($contrats, 'paye')), false) }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums text-red-600">{{ Format::montant(array_sum(array_column($contrats, 'reste')), false) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
