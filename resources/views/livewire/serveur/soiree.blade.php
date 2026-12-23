@php
    use App\Services\Equipe\PersonnelService;
    use App\Services\JourJ\JourJService;
    use App\Support\Format;
    $r = $this->soiree;
@endphp
<div class="space-y-6">
    <a href="{{ route('serveur.accueil') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Mes soirées</a>

    @if (session('succes') && ! $fenetre)
        <p class="rounded-lg bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
    @endif

    <header class="qp-carte border-l-4 border-marque-700 p-6 text-center">
        <h1 class="text-2xl font-bold text-gray-900"><i class="bi bi-hearts text-red-500"></i> {{ $r->noms_maries ?: trim($r->prenom_client.' '.$r->nom_client) }}</h1>
        <p class="mt-2 text-gray-600">
            <i class="bi bi-calendar-event text-qp-700"></i> <b>{{ ucfirst(Format::date($r->date_reservation)) }}</b>
            · <i class="bi bi-clock text-qp-700"></i> {{ Format::heure($r->heure_debut) ?: '--:--' }} – {{ Format::heure($r->heure_fin) ?: '--:--' }}
            · <i class="bi bi-shop text-qp-700"></i> {{ $r->salle?->nom ?? 'Salle' }}
            @if ($r->nombre_invites) · <i class="bi bi-people-fill text-qp-700"></i> {{ $r->nombre_invites }} invités @endif
        </p>
    </header>

    {{-- 📌 Notes importantes du couple --}}
    @if ($demandes->isNotEmpty())
        <section class="rounded-2xl border-l-4 border-red-600 bg-red-50 p-5" aria-labelledby="titre-demandes">
            <h2 id="titre-demandes" class="flex items-center gap-2 text-lg font-bold text-red-800">
                <i class="bi bi-pin-angle-fill"></i> Notes importantes du couple
                <span class="rounded-full bg-red-600 px-2 py-0.5 text-xs text-white">{{ $demandes->whereNull('date_regle')->count() }}</span>
            </h2>
            <ul class="mt-3 space-y-2">
                @foreach ($demandes as $d)
                    <li wire:key="demande-{{ $d->id }}" @class(['rounded-xl bg-surface p-3 shadow-douce', 'opacity-60' => $d->date_regle])>
                        @if ($d->note_rappel)<p class="font-bold text-red-800">{{ $d->note_rappel }}</p>@endif
                        <p class="whitespace-pre-line text-gray-800">{{ trim((string) $d->message) ?: 'Photo / vidéo jointe' }}</p>
                        @if ($d->date_regle)
                            <p class="mt-1 text-xs font-semibold text-emerald-700"><i class="bi bi-check-circle-fill"></i> Réglée{{ $d->regle_par ? ' par '.$d->regle_par : '' }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="grid gap-4 lg:grid-cols-2">
        {{-- 👥 L'équipe de la soirée --}}
        <section class="qp-carte p-5" aria-labelledby="titre-equipe-soiree">
            <h2 id="titre-equipe-soiree" class="flex items-center gap-2 font-bold text-qp-900">
                <span class="qp-pastille size-9 bg-qp-50 text-base text-qp-700"><i class="bi bi-people-fill"></i></span> Mon équipe ce soir
                @if ($equipe->isNotEmpty())<span class="text-sm font-normal text-gray-500">({{ $equipe->count() }})</span>@endif
            </h2>
            @if ($equipe->isEmpty())
                <p class="mt-3 text-sm text-gray-500">L'équipe n'est pas encore choisie par le chef d'équipe.</p>
            @else
                <ul class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-4">
                    @foreach ($equipe as $s)
                        @php $photo = PersonnelService::urlPhoto($s->photo); $estMoi = (int) $s->id === (int) $moiServeur; @endphp
                        <li wire:key="equipier-{{ $s->id }}" class="flex flex-col items-center text-center">
                            <span class="relative">
                                @if ($photo)
                                    <img src="{{ $photo }}" alt="" class="size-16 rounded-full object-cover ring-2 {{ $estMoi ? 'ring-emerald-500' : 'ring-qp-100' }}">
                                @else
                                    <span class="flex size-16 items-center justify-center rounded-full bg-qp-100 text-xl font-bold text-qp-700 ring-2 {{ $estMoi ? 'ring-emerald-500' : 'ring-qp-100' }}">{{ mb_strtoupper(mb_substr($s->nom, 0, 1)) }}</span>
                                @endif
                                @if ($estMoi)<span class="absolute -bottom-1 left-1/2 -translate-x-1/2 rounded-full bg-emerald-600 px-1.5 text-[10px] font-bold text-white">Vous</span>@endif
                            </span>
                            <span class="mt-2 text-sm leading-tight font-semibold text-gray-800 capitalize">{{ $s->nom }}</span>
                            @if ($s->poste)<span class="text-xs text-gray-500">{{ $s->poste }}</span>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- ✨ Options choisies par le couple --}}
        <section class="qp-carte p-5" aria-labelledby="titre-options">
            <h2 id="titre-options" class="flex items-center gap-2 font-bold text-qp-900">
                <span class="qp-pastille size-9 bg-amber-50 text-base text-amber-600"><i class="bi bi-stars"></i></span> Options de la soirée
            </h2>
            @php $options = $r->optionsSalle(); @endphp
            @if (! $options)
                <p class="mt-3 text-sm text-gray-500">Aucune option notée sur le contrat.</p>
            @else
                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach ($options as $o)
                        <li class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-sm font-semibold text-amber-900"><i class="bi bi-check2-circle text-amber-600"></i> {{ $o }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($r->typeEvenement())
                <p class="mt-3 text-sm text-gray-600"><i class="bi bi-balloon-heart text-qp-600"></i> Type d'événement : <b>{{ $r->typeEvenement() }}</b></p>
            @endif
        </section>
    </div>

    {{-- 🗓️ Planning général : tous les services de la soirée --}}
    <x-qp.planning-soiree :planning="$planning" />
    <livewire:salles.distribution :contrat-id="$r->id" :key="'distribution-'.$r->id" />

    <h2 class="text-center font-bold text-gray-600">Que voulez-vous faire ?</h2>
    <div class="grid gap-3 sm:grid-cols-3">
        @if ($cloture)
            <div class="rounded-2xl bg-gray-400 p-5 text-center font-bold text-white"><i class="bi bi-lock-fill block text-3xl"></i> Entrées<br><span class="text-sm font-normal">fermées après le compte</span></div>
            <div class="rounded-2xl bg-gray-400 p-5 text-center font-bold text-white"><i class="bi bi-lock-fill block text-3xl"></i> Sorties<br><span class="text-sm font-normal">compte fait</span></div>
        @else
            <button type="button" wire:click="ouvrir('entrees')" class="rounded-2xl bg-sky-500 p-5 font-bold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-sky-600">
                <i class="bi bi-box-arrow-in-right block text-3xl"></i> Entrées <span class="font-normal">({{ $entrees->count() }})</span><br><span class="text-sm font-normal" dir="rtl" lang="ar">مستلزمات</span></button>
            <button type="button" wire:click="ouvrir('sorties')" @disabled($entrees->isEmpty()) class="rounded-2xl bg-red-600 p-5 font-bold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-red-700 disabled:translate-y-0 disabled:opacity-50"
                @if ($entrees->isEmpty()) title="Ajoutez d'abord les entrées" @endif>
                <i class="bi bi-box-arrow-right block text-3xl"></i> Sorties<br><span class="text-sm font-normal">{{ $entrees->isEmpty() ? 'ajoutez d\'abord les entrées' : 'compte de fin de soirée' }}</span></button>
        @endif
        @if ($evaluation)
            <button type="button" wire:click="ouvrir('decharge')" class="rounded-2xl bg-emerald-600 p-5 font-bold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-700">
                <i class="bi bi-file-earmark-check-fill block text-3xl"></i> Évaluation<br><span class="text-sm font-normal">remplie · voir</span></button>
        @else
            <button type="button" wire:click="ouvrir('evaluation')" class="rounded-2xl border-2 border-emerald-600 bg-surface p-5 font-bold text-emerald-800 shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-50">
                <i class="bi bi-ui-checks block text-3xl"></i> Évaluation<br><span class="text-sm font-normal">évaluation & décharge</span></button>
        @endif
    </div>

    @if ($entrees->isNotEmpty())
        <section class="qp-carte p-5">
            <h2 class="font-semibold text-qp-900"><i class="bi bi-box-seam"></i> Entrées</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b border-gray-200 text-left text-xs text-gray-500 [&>th]:px-1.5 [&>th]:py-2"><th>Nature</th><th class="hidden sm:table-cell">Moment</th><th class="text-center">Entrée</th><th class="text-center">Consommée</th><th class="text-center">Reste</th><th class="hidden text-right sm:table-cell">Ajoutée par</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($entrees as $e)
                            <tr wire:key="entree-{{ $e->id }}" class="[&>td]:px-1.5">
                                <td class="py-2 font-semibold">{{ $e->nature }}<span class="block text-xs font-normal text-gray-500 sm:hidden">{{ $e->moment }}</span></td><td class="hidden py-2 text-gray-600 sm:table-cell">{{ $e->moment }}</td>
                                <td class="py-2 text-center font-bold">{{ $e->quantite }}</td>
                                <td class="py-2 text-center font-bold text-emerald-700">{{ $e->quantite_consommee !== null && $e->quantite_consommee !== '' ? $e->quantite_consommee : '—' }}</td>
                                <td class="py-2 text-center font-bold text-red-700">{{ $e->quantite_restante !== null && $e->quantite_restante !== '' ? $e->quantite_restante : '—' }}</td>
                                <td class="hidden py-2 text-right text-xs whitespace-nowrap text-gray-500 sm:table-cell">{{ $e->ajoute_par }}@if ($e->date_ajout)<br>{{ \Illuminate\Support\Carbon::parse($e->date_ajout)->format('d/m H:i') }}@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($fenetre)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-10" x-data x-on:keydown.escape.window="$wire.fermer()">
            <div class="qp-carte w-full max-w-3xl p-6" role="dialog" aria-modal="true" aria-labelledby="titre-fenetre">
                @if (session('succes'))
                    <p class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
                @endif

                @if ($fenetre === 'entrees')
                    <h2 id="titre-fenetre" class="text-lg font-bold text-qp-900">Ajouter des entrées <span class="text-sm font-normal text-gray-500">(ce que le couple apporte)</span></h2>
                    @if ($entrees->isNotEmpty())
                        <div class="mt-3 rounded-lg border border-gray-200 bg-gray-50 p-3">
                            <p class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-gray-600"><i class="bi bi-lock-fill"></i> Déjà enregistrées : non modifiables (demandez à l'accueil pour une correction)</p>
                            <ul class="space-y-1 text-sm text-gray-800">
                                @foreach ($entrees as $e)
                                    <li wire:key="deja-{{ $e->id }}" class="flex flex-wrap gap-x-2"><span class="font-semibold tabular-nums">{{ $e->quantite }}</span> {{ $e->nature }} @if ($e->moment)<span class="text-gray-500">· {{ $e->moment }}</span>@endif</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form wire:submit="enregistrerEntrees" class="mt-4 space-y-2">
                        <datalist id="natures-entrees">@foreach (\App\Support\CorrecteurEntrees::noms() as $n)<option value="{{ $n }}">@endforeach</datalist>
                        <div class="hidden grid-cols-[6rem_1fr_10rem_2rem] gap-2 text-xs font-semibold text-gray-600 sm:grid"><span>Quantité</span><span>Nature</span><span>Moment</span><span></span></div>
                        @foreach ($lignes as $i => $l)
                            <div wire:key="ligne-{{ $i }}" class="grid grid-cols-[6rem_1fr] gap-2 sm:grid-cols-[6rem_1fr_10rem_2rem]">
                                <input wire:model="lignes.{{ $i }}.quantite" aria-label="Quantité" placeholder="Ex : 50" inputmode="decimal" class="qp-champ">
                                <div><input wire:model="lignes.{{ $i }}.nature" list="natures-entrees" x-on:change="$wire.aiderNature('lignes.{{ $i }}.nature')" autocomplete="off" aria-label="Nature" placeholder="Ex : Gâteau, jus…" class="qp-champ">
                                    <x-qp.aide-ecriture :chemin="'lignes.'.$i.'.nature'" :aides="$aides" /></div>
                                <select wire:model="lignes.{{ $i }}.moment" aria-label="Moment" class="qp-champ">
                                    <option value="">Moment…</option>
                                    {{-- les moments = les phases de la soirée (comme sur le planning et la distribution) --}}
                                    @foreach ($phases as $ph)<option value="{{ $ph['nom'] }}">{{ $ph['nom'] }}{{ isset(\App\Services\Salles\DistributionEntrees::ARABE[$ph['nom']]) ? ' ('.\App\Services\Salles\DistributionEntrees::ARABE[$ph['nom']].')' : '' }}</option>@endforeach
                                </select>
                                <button type="button" wire:click="retirerLigne({{ $i }})" class="rounded-lg text-red-600 hover:bg-red-50" aria-label="Retirer la ligne"><i class="bi bi-trash"></i></button>
                                @error("lignes.$i.quantite") <p class="qp-erreur col-span-full">{{ $message }}</p> @enderror
                                @error("lignes.$i.nature") <p class="qp-erreur col-span-full">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                        <button type="button" wire:click="ajouterLigne" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-plus-lg"></i> Ajouter une ligne</button>
                        <div class="mt-5 flex justify-end gap-2"><button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button><button type="submit" class="qp-bouton"><i class="bi bi-plus-lg"></i> Ajouter</button></div>
                    </form>

                @elseif ($fenetre === 'sorties')
                    <h2 id="titre-fenetre" class="text-lg font-bold text-qp-900">Sorties <span class="text-sm font-normal text-gray-500">(compte de fin de soirée · <span dir="rtl" lang="ar">جرد المسترجعات</span>)</span></h2>
                    <p class="mt-3 rounded-lg border-l-4 border-red-600 bg-red-50 px-3 py-2 text-sm font-semibold text-red-900">
                        Mettez seulement ce qui <u>reste</u> de chaque entrée : le consommé est calculé. Après l'enregistrement, les entrées et les sorties sont fermées.</p>
                    <form wire:submit="enregistrerSorties" class="mt-4" x-data>
                        <div class="overflow-x-auto"><table class="w-full text-sm">
                            <thead><tr class="text-left text-xs text-gray-600"><th class="py-1">Nature</th><th class="py-1 text-center">Entrée</th><th class="py-1 text-center text-red-700">Reste</th><th class="py-1 text-center text-emerald-700">Consommé</th></tr></thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($entrees as $e)
                                    @php $n = JourJService::nombre($e->quantite); @endphp
                                    <tr wire:key="sortie-{{ $e->id }}" x-data="{ reste: '' }">
                                        <td class="py-2 pe-2 font-semibold">{{ $e->nature }}<span class="block text-xs font-normal text-gray-500">{{ $e->moment }}</span></td>
                                        <td class="py-2 text-center"><span class="rounded-full bg-qp-100 px-2.5 py-0.5 font-bold text-qp-800">{{ $e->quantite }}</span></td>
                                        <td class="py-2"><input wire:model="restes.{{ $e->id }}" x-on:input="reste = $event.target.value" inputmode="decimal" aria-label="Reste : {{ $e->nature }}" placeholder="Ex : 6"
                                            class="qp-champ mx-auto w-28 border-red-300 text-center font-bold text-red-700">
                                            @error("restes.{$e->id}") <p class="qp-erreur text-center">{{ $message }}</p> @enderror</td>
                                        <td class="py-2 text-center font-bold text-emerald-700"
                                            x-text="reste === '' || isNaN(parseFloat(reste.replace(',', '.'))) ? '—' : {{ $n === null ? "'—'" : "Math.max(0, Math.round(({$n} - parseFloat(reste.replace(',', '.'))) * 100) / 100)" }}">—</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                        @error('restes') <p class="qp-erreur">{{ $message }}</p> @enderror
                        <div class="mt-5 flex justify-end gap-2"><button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                            <button type="submit" wire:confirm="Enregistrer les sorties ? Les entrées seront fermées." class="qp-bouton bg-red-700 hover:bg-red-800"><i class="bi bi-check-lg"></i> Enregistrer les sorties</button></div>
                    </form>

                @elseif ($fenetre === 'evaluation')
                    <h2 id="titre-fenetre" class="text-lg font-bold text-qp-900">Évaluation & décharge <span class="text-sm font-normal text-gray-500" dir="rtl" lang="ar">(تقييم وإخلاء مسؤولية)</span></h2>
                    <form wire:submit="enregistrerEvaluation" class="mt-4 space-y-5">
                        @if ($entrees->isNotEmpty())
                            <div class="overflow-x-auto"><table class="w-full text-sm">
                                <thead><tr class="text-left text-xs text-gray-600"><th class="py-1">Nature</th><th class="py-1 text-center">Entrée</th><th class="py-1 text-center">Consommée</th><th class="py-1 text-center">Retournée</th></tr></thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($entrees as $e)
                                        <tr><td class="py-1 font-semibold">{{ $e->nature }}</td><td class="py-1 text-center">{{ $e->quantite }}</td>
                                            <td class="py-1 text-center text-emerald-700">{{ $e->quantite_consommee ?: '—' }}</td><td class="py-1 text-center text-red-700">{{ $e->quantite_restante ?? '—' }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table></div>
                            @unless ($cloture)<p class="text-sm text-amber-800"><i class="bi bi-exclamation-triangle"></i> Les sorties ne sont pas encore faites.</p>@endunless
                        @endif
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-qp.visages champ="noteSalle" titre="Note de la salle" arabe="تقييم القاعة" class="sm:col-span-2" />
                            <x-qp.visages champ="noteService" titre="Note du service" arabe="تقييم الخدمة" class="sm:col-span-2" />
                            <div class="sm:col-span-2">
                                <label for="ev-recep" class="mb-2 block w-full text-center text-base font-semibold text-qp-900 sm:text-lg">Nom du réceptionnaire <span class="block text-sm font-normal text-gray-500">(qui récupère le reste · obligatoire)</span></label>
                                <input id="ev-recep" wire:model="receptionnaire" aria-required="true" autocomplete="off" placeholder="Prénom et nom" class="qp-champ py-3 text-center text-base">
                                @error('receptionnaire') <p class="qp-erreur text-center">{{ $message }}</p> @enderror
                            </div>
                            <x-qp.relation-maries class="sm:col-span-2" />
                            {{-- 🤳 Selfie du client pris sur place : caméra dans un cercle, 3 secondes après le clic --}}
                            <fieldset class="sm:col-span-2" x-data="selfie('photo')" wire:ignore.self>
                                <legend class="mb-2 block w-full text-center text-base font-semibold text-qp-900 sm:text-lg">Selfie du client <span class="block text-sm font-normal text-gray-500">(pris maintenant, pour prouver la décharge)</span></legend>
                                <div class="flex flex-col items-center gap-4 rounded-2xl bg-slate-50 px-4 py-5">
                                    <div class="relative size-56 sm:size-64" wire:ignore>
                                        {{-- anneau : violet en attente, ambre pendant le compte, vert une fois pris --}}
                                        <div class="absolute -inset-1.5 rounded-full transition-colors duration-300"
                                            :class="{ 'bg-marque-700': etat === 'camera' || etat === 'arret', 'bg-amber-400 animate-pulse': etat === 'compte', 'bg-emerald-500': etat === 'pris' || etat === 'envoi' }"></div>
                                        <div class="relative size-full overflow-hidden rounded-full border-4 border-surface bg-slate-800">
                                            <video x-ref="video" x-show="etat === 'camera' || etat === 'compte'" autoplay playsinline muted class="size-full -scale-x-100 object-cover"></video>
                                            <img x-show="apercu" :src="apercu" alt="Selfie du client" class="size-full object-cover">
                                            <div x-show="etat === 'arret'" class="flex size-full flex-col items-center justify-center gap-2 text-slate-300">
                                                <i class="bi bi-camera-video-off text-5xl"></i><span class="text-xs">Caméra fermée</span>
                                            </div>
                                            {{-- compte à rebours --}}
                                            <div x-show="etat === 'compte'" x-transition.opacity class="absolute inset-0 flex items-center justify-center bg-black/30">
                                                <span x-text="compte" :key="compte" class="animate-apparition text-8xl font-bold text-white drop-shadow-lg"></span>
                                            </div>
                                            <div x-show="flash" class="absolute inset-0 bg-white"></div>
                                            <div x-show="etat === 'envoi'" class="absolute inset-x-0 bottom-0 bg-black/50 py-2 text-center text-xs text-white"><i class="bi bi-arrow-repeat inline-block animate-spin"></i> Envoi…</div>
                                        </div>
                                        <span x-show="etat === 'pris'" x-transition class="absolute right-3 bottom-3 flex size-11 items-center justify-center rounded-full border-4 border-surface bg-emerald-500 text-xl text-white"><i class="bi bi-check-lg"></i></span>
                                        <canvas x-ref="canvas" class="hidden"></canvas>
                                    </div>

                                    <p x-show="erreur" x-text="erreur" class="qp-erreur text-center" role="alert"></p>
                                    <p class="text-center text-sm text-gray-600" x-show="etat === 'camera'">Le client se place dans le cercle, puis cliquez : la photo est prise <b>3 secondes</b> après.</p>
                                    <p class="text-center text-sm font-semibold text-amber-700" x-show="etat === 'compte'" aria-live="assertive">Souriez ! Photo dans <span x-text="compte"></span>…</p>

                                    <div class="flex flex-wrap justify-center gap-2">
                                        <button type="button" x-show="etat === 'camera'" @click="declencher()" class="qp-bouton"><i class="bi bi-camera-fill"></i> Prendre le selfie</button>
                                        <button type="button" x-show="etat === 'arret'" @click="ouvrir()" class="qp-bouton"><i class="bi bi-camera-video"></i> Ouvrir la caméra</button>
                                        <button type="button" x-show="etat === 'pris'" @click="reprendre()" class="qp-bouton-clair"><i class="bi bi-arrow-counterclockwise"></i> Reprendre</button>
                                    </div>
                                </div>
                                @error('photo') <p class="qp-erreur text-center">{{ $message }}</p> @enderror
                            </fieldset>
                            <div class="sm:col-span-2">
                                <label for="ev-remarque" class="mb-2 block w-full text-center text-base font-semibold text-qp-900 sm:text-lg">Réclamation / remarques <span class="block text-sm font-normal text-gray-500" dir="rtl" lang="ar">(الملاحظات)</span></label>
                                <textarea id="ev-remarque" wire:model="remarque" rows="3" class="qp-champ" placeholder="Ce que le couple demande…"></textarea>
                                @error('remarque') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <p class="text-sm text-gray-500">Une fois validée, l'évaluation ne peut plus être modifiée ici.</p>
                        <div class="flex justify-end gap-2"><button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                            <button type="submit" wire:loading.attr="disabled" class="qp-bouton"><i class="bi bi-check-lg"></i> Valider la décharge</button></div>
                    </form>

                @elseif ($fenetre === 'decharge' && $evaluation)
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <h2 id="titre-fenetre" class="text-lg font-bold text-qp-900">Évaluation & Décharge de Responsabilité</h2>
                        <div class="flex gap-2">
                            <a href="{{ route('serveur.soiree.decharge', $r) }}" target="_blank" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-printer"></i> Imprimer</a>
                            <button type="button" wire:click="fermer" class="qp-bouton-clair py-1.5 text-sm" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                        </div>
                    </div>
                    @include('partials.decharge', ['contrat' => $r, 'evaluation' => $evaluation, 'entrees' => $entrees,
                        'photoUrl' => $evaluation->photo_client ? route('serveur.soiree.photo', $r) : null])
                @endif
            </div>
        </div>
    @endif
</div>
