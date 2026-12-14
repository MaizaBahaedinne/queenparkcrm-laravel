@php
    use App\Services\Equipe\ComptesService;
    use App\Services\Equipe\PersonnelService;
    use App\Services\JourJ\JourJService;
    use App\Support\Permissions;
    $c = $this->chiffres;
    $types = ComptesService::types();
    $moi = auth()->user();
    $pl = fn ($n, $mot) => $n.' '.$mot.($n > 1 ? 's' : '');
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-people-fill text-qp-600"></i> Équipe & accès</h1>
            <p class="text-sm text-gray-500">Le personnel de Queen Park et les comptes pour se connecter à l'application.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            @foreach ([[$c['serveurs'], 'Serveurs par jour'], [$c['chefs'], "Chefs d'équipe"], [$c['salaries'], 'Salariés · '.number_format($c['masse'], 0, ',', ' ').' TND/mois'], [$c['comptes'], 'Comptes de connexion']] as [$n, $l])
                <div class="qp-carte min-w-36 px-4 py-2.5"><p class="text-xl font-bold text-qp-900 tabular-nums">{{ $n }}</p><p class="text-xs text-gray-500">{{ $l }}</p></div>
            @endforeach
        </div>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl border border-qp-100 bg-surface p-1 shadow-sm" role="tablist" aria-label="Vue">
            @if ($this->peutPersonnel())
                <button type="button" wire:click="choisirVue('personnel')" role="tab" aria-selected="{{ $vue === 'personnel' ? 'true' : 'false' }}" class="rounded-lg px-5 py-2 text-sm font-semibold transition {{ $vue === 'personnel' ? 'bg-marque-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}"><i class="bi bi-person-vcard"></i> Personnel & serveurs</button>
            @endif
            @if ($this->peutComptes())
                <button type="button" wire:click="choisirVue('acces')" role="tab" aria-selected="{{ $vue === 'acces' ? 'true' : 'false' }}" class="rounded-lg px-5 py-2 text-sm font-semibold transition {{ $vue === 'acces' ? 'bg-marque-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}"><i class="bi bi-shield-lock"></i> Comptes & accès</button>
            @endif
        </div>
        @if ($vue === 'personnel')
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="gererDepartements" class="qp-bouton-clair"><i class="bi bi-building"></i> Départements</button>
                <button type="button" wire:click="nouvelEmploye" class="qp-bouton"><i class="bi bi-person-plus-fill"></i> Nouvel employé</button>
            </div>
        @else
            <button type="button" wire:click="nouveauCompte" class="qp-bouton"><i class="bi bi-person-plus-fill"></i> Nouveau compte</button>
        @endif
    </div>

    <div class="relative mb-4 max-w-md">
        <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400" aria-hidden="true"></i>
        <input wire:model.live.debounce.300ms="recherche" type="search" placeholder="{{ $vue === 'personnel' ? 'Rechercher un nom, un poste, un e-mail…' : 'Rechercher un nom, un e-mail, un type de compte…' }}"
               aria-label="Rechercher" class="qp-champ ps-9">
    </div>

    @if ($vue === 'personnel')
        {{-- ───────────── Personnel & serveurs ───────────── --}}
        @php $listes = $this->employes; @endphp
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach (['tous' => ['Tout le personnel', 'bi-people-fill'], 'serveurs' => ['Serveurs par jour', 'bi-clock-history'], 'personnel' => ['Salariés par mois', 'bi-calendar-check']] as $cle => [$libelle, $icone])
                <button type="button" wire:click="choisirOnglet('{{ $cle }}')" aria-pressed="{{ $onglet === $cle ? 'true' : 'false' }}"
                    class="rounded-full border px-4 py-1.5 text-sm font-semibold transition {{ $onglet === $cle ? 'border-marque-800 bg-marque-800 text-white' : 'border-qp-200 bg-surface text-qp-800 hover:bg-qp-50' }}">
                    <i class="bi {{ $icone }}"></i> {{ $libelle }} <span class="ms-1 rounded-full px-2 text-xs {{ $onglet === $cle ? 'bg-white/20' : 'bg-qp-50' }}">{{ $cle === 'tous' ? $listes->flatten()->count() : ($listes[$cle] ?? collect())->count() }}</span></button>
            @endforeach
        </div>
        @if ($this->departements->isNotEmpty())
            <div class="mb-4 flex flex-wrap items-center gap-2" role="group" aria-label="Département">
                <span class="text-sm font-semibold text-gray-600"><i class="bi bi-building"></i> Département :</span>
                @foreach (['' => 'Tous'] + $this->departements->mapWithKeys(fn ($d) => [(string) $d->id => $d->nom.' ('.$d->personnel_count.')'])->all() + ['sans' => 'Sans département'] as $cle => $libelle)
                    <button type="button" wire:click="$set('departement', '{{ $cle }}')" aria-pressed="{{ (string) $departement === (string) $cle ? 'true' : 'false' }}"
                        class="rounded-full border px-3 py-1 text-xs font-semibold transition {{ (string) $departement === (string) $cle ? 'border-qp-700 bg-qp-700 text-white' : 'border-qp-200 bg-surface text-qp-800 hover:bg-qp-50' }}">{{ $libelle }}</button>
                @endforeach
            </div>
        @endif
        @php $liste = $onglet === 'tous' ? $listes->flatten() : ($listes[$onglet] ?? collect()); @endphp
        @if ($liste->isEmpty())
            <div class="qp-carte py-14 text-center text-gray-500"><i class="bi bi-person-x mb-2 block text-4xl text-gray-300"></i>
                @if (trim($recherche) !== '') Aucun résultat pour « {{ $recherche }} ». @else {{ ['tous' => 'Aucune personne dans le personnel.', 'personnel' => 'Aucun salarié par mois.'][$onglet] ?? 'Aucun serveur par jour.' }} @endif</div>
        @else
            <div class="space-y-6">
            @foreach (JourJService::parCategorie($liste) as $categorie => $groupe)
            <section wire:key="cat-{{ $onglet }}-{{ $categorie }}" aria-labelledby="cat-{{ $loop->index }}">
            <h2 id="cat-{{ $loop->index }}" class="mb-2.5 flex items-center gap-2 text-sm font-bold tracking-wider text-gray-600 uppercase">
                {{ $categorie }} <span class="rounded-full bg-qp-50 px-2 text-xs font-semibold text-qp-800">{{ $groupe->count() }}</span>
                <span class="h-px flex-1 bg-gray-200" aria-hidden="true"></span>
            </h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                @foreach ($groupe as $e)
                    @php $img = PersonnelService::urlPhoto($e->photo); $chef = $e->type_acces === 'permanent'; $poste = $types[$e->poste] ?? null; @endphp
                    <div wire:key="emp-{{ $e->id }}" class="qp-carte flex flex-col items-center p-5 text-center">
                        @if ($img)
                            <img src="{{ $img }}" alt="Photo de {{ $e->nom }}" loading="lazy" class="size-18 rounded-full object-cover shadow ring-4 ring-white">
                        @else
                            <span class="inline-flex size-18 items-center justify-center rounded-full text-2xl font-bold text-white shadow {{ $chef ? 'bg-amber-500' : 'bg-gray-500' }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($e->nom, 0, 1)) }}</span>
                        @endif
                        <p class="mt-3 font-semibold text-gray-900">{{ $e->nom }}</p>
                        @if ($poste)
                            <p class="text-sm font-medium" style="color: {{ $poste['couleur'] }}"><i class="bi {{ $poste['icone'] }}"></i> {{ $poste['label'] }}</p>
                        @else
                            <p class="text-sm text-gray-400 italic">Il fait quoi ? (à choisir)</p>
                        @endif
                        @if ($e->nom_departement)
                            <p class="mt-1 text-xs font-semibold text-qp-700"><i class="bi bi-building"></i> {{ $e->nom_departement }}</p>
                        @endif
                        @if ($e->nom_manager)
                            <p class="text-xs text-gray-600"><i class="bi bi-diagram-3"></i> Manager : {{ $e->nom_manager }}</p>
                        @endif
                        @if ($e->taille_equipe)
                            <p class="text-xs text-gray-600"><i class="bi bi-people"></i> Équipe : {{ $e->taille_equipe }} personne{{ $e->taille_equipe > 1 ? 's' : '' }}</p>
                        @endif
                        <div class="mt-2 flex flex-wrap justify-center gap-1.5 text-xs font-semibold">
                            @if ($chef)
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-amber-800"><i class="bi bi-star-fill"></i> Chef d'équipe</span>
                            @else
                                <span class="rounded-full border border-gray-200 px-2.5 py-0.5 text-gray-600">Occasionnel</span>
                            @endif
                            @if ($e->type_employe !== 'personnel' && $onglet === 'tous')
                                <span class="rounded-full border border-gray-200 px-2.5 py-0.5 text-gray-600"><i class="bi bi-clock-history"></i> Par jour</span>
                            @endif
                            @if ($e->type_employe === 'personnel')
                                <span class="rounded-full bg-marque-800 px-2.5 py-0.5 text-white">{{ \App\Support\Format::montant($e->salaire) }}</span>
                            @endif
                        </div>
                        @if ($e->telephone || $e->contrat)
                            <p class="mt-2 text-xs text-gray-600">
                                @if ($e->telephone)<a href="tel:{{ $e->telephone }}" class="hover:underline"><i class="bi bi-telephone"></i> {{ $e->telephone }}</a>@endif
                                @if ($e->telephone && $e->contrat) · @endif
                                @if ($e->contrat){{ \App\Models\Serveur::CONTRATS[$e->contrat] ?? $e->contrat }}@if ($e->date_embauche) depuis {{ $e->date_embauche->format('m/Y') }}@endif @endif
                            </p>
                        @endif
                        @if ($e->date_fin_contrat && $e->date_fin_contrat->lte(now()->addDays(30)))
                            <p class="mt-1 text-xs font-semibold {{ $e->date_fin_contrat->isPast() ? 'text-red-600' : 'text-amber-700' }}"><i class="bi bi-hourglass-split"></i> Contrat {{ $e->date_fin_contrat->isPast() ? 'terminé le' : 'se termine le' }} {{ $e->date_fin_contrat->format('d/m/Y') }}</p>
                        @endif
                        @if ($e->rhIncomplet())
                            <p class="mt-1 text-xs text-amber-700"><i class="bi bi-clipboard-x"></i> Fiche RH à compléter</p>
                        @endif
                        <p class="mt-2 text-xs break-all text-gray-500">
                            @if ($e->email_compte)<i class="bi bi-key"></i> {{ $e->email_compte }}@else<span class="text-gray-400"><i class="bi bi-person-dash"></i> Sans compte (ne se connecte pas)</span>@endif
                        </p>
                        <div class="mt-auto flex w-full gap-2 pt-4">
                            <button type="button" wire:click="modifierEmploye({{ $e->id }})" class="qp-bouton-clair flex-1 py-1.5 text-xs"><i class="bi bi-pencil-square"></i> Modifier</button>
                            <button type="button" wire:click="supprimerEmploye({{ $e->id }})" wire:confirm="Supprimer « {{ $e->nom }} » ?{{ $e->email_compte ? ' Son compte serveur sera supprimé aussi : il ne pourra plus se connecter.' : '' }}"
                                class="rounded-lg border border-red-200 px-3 text-red-600 hover:bg-red-50" title="Supprimer {{ $e->nom }}"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                @endforeach
            </div>
            </section>
            @endforeach
            </div>
        @endif
    @else
        {{-- ───────────── Comptes & accès ───────────── --}}
        @php $comptes = $this->comptes; $libelles = collect(Permissions::GROUPES)->flatMap(fn ($g) => collect($g)->map(fn ($p) => $p[0])); @endphp
        <p class="mb-3 text-sm text-gray-500">Chaque compte du personnel appartient à une personne de « Personnel & serveurs » (une personne peut ne pas avoir de compte). Les partenaires (troupe, photographe, prestation, voiture) n'ont pas de fiche. Ici on crée les comptes, on change le mot de passe et on choisit les pages que chacun peut ouvrir.</p>
        @if ($moi->estSuperAdmin() && $c['comptes'] - $c['sans_fiche'] > 0)
            <div class="mb-3 flex justify-end">
                <button type="button" wire:click="delierTout"
                    wire:confirm="Enlever TOUS les liens entre les personnes et les comptes ? Les personnes et les comptes sont gardés (rien n'est supprimé) ; vous referez les liens un par un."
                    class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50"><i class="bi bi-link-45deg"></i> Délier toutes les personnes et les comptes</button>
            </div>
        @endif
        @if ($c['sans_fiche'] > 0)
            <p class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-900" role="status"><i class="bi bi-exclamation-triangle"></i>
                {{ $c['sans_fiche'] }} {{ $c['sans_fiche'] > 1 ? 'comptes du personnel ne sont reliés à aucune personne' : "compte du personnel n'est relié à aucune personne" }} (marqués « Sans fiche »). Ouvrez « Modifier » pour choisir sa fiche ou la créer.</p>
        @endif
        <div class="mb-4 flex flex-wrap gap-2">
            <button type="button" wire:click="choisirOnglet('tous')" aria-pressed="{{ $onglet === 'tous' ? 'true' : 'false' }}"
                class="rounded-full border px-4 py-1.5 text-sm font-semibold transition {{ $onglet === 'tous' ? 'border-marque-800 bg-marque-800 text-white' : 'border-qp-200 bg-surface text-qp-800 hover:bg-qp-50' }}">
                <i class="bi bi-people-fill"></i> Tous les comptes
                <span class="ms-1 rounded-full px-2 text-xs {{ $onglet === 'tous' ? 'bg-white/20' : 'bg-qp-50' }}">{{ $comptes->flatten()->count() }}</span></button>
            @foreach ($types as $cle => $t)
                <button type="button" wire:click="choisirOnglet('{{ $cle }}')" aria-pressed="{{ $onglet === $cle ? 'true' : 'false' }}"
                    class="rounded-full border px-4 py-1.5 text-sm font-semibold transition {{ $onglet === $cle ? 'border-marque-800 bg-marque-800 text-white' : 'border-qp-200 bg-surface text-qp-800 hover:bg-qp-50' }}">
                    <i class="bi {{ $t['icone'] }}" @if ($onglet !== $cle) style="color: {{ $t['couleur'] }}" @endif></i> {{ $t['label'] }}
                    <span class="ms-1 rounded-full px-2 text-xs {{ $onglet === $cle ? 'bg-white/20' : 'bg-qp-50' }}">{{ ($comptes[$cle] ?? collect())->count() }}</span></button>
            @endforeach
        </div>
        @if ($onglet === 'serveur' && $this->peutPersonnel())
            <p class="mb-3 rounded-lg border border-gray-200 bg-surface px-4 py-2 text-sm text-gray-600"><i class="bi bi-info-circle"></i> Les serveurs et les salariés s'ajoutent plutôt dans
                <button type="button" wire:click="choisirVue('personnel')" class="font-semibold text-qp-700 underline">Personnel & serveurs</button> (photo, salaire, chef d'équipe).</p>
        @endif
        <section class="qp-carte overflow-hidden">
            @php
                $liste = $onglet === 'tous'
                    ? $comptes->flatten()->sortBy(fn ($u) => [$u->role === 'super_admin' ? 0 : 1, mb_strtolower((string) $u->nom)])->values()
                    : ($comptes[$onglet] ?? collect());
            @endphp
            @if ($liste->isEmpty())
                <div class="py-14 text-center text-gray-500"><i class="bi bi-person-x mb-2 block text-4xl text-gray-300"></i>@if (trim($recherche) !== '') Aucun résultat pour « {{ $recherche }} ». @else Aucun compte de ce type. @endif</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500"><tr><th class="px-5 py-3">Compte</th><th class="px-4 py-3">Pages autorisées</th><th class="px-5 py-3"></th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($liste as $u)
                                @php $t = $types[ComptesService::roleValide($u->role)]; $protege = ! ComptesService::peutGerer($moi, $u); $perms = array_values(array_intersect(Permissions::cles(), Permissions::analyser($u->autorisations))); @endphp
                                <tr wire:key="compte-{{ $u->id }}">
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">
                                            @php $fiche = $u->serveur; $avatar = $u->urlAvatar() ?? ($fiche ? PersonnelService::urlPhoto($fiche->photo) : null); @endphp
                                            @if ($avatar)
                                                <img src="{{ $avatar }}" alt="" loading="lazy" class="size-9 shrink-0 rounded-full object-cover ring-2" style="--tw-ring-color: {{ $t['couleur'] }}">
                                            @else
                                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full font-bold text-white" style="background: {{ $t['couleur'] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($u->nom, 0, 1)) }}</span>
                                            @endif
                                            <div>
                                                <p class="font-semibold text-gray-900">{{ $u->nom }}
                                                    @if ($u->estSuperAdmin())<span class="ms-1 rounded-full bg-red-600 px-2 py-0.5 text-xs text-white">Super admin</span>@endif
                                                    @if ($u->is($moi))<span class="ms-1 rounded-full bg-gray-500 px-2 py-0.5 text-xs text-white">Vous</span>@endif
                                                </p>
                                                <p class="text-xs text-gray-500">{{ $u->email }}</p>
                                                @if ($onglet === 'tous' && ! $u->estSuperAdmin())<p class="text-xs font-semibold" style="color: {{ $t['couleur'] }}"><i class="bi {{ $t['icone'] }}"></i> {{ $t['label'] }}</p>@endif
                                                @if ($fiche)
                                                    @if ($fiche->nom !== $u->nom)<p class="text-xs text-emerald-700"><i class="bi bi-person-vcard"></i> {{ $fiche->nom }}</p>@endif
                                                @elseif (ComptesService::doitAvoirFiche($u))
                                                    <span class="mt-0.5 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800"><i class="bi bi-person-exclamation"></i> Sans fiche</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($u->estSuperAdmin() || $u->autorisations === 'all')
                                            <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">Toutes les pages</span>
                                        @else
                                            <div class="flex flex-wrap items-center gap-1">
                                                @if ($u->estLectureSeule())<span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-700"><i class="bi bi-eye"></i> Lecture seule</span>@endif
                                                @if ($t['propre_espace'])<span class="text-xs font-semibold text-emerald-700"><i class="bi bi-phone"></i> Son propre écran</span>@endif
                                                @foreach ($perms as $p)<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $p === 'utilisateur' ? 'bg-red-50 text-red-700' : 'bg-qp-50 text-qp-800' }}">{{ $libelles[$p] }}</span>@endforeach
                                                @if (! $perms && ! $t['propre_espace'])<span class="text-xs text-gray-400">Aucune page</span>@endif
                                                @if (! $perms && $t['propre_espace'])<span class="text-xs text-gray-400">+ aucune page</span>@endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        @if ($protege)
                                            <span class="text-xs font-semibold text-gray-500" title="Seul un super admin peut gérer ce compte"><i class="bi bi-lock-fill text-red-600"></i> Protégé</span>
                                        @else
                                            <button type="button" wire:click="modifierCompte({{ $u->id }})" class="qp-bouton-clair px-3 py-1.5 text-xs"><i class="bi bi-pencil-square"></i> Modifier</button>
                                            @unless ($u->is($moi))
                                                <button type="button" wire:click="supprimerCompte({{ $u->id }})" wire:confirm="Supprimer le compte « {{ $u->nom }} » ? La personne ne pourra plus se connecter."
                                                    class="ms-1 rounded-lg border border-red-200 px-2.5 py-1.5 text-xs text-red-600 hover:bg-red-50" title="Supprimer {{ $u->nom }}"><i class="bi bi-trash"></i></button>
                                            @endunless
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    {{-- ───────────── Formulaires ───────────── --}}
    @if ($formulaire)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-10" x-data x-on:keydown.escape.window="$wire.fermer()">
            <div class="qp-carte w-full max-w-2xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-formulaire">
                @if ($formulaire === 'employe')
                    @include('livewire.equipe.partials.formulaire-employe')
                @elseif ($formulaire === 'departements')
                    @include('livewire.equipe.partials.formulaire-departements')
                @else
                    @include('livewire.equipe.partials.formulaire-compte')
                @endif
            </div>
        </div>
    @endif
</div>
