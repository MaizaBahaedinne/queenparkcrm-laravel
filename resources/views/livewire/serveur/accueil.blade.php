@php
    use App\Services\Equipe\PersonnelService;
    use App\Support\Format;
    use Illuminate\Support\Str;
    $chef = $profil === 'chef';
    $nomCouple = fn ($r) => $r->noms_maries ?: (trim($r->prenom_client.' '.$r->nom_client) ?: 'Événement');
    $avatar = function ($s, string $taille) {
        $photo = PersonnelService::urlPhoto($s->photo);

        return $photo
            ? '<img src="'.e($photo).'" alt="" class="'.$taille.' shrink-0 rounded-full object-cover">'
            : '<span class="'.$taille.' flex shrink-0 items-center justify-center rounded-full bg-qp-100 font-bold text-qp-700">'.e(mb_strtoupper(mb_substr($s->nom, 0, 1))).'</span>';
    };
@endphp
<div class="space-y-6">
    @if ($apercu)
        <div class="flex flex-wrap items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm text-amber-900">
            <i class="bi bi-eye-fill"></i> <span class="flex-1">Aperçu de l'espace de <b>{{ $apercu->nom }}</b> : ce que vous faites ici est enregistré pour ce serveur.</span>
            <button type="button" wire:click="changerApercu" class="font-semibold underline">Changer de serveur</button>
        </div>
    @endif
    <header class="rounded-2xl bg-marque-800 px-5 py-6 text-center text-white">
        <h1 class="text-2xl font-bold">Bienvenue, {{ ucfirst($apercu?->nom ?? auth()->user()->nom) }} 👋</h1>
        <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-sm font-semibold">
            @switch($profil)
                @case('chef') <i class="bi bi-star-fill text-amber-300"></i> Chef d'équipe @break
                @case('personnel') <i class="bi bi-calendar-week"></i> Personnel mensuel · 7 prochains jours @break
                @default <i class="bi bi-person-check"></i> Serveur
            @endswitch
        </p>
    </header>

    @if (session('succes'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
    @endif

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

    <section>
        <h2 class="mb-3 text-lg font-bold text-qp-900"><i class="bi bi-calendar-check me-1"></i> Mes soirées</h2>
        <div class="space-y-3">
            @forelse ($soirees as $r)
                @php
                    $aujourdhui = $r->date_reservation->isToday();
                    $equipe = $r->equipeServeurs;
                    $options = collect($r->optionsSalle());
                @endphp
                <article wire:key="soiree-{{ $r->id }}" class="qp-carte flex flex-col overflow-hidden border-l-4 sm:flex-row {{ $aujourdhui ? 'border-emerald-600 bg-emerald-50/40' : 'border-marque-700' }}">
                    <div class="flex flex-1 gap-4 p-4">
                        <div class="w-20 shrink-0 border-e border-dashed border-gray-200 pe-3 text-center">
                            @if ($aujourdhui)<span class="mb-1 block rounded bg-emerald-600 px-1 text-[10px] font-bold text-white">Aujourd'hui</span>@endif
                            <span class="block text-3xl leading-none font-black text-gray-900">{{ $r->date_reservation->format('d') }}</span>
                            <span class="block text-xs font-bold text-gray-500 uppercase">{{ $r->date_reservation->locale('fr')->translatedFormat('M') }}</span>
                            <span class="block text-[11px] text-gray-400">{{ ucfirst($r->date_reservation->locale('fr')->translatedFormat('D')) }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="truncate text-lg font-bold text-gray-900"><i class="bi bi-hearts text-red-500"></i> {{ $nomCouple($r) }}</h3>
                            <div class="mt-1 flex flex-wrap gap-2 text-sm">
                                <span class="text-gray-600"><i class="bi bi-clock-fill text-amber-500"></i> {{ Format::heure($r->heure_debut) ?: '--:--' }} – {{ Format::heure($r->heure_fin) ?: '--:--' }}</span>
                                <span class="rounded-full bg-qp-100 px-2 py-0.5 text-xs font-semibold text-qp-800"><i class="bi bi-shop"></i> {{ $r->salle?->nom ?? 'Salle' }}</span>
                                @if ($r->nombre_invites)<span class="rounded-full bg-sky-100 px-2 py-0.5 text-xs font-semibold text-sky-800"><i class="bi bi-people-fill"></i> {{ $r->nombre_invites }} invités</span>@endif
                                @if ($r->estPreContrat())<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Pré-réservation (pas encore confirmée)</span>@endif
                            </div>
                            @if ($options->isNotEmpty())
                                <p class="mt-2 flex flex-wrap gap-1">
                                    @foreach ($options as $o)
                                        <span class="rounded-full border border-gray-200 bg-surface px-2 py-0.5 text-xs">{{ $o }}</span>
                                    @endforeach
                                </p>
                            @endif
                            @if ($chef && ! $r->estPreContrat())
                                @if ($equipe->isEmpty())
                                    <p class="mt-2 text-sm font-semibold text-red-700"><i class="bi bi-exclamation-circle-fill"></i> Équipe non choisie</p>
                                @else
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5 text-sm" aria-label="Équipe">
                                        @foreach ($equipe as $s)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 py-0.5 pe-2 ps-0.5 text-xs font-semibold text-emerald-900 capitalize">{!! $avatar($s, 'size-5 text-[10px]') !!} {{ $s->nom }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-row items-center justify-center gap-2 border-t border-dashed border-gray-200 p-3 sm:w-52 sm:flex-col sm:border-t-0 sm:border-s">
                        @if ($chef && ! $r->estPreContrat())
                            <button type="button" wire:click="ouvrirEquipe({{ $r->id }})" class="qp-bouton-clair w-full justify-center"><i class="bi bi-person-lines-fill"></i> Équipe</button>
                        @endif
                        @if ($profil === 'personnel')
                            <span class="w-full rounded-full border border-gray-200 bg-gray-50 px-3 py-2 text-center text-sm text-gray-500"><i class="bi bi-lock-fill text-red-600"></i> Accès restreint</span>
                        @elseif (! $r->estPreContrat())
                            <a href="{{ route('serveur.soiree', $r) }}" wire:navigate class="qp-bouton w-full justify-center"><i class="bi bi-box-arrow-in-right"></i> Ouvrir</a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="qp-carte p-10 text-center">
                    <i class="bi bi-calendar-x text-5xl text-gray-300"></i>
                    <p class="mt-3 font-bold text-gray-600">Aucune soirée prévue</p>
                    <p class="mt-1 text-sm text-gray-500">
                        @switch($profil)
                            @case('personnel') Aucune réservation pour les 7 prochains jours. @break
                            @case('chef') Aucune réservation pour les 30 prochains jours. @break
                            @default Vous n'êtes affecté à aucune soirée pour le moment.
                        @endswitch
                    </p>
                </div>
            @endforelse
        </div>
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
