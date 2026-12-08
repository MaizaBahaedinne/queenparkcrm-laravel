@php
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
        @if ($equipe->isNotEmpty())
            <p class="mt-2 text-sm text-gray-500"><i class="bi bi-person-badge"></i> Équipe : <span class="capitalize">{{ $equipe->pluck('nom')->join(', ') }}</span></p>
        @endif
    </header>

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
                    <h2 id="titre-fenetre" class="text-lg font-bold text-qp-900">Entrées <span class="text-sm font-normal text-gray-500">(ce que le couple apporte)</span></h2>
                    <form wire:submit="enregistrerEntrees" class="mt-4 space-y-2">
                        <div class="hidden grid-cols-[6rem_1fr_10rem_2rem] gap-2 text-xs font-semibold text-gray-600 sm:grid"><span>Quantité</span><span>Nature</span><span>Moment</span><span></span></div>
                        @foreach ($lignes as $i => $l)
                            <div wire:key="ligne-{{ $i }}" class="grid grid-cols-[6rem_1fr] gap-2 sm:grid-cols-[6rem_1fr_10rem_2rem]">
                                <input wire:model="lignes.{{ $i }}.quantite" aria-label="Quantité" placeholder="Ex : 50" inputmode="decimal" class="qp-champ">
                                <input wire:model="lignes.{{ $i }}.nature" aria-label="Nature" placeholder="Ex : Gâteau, jus…" class="qp-champ">
                                <select wire:model="lignes.{{ $i }}.moment" aria-label="Moment" class="qp-champ">
                                    <option value="">Moment…</option>
                                    @foreach (['Début (في البداية)', 'Milieu (في المنتصف)', 'Dîner (عشاء)', 'Fin (في النهاية)'] as $m)<option>{{ $m }}</option>@endforeach
                                    @if ($l['moment'] !== '' && ! in_array($l['moment'], ['Début (في البداية)', 'Milieu (في المنتصف)', 'Dîner (عشاء)', 'Fin (في النهاية)'], true))<option>{{ $l['moment'] }}</option>@endif
                                </select>
                                <button type="button" wire:click="retirerLigne({{ $i }})" class="rounded-lg text-red-600 hover:bg-red-50" aria-label="Retirer la ligne"><i class="bi bi-trash"></i></button>
                                @error("lignes.$i.quantite") <p class="qp-erreur col-span-full">{{ $message }}</p> @enderror
                                @error("lignes.$i.nature") <p class="qp-erreur col-span-full">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                        <button type="button" wire:click="ajouterLigne" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-plus-lg"></i> Ajouter une ligne</button>
                        <div class="mt-5 flex justify-end gap-2"><button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button><button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button></div>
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
                            @foreach (['noteSalle' => 'Note de la salle', 'noteService' => 'Note du service'] as $champ => $libelle)
                                <fieldset>
                                    <legend class="qp-label">{{ $libelle }}</legend>
                                    <div class="flex gap-1" x-data="{ note: $wire.entangle('{{ $champ }}') }">
                                        @for ($n = 1; $n <= 5; $n++)
                                            <label class="cursor-pointer text-4xl leading-none" :class="note >= {{ $n }} ? 'text-amber-400' : 'text-gray-300'">
                                                <input type="radio" x-model.number="note" value="{{ $n }}" class="sr-only" aria-label="{{ $n }} sur 5">★
                                            </label>
                                        @endfor
                                    </div>
                                    @error($champ) <p class="qp-erreur">{{ $message }}</p> @enderror
                                </fieldset>
                            @endforeach
                            <div>
                                <label for="ev-recep" class="qp-label">Nom du réceptionnaire <span class="font-normal text-gray-500">(qui récupère le reste)</span></label>
                                <input id="ev-recep" wire:model="receptionnaire" class="qp-champ">
                                @error('receptionnaire') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="ev-photo" class="qp-label">Photo du réceptionnaire</label>
                                <input id="ev-photo" type="file" wire:model="photo" accept="image/*" capture="user" class="qp-champ py-1.5 text-sm">
                                <p wire:loading wire:target="photo" class="mt-1 text-xs text-gray-500">Envoi de la photo…</p>
                                @if ($photo && ! $errors->has('photo'))<img src="{{ $photo->temporaryUrl() }}" alt="Photo prise" class="mt-2 max-h-40 rounded-lg border-2 border-emerald-600">@endif
                                @error('photo') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="ev-remarque" class="qp-label">Réclamation / remarques</label>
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
