@php
    use App\Services\Equipe\PersonnelService;
    use Illuminate\Support\Str;
    $chef = $profil === 'chef';
    $nomCouple = fn ($r) => $r->noms_maries ?: (trim($r->prenom_client.' '.$r->nom_client) ?: 'Événement');
    $avatar = function ($s, string $taille) {
        $photo = PersonnelService::urlPhoto($s->photo);

        return $photo
            ? '<img src="'.e($photo).'" alt="" class="'.$taille.' shrink-0 rounded-full object-cover">'
            : '<span class="'.$taille.' flex shrink-0 items-center justify-center rounded-full bg-qp-100 font-bold text-qp-700">'.e(mb_strtoupper(mb_substr($s->nom, 0, 1))).'</span>';
    };
    $duJour = $soirees->filter(fn ($r) => $r->date_reservation->isToday())->values();
    $suivantes = $soirees->reject(fn ($r) => $r->date_reservation->isToday())->values();
    $prochaine = $suivantes->first();
    $carte = ['profil' => $profil, 'avatar' => $avatar, 'nomCouple' => $nomCouple];
    $titreSection = 'flex items-center gap-2 text-sm font-semibold tracking-wide text-slate-500 uppercase';
@endphp
<div class="space-y-8">
    @if ($apercu)
        <div class="flex flex-wrap items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm text-amber-900">
            <i class="bi bi-eye-fill"></i> <span class="flex-1">Aperçu de l'espace de <b>{{ $apercu->nom }}</b> : ce que vous faites ici est enregistré pour ce serveur.</span>
            <button type="button" wire:click="changerApercu" class="font-semibold underline">Changer de serveur</button>
        </div>
    @endif

    {{-- Bienvenue + date du jour --}}
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ ucfirst(now()->locale('fr')->translatedFormat('l j F Y')) }}</p>
            <h1 class="mt-0.5 text-2xl font-semibold text-gray-900">Bienvenue, {{ ucfirst($apercu?->nom ?? auth()->user()->nom) }}</h1>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#C3A477]/50 bg-[#C3A477]/10 px-3 py-1 text-xs font-semibold text-[#8a6d3f]">
            @switch($profil)
                @case('chef') <i class="bi bi-star-fill"></i> Chef d'équipe @break
                @case('personnel') <i class="bi bi-calendar-week"></i> Personnel mensuel · 7 prochains jours @break
                @default <i class="bi bi-person-check"></i> Serveur
            @endswitch
        </span>
    </header>

    @if (session('succes'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
    @endif

    {{-- Événement du jour : toujours affiché --}}
    <section aria-labelledby="titre-jour" class="space-y-3">
        <h2 id="titre-jour" class="{{ $titreSection }}"><i class="bi bi-calendar-event"></i> Événement du jour</h2>
        @forelse ($duJour as $r)
            @include('livewire.serveur.carte-soiree', $carte + ['r' => $r, 'vedette' => true])
        @empty
            <div class="flex flex-col gap-3 rounded-2xl border border-dashed border-qp-200 bg-surface/60 p-5 sm:flex-row sm:items-center">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-marque-50 text-xl text-marque-700"><i class="bi bi-cup-hot"></i></span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-gray-900">Pas de soirée aujourd'hui</p>
                    @if ($prochaine)
                        @php $dans = (int) today()->diffInDays($prochaine->date_reservation->copy()->startOfDay()); @endphp
                        <p class="text-sm text-slate-500">
                            Prochaine : <b class="font-semibold text-gray-700">{{ $nomCouple($prochaine) }}</b>,
                            {{ $prochaine->date_reservation->locale('fr')->translatedFormat('l j F') }} ({{ $dans === 1 ? 'demain' : 'dans '.$dans.' jours' }})
                        </p>
                    @else
                        <p class="text-sm text-slate-500">Aucune soirée prévue pour le moment.</p>
                    @endif
                </div>
            </div>
        @endforelse
    </section>

    {{-- Notes de la direction --}}
    <x-qp.notes-service :notes="$this->notesService" />

    @foreach ($demandes as $jour)
        @if ($jour['liste']->isNotEmpty())
            <section wire:key="demandes-{{ $jour['date']->toDateString() }}" class="rounded-xl border-l-4 p-4 {{ $jour['date']->isToday() ? 'border-red-600 bg-red-50' : 'border-amber-500 bg-amber-50' }}">
                <h2 class="font-bold {{ $jour['date']->isToday() ? 'text-red-800' : 'text-amber-900' }}"><i class="bi bi-pin-angle-fill"></i> {{ $jour['libelle'] }} ({{ $jour['date']->format('d/m') }}) — demandes importantes des couples</h2>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($jour['liste'] as $d)
                        <li wire:key="demande-{{ $d->id }}" class="flex flex-wrap items-center gap-2">
                            @if ($d->type_service === 'salle')
                                <a href="{{ route('serveur.soiree', $d->id_reservation) }}" wire:navigate class="font-bold text-qp-800 hover:underline">{{ $nomCouple($d) }}</a>
                            @else
                                <b>{{ $nomCouple($d) }}</b>
                            @endif
                            <span class="text-xs text-gray-500">{{ $d->salle ?: ucfirst($d->type_service) }} · {{ substr((string) $d->heure_debut, 0, 5) }}</span>
                            <span class="min-w-0 flex-1">@if ($d->note_rappel)<b>{{ $d->note_rappel }}</b> · @endif{{ Str::limit(trim((string) $d->message), 200) ?: 'Photo / vidéo jointe' }}</span>
                            @if ($jour['date']->isToday())
                                <button type="button" wire:click="fait({{ $d->id }})" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700"><i class="bi bi-check-lg"></i> C'est bon</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach

    {{-- Chef d'équipe : les chiffres de son équipe --}}
    @if ($stats)
        @php
            $maxMois = max(1, (int) $stats['classement']->max('mois'));
            $tuiles = [
                ['Soirées ce mois', $stats['soirees_mois'], $stats['a_venir_mois'].' encore à venir', 'bi-calendar-heart'],
                ['Invités ce mois', number_format($stats['invites_mois'], 0, ',', ' '), 'sur toutes les soirées du mois', 'bi-people'],
                ['Sans équipe', $stats['sans_equipe'], 'soirées des 30 prochains jours', 'bi-exclamation-circle'],
                ['Membres', $stats['membres'], $stats['affectations_mois'].' présences ce mois', 'bi-person-badge'],
            ];
        @endphp
        <section aria-labelledby="titre-stats" class="space-y-3">
            <h2 id="titre-stats" class="{{ $titreSection }}"><i class="bi bi-bar-chart"></i> Mon équipe en chiffres · {{ now()->locale('fr')->translatedFormat('F Y') }}</h2>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($tuiles as [$titre, $valeur, $sous, $icone])
                    <div @class(['rounded-2xl border bg-surface p-4 shadow-sm', 'border-red-200' => $icone === 'bi-exclamation-circle' && $valeur > 0, 'border-trait' => ! ($icone === 'bi-exclamation-circle' && $valeur > 0)])>
                        <div class="flex items-center justify-between gap-2 text-sm text-slate-500">
                            <span>{{ $titre }}</span>
                            <i @class(['bi', $icone, 'text-red-600' => $icone === 'bi-exclamation-circle' && $valeur > 0, 'text-marque-600' => ! ($icone === 'bi-exclamation-circle' && $valeur > 0)])></i>
                        </div>
                        <p class="mt-2 text-3xl font-semibold text-gray-900 tabular-nums">{{ $valeur }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $sous }}</p>
                    </div>
                @endforeach
            </div>
            @if ($stats['classement']->isNotEmpty())
                <div class="rounded-2xl border border-trait bg-surface p-4 shadow-sm sm:p-5">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h3 class="font-semibold text-gray-900">Soirées par membre</h3>
                        <span class="text-xs text-slate-500">ce mois · cette année</span>
                    </div>
                    <ul class="divide-y divide-trait">
                        @foreach ($stats['classement'] as $m)
                            <li wire:key="stat-membre-{{ $m->id }}" class="flex items-center gap-3 py-2.5">
                                {!! $avatar($m, 'size-9 text-sm') !!}
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-gray-900 capitalize">{{ $m->nom }}</p>
                                    <div class="mt-1 h-1.5 rounded-full bg-marque-50"><div class="h-1.5 rounded-full bg-marque-600" style="width: {{ round($m->mois * 100 / $maxMois) }}%"></div></div>
                                </div>
                                <span class="w-10 text-right text-lg font-semibold text-gray-900 tabular-nums" title="Ce mois">{{ $m->mois }}</span>
                                <span class="w-12 text-right text-sm text-slate-500 tabular-nums" title="Cette année">{{ $m->annee }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif

    <section aria-labelledby="titre-soirees" class="space-y-3">
        <h2 id="titre-soirees" class="{{ $titreSection }}"><i class="bi bi-calendar3"></i> Mes soirées</h2>
        @forelse ($suivantes as $r)
            @include('livewire.serveur.carte-soiree', $carte + ['r' => $r])
        @empty
            <div class="rounded-2xl border border-trait bg-surface p-10 text-center">
                <i class="bi bi-calendar-x text-4xl text-slate-300"></i>
                <p class="mt-3 font-semibold text-gray-700">Aucune autre soirée prévue</p>
                <p class="mt-1 text-sm text-slate-500">
                    @switch($profil)
                        @case('personnel') Aucune réservation pour les 7 prochains jours. @break
                        @case('chef') Aucune réservation pour les 30 prochains jours. @break
                        @default Vous n'êtes affecté à aucune soirée pour le moment.
                    @endswitch
                </p>
            </div>
        @endforelse
    </section>

    @if ($equipePour)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-10" x-data x-on:keydown.escape.window="$wire.fermer()">
            <form wire:submit="enregistrerEquipe" class="qp-carte w-full max-w-3xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-equipe">
                <h2 id="titre-equipe" class="text-lg font-bold text-qp-900"><i class="bi bi-people-fill"></i> Choisir l'équipe</h2>
                <div class="mt-4 grid max-h-[60vh] grid-cols-2 gap-3 overflow-y-auto p-1 sm:grid-cols-3 md:grid-cols-4">
                    @forelse ($tousServeurs as $s)
                        <label wire:key="choix-{{ $s->id }}" class="relative cursor-pointer rounded-xl border-2 border-gray-200 p-3 text-center has-checked:border-emerald-600 has-checked:bg-emerald-50 has-focus-visible:ring-2 has-focus-visible:ring-qp-400">
                            <input type="checkbox" wire:model="choisis" value="{{ $s->id }}" class="peer sr-only">
                            <i class="bi bi-check-circle-fill absolute end-2 top-2 hidden text-xl text-emerald-600 peer-checked:block"></i>
                            <span class="mx-auto block w-fit">{!! $avatar($s, 'size-16 text-xl') !!}</span>
                            <span class="mt-2 block text-sm font-bold capitalize">{{ $s->nom }}</span>
                            @if ($s->poste)<span class="block text-xs text-gray-500">{{ config('queenpark.types_comptes.'.$s->poste.'.label', $s->poste) }}</span>@endif
                        </label>
                    @empty
                        <p class="col-span-full text-sm text-gray-500">Aucun membre de l'équipe de service enregistré.</p>
                    @endforelse
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                    <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
                </div>
            </form>
        </div>
    @endif
</div>
