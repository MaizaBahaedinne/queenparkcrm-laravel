@php
    $passe = $this->passe();
    $jour = $this->dateCherchee;
    $dt = fn ($v) => number_format((float) $v, 0, ',', ' ').' DT';
    $ongletActif = fn (string $v) => $jour === null && $this->vue === $v;
    $nomService = ['troupe' => 'Troupe', 'limousine' => 'Limousine', 'photographe' => 'Photographe', 'prestation' => 'Artiste'][$service] ?? ucfirst($service);
    $prochain = $this->prochain;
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

    {{-- Bienvenue + date du jour --}}
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ ucfirst(now()->locale('fr')->translatedFormat('l j F Y')) }}</p>
            <h1 class="mt-0.5 text-2xl font-semibold text-gray-900">Bienvenue, {{ ucfirst(auth()->user()->nom) }}</h1>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#C3A477]/50 bg-[#C3A477]/10 px-3 py-1 text-xs font-semibold text-[#8a6d3f]">
            <i class="bi bi-patch-check-fill"></i> Partenaire Queen Park · {{ $nomService }}
        </span>
    </header>

    <p x-show="message" x-cloak x-transition class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> <span x-text="message"></span></p>

    {{-- Événement du jour : toujours affiché --}}
    <section aria-labelledby="titre-jour" class="space-y-3">
        <h2 id="titre-jour" class="flex items-center gap-2 text-sm font-semibold tracking-wide text-slate-500 uppercase"><i class="bi bi-calendar-event"></i> Événement du jour</h2>
        @if ($service === 'limousine' && $this->coursesDuJour->isNotEmpty())
            @foreach ($this->coursesDuJour as $course)
                <livewire:partenaire.course-limousine :limo-id="$course->id" :key="'course-'.$course->id" />
            @endforeach
        @elseif ($this->duJour->isNotEmpty())
            @foreach ($this->duJour as $r)
                @include('livewire.partenaire.carte-fete', ['r' => $r, 'passe' => false, 'vedette' => true])
            @endforeach
        @else
            <div class="flex flex-col gap-3 rounded-2xl border border-dashed border-qp-200 bg-surface/60 p-5 sm:flex-row sm:items-center">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-marque-50 text-xl text-marque-700"><i class="bi bi-cup-hot"></i></span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-gray-900">Pas d'événement aujourd'hui</p>
                    @if ($prochain)
                        <p class="text-sm text-slate-500">
                            Prochain : <b class="font-semibold text-gray-700">{{ $prochain->noms_maries ?: ($prochain->contratSalle?->noms_maries ?: 'Événement') }}</b>,
                            {{ \Illuminate\Support\Carbon::parse($prochain->date_reservation)->locale('fr')->translatedFormat('l j F') }}
                            @php $dans = (int) today()->diffInDays(\Illuminate\Support\Carbon::parse($prochain->date_reservation)->startOfDay()); @endphp
                            ({{ $dans === 1 ? 'demain' : 'dans '.$dans.' jours' }})
                        </p>
                    @else
                        <p class="text-sm text-slate-500">Aucun événement prévu pour le moment.</p>
                    @endif
                </div>
            </div>
        @endif
    </section>

    {{-- Notes de la direction --}}
    <x-qp.notes-service :notes="$this->notesService" />

    {{-- Troupe : les chanteurs, avec leur photo --}}
    @if ($this->chanteurs->isNotEmpty())
        <section aria-labelledby="titre-chanteurs" class="space-y-3">
            <h2 id="titre-chanteurs" class="flex items-center gap-2 text-sm font-semibold tracking-wide text-slate-500 uppercase"><i class="bi bi-mic"></i> Les chanteurs</h2>
            <div class="-mx-4 flex snap-x gap-4 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
                @foreach ($this->chanteurs as $c)
                    <figure wire:key="chanteur-{{ $c->id }}" class="w-20 shrink-0 snap-start text-center">
                        <x-qp.avatar-artiste :nom="$c->nom" taille="size-20 !text-xl" fond="bg-marque-100 text-marque-800" class="mx-auto ring-2 ring-[#C3A477]/60 ring-offset-2 ring-offset-surface" />
                        <figcaption class="mt-2 line-clamp-2 text-xs font-medium text-gray-700 capitalize">{{ $c->nom }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Planning : onglets + recherche d'une date --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-sm font-semibold tracking-wide text-slate-500 uppercase"><i class="bi bi-calendar3"></i> Planning des événements</h2>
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
                @include('livewire.partenaire.carte-fete', ['r' => $r, 'passe' => $passe])
            @endforeach
        </div>
    @endif
</div>
