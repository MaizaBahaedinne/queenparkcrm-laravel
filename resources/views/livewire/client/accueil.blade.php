@php
    use App\Support\Format;
    use App\Support\LienReservation;
    $r = $this->resume;
    $evenements = $this->evenements;
    $nom = fn ($c) => $c->noms_maries ?: ($c->relationLoaded('contratSalle') && $c->getRelation('contratSalle')?->noms_maries ? $c->getRelation('contratSalle')->noms_maries : (trim($c->prenom_client.' '.$c->nom_client) ?: 'Votre événement'));
    $icones = ['salle' => 'bi-houses-fill', 'troupe' => 'bi-music-note-beamed', 'prestation' => 'bi-stars', 'photographe' => 'bi-camera-fill', 'limousine' => 'bi-car-front-fill'];
    $etat = function ($c) {
        if ($c->estAnnulee()) {
            return ['Annulé', 'bg-red-100 text-red-800'];
        }
        if ($c->estPreContrat()) {
            return ['Pré-réservation', 'bg-amber-100 text-amber-800'];
        }

        return $c->date_reservation->lt(today()) ? ['Passé', 'bg-gray-100 text-gray-700'] : ['À venir', 'bg-emerald-100 text-emerald-800'];
    };
    $tuiles = [
        ['route' => 'client.messagerie', 'icone' => 'bi-chat-heart-fill', 'titre' => 'Messagerie', 'texte' => 'Écrire à Queen Park, photos et vidéos', 'badge' => $r['messagesNonLus'] ? $r['messagesNonLus'].' nouveau(x)' : null],
        ['route' => 'client.documents', 'icone' => 'bi-file-earmark-text-fill', 'titre' => 'Documents & paiements', 'texte' => $r['reste'] > 0 ? 'Reste à payer : '.Format::montant($r['reste']) : 'Contrats, reçus, factures', 'badge' => null],
        ['route' => 'client.preparation', 'icone' => 'bi-clipboard-heart-fill', 'titre' => 'Préparer mon mariage', 'texte' => 'Horaires, musique, invités, demandes', 'badge' => $r['aPreparer'] ? 'À compléter' : null],
        ['route' => 'client.invitations', 'icone' => 'bi-envelope-heart-fill', 'titre' => 'Mes invitations', 'texte' => 'Votre carte en ligne à partager à vos invités', 'badge' => null],
        ['route' => 'client.sav', 'icone' => 'bi-life-preserver', 'titre' => 'Service après-vente', 'texte' => 'Une question ou un souci après la fête', 'badge' => $r['savReponses'] ? 'Réponse reçue' : ($r['savOuvertes'] ? $r['savOuvertes'].' en cours' : null)],
        ['route' => 'client.avis', 'icone' => 'bi-star-fill', 'titre' => 'Mon avis', 'texte' => 'Notez la salle et le service', 'badge' => $r['avisAttendus'] ? 'En attente' : null],
    ];

    // « Votre fête » : les événements du jour, sinon le prochain (même bloc que les espaces de service)
    $actifs = $evenements->reject(fn ($c) => $c->estAnnulee());
    $photos = app(\App\Services\EspaceClient\PhotoHero::class);
    $scene = fn ($c) => [
        'titre' => $nom($c), 'photo' => $photos->pour($c), 'date' => $c->date_reservation, 'debut' => $c->heure_debut, 'fin' => $c->heure_fin,
        'lieu' => ($c->relationLoaded('salle') ? $c->salle?->nom : null) ?? ($c->relationLoaded('contratSalle') && $c->getRelation('contratSalle')?->relationLoaded('salle') ? $c->getRelation('contratSalle')->salle?->nom : null),
        'type' => $c->typeEvenement() ?: ($c->relationLoaded('contratSalle') ? $c->getRelation('contratSalle')?->typeEvenement() : null),
    ];
    $duJour = $actifs->filter(fn ($c) => $c->date_reservation->isToday());
    $duJourScene = ($duJour->where('type_service', 'salle')->isNotEmpty() ? $duJour->where('type_service', 'salle') : $duJour)->map($scene)->values()->all();
    $prochain = $actifs->filter(fn ($c) => $c->date_reservation->gt(today()))->sortBy(fn ($c) => $c->date_reservation->toDateString().($c->type_service === 'salle' ? 0 : 1))->first();

    // Planning des événements : à venir (du plus proche au plus lointain) ou passés (du plus récent au plus ancien), par jour
    $liste = $this->vue === 'passe'
        ? $evenements->filter(fn ($c) => $c->date_reservation->lt(today()))->reverse()
        : $evenements->filter(fn ($c) => $c->date_reservation->gte(today()));
    $parJour = $liste->groupBy(fn ($c) => $c->date_reservation->toDateString());
@endphp
<div class="space-y-6">
    {{-- Bienvenue + date du jour --}}
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ ucfirst(now()->locale('fr')->translatedFormat('l j F Y')) }}</p>
            <h1 class="mt-0.5 text-2xl font-semibold text-gray-900">Bienvenue{{ $r['prochain'] ? ', '.$nom($r['prochain']) : '' }}</h1>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#C3A477]/50 bg-[#C3A477]/10 px-3 py-1 text-xs font-semibold text-[#8a6d3f]">
            <i class="bi bi-heart-fill"></i> Espace client Queen Park
        </span>
    </header>

    @if (session('succes'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
    @endif

    {{-- 🚘 Limousine en direct : s'affiche dès que le chauffeur démarre la course --}}
    @foreach ($this->coursesDuJour as $course)
        <livewire:client.course-limousine :limo-id="$course->id" :key="'course-'.$course->id" />
    @endforeach

    {{-- Votre fête : aujourd'hui ou la prochaine, avec le compte à rebours --}}
    <x-qp.scene-jour :evenements="$duJourScene" :prochain="$prochain ? $scene($prochain) : null" titre="Votre fête" titreProchain="Votre prochain événement :"
                     vide="Aucun événement à venir pour le moment.">
        @foreach ($r['soirees'] as $s)
            <button type="button" wire:click="ouvrirSoiree({{ $s->id }})" wire:key="soiree-{{ $s->id }}" class="inline-flex items-center gap-2 rounded-xl bg-[#C3A477] px-4 py-2.5 font-bold text-[#211527] shadow-sm transition hover:bg-[#d3b88b]">
                <i class="bi bi-stars"></i> Votre soirée du {{ $s->date_reservation->format('d/m') }} : équipe, entrées, avis</button>
        @endforeach
    </x-qp.scene-jour>

    {{-- Modules --}}
    <nav aria-label="Modules de l'espace client" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($tuiles as $t)
            <a href="{{ route($t['route']) }}" wire:navigate class="qp-carte group flex items-start gap-3 p-4 transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-marque-50 text-xl text-marque-700 transition group-hover:bg-marque-800 group-hover:text-white"><i class="bi {{ $t['icone'] }}"></i></span>
                <span class="min-w-0">
                    <span class="flex flex-wrap items-center gap-2 font-bold text-gray-900">{{ $t['titre'] }}
                        @if ($t['badge'])<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">{{ $t['badge'] }}</span>@endif
                    </span>
                    <span class="mt-0.5 block text-sm text-gray-500">{{ $t['texte'] }}</span>
                </span>
            </a>
        @endforeach
    </nav>

    {{-- Planning de la soirée : tous les services sur une ligne de temps --}}
    @if ($planning)
        <div>
            <p class="mb-2 text-sm text-slate-500">
                <i class="bi bi-calendar-heart"></i> {{ $nom($this->contratPlanning) }} · {{ ucfirst(Format::date($this->contratPlanning->date_reservation)) }}
            </p>
            <x-qp.planning-soiree :planning="$planning" />
        </div>
    @endif

    {{-- Planning des événements : onglets à venir / passés --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-sm font-semibold tracking-wide text-slate-500 uppercase"><i class="bi bi-calendar3"></i> Planning des événements</h2>
        <div class="inline-flex rounded-lg border border-qp-200 bg-surface p-1 text-sm shadow-sm" role="tablist">
            @foreach (['avenir' => 'À venir', 'passe' => 'Passés'] as $v => $libelle)
                <button type="button" wire:click="choisirVue('{{ $v }}')" role="tab" aria-selected="{{ $this->vue === $v ? 'true' : 'false' }}"
                        @class(['rounded-md px-3 py-1.5 font-semibold transition', 'bg-marque-800 text-white' => $this->vue === $v, 'text-slate-600 hover:bg-marque-50' => $this->vue !== $v])>{{ $libelle }}</button>
            @endforeach
        </div>
    </div>

    @if ($parJour->isEmpty())
        <div class="qp-carte py-12 text-center text-gray-500">
            <i class="bi bi-calendar-x mb-3 block text-5xl opacity-50"></i>
            <p class="text-lg font-bold">{{ $this->vue === 'passe' ? 'Aucun événement passé.' : 'Aucun événement à venir.' }}</p>
        </div>
    @else
        <div class="space-y-5">
            @foreach ($parJour as $jour => $contrats)
                @php $date = \Illuminate\Support\Carbon::parse($jour); @endphp
                <section wire:key="jour-{{ $jour }}" aria-label="{{ ucfirst($date->locale('fr')->translatedFormat('l j F Y')) }}" class="grid gap-3 sm:grid-cols-[5.5rem_1fr]">
                    {{-- la date, comme sur un agenda --}}
                    <div @class(['flex items-center gap-3 sm:flex-col sm:items-center sm:gap-0 sm:pt-1', 'opacity-60' => $date->lt(today())])>
                        <span class="flex size-14 flex-col items-center justify-center rounded-2xl bg-marque-800 text-white shadow-sm">
                            <span class="text-xl leading-none font-black">{{ $date->format('d') }}</span>
                            <span class="text-[10px] font-semibold tracking-wider uppercase">{{ $date->locale('fr')->translatedFormat('M') }}</span>
                        </span>
                        <span class="text-sm font-semibold text-slate-600 sm:mt-1 sm:text-xs">{{ ucfirst($date->locale('fr')->translatedFormat('l')) }}@if ($date->isToday()) · <span class="text-emerald-700">aujourd'hui</span>@endif</span>
                        <span class="text-xs text-slate-400 sm:hidden">{{ $date->format('Y') }}</span>
                    </div>
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ($contrats as $c)
                            @php [$libelleEtat, $classesEtat] = $etat($c); @endphp
                            <a href="{{ route('client.contrat', $c->id) }}" wire:navigate wire:key="contrat-{{ $c->id }}"
                               @class(['qp-carte block border-l-4 p-4 transition hover:-translate-y-0.5 hover:shadow-md', 'border-marque-700' => $c->type_service === 'salle', 'border-[#C3A477]' => $c->type_service !== 'salle', 'opacity-70' => $c->estAnnulee() || $c->date_reservation->lt(today())])>
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-gray-500">{{ LienReservation::numero($c->type_service, $c->numero, $c->id) }}</p>
                                        <p class="truncate font-bold text-gray-900">{{ $nom($c) }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $classesEtat }}">{{ $libelleEtat }}</span>
                                </div>
                                <p class="mt-2 text-sm text-gray-700"><i class="bi {{ $icones[$c->type_service] ?? 'bi-star' }} text-qp-700"></i> {{ $c->libelleService() }}</p>
                                @if (Format::heure($c->heure_debut) !== '00:00')
                                    <p class="text-sm text-gray-500"><i class="bi bi-clock"></i> {{ Format::heure($c->heure_debut) }}@if ($c->type_service !== 'limousine' && Format::heure($c->heure_fin) !== '00:00') – {{ Format::heure($c->heure_fin) }}@endif</p>
                                @endif
                                @if ($c->relationLoaded('contratSalle') && ($cs = $c->getRelation('contratSalle')))
                                    <p class="mt-2 text-xs text-gray-500"><i class="bi bi-link-45deg"></i> Lié au contrat {{ LienReservation::numero('salle', $cs->numero, $cs->id) }}</p>
                                @endif
                                <p class="mt-3 text-sm font-semibold text-qp-700">Voir le contrat <i class="bi bi-arrow-right"></i></p>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</div>
