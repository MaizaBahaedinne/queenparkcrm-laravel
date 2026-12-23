@php
    use App\Services\Equipe\PersonnelService;
    $avatar = function ($s, string $taille) {
        $photo = PersonnelService::urlPhoto($s->photo);

        return $photo
            ? '<img src="'.e($photo).'" alt="" class="'.$taille.' shrink-0 rounded-full object-cover">'
            : '<span class="'.$taille.' flex shrink-0 items-center justify-center rounded-full bg-qp-100 font-bold text-qp-700">'.e(mb_strtoupper(mb_substr($s->nom, 0, 1))).'</span>';
    };
    $libelleMois = ucfirst($moisChoisi->locale('fr')->translatedFormat('F Y'));
    $maxMois = max(1, (int) $stats['classement']->max('mois'));
    $alerte = $stats['sans_equipe'] > 0;
    $tuiles = [
        ['Soirées du mois', $stats['soirees_mois'], $courant ? $stats['a_venir_mois'].' encore à venir' : 'contrats de salle', 'bi-calendar-heart', false],
        ['Invités du mois', number_format($stats['invites_mois'], 0, ',', ' '), 'sur toutes les soirées du mois', 'bi-people', false],
        ['Sans équipe', $stats['sans_equipe'], 'soirées des 30 prochains jours', 'bi-exclamation-circle', $alerte],
        ['Membres', $stats['membres'], $stats['affectations_mois'].' présences dans le mois', 'bi-person-badge', false],
    ];
    $titreSection = 'flex items-center gap-2 text-sm font-semibold tracking-wide text-slate-500 uppercase';
@endphp
<div class="space-y-8">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('serveur.accueil') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-marque-800"><i class="bi bi-arrow-left"></i> Mes soirées</a>
            <h1 class="mt-1 text-2xl font-semibold text-gray-900">Mon équipe en chiffres</h1>
        </div>
        <div class="inline-flex items-center rounded-xl border border-trait bg-surface p-1 shadow-sm">
            <button type="button" wire:click="decaler(-1)" class="qp-bouton-icone size-9 text-slate-600" title="Mois précédent" aria-label="Mois précédent"><i class="bi bi-chevron-left"></i></button>
            <span class="min-w-36 px-2 text-center text-sm font-semibold text-gray-900">{{ $libelleMois }}</span>
            <button type="button" wire:click="decaler(1)" class="qp-bouton-icone size-9 text-slate-600" title="Mois suivant" aria-label="Mois suivant"><i class="bi bi-chevron-right"></i></button>
        </div>
    </header>

    <section aria-labelledby="titre-chiffres" class="space-y-3">
        <h2 id="titre-chiffres" class="{{ $titreSection }}"><i class="bi bi-bar-chart"></i> {{ $libelleMois }}</h2>
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($tuiles as [$titre, $valeur, $sous, $icone, $rouge])
                <div @class(['rounded-2xl border bg-surface p-4 shadow-sm', 'border-red-200' => $rouge, 'border-trait' => ! $rouge])>
                    <div class="flex items-center justify-between gap-2 text-sm text-slate-500">
                        <span>{{ $titre }}</span>
                        <i @class(['bi', $icone, 'text-red-600' => $rouge, 'text-marque-600' => ! $rouge])></i>
                    </div>
                    <p class="mt-2 text-3xl font-semibold text-gray-900 tabular-nums">{{ $valeur }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $sous }}</p>
                </div>
            @endforeach
        </div>
        @if ($alerte)
            <a href="{{ route('serveur.accueil') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-700 hover:underline">
                <i class="bi bi-person-lines-fill"></i> Choisir les équipes manquantes
            </a>
        @endif
    </section>

    <section aria-labelledby="titre-membres" class="space-y-3">
        <h2 id="titre-membres" class="{{ $titreSection }}"><i class="bi bi-people"></i> Soirées par membre</h2>
        <div class="rounded-2xl border border-trait bg-surface p-4 shadow-sm sm:p-5">
            @if ($stats['classement']->isEmpty())
                <p class="py-6 text-center text-sm text-slate-500">Aucun membre de l'équipe de service enregistré.</p>
            @else
                <div class="mb-2 flex items-center justify-end gap-3 text-xs text-slate-500">
                    <span class="w-10 text-right">{{ $moisChoisi->locale('fr')->translatedFormat('M') }}</span>
                    <span class="w-12 text-right">{{ $moisChoisi->year }}</span>
                </div>
                <ul class="divide-y divide-trait">
                    @foreach ($stats['classement'] as $m)
                        <li wire:key="stat-membre-{{ $m->id }}" class="flex items-center gap-3 py-2.5">
                            {!! $avatar($m, 'size-10 text-sm') !!}
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-gray-900 capitalize">{{ $m->nom }}@if ($m->est_chef ?? false) <span class="ms-1 rounded-full bg-[#C3A477]/15 px-1.5 py-0.5 text-[10px] font-semibold text-[#8a6d3f] normal-case"><i class="bi bi-star-fill"></i> Chef · toutes les soirées</span>@endif</p>
                                @if ($m->poste)<p class="truncate text-xs text-slate-500">{{ config('queenpark.types_comptes.'.$m->poste.'.label', $m->poste) }}</p>@endif
                                <div class="mt-1.5 h-1.5 rounded-full bg-marque-50"><div class="h-1.5 rounded-full bg-marque-600" style="width: {{ round($m->mois * 100 / $maxMois) }}%"></div></div>
                            </div>
                            <span class="w-10 text-right text-lg font-semibold text-gray-900 tabular-nums" title="Soirées du mois">{{ $m->mois }}</span>
                            <span class="w-12 text-right text-sm text-slate-500 tabular-nums" title="Soirées de l'année">{{ $m->annee }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-slate-400">Seules les soirées déjà passées sont comptées.</p>
            @endif
        </div>
    </section>
</div>
