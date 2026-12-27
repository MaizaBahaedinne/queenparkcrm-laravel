@php
    $passe = $this->passe();
    $jour = $this->dateCherchee;
    $dt = fn ($v) => number_format((float) $v, 0, ',', ' ').' DT';
    $ongletActif = fn (string $v) => $jour === null && $this->vue === $v;
    $nomService = ['troupe' => 'Troupe', 'limousine' => 'Limousine', 'photographe' => 'Photographe', 'prestation' => 'Artiste'][$service] ?? ucfirst($service);
    $nomService = __($nomService);
    $prochain = $this->prochain;
@endphp
<div class="space-y-5" x-data="{
        message: '',
        gps(id, cible, index, nom) {
            if (! navigator.geolocation) { alert(@js(__('La géolocalisation n\'est pas prise en charge par ce navigateur.'))); return; }
            if (! confirm(@js(__('Enregistrer votre position GPS actuelle pour « :nom » ?')).replace(':nom', () => nom) + '\n\n' + @js(__('La prochaine fois, ce lieu s\'ouvrira directement sur la carte.')))) return;
            navigator.geolocation.getCurrentPosition(
                (p) => this.$wire.enregistrerPosition(id, cible, index, p.coords.latitude, p.coords.longitude),
                () => alert(@js(__('Impossible de récupérer votre position. Vérifiez que le GPS est activé et autorisé pour ce site.'))),
                { enableHighAccuracy: true },
            );
        },
    }"
    x-on:position-enregistree.window="message = @js(__('Position enregistrée pour « :nom » : le lieu s\'ouvre maintenant dans Maps.')).replace(':nom', () => $event.detail.nom); setTimeout(() => message = '', 5000)"
    x-on:position-refusee.window="alert(@js(__('Position GPS invalide.')))">

    {{-- Bienvenue + date du jour --}}
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ ucfirst(\App\Support\Format::date(now())) }}</p>
            <h1 class="mt-0.5 text-2xl font-semibold text-gray-900">{{ __('Bienvenue,') }} {{ ucfirst(auth()->user()->nom) }}</h1>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#C3A477]/50 bg-[#C3A477]/10 px-3 py-1 text-xs font-semibold text-[#8a6d3f]">
            <i class="bi bi-patch-check-fill"></i> {{ __('Partenaire Queen Park') }} · {{ $nomService }}
        </span>
    </header>

    <p x-show="message" x-cloak x-transition class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> <span x-text="message"></span></p>

    {{-- Événement du jour : toujours affiché --}}
    @php
        // photo de fond : celle du service (limousine, troupe, artiste, photographe), sinon la salle de la fête
        $photos = app(\App\Services\EspaceClient\PhotoHero::class);
        $scene = fn ($r) => [
            'photo' => $photos->pour($r),
            'titre' => $r->noms_maries ?: ($r->contratSalle?->noms_maries ?: (trim($r->prenom_client.' '.$r->nom_client) ?: __('Événement'))),
            'date' => $r->date_reservation, 'debut' => $r->heure_debut, 'fin' => $r->heure_fin,
            'lieu' => $r->contratSalle?->salle?->nom ?? $r->salle?->nom,
            'type' => $r->typeEvenement() ?: $r->contratSalle?->typeEvenement(),
        ];
    @endphp
    <x-qp.scene-jour :evenements="$this->duJour->map($scene)->all()" :prochain="$prochain ? $scene($prochain) : null" :vide="__('Aucun événement prévu pour le moment.')">
        @if ($service === 'limousine' && $this->coursesDuJour->isNotEmpty())
            @foreach ($this->coursesDuJour as $course)
                <livewire:partenaire.course-limousine :limo-id="$course->id" :key="'course-'.$course->id" />
                <x-qp.demandes-importantes :demandes="$this->demandes->get($course->id, collect())" class="mt-0" />
            @endforeach
        @else
            @foreach ($this->duJour as $r)
                @include('livewire.partenaire.carte-fete', ['r' => $r, 'passe' => false, 'vedette' => true, 'demandes' => $this->demandes->get($r->id, collect()), 'programme' => $this->programmes->get($r->id, collect())])
            @endforeach
        @endif
    </x-qp.scene-jour>

    {{-- Troupe : planning général de la soirée, le jour J seulement --}}
    @foreach ($this->planningsDuJour as $idPlanning => $planningJour)
        <x-qp.planning-soiree :planning="$planningJour" wire:key="planning-jour-{{ $idPlanning }}" />
    @endforeach

    {{-- Troupe : chanteurs, prix et packs sur une page séparée --}}
    @if ($service === 'troupe')
        <a href="{{ route('partenaire.catalogue') }}" wire:navigate class="group flex items-center gap-4 rounded-2xl border border-trait bg-surface p-4 shadow-sm transition hover:border-marque-200 hover:shadow-md">
            <span class="flex -space-x-3">
                @foreach ($this->chanteurs->take(4) as $c)
                    <x-qp.avatar-artiste wire:key="apercu-{{ $c->id }}" :nom="$c->nom" taille="size-11" fond="bg-marque-100 text-marque-800" class="ring-2 ring-surface" />
                @endforeach
            </span>
            <span class="min-w-0 flex-1">
                <span class="block font-semibold text-gray-900">Chanteurs, prix et packs</span>
                <span class="block text-sm text-slate-500">{{ $this->chanteurs->count() }} chanteurs · les formules proposées selon le nombre de musiciens</span>
            </span>
            <i class="bi bi-chevron-right text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-marque-700"></i>
        </a>
        <livewire:partenaire.programme :key="'programme-scene'" />
    @endif

    {{-- Planning : onglets + recherche d'une date --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-sm font-semibold tracking-wide text-slate-500 uppercase"><i class="bi bi-calendar3"></i> {{ __('Planning des événements') }}</h2>
        <div class="inline-flex rounded-lg border border-qp-200 bg-surface p-1 text-sm shadow-sm" role="tablist">
            @foreach (['avenir' => __('À venir'), 'passe' => __('Passé')] + ($this->avecStat() ? ['stat' => 'Stat'] : []) as $v => $libelle)
                <button type="button" wire:click="choisirVue('{{ $v }}')" role="tab" aria-selected="{{ $ongletActif($v) ? 'true' : 'false' }}"
                        @class(['rounded-md px-3 py-1.5 font-semibold transition', 'bg-marque-800 text-white' => $ongletActif($v), 'text-slate-600 hover:bg-marque-50' => ! $ongletActif($v)])>
                    @if ($v === 'stat')<i class="bi bi-bar-chart-fill"></i>@endif {{ $libelle }}
                </button>
            @endforeach
        </div>
    </div>

    @if ($this->vue !== 'stat' || $jour)
        <div class="flex flex-wrap items-center gap-2">
            <label for="recherche-date" class="text-sm font-semibold text-gray-500"><i class="bi bi-search"></i> {{ __('Rechercher une date :') }}</label>
            <input type="date" id="recherche-date" wire:model.live.debounce.600ms="date" class="qp-champ w-auto max-w-48 py-1.5">
            @if ($jour)
                <button type="button" wire:click="effacerDate" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-x-lg"></i> {{ __('Effacer') }}</button>
                <span class="rounded-full bg-marque-50 px-3 py-1 text-sm font-semibold text-marque-800 ring-1 ring-marque-200">{{ __('Le :date', ['date' => $jour->format('d/m/Y')]) }}</span>
            @elseif ($this->date !== '')
                <span class="text-sm font-bold text-red-600">{{ __('Date invalide') }}</span>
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
            <p class="text-lg font-bold">{{ $jour ? __('Aucun événement le :date.', ['date' => $jour->format('d/m/Y')]) : ($passe ? __('Aucun événement passé pour vous.') : __('Aucun événement à venir pour vous.')) }}</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($this->fetes as $r)
                @include('livewire.partenaire.carte-fete', ['r' => $r, 'passe' => $passe, 'demandes' => $this->demandes->get($r->id, collect()), 'programme' => $this->programmes->get($r->id, collect())])
            @endforeach
        </div>
    @endif
</div>
