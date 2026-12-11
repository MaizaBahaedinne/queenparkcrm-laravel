@php
    use App\Support\Format;
    use App\Support\LienReservation;
    $r = $this->resume;
    $compte = auth('client')->user();
    $p = $r['prochain'];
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
@endphp
<div class="space-y-6">
    @if (session('succes'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
    @endif

    {{-- Bienvenue + prochain événement --}}
    <section class="overflow-hidden rounded-2xl bg-marque-800 text-white shadow-sm">
        <div class="p-6 sm:p-8">
            <p class="text-sm text-marque-200"><i class="bi bi-phone"></i> +216 {{ $compte->telephoneLisible() }}</p>
            <h1 class="mt-1 text-2xl font-bold sm:text-3xl">Bonjour 👋</h1>
            @if ($p)
                <p class="mt-4 text-sm tracking-widest text-marque-200 uppercase">Prochain événement</p>
                <p class="mt-1 text-xl font-bold">{{ $nom($p) }}</p>
                <p class="mt-1 text-marque-100"><i class="bi bi-calendar-heart me-1"></i>{{ ucfirst(Format::date($p->date_reservation)) }} · {{ $p->libelleService() }}</p>
                @if ($r['debut'])
                    <div x-data="{ fin: Date.now() + {{ max(0, now()->diffInSeconds($r['debut'])) }} * 1000, reste: [0, 0, 0, 0],
                            tic() { const s = Math.max(0, Math.floor((this.fin - Date.now()) / 1000)); this.reste = [Math.floor(s / 86400), Math.floor(s % 86400 / 3600), Math.floor(s % 3600 / 60), s % 60]; } }"
                        x-init="tic(); setInterval(() => tic(), 1000)" class="mt-5 flex max-w-md gap-2 text-center" role="timer" aria-label="Temps restant avant la fête">
                        @foreach (['Jours', 'Heures', 'Min', 'Sec'] as $i => $u)
                            <div class="flex-1 rounded-xl bg-white/10 px-1 py-2"><b class="block text-2xl tabular-nums" x-text="String(reste[{{ $i }}]).padStart({{ $i ? 2 : 1 }}, '0')"></b><span class="text-xs text-marque-200">{{ $u }}</span></div>
                        @endforeach
                    </div>
                @endif
            @endif
            @foreach ($r['soirees'] as $s)
                <button type="button" wire:click="ouvrirSoiree({{ $s->id }})" class="mt-5 me-2 inline-flex items-center gap-2 rounded-xl bg-surface px-4 py-2.5 font-bold text-qp-800 shadow-sm hover:bg-qp-50">
                    <i class="bi bi-stars"></i> Votre soirée du {{ $s->date_reservation->format('d/m') }} : équipe, entrées, avis</button>
            @endforeach
        </div>
    </section>

    {{-- Modules --}}
    <nav aria-label="Modules de l'espace client" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($tuiles as $t)
            <a href="{{ route($t['route']) }}" wire:navigate class="qp-carte group flex items-start gap-3 p-4 transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-marque-50 text-xl text-marque-700 group-hover:bg-marque-800 group-hover:text-white"><i class="bi {{ $t['icone'] }}"></i></span>
                <span class="min-w-0">
                    <span class="flex flex-wrap items-center gap-2 font-bold text-gray-900">{{ $t['titre'] }}
                        @if ($t['badge'])<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">{{ $t['badge'] }}</span>@endif
                    </span>
                    <span class="mt-0.5 block text-sm text-gray-500">{{ $t['texte'] }}</span>
                </span>
            </a>
        @endforeach
    </nav>

    {{-- Contrats par salle, puis par service --}}
    @foreach (['salles' => ['Mes contrats de salle', 'bi-houses-fill'], 'services' => ['Mes services', 'bi-stars']] as $groupe => [$titre, $icone])
        @if ($r[$groupe]->isNotEmpty())
            <section>
                <h2 class="mb-3 flex items-center gap-2 text-lg font-bold text-qp-900"><i class="bi {{ $icone }}"></i> {{ $titre }}</h2>
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($r[$groupe] as $c)
                        @php [$libelleEtat, $classesEtat] = $etat($c); @endphp
                        <a href="{{ route('client.contrat', $c->id) }}" wire:navigate wire:key="contrat-{{ $c->id }}"
                           @class(['qp-carte block p-4 transition hover:-translate-y-0.5 hover:shadow-md', 'opacity-70' => $c->estAnnulee() || $c->date_reservation->lt(today())])>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-gray-500">{{ LienReservation::numero($c->type_service, $c->numero, $c->id) }}</p>
                                    <p class="truncate font-bold text-gray-900">{{ $nom($c) }}</p>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $classesEtat }}">{{ $libelleEtat }}</span>
                            </div>
                            <p class="mt-2 text-sm text-gray-700"><i class="bi {{ $icones[$c->type_service] ?? 'bi-star' }} text-qp-700"></i> {{ $c->libelleService() }}</p>
                            <p class="text-sm text-gray-500"><i class="bi bi-calendar3"></i> {{ ucfirst(Format::date($c->date_reservation)) }} · {{ Format::heure($c->heure_debut) }}</p>
                            @if ($c->relationLoaded('contratSalle') && ($cs = $c->getRelation('contratSalle')))
                                <p class="mt-2 text-xs text-gray-500"><i class="bi bi-link-45deg"></i> Lié au contrat {{ LienReservation::numero('salle', $cs->numero, $cs->id) }}</p>
                            @elseif ($c->type_service === 'salle' && $c->services->isNotEmpty())
                                <p class="mt-2 text-xs text-gray-500"><i class="bi bi-link-45deg"></i> {{ $c->services->count() }} service(s) lié(s), chacun dans son contrat ci-dessous</p>
                            @endif
                            <p class="mt-3 text-sm font-semibold text-qp-700">Voir le contrat <i class="bi bi-arrow-right"></i></p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
</div>
