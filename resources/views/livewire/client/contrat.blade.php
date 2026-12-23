@php
    use App\Services\EspaceClient\EspaceClientService;
    use App\Services\Limousine\CalculItineraire;
    use App\Support\DetailsService;
    use App\Support\Format;
    use App\Support\LienReservation;
    use App\Support\TrajetLimousine;
    $d = $this->donnees;
    $c = $d['contrat'];
    $parent = $d['parent'];
    $societe = config('queenpark.societe');
    $debut = EspaceClientService::debutFete($c);
    $options = collect(explode(',', (string) $c->options_choisies))->map(fn ($o) => trim($o))
        ->filter(fn ($o) => $o !== '' && ! str_starts_with($o, 'Type:') && ! str_starts_with($o, '{'))->values();
    $limitePassee = $d['reste'] > 0 && $d['date_limite']->lt(today());
    $icones = ['salle' => 'bi-houses-fill', 'troupe' => 'bi-music-note-beamed', 'prestation' => 'bi-mic-fill', 'photographe' => 'bi-camera-fill', 'limousine' => 'bi-car-front-fill'];
    $noms = $c->noms_maries ?: ($parent?->noms_maries ?: $c->nom_complet);
    $soiree = $this->soiree;
    $qte = fn ($v) => trim((string) $v) !== '' ? $v : '—';
    // Lignes « Détails » selon le type de contrat
    $lignes = [['Contrat n°', LienReservation::numero($c->type_service, $c->numero, $c->id)]];
    if ($c->estPreContrat()) {
        $lignes[] = ['Statut', 'Pré-réservation'.($c->date_limite ? ' (à confirmer avant le '.\Illuminate\Support\Carbon::parse($c->date_limite)->format('d/m/Y').')' : '')];
    }
    $lignes[] = ['Date', ucfirst(Format::date($c->date_reservation))];
    $lignes[] = [$c->type_service === 'limousine' ? 'Prise en charge' : 'Horaires', $c->type_service === 'limousine' ? Format::heure($c->heure_debut) : Format::heure($c->heure_debut).' – '.Format::heure($c->heure_fin)];
    $trajet = null;
    if ($c->type_service === 'salle') {
        $lignes[] = ['Salle', $c->salle?->nom ?? '—'];
        if ($c->type_evenement) $lignes[] = ['Événement', $c->type_evenement];
        if ($c->nombre_invites) $lignes[] = ['Invités', $c->nombre_invites.' personnes'];
    } elseif ($c->type_service === 'limousine') {
        $trajet = TrajetLimousine::depuis($c);
        $lignes[] = ['Voiture', $trajet->voiture];
    } else {
        $ds = DetailsService::depuis($c);
        match ($c->type_service) {
            'troupe' => array_push($lignes, ['Musiciens', $ds->musiciens ? $ds->musiciens.' musiciens' : '—'], ['Chanteurs', $ds->chanteurs ? implode(', ', $ds->chanteurs) : 'Instrumental']),
            'prestation' => array_push($lignes, ['Artiste', $ds->artiste ?: 'À préciser']),
            'photographe' => array_push($lignes, ['Pack', $ds->pack ?: 'À préciser']),
            default => null,
        };
        $lignes[] = ['Lieu', $ds->lieuAffiche($parent)];
    }
    $lignes[] = ['Prix', Format::montant($c->prix_total)];
    // photo de fond : la salle réservée, ou le service (limousine, troupe, artiste, photographe)
    $photoHero = app(\App\Services\EspaceClient\PhotoHero::class)->pour($c);
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('client.accueil') }}" wire:navigate class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Mes contrats</a>
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('client.messagerie') }}" wire:navigate class="qp-bouton-clair py-1.5"><i class="bi bi-chat-heart"></i> Écrire à Queen Park</a>
            <a href="{{ route('client.documents') }}" wire:navigate class="qp-bouton-clair py-1.5"><i class="bi bi-file-earmark-text"></i> Documents</a>
        </div>
    </div>

    @if ($parent)
        <a href="{{ route('client.contrat', $parent->id) }}" wire:navigate class="flex items-center gap-3 rounded-xl border border-qp-100 bg-qp-50 px-4 py-3 text-sm text-qp-900 hover:bg-qp-100">
            <i class="bi bi-link-45deg text-xl text-qp-700"></i>
            <span>Contrat séparé, lié à votre contrat de salle <b>{{ LienReservation::numero('salle', $parent->numero, $parent->id) }}</b> · {{ $parent->salle?->nom }} · {{ $parent->date_reservation->format('d/m/Y') }}</span>
            <i class="bi bi-chevron-right ms-auto"></i>
        </a>
    @endif

    @if ($d['annule'])
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 font-semibold text-red-800" role="alert"><i class="bi bi-x-octagon me-1"></i> Ce contrat est annulé. Pour toute question, envoyez-nous un message.</div>
    @endif

    <section class="relative isolate overflow-hidden rounded-2xl bg-marque-800 text-white shadow-sm">
        @if ($photoHero)
            <img src="{{ $photoHero }}" alt="" class="absolute inset-0 -z-10 size-full object-cover">
            <span class="pointer-events-none absolute inset-0 -z-10 bg-[#211527]/70" aria-hidden="true"></span>
            <span class="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-r from-[#211527]/90 via-[#211527]/50 to-transparent" aria-hidden="true"></span>
            <span class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-28 bg-gradient-to-b from-[#211527]/90 to-transparent" aria-hidden="true"></span>
        @endif
        <div class="p-6 sm:p-8 sm:py-12">
            <p class="text-sm uppercase tracking-widest text-marque-200"><i class="bi {{ $icones[$c->type_service] ?? 'bi-star' }}"></i> {{ $c->type_service === 'salle' ? ($c->type_evenement ?: 'Votre événement') : Format::service($c->type_service) }}</p>
            <h1 class="mt-1 text-3xl font-bold">{{ $noms }}</h1>
            <div class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-marque-100">
                <span><i class="bi bi-calendar-heart me-1.5"></i>{{ ucfirst(Format::date($c->date_reservation)) }}</span>
                <span><i class="bi bi-clock me-1.5"></i>{{ $c->type_service === 'limousine' ? 'Prise en charge '.Format::heure($c->heure_debut) : Format::heure($c->heure_debut).' – '.Format::heure($c->heure_fin) }}</span>
                @if ($c->type_service === 'salle' && $c->salle)<span><i class="bi bi-building me-1.5"></i>{{ $c->salle->nom }}</span>@endif
                @if ($c->type_service === 'salle' && $c->nombre_invites)<span><i class="bi bi-people me-1.5"></i>{{ $c->nombre_invites }} invités</span>@endif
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
        <h2 class="font-semibold text-qp-900"><i class="bi {{ $icones[$c->type_service] ?? 'bi-star' }} me-1"></i> Détails du contrat</h2>
        <dl class="mt-3 divide-y divide-gray-100 text-sm">
            @foreach ($lignes as [$libelle, $valeur])
                <div class="flex justify-between gap-4 py-2"><dt class="text-gray-500">{{ $libelle }}</dt><dd class="text-right font-medium">{{ $valeur }}</dd></div>
            @endforeach
        </dl>
        @if ($c->type_service === 'salle' && $options->isNotEmpty())
            <p class="mt-3 text-sm text-gray-500">Options incluses</p>
            <div class="mt-1 flex flex-wrap gap-2">
                @foreach ($options as $o)<span class="rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 text-sm"><i class="bi bi-check2 text-emerald-600"></i> {{ $o }}</span>@endforeach
            </div>
        @endif

        @if ($trajet)
            <p class="mt-4 text-sm font-semibold text-gray-700"><i class="bi bi-signpost-split"></i> Itinéraire</p>
            <ol class="mt-2 space-y-2 border-s-2 border-qp-100 ps-4 text-sm">
                @foreach ($trajet->etapes as $n => $e)
                    <li><span class="font-semibold text-qp-800">Étape {{ $n + 1 }}</span> · {{ TrajetLimousine::libelle($e) ?: $e['nom'] }}@if ($e['coords'] !== '') <i class="bi bi-geo-alt-fill text-emerald-600" title="Localisation envoyée"></i>@endif</li>
                @endforeach
                <li><span class="font-semibold text-qp-800">Arrivée</span> · {{ TrajetLimousine::libelle($trajet->arriveeLieu) ?: ($trajet->arrivee ?: 'Queen Park') }}</li>
                @if ($trajet->aRetour)
                    <li><span class="font-semibold text-qp-800">Retour des mariés</span>{{ $trajet->heureTransfert !== '' ? ' à '.$trajet->heureTransfert : '' }} · {{ TrajetLimousine::libelle($trajet->retour) ?: ($trajet->retour['nom'] ?: '—') }}</li>
                @endif
            </ol>
            @if ($it = $trajet->itineraire)
                <p class="mt-3 rounded-lg bg-qp-50 px-3 py-2 text-sm text-qp-900"><i class="bi bi-speedometer2"></i> <b>{{ number_format((float) $it['km'], 1, ',', ' ') }} km</b> · <b>{{ CalculItineraire::duree((int) $it['minutes']) }}</b> de trajet au total</p>
            @endif
        @endif
    </section>

    @if ($this->limousine)
        @php $points = collect($trajet?->etapes ?? [])->filter(fn ($e) => $e['coords'] !== '')->count(); @endphp
        <a href="{{ route('client.limousine', $c->id) }}" wire:navigate class="qp-bouton flex w-full justify-center py-3">
            <i class="bi bi-geo-alt-fill"></i> {{ $points ? 'Voir ou changer la localisation' : 'Envoyer ma localisation au chauffeur' }}
        </a>
    @endif

    @if ($d['lies']->isNotEmpty())
        <section class="qp-carte p-6">
            <h2 class="font-semibold text-qp-900"><i class="bi bi-link-45deg me-1"></i> Services liés <span class="text-sm font-normal text-gray-500">(chacun a son propre contrat)</span></h2>
            <ul class="mt-3 space-y-2">
                @foreach ($d['lies'] as $s)
                    <li wire:key="lie-{{ $s->id }}">
                        <a href="{{ route('client.contrat', $s->id) }}" wire:navigate @class(['flex items-center gap-3 rounded-xl border border-gray-200 p-3 hover:border-qp-300 hover:bg-qp-50', 'opacity-60' => $s->estAnnulee()])>
                            <i class="bi {{ $icones[$s->type_service] ?? 'bi-star' }} text-xl text-qp-700"></i>
                            <span class="min-w-0 flex-1"><b>{{ $s->libelleService() }}</b>
                                <span class="block text-xs text-gray-500">{{ LienReservation::numero($s->type_service, $s->numero, $s->id) }} · {{ Format::date($s->date_reservation, 'j F Y') }} · {{ Format::heure($s->heure_debut) }}{{ $s->estAnnulee() ? ' · annulé' : '' }}</span></span>
                            <i class="bi bi-chevron-right text-gray-400"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($soiree)
        <section class="qp-carte p-6">
            <h2 class="font-semibold text-qp-900"><i class="bi bi-box-seam me-1"></i> Entrées &amp; retours <span class="font-normal text-gray-500" dir="rtl" lang="ar">(السلع)</span></h2>
            @if ($soiree['entrees']->isEmpty())
                <p class="mt-2 text-sm text-gray-500">Aucune entrée enregistrée pour cette soirée.</p>
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b border-gray-200 text-left text-xs whitespace-nowrap text-gray-500 [&>th]:px-1.5 [&>th]:py-2"><th>Nature</th><th class="text-center">Apporté</th><th>Moment</th><th class="text-center">Consommé</th><th class="text-center">Retour</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($soiree['entrees'] as $e)
                                <tr class="[&>td]:px-1.5 [&>td]:py-2"><td class="font-semibold">{{ $e->nature }}</td><td class="text-center">{{ $qte($e->quantite) }}</td><td>{{ $e->moment }}</td>
                                    <td class="text-center font-semibold text-emerald-700">{{ $qte($e->quantite_consommee) }}</td><td class="text-center font-semibold text-red-700">{{ $qte($e->quantite_restante) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-gray-500">« Retour » : ce qui vous a été rendu en fin de soirée.</p>
            @endif
        </section>

        <section class="qp-carte p-6">
            <h2 class="font-semibold text-qp-900"><i class="bi bi-clipboard-check me-1"></i> Évaluation à chaud <span class="font-normal text-gray-500" dir="rtl" lang="ar">(التقييم)</span></h2>
            @if ($ev = $soiree['evaluation'])
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div><p class="text-xs font-semibold text-gray-500">Note de la salle</p><x-qp.etoiles :note="$ev->note_salle" class="text-2xl" /></div>
                    <div><p class="text-xs font-semibold text-gray-500">Note du service</p><x-qp.etoiles :note="$ev->note_service" class="text-2xl" /></div>
                </div>
                <dl class="mt-3 divide-y divide-gray-100 text-sm">
                    <div class="flex justify-between gap-4 py-2"><dt class="text-gray-500">Remarque</dt><dd class="text-right whitespace-pre-line">{{ trim((string) $ev->remarque) !== '' ? $ev->remarque : 'Aucune remarque' }}</dd></div>
                    <div class="flex justify-between gap-4 py-2"><dt class="text-gray-500">Remplie par</dt><dd class="text-right">{{ $ev->nom_receptionnaire }}{{ $ev->relation_receptionnaire ? ' ('.$ev->relation_receptionnaire.')' : '' }}</dd></div>
                    @if ($ev->date_ajout)<div class="flex justify-between gap-4 py-2"><dt class="text-gray-500">Le</dt><dd class="text-right">{{ $ev->date_ajout->format('d/m/Y à H:i') }}</dd></div>@endif
                </dl>
                <a href="{{ route('client.document', [$c->id, 'decharge']) }}" target="_blank" class="qp-bouton-clair mt-3"><i class="bi bi-printer"></i> Évaluation &amp; Décharge de Responsabilité</a>
            @else
                <p class="mt-2 text-sm text-gray-500">L'évaluation est remplie avec vous à la fin de la soirée.</p>
            @endif
        </section>
    @endif

    <section class="qp-carte p-6">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-wallet2 me-1"></i> Paiements <span class="text-sm font-normal text-gray-500">(de ce contrat)</span></h2>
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
