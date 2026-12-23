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
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="qp-titre">Tableau de bord</h1>
            <p class="mt-0.5 text-sm text-slate-400">Bonjour {{ ucfirst(explode(' ', (string) auth()->user()->nom)[0]) }}, voici l'activité de Queen Park.</p>
        </div>
        <span class="qp-badge bg-surface px-3 py-2 text-slate-500 shadow-douce"><i class="bi bi-calendar3 text-qp-700"></i> {{ ucfirst(Format::date(today())) }}</span>
    </div>

    {{-- 📌 Demandes importantes des clients pour aujourd'hui et demain --}}
    @foreach ($demandes as $d)
        <div @class(['qp-carte mb-4 border-l-4 p-4',
            'border-rose-500' => $d['couleur'] === 'rouge',
            'border-amber-500' => $d['couleur'] === 'orange'])>
            <p @class(['mb-2 flex items-center gap-2 font-medium', 'text-rose-700' => $d['couleur'] === 'rouge', 'text-amber-700' => $d['couleur'] === 'orange'])>
                <span @class(['qp-pastille size-8 text-sm', 'bg-rose-50' => $d['couleur'] === 'rouge', 'bg-amber-50' => $d['couleur'] === 'orange'])><i class="bi bi-pin-angle-fill"></i></span>
                {{ $d['libelle'] }} ({{ $d['jour']->format('d/m') }}) — demande(s) importante(s) des clients à ne pas oublier
            </p>
            @foreach ($d['liste'] as $m)
                <div class="mb-1 flex flex-wrap items-baseline gap-x-2 ps-11 text-sm" wire:key="dem-{{ $m->id }}">
                    <a href="{{ $this->lienDemande($m) }}" wire:navigate class="font-semibold text-slate-800 underline-offset-2 hover:underline">{{ $m->noms_maries ?: trim($m->prenom_client.' '.$m->nom_client) }}</a>
                    <span class="text-xs text-slate-400">{{ $m->salle ?? Format::service($m->type_service) }} · {{ Format::heure($m->heure_debut) }}</span>
                    <span>— @if ($m->note_rappel)<b>{{ $m->note_rappel }}</b> · @endif<span class="text-slate-500">« {{ Str::limit(trim($m->message) ?: 'photo / vidéo jointe', 140) }} »</span></span>
                </div>
            @endforeach
        </div>
    @endforeach

    {{-- 📊 Chiffres clés --}}
    @php
        $mensuelAnnee = $donnees['mensuel'][$annee] ?? [];
        $tendance = array_map(fn ($m) => $m['paye'] + $m['attente'], array_values($mensuelAnnee));
    @endphp
    <div class="mb-6 grid gap-5 md:grid-cols-3">
        <div class="qp-carte qp-carte-vivante relative overflow-hidden p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-400">Total des contrats</p>
                    <p class="mt-1 text-4xl font-semibold tracking-tight text-slate-800 tabular-nums" x-data x-compteur="{{ (int) $cartes['total'] }}">{{ $cartes['total'] }}</p>
                </div>
                <span class="qp-pastille bg-qp-50 text-qp-700"><i class="bi bi-file-earmark-text"></i></span>
            </div>
            <div class="mt-4 flex items-end justify-between gap-3">
                <div class="flex items-center gap-2">
                    <select wire:model.live="annee" aria-label="Année du total" class="cursor-pointer rounded-lg border-0 bg-slate-100 py-1 ps-3 text-xs font-medium text-slate-700 transition hover:bg-qp-100 focus:ring-2 focus:ring-qp-200">
                        @foreach ($annees as $y)
                            <option value="{{ $y }}">Année {{ $y }}</option>
                        @endforeach
                    </select>
                    <span class="qp-badge bg-marque-800 text-white tabular-nums">{{ $cartes['total_annee'] }}</span>
                </div>
                <x-qp.courbe :valeurs="$tendance" :largeur="110" :hauteur="40" class="shrink-0" wire:key="courbe-{{ $annee }}" />
            </div>
        </div>

        @foreach ([['Clients uniques', $cartes['clients'], 'bg-emerald-50 text-emerald-600', 'bi-people', 'Ayant signé un contrat'], ['Annulations', $cartes['annulations'], 'bg-rose-50 text-rose-500', 'bi-x-octagon', 'Contrats annulés']] as [$titre, $valeurs, $teinte, $icone, $aide])
            <div class="qp-carte qp-carte-vivante p-5" x-data="{ an: 'tout', v: @js($valeurs) }">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-slate-400">{{ $titre }}</p>
                        <p class="mt-1 text-4xl font-semibold tracking-tight text-slate-800 tabular-nums" x-compteur="v[an] ?? 0">{{ $valeurs['tout'] }}</p>
                    </div>
                    <span class="qp-pastille {{ $teinte }}"><i class="bi {{ $icone }}"></i></span>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3">
                    <select x-model="an" aria-label="Année : {{ $titre }}" class="cursor-pointer rounded-lg border-0 bg-slate-100 py-1 ps-3 text-xs font-medium text-slate-700 transition hover:bg-qp-100 focus:ring-2 focus:ring-qp-200">
                        <option value="tout">Toutes les années</option>
                        @foreach ($annees as $y)
                            <option value="{{ $y }}">Année {{ $y }}</option>
                        @endforeach
                    </select>
                    <span class="hidden min-w-0 truncate text-xs text-slate-400 sm:block">{{ $aide }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- 🗓️ Planning de la semaine --}}
    <section class="qp-carte mb-6">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 pb-3 pt-4">
            <h2 class="flex items-center gap-3 font-medium tracking-wide text-slate-700">
                <span class="qp-pastille size-9 bg-qp-50 text-base text-qp-700"><i class="bi bi-calendar4-week"></i></span>
                <span>Planning <span class="text-slate-400">· {{ $lundi->format('d/m') }} – {{ $lundi->copy()->addDays(6)->format('d/m/Y') }}</span></span>
            </h2>
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center gap-1 rounded-lg bg-slate-100 ps-3 text-xs">
                    <label for="date-planning" class="font-medium text-slate-500"><i class="bi bi-search"></i> Date</label>
                    <input id="date-planning" type="date" wire:model.live="datePlanning" class="border-0 bg-transparent py-1.5 text-xs font-medium text-slate-700 focus:ring-0">
                    @if ($datePlanning)
                        <button type="button" wire:click="$set('datePlanning', '')" class="pe-2 text-slate-400 hover:text-slate-800" title="Effacer"><i class="bi bi-x-lg"></i></button>
                    @endif
                </div>
                <div class="flex rounded-lg bg-slate-100 p-1 text-xs font-medium">
                    <button type="button" wire:click="changerSemaine(-1)" class="rounded-md px-3 py-1 text-slate-500 transition hover:bg-surface hover:text-slate-800"><i class="bi bi-chevron-left"></i> Précédent</button>
                    <button type="button" wire:click="changerSemaine(0)" @class(['rounded-md px-3 py-1 transition', 'bg-surface text-qp-800 shadow-sm' => $semaine === 0, 'text-slate-500 hover:bg-surface hover:text-slate-800' => $semaine !== 0])>Aujourd'hui</button>
                    <button type="button" wire:click="changerSemaine(1)" class="rounded-md px-3 py-1 text-slate-500 transition hover:bg-surface hover:text-slate-800">Suivant <i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
        </div>

        <div class="qp-defilement overflow-x-auto px-5 pb-5 transition-opacity" wire:loading.class="opacity-50" wire:target="changerSemaine,datePlanning">
            <div class="grid min-w-[900px] grid-cols-7 gap-3">
                @foreach ($jours as $date => $fetes)
                    @php
                        $jour = \Illuminate\Support\Carbon::parse($date);
                        $recherche = $datePlanning === $date;
                        $passe = $jour->lt(today());
                    @endphp
                    <div wire:key="jour-{{ $date }}" @class(['flex min-h-[330px] flex-col rounded-xl transition',
                        'bg-amber-50/60 ring-2 ring-amber-400' => $recherche,
                        'qp-jour-passe bg-slate-200/60 opacity-60 grayscale-[60%] hover:opacity-100 hover:grayscale-0' => $passe && ! $recherche,
                        'bg-slate-50/80' => ! $recherche && ! $passe])>
                        @if ($jour->isToday())
                            <div class="m-1.5 rounded-lg bg-marque-800 py-2.5 text-center text-white shadow-lg shadow-marque-800/25">
                                <p class="text-[11px] font-medium tracking-widest text-marque-200">{{ $joursCourts[$jour->dayOfWeek] }}</p>
                                <p class="my-0.5 text-2xl font-semibold leading-none">{{ $jour->format('d') }}</p>
                                <p class="text-[11px] text-marque-200">{{ $moisNoms[$jour->month - 1] }}</p>
                            </div>
                        @else
                            <div class="m-1.5 py-2.5 text-center">
                                <p class="text-[11px] font-medium tracking-widest text-slate-400">{{ $joursCourts[$jour->dayOfWeek] }}</p>
                                <p class="my-0.5 text-2xl font-semibold leading-none text-slate-700">{{ $jour->format('d') }}</p>
                                <p class="text-[11px] text-slate-400">{{ $recherche ? 'Date recherchée' : $moisNoms[$jour->month - 1] }}</p>
                            </div>
                        @endif

                        <div class="flex-1 px-1.5 pb-1.5">
                            @forelse ($fetes as $r)
                                @php
                                    $estPre = $r->estPreContrat();
                                    $c = $estPre ? ['fond' => '#1e293b', 'bord' => '#000000', 'texte' => '#ffffff'] : CouleursSalles::pour($r->salle?->nom);
                                    $options = collect($r->optionsSalle())->map(fn ($o) => mb_strtolower($o));
                                @endphp
                                <a href="{{ $this->lienFete($r) }}" wire:navigate wire:key="fete-{{ $r->id }}"
                                    class="mb-2 block animate-apparition rounded-lg border-l-4 p-2.5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md"
                                    style="background-color: {{ $c['fond'] }}; border-left-color: {{ $c['bord'] }}; animation-delay: {{ $loop->index * 60 }}ms">
                                    <div class="mb-1 flex items-start justify-between">
                                        <span class="text-xs font-medium {{ $estPre ? 'text-white' : 'text-[#475569]' }}">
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
                                            <p class="mb-1 truncate text-sm font-semibold {{ $estPre ? 'text-white' : 'text-[#1e293b]' }}">{{ $r->noms_maries ?: ($r->nom_complet ?: 'Mariage') }}</p>
                                            <p class="truncate text-[11px] font-semibold uppercase tracking-wide" style="color: {{ $estPre ? '#adb5bd' : $c['bord'] }}">
                                                <i class="bi bi-house-door-fill"></i> {{ $estPre ? 'PRÉ-CONTRAT' : mb_strtoupper($r->salle?->nom ?? 'Salle') }}
                                            </p>
                                        </div>
                                        <div class="flex shrink-0 flex-col items-end gap-1 text-sm text-rose-500">
                                            @foreach ($iconesServices as $type => [$icone, $titre])
                                                @if (in_array($type, $r->services_lies, true))
                                                    <i class="bi {{ $icone }}" title="{{ $titre }}"></i>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="mt-12 flex flex-col items-center text-slate-300">
                                    <i class="bi bi-calendar-x mb-1 text-2xl"></i>
                                    <span class="text-xs text-slate-400">Aucun événement</span>
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Petits tableaux : l'année se change sans recharger la page --}}
    <div class="mb-6 grid gap-5 md:grid-cols-2 xl:grid-cols-4" x-data="{ d: @js($donnees), mois: @js($moisNoms) }">
        {{-- 1. Source clients --}}
        <section class="qp-carte flex flex-col" x-data="{ an: '{{ $annee }}' }">
            <x-qp.entete-carte titre="Source clients" icone="bi-pie-chart" teinte="bg-sky-50 text-sky-600">
                @include('livewire.personnel.partials.choix-annee', ['annees' => $annees, 'label' => 'Année : source clients'])
            </x-qp.entete-carte>
            <ul class="qp-defilement max-h-[240px] space-y-3 overflow-y-auto px-5 pb-5 pt-2">
                <template x-for="s in (d.sources[an] || [])" :key="s.source">
                    <li>
                        <div class="mb-1 flex items-center justify-between gap-2 text-sm">
                            <span class="truncate text-slate-600" x-text="s.source" :title="s.source"></span>
                            <span class="font-medium text-slate-800 tabular-nums" x-text="s.total"></span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-sky-500 transition-all duration-700" :style="`width: ${Math.round(s.total / Math.max(...(d.sources[an] || []).map((x) => x.total)) * 100)}%`"></div></div>
                    </li>
                </template>
                <li x-show="!(d.sources[an] || []).length" class="py-6 text-center text-sm text-slate-400">Aucune donnée pour cette année.</li>
            </ul>
        </section>

        {{-- 2. Performance des salles --}}
        <section class="qp-carte flex flex-col" x-data="{ an: '{{ $annee }}' }">
            <x-qp.entete-carte titre="Performance" icone="bi-graph-up-arrow" teinte="bg-qp-50 text-qp-700">
                @include('livewire.personnel.partials.choix-annee', ['annees' => $annees, 'label' => 'Année : performance des salles'])
            </x-qp.entete-carte>
            <ul class="qp-defilement max-h-[240px] divide-y divide-slate-100 overflow-y-auto px-5 pb-3">
                <template x-for="(s, i) in (d.salles[an] || [])" :key="s.nom">
                    <li class="flex items-center gap-3 py-2.5">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-lg text-xs font-semibold" :class="i === 0 ? 'bg-marque-800 text-white' : 'bg-slate-100 text-slate-500'" x-text="i + 1"></span>
                        <span class="flex-1 truncate font-medium text-slate-700" x-text="s.nom" :title="s.nom"></span>
                        <span class="qp-badge bg-qp-50 text-qp-800 tabular-nums" x-text="`${s.total} contrat${s.total > 1 ? 's' : ''}`"></span>
                    </li>
                </template>
                <li x-show="!(d.salles[an] || []).length" class="py-6 text-center text-sm text-slate-400">Aucune donnée pour cette année.</li>
            </ul>
        </section>

        {{-- 3. Pré-réservations --}}
        <section class="qp-carte flex flex-col">
            <x-qp.entete-carte titre="Pré-réservations" icone="bi-hourglass-split" teinte="bg-amber-50 text-amber-600" />
            @php $totalPre = $pre['valides'] + $pre['expirees']; @endphp
            <div class="px-5 pb-2 pt-1">
                <p class="text-3xl font-semibold text-slate-800 tabular-nums" x-data x-compteur="{{ $totalPre }}">{{ $totalPre }}</p>
                <p class="text-xs text-slate-400">au total</p>
                <div class="mt-3 flex h-2 gap-1 overflow-hidden rounded-full bg-slate-100">
                    @if ($totalPre)
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ round($pre['valides'] / $totalPre * 100) }}%"></div>
                        <div class="h-full rounded-full bg-rose-400" style="width: {{ round($pre['expirees'] / $totalPre * 100) }}%"></div>
                    @endif
                </div>
            </div>
            <ul class="space-y-2 px-5 py-3 text-sm">
                <li class="flex items-center justify-between">
                    <span class="flex items-center gap-2 text-slate-600"><span class="size-2.5 rounded-full border-2 border-emerald-500"></span> En cours (valides)</span>
                    <span class="font-medium text-slate-800 tabular-nums">{{ $pre['valides'] }}</span>
                </li>
                <li class="flex items-center justify-between">
                    <span class="flex items-center gap-2 text-slate-600"><span class="size-2.5 rounded-full border-2 border-rose-400"></span> Expirées (annulées)</span>
                    <span class="font-medium text-slate-800 tabular-nums">{{ $pre['expirees'] }}</span>
                </li>
            </ul>
            @can('pre_reservation')
                <div class="mt-auto px-5 pb-5">
                    <a href="{{ route('pre-reservations') }}" wire:navigate class="qp-bouton-clair w-full py-1.5">Voir la liste <i class="bi bi-arrow-right"></i></a>
                </div>
            @endcan
        </section>

        {{-- 4. Pics de vente : contrats signés chaque mois, du plus au moins vendu --}}
        <section class="qp-carte flex flex-col" x-data="{ an: '{{ $anneePics }}' }">
            <x-qp.entete-carte titre="Pics de vente" icone="bi-fire" teinte="bg-rose-50 text-rose-500">
                @include('livewire.personnel.partials.choix-annee', ['annees' => $anneesPics, 'label' => 'Année : pics de vente'])
            </x-qp.entete-carte>
            <ul class="qp-defilement max-h-[240px] space-y-3 overflow-y-auto px-5 pb-5 pt-2">
                <template x-for="(l, i) in (d.pics[an] || [])" :key="l.mois">
                    <li>
                        <div class="mb-1 flex items-center justify-between gap-2 text-sm">
                            <span class="flex items-center gap-1.5" :class="i === 0 ? 'font-medium text-rose-600' : 'text-slate-600'">
                                <i class="bi bi-fire" x-show="i === 0"></i><span x-text="mois[l.mois - 1]"></span>
                            </span>
                            <span class="font-medium tabular-nums" :class="i < 2 ? 'text-emerald-600' : 'text-slate-500'" x-text="l.total"></span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full transition-all duration-700" :class="i === 0 ? 'bg-rose-500' : (i === 1 ? 'bg-amber-400' : 'bg-slate-300')" :style="`width: ${Math.round(l.total / d.pics[an][0].total * 100)}%`"></div></div>
                    </li>
                </template>
                <li x-show="!(d.pics[an] || []).length" class="py-6 text-center text-sm text-slate-400">Aucun contrat créé cette année</li>
            </ul>
        </section>

        {{-- 5. Évolution mensuelle des contrats --}}
        <section class="qp-carte md:col-span-2 xl:col-span-3" wire:ignore
            x-data="graphiqueContrats({ donnees: d.mensuel, choix: '{{ in_array($annee, $anneesGraphique, true) ? $annee : 'tout' }}' })">
            <x-qp.entete-carte titre="Évolution mensuelle des contrats" icone="bi-bar-chart-line" teinte="bg-qp-50 text-qp-700">
                <select x-model="choix" aria-label="Année du graphique" class="w-44 cursor-pointer rounded-lg border-0 bg-slate-100 py-1 ps-3 text-xs font-medium text-slate-700 transition hover:bg-qp-100 focus:ring-2 focus:ring-qp-200">
                    <option value="tout">Toutes les années</option>
                    @foreach ($anneesGraphique as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </x-qp.entete-carte>
            <div class="px-5 pb-5">
                <div class="mb-2 flex flex-wrap gap-2">
                    <template x-for="s in series" :key="s.cle">
                        <button type="button" class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 ring-1 ring-slate-200 transition hover:-translate-y-0.5 hover:shadow-md"
                            x-on:click="ouvrir(s.cle, choix, 0)" title="Voir la liste">
                            <span class="size-2.5 rounded-full" :style="`background: ${s.couleur}`"></span>
                            <span x-text="s.label"></span>
                            <span class="font-semibold text-slate-800 tabular-nums" x-text="totaux[s.cle]"></span>
                        </button>
                    </template>
                </div>
                <div class="relative h-80 w-full"><canvas x-ref="toile" aria-label="Évolution mensuelle des contrats" role="img"></canvas></div>
                <p class="mt-2 text-center text-xs text-slate-400"><i class="bi bi-hand-index"></i> Cliquez sur une barre ou un total pour voir la liste des contrats</p>
            </div>
        </section>

        {{-- 6. Origine (wilayas) --}}
        <section class="qp-carte flex flex-col" x-data="{ an: '{{ $annee }}' }">
            <x-qp.entete-carte titre="Origine (wilayas)" icone="bi-geo-alt" teinte="bg-cyan-50 text-cyan-600">
                @include('livewire.personnel.partials.choix-annee', ['annees' => $annees, 'label' => 'Année : origine des clients'])
            </x-qp.entete-carte>
            <ul class="qp-defilement max-h-[360px] space-y-3 overflow-y-auto px-5 pb-5 pt-2">
                <template x-for="w in (d.wilayas[an] || [])" :key="w.wilaya">
                    <li>
                        <div class="mb-1 flex items-center justify-between gap-2 text-sm">
                            <span class="truncate text-slate-600" x-text="w.wilaya"></span>
                            <span class="text-xs text-slate-400"><b class="font-medium text-slate-800" x-text="`${w.pourcentage}%`"></b> <span x-text="`(${w.total})`"></span></span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-cyan-500 transition-all duration-700" :style="`width: ${w.pourcentage}%`"></div></div>
                    </li>
                </template>
                <li x-show="!(d.wilayas[an] || []).length" class="py-6 text-center text-sm text-slate-400">Aucune donnée géographique pour cette année.</li>
            </ul>
        </section>
    </div>

    {{-- Liste des contrats d'une barre du graphique --}}
    @if ($liste)
        @php
            $serie = ['paye' => ['Contrats payés', '#10b981'], 'attente' => ['Contrats pas encore payés', '#f59e0b'], 'annule' => ['Contrats annulés', '#f43f5e']][$liste['statut']];
            $periode = $liste['annee'] === 'tout' ? 'toutes les années' : ($liste['mois'] ? $moisNoms[$liste['mois'] - 1].' '.$liste['annee'] : $liste['annee']);
        @endphp
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/40 p-4 backdrop-blur-[2px] sm:py-10" x-on:keydown.escape.window="$wire.fermerListe()" wire:click.self="fermerListe">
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
