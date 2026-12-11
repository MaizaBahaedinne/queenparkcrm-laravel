@php
    use App\Services\EspaceClient\EspaceClientService;
    use App\Services\Messages\EnvoiFichiers;
    use App\Support\Format;
    use App\Support\LienReservation;
    use App\Support\TrajetLimousine;
    $d = $this->donnees;
    $c = $d['contrat'];
    $societe = config('queenpark.societe');
    $debut = EspaceClientService::debutFete($c);
    $options = collect(explode(',', (string) $c->options_choisies))->map(fn ($o) => trim($o))
        ->filter(fn ($o) => $o !== '' && ! str_starts_with($o, 'Type:') && ! str_starts_with($o, '{'))->values();
    $limitePassee = $d['reste'] > 0 && $d['date_limite']->lt(today());
    $icones = ['salle' => 'bi-houses-fill', 'troupe' => 'bi-music-note-beamed', 'prestation' => 'bi-stars', 'photographe' => 'bi-camera-fill', 'limousine' => 'bi-car-front-fill'];
    $details = function ($l) {
        if ($l->type_service !== 'limousine') {
            return $l->precisionService();
        }
        $t = TrajetLimousine::depuis($l);

        return $t->voiture.' · '.$t->resume();
    };
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('client.accueil') }}" wire:navigate class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Mes contrats</a>
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('client.messagerie') }}" wire:navigate class="qp-bouton-clair py-1.5"><i class="bi bi-chat-heart"></i> Écrire à Queen Park</a>
            <a href="{{ route('client.documents') }}" wire:navigate class="qp-bouton-clair py-1.5"><i class="bi bi-file-earmark-text"></i> Documents</a>
        </div>
    </div>

    @if ($d['annule'])
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 font-semibold text-red-800" role="alert"><i class="bi bi-x-octagon me-1"></i> Ce contrat est annulé. Pour toute question, envoyez-nous un message.</div>
    @endif

    <section class="overflow-hidden rounded-2xl bg-marque-800 text-white shadow-sm">
        <div class="p-6 sm:p-8">
            <p class="text-sm uppercase tracking-widest text-marque-200">{{ $c->type_evenement ?: 'Votre événement' }}</p>
            <h1 class="mt-1 text-3xl font-bold">{{ $c->noms_maries ?: $c->nom_complet }}</h1>
            <div class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-marque-100">
                <span><i class="bi bi-calendar-heart me-1.5"></i>{{ ucfirst(Format::date($c->date_reservation)) }}</span>
                <span><i class="bi bi-clock me-1.5"></i>{{ Format::heure($c->heure_debut) }} – {{ Format::heure($c->heure_fin) }}</span>
                @if ($c->salle)<span><i class="bi bi-building me-1.5"></i>{{ $c->salle->nom }}</span>@endif
                @if ($c->nombre_invites)<span><i class="bi bi-people me-1.5"></i>{{ $c->nombre_invites }} invités</span>@endif
            </div>
            @if ($debut)
                <div x-data="{ fin: Date.now() + {{ max(0, now()->diffInSeconds($debut)) }} * 1000, reste: [0, 0, 0, 0],
                        tic() { const s = Math.max(0, Math.floor((this.fin - Date.now()) / 1000)); this.reste = [Math.floor(s / 86400), Math.floor(s % 86400 / 3600), Math.floor(s % 3600 / 60), s % 60]; } }"
                    x-init="tic(); setInterval(() => tic(), 1000)" class="mt-6 flex max-w-md gap-2 text-center" role="timer" aria-label="Temps restant avant la fête">
                    @foreach (['Jours', 'Heures', 'Min', 'Sec'] as $i => $u)
                        <div class="flex-1 rounded-xl bg-white/10 px-1 py-2"><b class="block text-2xl tabular-nums" x-text="String(reste[{{ $i }}]).padStart({{ $i ? 2 : 1 }}, '0')"></b><span class="text-xs text-marque-200">{{ $u }}</span></div>
                    @endforeach
                </div>
            @endif
            @if (EspaceClientService::jourJOuvert($c))
                <a href="{{ route('client.soiree') }}" wire:navigate class="mt-6 inline-flex items-center gap-2 rounded-xl bg-surface px-4 py-2.5 font-bold text-qp-800 shadow-sm hover:bg-qp-50">
                    <i class="bi bi-stars"></i> Votre soirée : équipe, entrées, avis</a>
            @endif
            @if ($c->type_service === 'salle' && app(\App\Services\JourJ\JourJService::class)->evaluation($c))
                <a href="{{ route('client.document', [$c->id, 'decharge']) }}" target="_blank" class="mt-6 ms-2 inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-4 py-2.5 font-bold text-white shadow-sm hover:bg-emerald-600">
                    <i class="bi bi-clipboard-check"></i> Évaluation &amp; Décharge de Responsabilité</a>
            @endif
        </div>
    </section>

    <section class="qp-carte p-6">
        <h2 class="font-semibold text-qp-900"><i class="bi {{ $icones[$c->type_service] ?? 'bi-star' }} me-1"></i> Votre contrat</h2>
        <dl class="mt-3 divide-y divide-gray-100 text-sm">
            <div class="flex justify-between gap-4 py-2"><dt class="text-gray-500">Contrat n°</dt><dd class="font-medium">{{ LienReservation::numero($c->type_service, $c->numero, $c->id) }}</dd></div>
            <div class="flex justify-between gap-4 py-2"><dt class="text-gray-500">{{ Format::service($c->type_service) }}</dt><dd class="text-right font-medium">{{ $c->type_service === 'salle' ? $c->salle?->nom : $details($c) }}</dd></div>
            <div class="flex justify-between gap-4 py-2"><dt class="text-gray-500">Prix</dt><dd class="font-medium tabular-nums">{{ Format::montant($c->prix_total) }}</dd></div>
        </dl>
        @if ($c->type_service === 'salle' && $options->isNotEmpty())
            <p class="mt-3 text-sm text-gray-500">Options incluses</p>
            <div class="mt-1 flex flex-wrap gap-2">
                @foreach ($options as $o)<span class="rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 text-sm"><i class="bi bi-check2 text-emerald-600"></i> {{ $o }}</span>@endforeach
            </div>
        @endif
    </section>

    @if ($d['services']->isNotEmpty())
        <section class="qp-carte p-6">
            <h2 class="font-semibold text-qp-900"><i class="bi bi-stars me-1"></i> Vos services</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($d['services'] as $s)
                    <li wire:key="service-{{ $s->id }}" class="rounded-xl border border-gray-200 p-3">
                        <div class="flex justify-between gap-4 font-semibold"><span><i class="bi {{ $icones[$s->type_service] ?? 'bi-star' }} me-1 text-qp-700"></i>{{ Format::service($s->type_service) }}</span>
                            <span class="text-sm text-gray-600">{{ Format::date($s->date_reservation, 'j F Y') }} · {{ Format::heure($s->heure_debut) }}</span></div>
                        @if ($details($s))<p class="mt-1 text-sm text-gray-700">{{ $details($s) }}</p>@endif
                        <p class="mt-1 text-xs text-gray-500">Prix : {{ Format::montant($s->prix_total) }} · Payé : {{ Format::montant($s->avance) }} · Reste : {{ Format::montant($s->reste) }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @foreach ($this->limousines as $l)
        @php $points = collect(TrajetLimousine::depuis($l)->etapes)->filter(fn ($e) => $e['coords'] !== '')->count(); @endphp
        <a wire:key="limo-{{ $l->id }}" href="{{ route('client.limousine', $l->id) }}" wire:navigate class="qp-bouton flex w-full justify-center py-3">
            <i class="bi bi-geo-alt-fill"></i> {{ $points ? 'Limousine : voir ou changer la localisation' : 'Limousine : envoyer ma localisation au chauffeur' }}
            <span class="text-sm font-normal opacity-80">({{ Format::date($l->date_reservation, 'j F') }})</span>
        </a>
    @endforeach

    <section class="qp-carte p-6">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-wallet2 me-1"></i> Paiements</h2>
        <div class="mt-4 grid grid-cols-3 gap-3 text-center">
            <div class="rounded-xl bg-gray-50 p-3"><p class="text-sm text-gray-500">Total</p><p class="font-bold tabular-nums text-qp-900">{{ Format::montant($d['total']) }}</p></div>
            <div class="rounded-xl bg-emerald-50 p-3"><p class="text-sm text-gray-500">Payé</p><p class="font-bold tabular-nums text-emerald-700">{{ Format::montant($d['paye']) }}</p></div>
            <div class="rounded-xl {{ $d['reste'] > 0 ? 'bg-red-50' : 'bg-emerald-50' }} p-3"><p class="text-sm text-gray-500">Reste</p><p class="font-bold tabular-nums {{ $d['reste'] > 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ Format::montant($d['reste']) }}</p></div>
        </div>
        @unless ($d['annule'])
            @if ($d['reste'] > 0)
                <p class="mt-4 rounded-lg {{ $limitePassee ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-900' }} px-3 py-2 text-sm font-semibold">
                    <i class="bi bi-clock-history"></i> Le reste ({{ Format::montant($d['reste']) }}) est à régler avant le {{ $d['date_limite']->format('d/m/Y') }}{{ $limitePassee ? ' — délai dépassé, merci de nous contacter.' : '' }}</p>
            @else
                <p class="mt-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800"><i class="bi bi-check-circle"></i> Tout est réglé. Merci !</p>
            @endif
        @endunless
        @if ($d['paiements']->isNotEmpty())
            <ul class="mt-4 divide-y divide-gray-100 text-sm">
                @foreach ($d['paiements'] as $p)
                    <li class="flex justify-between py-2"><span class="text-gray-600">{{ \Illuminate\Support\Carbon::parse($p->date_paiement)->format('d/m/Y') }} · {{ Format::service($p->type_service) }}</span><span class="font-semibold tabular-nums text-emerald-700">{{ Format::montant($p->montant) }}</span></li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Contact --}}
    <section class="qp-carte p-6" id="contact">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-gem me-1"></i> Contactez {{ $societe['nom'] }}</h2>
        <ul class="mt-3 space-y-1 text-sm">
            @foreach ($societe['telephones'] as $tel)
                <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" class="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-qp-50"><i class="bi bi-telephone-fill text-qp-700"></i> {{ $tel }}</a></li>
            @endforeach
            <li><a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-qp-50"><i class="bi bi-whatsapp text-emerald-600"></i> WhatsApp</a></li>
            <li><a href="mailto:{{ $societe['email'] }}" class="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-qp-50"><i class="bi bi-envelope-fill text-qp-700"></i> {{ $societe['email'] }}</a></li>
            <li><a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($societe['nom'].' '.$societe['adresse']) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-qp-50"><i class="bi bi-geo-alt-fill text-red-600"></i> {{ $societe['adresse'] }}</a></li>
        </ul>
        <div class="mt-3 flex gap-2">
            <a href="{{ $societe['facebook'] }}" target="_blank" rel="noopener" title="Facebook" aria-label="Facebook" class="flex size-10 items-center justify-center rounded-full bg-[#1877f2] text-white"><i class="bi bi-facebook"></i></a>
            <a href="{{ $societe['instagram'] }}" target="_blank" rel="noopener" title="Instagram" aria-label="Instagram" class="flex size-10 items-center justify-center rounded-full bg-gradient-to-tr from-amber-500 via-pink-600 to-purple-700 text-white"><i class="bi bi-instagram"></i></a>
            <a href="{{ $societe['tiktok'] }}" target="_blank" rel="noopener" title="TikTok" aria-label="TikTok" class="flex size-10 items-center justify-center rounded-full bg-black text-white"><i class="bi bi-tiktok"></i></a>
        </div>
    </section>
</div>
