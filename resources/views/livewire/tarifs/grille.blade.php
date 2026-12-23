@php
    use App\Livewire\Tarifs\Grille;
    use App\Services\Tarifs\GrilleTarifaire;
    use App\Support\Format;
    $jour = fn ($d) => \Illuminate\Support\Carbon::parse($d)->format('d/m/Y');
    $h = fn ($t) => substr((string) $t, 0, 5);
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-cash-stack text-qp-700"></i> Grille tarifaire</h1>
            <p class="text-sm text-gray-500">Le prix des salles selon la saison, la formule (soirée, réception…) et les options.</p>
        </div>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif

    @if ($peutGerer)
        <div class="mb-5 flex flex-wrap gap-1 rounded-xl border border-qp-100 bg-surface p-1 shadow-sm" role="tablist" aria-label="Grille tarifaire">
            @foreach (Grille::ONGLETS as $cle => [$libelle, $icone])
                <button type="button" wire:click="choisirOnglet('{{ $cle }}')" role="tab" aria-selected="{{ $onglet === $cle ? 'true' : 'false' }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $onglet === $cle ? 'bg-marque-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}">
                    <i class="bi {{ $icone }}"></i> {{ $libelle }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- ───────────── Consulter ───────────── --}}
    @if ($onglet === 'consulter')
        @php $saison = $consultation['saison']; @endphp
        <div class="qp-carte mb-5 flex flex-wrap items-end gap-4 p-4">
            <div>
                <label for="g-date" class="qp-label">Date de l'événement</label>
                <input id="g-date" type="date" wire:model.live="date" class="qp-champ w-auto">
            </div>
            <div class="pb-1">
                @if ($saison)
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-bold {{ GrilleTarifaire::classes($saison->couleur) }}"><i class="bi bi-sun"></i> {{ $saison->nom }}</span>
                    <span class="ms-2 text-sm text-gray-500">du {{ $jour($saison->date_debut) }} au {{ $jour($saison->date_fin) }}</span>
                @else
                    <span class="text-sm text-amber-800"><i class="bi bi-exclamation-triangle"></i> Aucune saison ne couvre le {{ $jour($date) }}.@if ($peutGerer) Ajoutez une période dans « Saisons & périodes ».@endif</span>
                @endif
            </div>
        </div>

        @if ($saison)
            <div class="qp-carte overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-qp-50/60 text-left text-xs font-semibold tracking-wide text-gray-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3">Salle</th>
                            @foreach ($listeFormules as $f)
                                <th scope="col" class="px-5 py-3">{{ $f->nom }} <span class="font-normal normal-case">{{ $h($f->heure_debut) }} → {{ $h($f->heure_fin) }}</span></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($this->salles as $s)
                            <tr>
                                <th scope="row" class="px-5 py-3 text-left font-semibold text-qp-900">{{ $s->nom }}</th>
                                @foreach ($listeFormules as $f)
                                    @php $l = $consultation['prix'][$f->id][$s->id] ?? null; @endphp
                                    <td class="px-5 py-3 align-top">
                                        @if ($l)
                                            <p class="text-lg font-bold text-qp-900 tabular-nums">{{ Format::montant($l->prix) }}</p>
                                            @foreach ($l->options as $o => $sup)
                                                <p class="text-xs text-gray-600">+ {{ $o }} : <b>{{ Format::montant($sup) }}</b></p>
                                            @endforeach
                                            @if ($l->note)<p class="mt-1 text-xs text-gray-500 italic">{{ $l->note }}</p>@endif
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($this->saisons->isNotEmpty())
            <div class="qp-carte mt-5 p-4">
                <h2 class="mb-3 text-sm font-bold text-qp-900"><i class="bi bi-calendar-range"></i> Calendrier des saisons</h2>
                <ul class="flex flex-wrap gap-2 text-sm">
                    @foreach ($this->saisons as $s2)
                        @foreach ($s2->periodes->filter(fn ($p) => $p->date_fin >= today()->toDateString()) as $p)
                            <li><button type="button" wire:click="$set('date', '{{ $p->date_debut }}')" class="rounded-full border px-3 py-1 {{ GrilleTarifaire::classes($s2->couleur) }}">
                                <b>{{ $s2->nom }}</b> · {{ $jour($p->date_debut) }} → {{ $jour($p->date_fin) }}</button></li>
                        @endforeach
                    @endforeach
                </ul>
            </div>
        @endif
    @endif

    {{-- ───────────── Prix par saison ───────────── --}}
    @if ($onglet === 'prix')
        @if ($this->saisons->isEmpty())
            <p class="qp-carte p-5 text-sm text-gray-600"><i class="bi bi-info-circle"></i> Créez d'abord une saison (onglet « Saisons & périodes »).</p>
        @else
            <div class="mb-4 flex flex-wrap items-center gap-2">
                @foreach ($this->saisons as $s2)
                    <button type="button" wire:click="$set('saisonPrix', {{ $s2->id }})" @class(['rounded-full border px-3 py-1.5 text-sm font-semibold transition', GrilleTarifaire::classes($s2->couleur), 'ring-2 ring-marque-700 ring-offset-1' => $saisonPrix === $s2->id])>{{ $s2->nom }}</button>
                @endforeach
            </div>

            <div class="qp-carte">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-qp-100 px-5 py-4">
                    <h2 class="font-semibold text-qp-900">Prix · {{ $this->saisons->firstWhere('id', $saisonPrix)?->nom }}</h2>
                    <button type="button" wire:click="ouvrirLigne" class="qp-bouton py-1.5 text-sm"><i class="bi bi-plus-lg"></i> Ajouter un prix</button>
                </div>
                <ul class="divide-y divide-gray-100">
                    @forelse ($lignes as $l)
                        <li wire:key="l-{{ $l->id }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                            <div>
                                <p class="font-semibold text-qp-900">{{ $l->formule }} <span class="text-xs font-normal text-gray-500">{{ $h($l->heure_debut) }} → {{ $h($l->heure_fin) }}</span></p>
                                <p class="text-sm text-gray-600">{{ implode(' · ', $l->salles) }}</p>
                                @if ($l->note)<p class="text-xs text-gray-500 italic">{{ $l->note }}</p>@endif
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="text-right">
                                    <p class="text-lg font-bold text-qp-900 tabular-nums">{{ Format::montant($l->prix) }}</p>
                                    @foreach ($l->options as $o => $sup)<p class="text-xs text-gray-600">+ {{ $o }} : {{ Format::montant($sup) }}</p>@endforeach
                                </div>
                                <button type="button" wire:click="ouvrirLigne({{ $l->id }})" class="text-gray-500 hover:text-qp-800" title="Modifier"><i class="bi bi-pencil"></i></button>
                                <button type="button" wire:click="supprimerLigne({{ $l->id }})" wire:confirm="Supprimer ce prix ?" class="text-gray-400 hover:text-red-600" title="Supprimer"><i class="bi bi-trash"></i></button>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-gray-500">
                            Aucun prix pour cette saison.
                            @if ($this->saisons->count() > 1)
                                <span class="mt-3 flex flex-wrap items-center justify-center gap-2">
                                    <select wire:model="copierDepuis" class="qp-champ w-auto py-1.5" aria-label="Copier les prix de">
                                        <option value="">Copier les prix de…</option>
                                        @foreach ($this->saisons->where('id', '!=', $saisonPrix) as $s2)<option value="{{ $s2->id }}">{{ $s2->nom }}</option>@endforeach
                                    </select>
                                    <button type="button" wire:click="copierPrix" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-copy"></i> Copier</button>
                                </span>
                            @endif
                        </li>
                    @endforelse
                </ul>
            </div>
        @endif
    @endif

    {{-- ───────────── Saisons & périodes ───────────── --}}
    @if ($onglet === 'saisons')
        {{-- Calendrier de l'année : chaque jour a la couleur de sa saison ; deux clics = une période à ajouter --}}
        @php
            $sel = $nouvellePeriode;
            $aujourdhui = today()->toDateString();
            $presentes = collect($calendrier)->unique('id')->sortBy('nom');
        @endphp
        <div class="qp-carte mb-5 p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="changerAnnee(-1)" class="qp-bouton-clair px-2.5 py-1" aria-label="Année précédente"><i class="bi bi-chevron-left"></i></button>
                    <h2 class="min-w-20 text-center text-xl font-bold text-qp-900 tabular-nums">{{ $annee }}</h2>
                    <button type="button" wire:click="changerAnnee(1)" class="qp-bouton-clair px-2.5 py-1" aria-label="Année suivante"><i class="bi bi-chevron-right"></i></button>
                </div>
                <ul class="flex flex-wrap items-center gap-3 text-xs">
                    @forelse ($presentes as $sa)
                        <li class="inline-flex items-center gap-1.5"><span class="size-3.5 rounded {{ GrilleTarifaire::classesJour($sa->couleur) }}"></span> {{ $sa->nom }}</li>
                    @empty
                        <li class="text-gray-500">Aucune saison en {{ $annee }}</li>
                    @endforelse
                    <li class="inline-flex items-center gap-1.5 text-gray-500"><span class="size-3.5 rounded border border-gray-200 bg-surface"></span> Sans saison</li>
                </ul>
            </div>
            <div class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                @foreach (range(1, 12) as $m)
                    @php
                        $premier = \Illuminate\Support\Carbon::create($annee, $m, 1);
                        $vides = $premier->dayOfWeekIso - 1;
                    @endphp
                    <div>
                        <h3 class="mb-1 text-xs font-bold text-qp-900 capitalize">{{ $premier->locale('fr')->isoFormat('MMMM') }}</h3>
                        <div class="grid grid-cols-7 gap-px text-center text-[0.6rem]">
                            @foreach (['L', 'M', 'M', 'J', 'V', 'S', 'D'] as $jl)<span class="font-semibold text-gray-400">{{ $jl }}</span>@endforeach
                            @for ($v = 0; $v < $vides; $v++)<span></span>@endfor
                            @for ($d = 1; $d <= $premier->daysInMonth; $d++)
                                @php
                                    $cle = sprintf('%04d-%02d-%02d', $annee, $m, $d);
                                    $sa = $calendrier[$cle] ?? null;
                                    $choisi = $sel['debut'] !== '' && ($cle === $sel['debut'] || ($sel['fin'] !== '' && $cle >= $sel['debut'] && $cle <= $sel['fin']));
                                @endphp
                                <button type="button" wire:click="choisirJour('{{ $cle }}')" title="{{ \Illuminate\Support\Carbon::parse($cle)->format('d/m/Y') }}{{ $sa ? ' · '.$sa->nom : ' · sans saison' }}"
                                    @class(['h-4.5 rounded-sm tabular-nums leading-none transition hover:ring-1 hover:ring-marque-700',
                                        GrilleTarifaire::classesJour($sa?->couleur) => $sa, 'bg-gray-50 text-gray-500' => ! $sa,
                                        'ring-2 ring-marque-900 font-bold' => $choisi, 'outline outline-1 outline-qp-900' => $cle === $aujourdhui && ! $choisi,
                                        'opacity-35 grayscale line-through' => $cle < $aujourdhui && ! $choisi,
                                        'font-semibold' => in_array(($vides + $d - 1) % 7, [5, 6], true)])>{{ $d }}</button>
                            @endfor
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-gray-500"><i class="bi bi-hand-index"></i> Cliquez sur le premier jour puis sur le dernier : la période se remplit dans « Ajouter une période », vous n'avez plus qu'à choisir la saison.
                @if ($sel['debut'] !== '')<b class="text-qp-800">Sélection : {{ \Illuminate\Support\Carbon::parse($sel['debut'])->format('d/m/Y') }}{{ $sel['fin'] !== '' ? ' → '.\Illuminate\Support\Carbon::parse($sel['fin'])->format('d/m/Y') : ' → cliquez le dernier jour' }}</b>@endif</p>
        </div>

        <div class="grid items-start gap-5 lg:grid-cols-[3fr_2fr]">
            <div class="space-y-4">
                @forelse ($this->saisons as $s2)
                    <div wire:key="s-{{ $s2->id }}" class="qp-carte p-4">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <span class="rounded-full border px-3 py-1 text-sm font-bold {{ GrilleTarifaire::classes($s2->couleur) }}">{{ $s2->nom }}</span>
                            <button type="button" wire:click="supprimerSaison({{ $s2->id }})" wire:confirm="Supprimer la saison « {{ $s2->nom }} », ses périodes et ses prix ?" class="text-gray-400 hover:text-red-600" title="Supprimer"><i class="bi bi-trash"></i></button>
                        </div>
                        <ul class="space-y-1 text-sm">
                            @forelse ($s2->periodes as $p)
                                <li class="flex items-center justify-between gap-2 {{ $p->date_fin < today()->toDateString() ? 'text-gray-400' : 'text-gray-700' }}">
                                    <span><i class="bi bi-calendar3"></i> du <b>{{ $jour($p->date_debut) }}</b> au <b>{{ $jour($p->date_fin) }}</b></span>
                                    <button type="button" wire:click="supprimerPeriode({{ $p->id }})" class="text-gray-400 hover:text-red-600" title="Retirer"><i class="bi bi-x-lg"></i></button>
                                </li>
                            @empty
                                <li class="text-amber-700"><i class="bi bi-exclamation-triangle"></i> Pas encore de période.</li>
                            @endforelse
                        </ul>
                    </div>
                @empty
                    <p class="qp-carte p-5 text-sm text-gray-600">Aucune saison. Exemple : « Haute saison » du 01/07/2027 au 31/08/2027.</p>
                @endforelse
                @if ($annees)
                    <p class="flex flex-wrap items-center gap-2 text-sm text-gray-600"><i class="bi bi-arrow-repeat"></i> Recopier les périodes d'une année sur la suivante :
                        @foreach ($annees as $a)<button type="button" wire:click="copierAnnee({{ $a }})" class="qp-bouton-clair py-1 text-xs">{{ $a }} → {{ $a + 1 }}</button>@endforeach</p>
                @endif
            </div>
            <div class="space-y-4">
                <form wire:submit="ajouterSaison" class="qp-carte space-y-3 p-4">
                    <h2 class="font-bold text-qp-900"><i class="bi bi-plus-circle"></i> Nouvelle saison</h2>
                    <div>
                        <label for="s-nom" class="qp-label">Nom</label>
                        <input id="s-nom" wire:model="nouvelleSaison.nom" maxlength="60" class="qp-champ" placeholder="Ex. Haute saison">
                        @error('nouvelleSaison.nom') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <fieldset>
                        <legend class="qp-label">Couleur</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach (GrilleTarifaire::COULEURS as $c => $cl)
                                <label class="cursor-pointer rounded-full border px-3 py-1 text-xs font-semibold has-checked:ring-2 has-checked:ring-marque-700 {{ $cl }}"><input type="radio" wire:model="nouvelleSaison.couleur" value="{{ $c }}" class="sr-only"> {{ ucfirst($c) }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    <button type="submit" class="qp-bouton"><i class="bi bi-plus-lg"></i> Ajouter la saison</button>
                </form>
                @if ($this->saisons->isNotEmpty())
                    <form wire:submit="ajouterPeriode" class="qp-carte space-y-3 p-4">
                        <h2 class="font-bold text-qp-900"><i class="bi bi-calendar-plus"></i> Ajouter une période</h2>
                        <div>
                            <label for="p-saison" class="qp-label">Saison</label>
                            <select id="p-saison" wire:model="nouvellePeriode.saison" class="qp-champ">
                                <option value="">Choisir…</option>
                                @foreach ($this->saisons as $s2)<option value="{{ $s2->id }}">{{ $s2->nom }}</option>@endforeach
                            </select>
                            @error('nouvellePeriode.saison') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="p-debut" class="qp-label">Du</label>
                                <input id="p-debut" type="date" wire:model="nouvellePeriode.debut" class="qp-champ">
                                @error('nouvellePeriode.debut') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="p-fin" class="qp-label">Au</label>
                                <input id="p-fin" type="date" wire:model="nouvellePeriode.fin" class="qp-champ">
                                @error('nouvellePeriode.fin') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <p class="text-xs text-gray-500">Deux périodes qui se chevauchent : la plus courte l'emporte (ex. une semaine de fêtes dans une basse saison).</p>
                        <button type="submit" class="qp-bouton"><i class="bi bi-plus-lg"></i> Ajouter la période</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- ───────────── Formules ───────────── --}}
    @if ($onglet === 'formules')
        <div class="grid items-start gap-5 lg:grid-cols-[3fr_2fr]">
            <form wire:submit="enregistrerFormules" class="qp-carte p-4">
                <h2 class="mb-1 font-bold text-qp-900"><i class="bi bi-clock"></i> Formules</h2>
                <p class="mb-3 text-xs text-gray-500">Un horaire vendu. À la création d'un contrat, la formule est trouvée d'après l'horaire choisi.</p>
                <ul class="space-y-3">
                    @foreach (collect($formules)->sortBy(fn ($f) => $f['debut'].$f['fin']) as $id => $f)
                        @php
                            $etapesF = $etapesFormules->get($id, collect());
                            $mn = fn ($h) => ((int) substr($h, 0, 2)) * 60 + (int) substr($h, 3, 2);
                            $duree = max(1, $mn($f['fin']) - $mn($f['debut']));
                        @endphp
                        <li wire:key="f-{{ $id }}" class="rounded-xl border border-trait p-3">
                            <div class="grid grid-cols-[1fr_auto_auto_auto] items-start gap-2">
                                <div><input wire:model="formules.{{ $id }}.nom" aria-label="Nom" class="qp-champ" maxlength="60">@error("formules.$id.nom") <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                                <input type="time" wire:model="formules.{{ $id }}.debut" aria-label="Début" class="qp-champ w-auto">
                                <div><input type="time" wire:model="formules.{{ $id }}.fin" aria-label="Fin" class="qp-champ w-auto">@error("formules.$id.fin") <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                                <button type="button" wire:click="supprimerFormule({{ $id }})" wire:confirm="Supprimer la formule « {{ $f['nom'] }} » et tous ses prix ?" class="pt-2 text-gray-400 hover:text-red-600" title="Supprimer"><i class="bi bi-trash"></i></button>
                            </div>
                            {{-- Planning type de la formule : dîner, début, milieu, fin de soirée --}}
                            <div class="mt-2.5 flex items-center gap-3">
                                @if ($etapesF->isNotEmpty())
                                    <div class="relative h-7 min-w-0 flex-1 overflow-hidden rounded-md bg-gray-100" aria-label="Planning : {{ $etapesF->map(fn ($e) => substr($e->heure_debut, 0, 5).' '.$e->nom)->join(', ') }}">
                                        @foreach ($etapesF as $e)
                                            <span class="absolute inset-y-0 flex items-center overflow-hidden border-e border-white px-1.5 text-[0.65rem] font-semibold text-white"
                                                  style="left: {{ round(($mn($e->heure_debut) - $mn($f['debut'])) / $duree * 100, 2) }}%; width: {{ round(($mn($e->heure_fin) - $mn($e->heure_debut)) / $duree * 100, 2) }}%; background: {{ ['#7e3a99', '#4B1F5C', '#C3A477', '#211527'][$loop->index % 4] }}"
                                                  title="{{ substr($e->heure_debut, 0, 5) }} → {{ substr($e->heure_fin, 0, 5) }} · {{ $e->nom }}"><span class="truncate">{{ $e->nom }}</span></span>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="min-w-0 flex-1 text-xs text-gray-500"><i class="bi bi-calendar3-range"></i> Pas encore de planning (dîner, début, milieu, fin de soirée).</p>
                                @endif
                                <button type="button" wire:click="ouvrirEtapes({{ $id }})" class="qp-bouton-clair shrink-0 py-1 text-xs"><i class="bi bi-calendar3-range"></i> {{ $etapesF->isNotEmpty() ? 'Modifier le planning' : 'Définir le planning' }}</button>
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if ($formules)<button type="submit" class="qp-bouton mt-4"><i class="bi bi-check-lg"></i> Enregistrer</button>@endif
            </form>
            <form wire:submit="ajouterFormule" class="qp-carte space-y-3 p-4">
                <h2 class="font-bold text-qp-900"><i class="bi bi-plus-circle"></i> Nouvelle formule</h2>
                <div>
                    <label for="f-nom" class="qp-label">Nom</label>
                    <input id="f-nom" wire:model="nouvelleFormule.nom" maxlength="60" class="qp-champ" placeholder="Ex. Déjeuner">
                    @error('nouvelleFormule.nom') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label for="f-debut" class="qp-label">De</label><input id="f-debut" type="time" wire:model="nouvelleFormule.debut" class="qp-champ">@error('nouvelleFormule.debut') <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                    <div><label for="f-fin" class="qp-label">À</label><input id="f-fin" type="time" wire:model="nouvelleFormule.fin" class="qp-champ">@error('nouvelleFormule.fin') <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                </div>
                <button type="submit" class="qp-bouton"><i class="bi bi-plus-lg"></i> Ajouter la formule</button>
            </form>
        </div>
    @endif

    {{-- ───────────── Fenêtre : un prix ───────────── --}}
    @if ($ligneEditee !== null)
        @teleport('body')
            <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4" wire:keydown.escape.window="fermerLigne">
                <form wire:submit="enregistrerLigne" class="max-h-[92vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-2xl bg-surface p-5 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="titre-ligne">
                    <div class="flex items-center justify-between">
                        <h2 id="titre-ligne" class="text-lg font-bold text-qp-900">{{ $ligneEditee ? 'Modifier le prix' : 'Nouveau prix' }} · {{ $this->saisons->firstWhere('id', $saisonPrix)?->nom }}</h2>
                        <button type="button" wire:click="fermerLigne" class="text-gray-500 hover:text-gray-800" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <div>
                        <label for="l-formule" class="qp-label">Formule</label>
                        <select id="l-formule" wire:model="ligne.formule" class="qp-champ">
                            @foreach ($listeFormules as $f)<option value="{{ $f->id }}">{{ $f->nom }} ({{ $h($f->heure_debut) }} → {{ $h($f->heure_fin) }})</option>@endforeach
                        </select>
                        @error('ligne.formule') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <fieldset>
                        <legend class="qp-label">Salles (même prix)</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($this->salles as $s)
                                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-sm has-checked:border-marque-700 has-checked:bg-qp-50">
                                    <input type="checkbox" wire:model="ligne.salles" value="{{ $s->id }}" class="size-4 rounded border-gray-300 text-qp-700"> {{ $s->nom }}</label>
                            @endforeach
                        </div>
                        @error('ligne.salles') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </fieldset>
                    <div>
                        <label for="l-prix" class="qp-label">Prix (TND)</label>
                        <input id="l-prix" type="number" step="0.001" min="0" wire:model="ligne.prix" class="qp-champ" placeholder="7000">
                        @error('ligne.prix') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <fieldset>
                        <legend class="qp-label">Options : supplément (vide = pas de prix fixé)</legend>
                        <div class="space-y-2">
                            @foreach ($optionsSalle as $o)
                                <div class="flex items-center gap-3">
                                    <label for="l-o-{{ $loop->index }}" class="w-52 text-sm text-gray-700">{{ $o }}</label>
                                    <input id="l-o-{{ $loop->index }}" type="number" step="0.001" min="0" wire:model="ligne.options.{{ $loop->index }}" class="qp-champ" placeholder="+ 500">
                                </div>
                                @error("ligne.options.".$loop->index) <p class="qp-erreur">{{ $message }}</p> @enderror
                            @endforeach
                        </div>
                    </fieldset>
                    <div>
                        <label for="l-note" class="qp-label">Note (facultatif)</label>
                        <input id="l-note" wire:model="ligne.note" maxlength="255" class="qp-champ" placeholder="Ex. Hors week-end : -10 %">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="fermerLigne" class="qp-bouton-clair">Annuler</button>
                        <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
                    </div>
                </form>
            </div>
        @endteleport
    @endif
    {{-- Planning d'une formule : ses étapes (dîner, début, milieu, fin de soirée) --}}
    @if ($etapesPour !== null)
        @php
            $fe = collect($listeFormules)->firstWhere('id', $etapesPour);
            $mn = fn ($h) => preg_match('/^\d{2}:\d{2}/', (string) $h) ? ((int) substr($h, 0, 2)) * 60 + (int) substr($h, 3, 2) : null;
            [$fd, $ff] = [$mn($fe?->heure_debut), $mn($fe?->heure_fin)];
            $couleursEtapes = ['#7e3a99', '#4B1F5C', '#C3A477', '#211527', '#0f766e', '#db2777'];
        @endphp
        @teleport('body')
            <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4" wire:keydown.escape.window="fermerEtapes">
                <form wire:submit="enregistrerEtapes" class="max-h-[92vh] w-full max-w-2xl space-y-4 overflow-y-auto rounded-2xl bg-surface p-5 text-gray-800 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="titre-etapes">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 id="titre-etapes" class="text-lg font-bold text-qp-900"><i class="bi bi-calendar3-range"></i> Planning de la formule « {{ $fe?->nom }} »</h2>
                            <p class="text-sm text-gray-500">De {{ substr((string) $fe?->heure_debut, 0, 5) }} à {{ substr((string) $fe?->heure_fin, 0, 5) }} · repris dans le planning de chaque soirée vendue avec cette formule.</p>
                        </div>
                        <button type="button" wire:click="fermerEtapes" class="text-gray-400 hover:text-gray-700" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                    </div>

                    {{-- Aperçu --}}
                    @if ($fd !== null && $ff > $fd)
                        <div>
                            <div class="relative h-9 overflow-hidden rounded-lg bg-gray-100">
                                @foreach ($etapes as $i => $e)
                                    @php [$a, $b] = [$mn($e['debut'] ?? ''), $mn($e['fin'] ?? '')]; @endphp
                                    @if ($a !== null && $b !== null && $b > $a)
                                        <span wire:key="apercu-{{ $i }}" class="absolute inset-y-0 flex items-center overflow-hidden border-e border-white px-2 text-xs font-semibold text-white"
                                              style="left: {{ max(0, round(($a - $fd) / ($ff - $fd) * 100, 2)) }}%; width: {{ max(0, round((min($b, $ff) - max($a, $fd)) / ($ff - $fd) * 100, 2)) }}%; background: {{ $couleursEtapes[$i % 6] }}"><span class="truncate">{{ $e['nom'] ?: '…' }}</span></span>
                                    @endif
                                @endforeach
                            </div>
                            <div class="mt-1 flex justify-between text-[0.7rem] font-semibold text-gray-500 tabular-nums"><span>{{ substr($fe->heure_debut, 0, 5) }}</span><span>{{ substr($fe->heure_fin, 0, 5) }}</span></div>
                        </div>
                    @endif

                    <datalist id="noms-etapes">@foreach (GrilleTarifaire::ETAPES as $n)<option value="{{ $n }}">@endforeach<option value="Cocktail d'accueil"><option value="Entrée des mariés"><option value="Gâteau"></datalist>
                    <div class="hidden grid-cols-[1.25rem_1fr_7rem_7rem_2rem] gap-2 text-xs font-semibold text-gray-600 sm:grid"><span></span><span>Étape</span><span>De</span><span>À</span><span></span></div>
                    <ol class="space-y-2">
                        @foreach ($etapes as $i => $e)
                            <li wire:key="etape-{{ $i }}" class="grid grid-cols-[1.25rem_1fr_2rem] items-start gap-2 sm:grid-cols-[1.25rem_1fr_7rem_7rem_2rem]">
                                <span class="mt-3 size-3 rounded-full" style="background: {{ $couleursEtapes[$i % 6] }}" aria-hidden="true"></span>
                                <div>
                                    <input wire:model.blur="etapes.{{ $i }}.nom" list="noms-etapes" maxlength="60" aria-label="Nom de l'étape {{ $i + 1 }}" placeholder="Ex : Dîner" class="qp-champ">
                                    @error("etapes.$i.nom") <p class="qp-erreur">{{ $message }}</p> @enderror
                                </div>
                                <button type="button" wire:click="retirerEtape({{ $i }})" class="mt-2 text-gray-400 hover:text-red-600 sm:order-last" aria-label="Retirer l'étape {{ $i + 1 }}"><i class="bi bi-trash"></i></button>
                                <div class="col-start-2 grid grid-cols-2 gap-2 sm:col-start-auto sm:contents">
                                    <div><input type="time" wire:model.blur="etapes.{{ $i }}.debut" aria-label="Début de l'étape {{ $i + 1 }}" class="qp-champ">@error("etapes.$i.debut") <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                                    <div><input type="time" wire:model.blur="etapes.{{ $i }}.fin" aria-label="Fin de l'étape {{ $i + 1 }}" class="qp-champ">@error("etapes.$i.fin") <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                    @if (! $etapes)<p class="text-sm text-gray-500">Aucune étape : la soirée s'affichera d'un seul bloc.</p>@endif

                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="ajouterEtape" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-plus-lg"></i> Ajouter une étape</button>
                        <button type="button" wire:click="proposerEtapes" wire:confirm="Remplacer par la proposition (dîner, début, milieu, fin de soirée) ?" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-magic"></i> Proposition automatique</button>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-trait pt-4">
                        <button type="button" wire:click="fermerEtapes" class="qp-bouton-clair">Annuler</button>
                        <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer le planning</button>
                    </div>
                </form>
            </div>
        @endteleport
    @endif
</div>
