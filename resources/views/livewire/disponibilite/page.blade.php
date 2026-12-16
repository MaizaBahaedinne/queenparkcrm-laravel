@php
    use App\Support\{Format, Telephone};
    $services = $this->services;
    $rep = $this->reponse;
    $tarifs = $this->tarifs;
    $ok = $this->confirmation;
    $jour = $rep ? Format::date(\Illuminate\Support\Carbon::parse($date)) : '';
    $peutReserver = $this->peutReserver();
    $horaire = $this->horaire();
    $quand = match ($horaire) {
        'debut_fin' => 'de '.Format::heure($debut).' à '.Format::heure($fin),
        'depart' => 'départ à '.Format::heure($debut),
        default => 'toute la journée',
    };
@endphp
<div class="mx-auto max-w-2xl">
    <div class="mb-4 text-center">
        <h1 class="qp-titre"><i class="bi bi-calendar-check text-qp-600"></i> Disponibilité</h1>
        <p class="text-sm text-gray-500">Choisissez un service, une date et l'horaire.</p>
    </div>

    {{-- Pré-réservation tout juste enregistrée : récapitulatif + fiche à imprimer --}}
    @if ($ok)
        @php
            $fiche = $this->lienFicheImprimable($ok);
            $okHeures = match ($ok->type_service) {
                'photographe' => 'toute la journée',
                'limousine' => 'départ à '.Format::heure($ok->heure_debut),
                'prestation' => 'entrée à '.Format::heure($ok->heure_debut),
                default => 'de '.Format::heure($ok->heure_debut).' à '.Format::heure($ok->heure_fin),
            };
        @endphp
        <section class="mb-4 rounded-2xl border-2 border-emerald-600 bg-emerald-50 p-4 sm:p-5" role="status" wire:key="ok-{{ $ok->id }}">
            <div class="flex items-start gap-3">
                <i class="bi bi-check-circle-fill text-3xl text-emerald-700" aria-hidden="true"></i>
                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-bold text-emerald-900">Pré-réservation N° {{ $ok->numero ?? $ok->id }} enregistrée</h2>
                    <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                        <dt class="text-gray-500">Service</dt><dd class="font-semibold break-words text-gray-900">{{ $ok->libelleService() }}</dd>
                        <dt class="text-gray-500">Date</dt><dd class="font-semibold text-gray-900"><span class="first-letter:uppercase">{{ Format::date($ok->date_reservation) }}</span>, {{ $okHeures }}</dd>
                        <dt class="text-gray-500">Client</dt><dd class="font-semibold break-words text-gray-900">{{ $ok->nom_complet ?: '—' }}@if ($ok->telephone) · {{ Telephone::decouper($ok->telephone)[0] }}@endif</dd>
                        <dt class="text-gray-500">Prix</dt><dd class="font-semibold text-gray-900">{{ Format::montant($ok->prix_total) }}</dd>
                        <dt class="text-gray-500">Payer avant</dt><dd class="font-bold text-red-700">{{ $ok->date_limite?->format('d/m/Y') ?? '—' }}</dd>
                    </dl>
                    @php $impression = \App\Services\Impression\ImpressionService::derniere($ok); @endphp
                    @if ($impression)
                        @php $pcEnLigne = \App\Services\Impression\ImpressionService::pret(); @endphp
                        <p wire:poll.10s @class(['mt-2 text-sm font-semibold', 'text-emerald-800' => $impression->etat === 'imprimee', 'text-red-700' => $impression->etat === 'erreur' || ! $pcEnLigne, 'text-gray-700' => $impression->etat !== 'imprimee' && $impression->etat !== 'erreur' && $pcEnLigne])>
                            <i class="bi bi-printer-fill"></i>
                            @if ($impression->etat === 'imprimee') Fiche imprimée automatiquement ({{ $impression->imprimee_le?->format('H:i') }}).
                            @elseif ($impression->etat === 'erreur') Erreur d'impression : imprimez la fiche à la main.
                            @elseif (! $pcEnLigne) Le PC ou l'imprimante est hors ligne : la fiche sortira à son retour, ou imprimez-la à la main.
                            @else Envoyée à l'imprimante, elle sort dans la minute…
                            @endif
                        </p>
                    @endif
                </div>
                <button type="button" wire:click="fermerConfirmation" class="shrink-0 rounded-lg p-1 text-emerald-800 hover:bg-emerald-100" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="mt-4 grid gap-2 sm:grid-cols-2">
                <a href="{{ $fiche }}" target="_blank" x-on:click.prevent="$dispatch('ouvrir-document', { titre: @js('Fiche de pré-réservation'), url: $el.href, imprimer: true })"
                   class="qp-bouton min-h-12 w-full"><i class="bi bi-printer"></i> Imprimer la fiche</a>
                <a href="{{ $this->lienFiche($ok) }}" wire:navigate class="qp-bouton-clair min-h-12 w-full"><i class="bi bi-folder2-open"></i> Ouvrir la pré-réservation</a>
            </div>
        </section>
    @endif

    <div class="qp-carte p-3 sm:p-5">
        {{-- Services --}}
        <nav class="grid grid-cols-6 gap-2 sm:auto-cols-fr sm:grid-flow-col sm:grid-cols-none" aria-label="Service">
            @foreach ($services as $cle => [$label, $icone])
                <button type="button" wire:click="choisirService('{{ $cle }}')" wire:key="srv-{{ $cle }}" @if ($cle === $service) aria-current="page" @endif
                    @class([
                        'flex min-h-17 flex-col items-center justify-center gap-1.5 rounded-xl border px-1 py-2 text-sm font-semibold transition sm:min-h-20',
                        'col-span-3' => $loop->index < 2 && count($services) > 3,
                        'col-span-2' => $loop->index >= 2 || count($services) <= 3,
                        'border-marque-800 bg-marque-800 text-white' => $cle === $service,
                        'border-gray-200 text-qp-800 hover:border-qp-400' => $cle !== $service,
                    ])>
                    <i class="bi {{ $icone }} text-xl leading-none {{ $cle === $service ? 'text-[#efd098]' : '' }}"></i>{{ $label }}
                </button>
            @endforeach
        </nav>

        {{-- Date et horaire --}}
        <form wire:submit="verifier" class="mt-4 grid grid-cols-2 gap-x-2 gap-y-3">
            <div class="col-span-2">
                <label for="dispo-date" class="qp-label">Date</label>
                <input wire:model.live="date" id="dispo-date" type="date" required class="qp-champ h-12 text-base">
                @error('date') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            @if ($horaire === 'debut_fin')
                @if ($this->formules->isNotEmpty())
                    <div class="col-span-2">
                        <p class="qp-label">Formule</p>
                        <div class="flex flex-wrap gap-2" role="group" aria-label="Formule">
                            @foreach ($this->formules as $f)
                                @php
                                    $h1 = substr($f->heure_debut, 0, 5);
                                    $h2 = substr($f->heure_fin, 0, 5);
                                    $choisie = $debut === $h1 && $fin === $h2;
                                @endphp
                                <button type="button" wire:click="choisirFormule({{ $f->id }})" wire:key="formule-{{ $f->id }}" aria-pressed="{{ $choisie ? 'true' : 'false' }}"
                                    @class(['min-h-11 rounded-xl border px-3 py-1.5 text-left text-sm transition',
                                        'border-marque-800 bg-marque-800 text-white' => $choisie,
                                        'border-gray-200 text-qp-800 hover:border-qp-400' => ! $choisie])>
                                    <span class="block font-semibold">{{ $f->nom }}</span>
                                    <span @class(['block text-xs', 'text-white/80' => $choisie, 'text-gray-500' => ! $choisie])>{{ Format::heure($h1) }} → {{ Format::heure($h2) }}</span>
                                </button>
                            @endforeach
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Choisissez une formule, ou mettez vos propres heures ci-dessous.</p>
                    </div>
                @endif
                <div>
                    <label for="dispo-debut" class="qp-label">{{ $service === 'prestation' ? "Heure d'entrée" : 'De' }}</label>
                    <input wire:model.live.debounce.600ms="debut" id="dispo-debut" type="time" required class="qp-champ h-12 text-base">
                    @error('debut') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="dispo-fin" class="qp-label">{{ $service === 'prestation' ? 'Fin' : 'À' }}</label>
                    <input wire:model.live.debounce.600ms="fin" id="dispo-fin" type="time" required class="qp-champ h-12 text-base">
                    @error('fin') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            @elseif ($horaire === 'depart')
                <div class="col-span-2">
                    <label for="dispo-debut" class="qp-label">Heure de départ</label>
                    <input wire:model.live.debounce.600ms="debut" id="dispo-debut" type="time" required class="qp-champ h-12 text-base">
                    @error('debut') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            @else
                <p class="col-span-2 text-sm text-gray-500"><i class="bi bi-info-circle"></i> Photographe : on regarde toute la journée.</p>
            @endif
            <button type="submit" class="qp-bouton col-span-2 h-12">Vérifier</button>
        </form>
    </div>

    <div wire:loading.delay.class="opacity-50" wire:target="date,debut,fin,choisirService,verifier">
        @if ($rep)
            {{-- Réponse --}}
            <div @class(['mt-4 rounded-2xl border p-5 text-center', 'border-emerald-200 bg-emerald-50 text-emerald-800' => $rep['etat'] === 'libre', 'border-red-200 bg-red-50 text-red-700' => $rep['etat'] === 'pris']) role="status">
                <i class="bi {{ $rep['etat'] === 'libre' ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }} text-3xl" aria-hidden="true"></i>
                <p class="mt-2 text-2xl font-bold break-words">{{ $rep['titre'] }}</p>
                <p class="mt-1 text-sm text-gray-700">{{ $services[$service][0] }} · <span class="first-letter:uppercase">{{ $jour }}</span> · {{ $quand }}</p>
                @if ($rep['note'] !== '')<p class="mt-1 text-sm text-gray-700">{{ $rep['note'] }}</p>@endif
            </div>
            @if ($rep['alerte'] !== '')
                <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900"><i class="bi bi-exclamation-triangle-fill"></i> {{ $rep['alerte'] }}</p>
            @endif
            @if (! $this->aVenir())
                <p class="mt-3 text-center text-sm text-gray-500"><i class="bi bi-clock-history"></i> Date passée : consultation seulement.</p>
            @endif

            {{-- Pré-réservations du jour --}}
            @foreach ($rep['pre'] as $r)
                <section wire:key="pre-{{ $r->id }}" class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-amber-900"><i class="bi bi-hourglass-split"></i> Pré-réservation</h2>
                            <p class="mt-1 font-semibold break-words text-gray-900">{{ $r->nom_complet ?: 'Client' }}</p>
                            <p class="text-sm text-gray-700">
                                {{ $r->type_service === 'salle' ? ($r->salle?->nom ?? 'Salle').' · de '.Format::heure($r->heure_debut).' à '.Format::heure($r->heure_fin) : $r->libelleService() }}
                            </p>
                            <p class="text-sm font-bold text-amber-900">{{ $r->date_limite ? "Valable jusqu'au ".$r->date_limite->format('d/m/Y') : 'Sans date limite' }}</p>
                        </div>
                        <a href="{{ $this->lienFiche($r) }}" wire:navigate class="qp-bouton-clair shrink-0 px-3 py-1.5 text-sm">Ouvrir</a>
                    </div>
                    @foreach (['telephone', 'telephone2'] as $champ)
                        @php [$num, $aQui] = Telephone::decouper($r->{$champ}); $chiffres = preg_replace('/[^\d+]/', '', $num); @endphp
                        @if (strlen($chiffres) >= 8)
                            <a href="tel:{{ $chiffres }}" class="mt-2 flex min-h-12 items-center gap-3 rounded-xl border border-emerald-700 bg-surface px-4 py-2 font-bold text-emerald-800">
                                <i class="bi bi-telephone-fill"></i>
                                <span class="min-w-0 break-words">Appeler le {{ $num }}@if ($aQui !== '')<small class="block font-normal text-gray-500">{{ $aQui }}</small>@endif</span>
                            </a>
                        @endif
                    @endforeach
                </section>
            @endforeach

            {{-- Créer : pré-réservation (sans avance, date limite) ou contrat direct --}}
            @if ($peutReserver && ($rep['etat'] === 'libre' || $service === 'photographe'))
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    <a href="{{ $this->lienCreer('pre_contrat') }}" wire:navigate class="qp-bouton min-h-12 w-full"><i class="bi bi-hourglass-split"></i> {{ $rep['etat'] === 'libre' ? 'Pré-réserver' : 'Pré-réserver quand même' }}</a>
                    <a href="{{ $this->lienCreer('contrat') }}" wire:navigate class="qp-bouton-clair min-h-12 w-full"><i class="bi bi-file-earmark-check"></i> {{ $service === 'salle' ? 'Contrat officiel' : 'Réserver (contrat)' }}</a>
                </div>
            @endif

            {{-- Grille tarifaire : saison et formule de la date --}}
            @if ($tarifs)
                <p class="mt-4 flex flex-wrap items-center gap-2 text-sm text-gray-700">
                    <i class="bi bi-tags text-qp-600"></i> Tarif
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ \App\Services\Tarifs\GrilleTarifaire::classes($tarifs['saison']->couleur) }}">{{ $tarifs['saison']->nom }}</span>
                    · {{ $tarifs['formule']->nom }} ({{ Format::heure($tarifs['formule']->heure_debut) }} → {{ Format::heure($tarifs['formule']->heure_fin) }})
                </p>
            @endif

            {{-- Détail --}}
            @if ($rep['lignes'])
                <ul class="qp-carte mt-4 divide-y divide-gray-200 overflow-hidden">
                    @foreach ($rep['lignes'] as $l)
                        <li wire:key="ligne-{{ $loop->index }}" class="flex min-h-14 items-center justify-between gap-3 px-4 py-2">
                            <div class="min-w-0">
                                <p class="font-semibold break-words text-gray-900">{{ $l['nom'] }}</p>
                                @if ($l['detail'] !== '')<p class="text-sm text-gray-500">{{ $l['detail'] }}</p>@endif
                                @php $t = $tarifs && $l['salle'] ? ($tarifs['prix'][$l['salle']] ?? null) : null; @endphp
                                @if ($t)
                                    <p class="text-sm font-bold text-qp-800">{{ Format::montant($t->prix) }}
                                        @foreach ($t->options as $o => $sup)<span class="font-normal text-gray-600"> · {{ $o }} +{{ Format::montant($sup) }}</span>@endforeach
                                    </p>
                                    @if ($t->note)<p class="text-xs text-gray-500">{{ $t->note }}</p>@endif
                                @elseif ($tarifs && $l['salle'])
                                    <p class="text-xs text-gray-400">Pas de prix dans la grille</p>
                                @endif
                            </div>
                            @if ($service === 'salle' && $l['libre'] && $peutReserver)
                                <div class="flex shrink-0 flex-col items-end gap-1">
                                    <span class="text-xs font-semibold text-emerald-700">{{ $l['etiquette'] }}</span>
                                    <a href="{{ $this->lienCreer('pre_contrat', $l['salle']) }}" wire:navigate class="qp-bouton px-3 py-1.5 text-sm" aria-label="Pré-réserver {{ $l['nom'] }}">Pré-réserver</a>
                                </div>
                            @else
                                <span @class(['shrink-0 text-sm font-semibold', 'text-emerald-700' => $l['libre'], 'text-red-700' => ! $l['libre']])>{{ $l['etiquette'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>
</div>
