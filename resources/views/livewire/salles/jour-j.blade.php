@php
    $c = $this->contrat;
    $peutModifier = $this->peutModifier();
    $ouvert = ! $c->espace_client_ferme;
    $connectes = $comptes->filter(fn ($n) => $n['compte']?->derniere_connexion);
@endphp
<div>
    @if ($affichage === 'entete')
        {{-- Tuiles 2 × 2 dans le panneau « Jour J » de l'en-tête de la fiche contrat --}}
        @php $tuile = 'flex min-h-[4.25rem] w-full flex-col justify-between gap-1.5 rounded-lg p-3 text-left ring-1 transition'; @endphp
        <div class="grid grid-cols-2 gap-2">
            @if ($peutModifier)
                <button type="button" wire:click="ouvrir('equipe')" class="{{ $tuile }} bg-white/[0.07] ring-white/15 hover:bg-white/15">
                    <span class="flex items-center justify-between text-amber-300"><i class="bi bi-people text-lg"></i><span class="text-sm font-bold text-white tabular-nums">{{ $equipe->count() ?: '—' }}</span></span>
                    <span class="text-xs font-semibold text-white">Équipe de service</span></button>
                <button type="button" x-on:click="$dispatch('ouvrir-distribution')" class="{{ $tuile }} bg-white/[0.07] ring-white/15 hover:bg-white/15">
                    <span class="flex items-center justify-between text-sky-300"><i class="bi bi-box-seam text-lg"></i><span class="text-sm font-bold text-white tabular-nums">{{ $entrees->count() ?: '—' }}</span></span>
                    <span class="text-xs font-semibold text-white">Entrées du couple</span></button>
                <button type="button" wire:click="ouvrir('compte')" class="{{ $tuile }} bg-white/[0.07] ring-white/15 hover:bg-white/15">
                    <span class="flex items-center justify-between text-white/80"><i class="bi bi-person-lock text-lg"></i>
                        @if (! $ouvert)<span class="text-[0.65rem] font-semibold text-red-300"><i class="bi bi-lock-fill"></i> Fermé</span>@elseif ($connectes->isNotEmpty())<span class="text-[0.65rem] font-semibold text-emerald-300"><i class="bi bi-check-circle-fill"></i> Utilisé</span>@else<span class="text-[0.65rem] text-white/55">Jamais connecté</span>@endif</span>
                    <span class="text-xs font-semibold text-white">Espace client</span></button>
            @endif
            @if ($evaluation)
                <button type="button" wire:click="ouvrir('decharge')" class="{{ $tuile }} bg-emerald-500/90 ring-emerald-300/40 hover:bg-emerald-500 {{ $peutModifier ? '' : 'col-span-2' }}">
                    <span class="flex items-center justify-between"><i class="bi bi-clipboard-check text-lg"></i><span class="text-[0.65rem] font-semibold">Voir / imprimer</span></span>
                    <span class="text-xs font-semibold text-white">Évaluation terminée</span></button>
            @elseif ($peutModifier)
                <button type="button" wire:click="ouvrir('evaluation')" class="{{ $tuile }} bg-white/[0.07] ring-red-400/60 hover:bg-white/15" title="À remplir avec le couple à la fin de la soirée">
                    <span class="flex items-center justify-between text-red-300"><i class="bi bi-clipboard text-lg"></i><span class="size-2 rounded-full bg-red-400" aria-hidden="true"></span></span>
                    <span class="text-xs font-semibold text-white">Évaluation à remplir</span></button>
            @endif
            @if (session('succes') && ! $fenetre)
                <p class="col-span-2 rounded-lg bg-emerald-50 px-2 py-1 text-center text-xs font-medium text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
            @endif
        </div>
    @else
    <x-qp.section titre="Jour J" icone="bi-stars">
        @if (session('succes') && ! $fenetre)
            <p class="mb-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
        @endif
        <ul class="space-y-3 text-sm">
            <li>
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-gray-700"><i class="bi bi-people-fill text-qp-600"></i> Équipe de service</span>
                    @if ($peutModifier)<button type="button" wire:click="ouvrir('equipe')" class="text-xs font-semibold text-qp-700 hover:underline">Choisir</button>@endif
                </div>
                @if ($equipe->isEmpty())
                    <p class="mt-0.5 text-gray-600">Pas encore choisie.</p>
                @else
                    <ul class="mt-1.5 flex flex-wrap gap-1.5">
                        @foreach ($equipe as $srv)
                            @php $photo = \App\Services\Equipe\PersonnelService::urlPhoto($srv->photo); @endphp
                            <li wire:key="eq-resume-{{ $srv->id }}" class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 py-0.5 ps-0.5 pe-2.5 text-xs font-medium text-gray-700">
                                @if ($photo)<img src="{{ $photo }}" alt="" class="size-6 rounded-full object-cover">
                                @else<span class="flex size-6 items-center justify-center rounded-full bg-marque-600 text-[0.6rem] font-bold text-white uppercase" aria-hidden="true">{{ mb_substr($srv->nom, 0, 2) }}</span>@endif
                                {{ ucfirst($srv->nom) }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
            <li>
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-gray-700"><i class="bi bi-box-seam text-qp-600"></i> Entrées <span class="font-normal text-gray-500">({{ $entrees->count() }})</span></span>
                    @if ($peutModifier)<button type="button" x-on:click="$dispatch('ouvrir-distribution')" class="text-xs font-semibold text-qp-700 hover:underline">Modifier</button>@endif
                </div>
                @if ($entrees->isNotEmpty())
                    <p class="mt-0.5 text-gray-600">{{ $entrees->map(fn ($e) => $e->quantite.' '.$e->nature)->join(' · ') }}</p>
                @endif
            </li>
            <li>
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-gray-700"><i class="bi bi-file-earmark-check text-qp-600"></i> Évaluation & décharge</span>
                    @if ($peutModifier)<button type="button" wire:click="ouvrir('evaluation')" class="text-xs font-semibold text-qp-700 hover:underline">{{ $evaluation ? 'Modifier' : 'Remplir' }}</button>@endif
                </div>
                @if ($evaluation)
                    <button type="button" wire:click="ouvrir('decharge')" class="mt-1 flex w-full items-center justify-between gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-left text-emerald-900 hover:bg-emerald-100">
                        <span><i class="bi bi-check-circle-fill"></i> Remplie · salle <x-qp.etoiles :note="$evaluation->note_salle" class="text-sm" /> service <x-qp.etoiles :note="$evaluation->note_service" class="text-sm" /></span>
                        <span class="text-xs font-semibold">Voir / imprimer</span>
                    </button>
                @else
                    <p class="mt-0.5 text-gray-500">À remplir avec le couple à la fin de la soirée.</p>
                @endif
            </li>
            @if ($avis)
                <li>
                    <span class="font-semibold text-gray-700"><i class="bi bi-chat-heart text-qp-600"></i> Avis du couple</span>
                    <p class="mt-0.5 text-gray-600">Salle <x-qp.etoiles :note="$avis->note_salle" class="text-sm" /> · Service <x-qp.etoiles :note="$avis->note_service" class="text-sm" /></p>
                    @if ($avis->reclamation)<p class="mt-1 rounded bg-red-50 px-2 py-1 text-red-800"><i class="bi bi-exclamation-triangle"></i> {{ $avis->reclamation }}</p>@endif
                </li>
            @endif
            <li>
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-gray-700"><i class="bi bi-person-heart text-qp-600"></i> Espace client</span>
                    @if ($peutModifier)<button type="button" wire:click="ouvrir('compte')" class="text-xs font-semibold text-qp-700 hover:underline">Gérer</button>@endif
                </div>
                <p class="mt-0.5 text-gray-600">
                    @if (! $ouvert) Fermé pour ce contrat.
                    @elseif ($comptes->isEmpty()) Aucun numéro valide sur le contrat.
                    @else
                        @foreach ($comptes as $n)
                            <span class="me-3 inline-block whitespace-nowrap">{{ $n['compte']->telephoneLisible() }}@if ($peutModifier) · code <b class="font-mono text-qp-800">{{ $n['compte']->code_acces }}</b>@endif</span>
                        @endforeach
                        <span class="block text-xs text-gray-500">{{ $connectes->isNotEmpty() ? 'Dernière connexion '.$connectes->max(fn ($n) => $n['compte']->derniere_connexion)->format('d/m/Y H:i') : 'Jamais connecté' }}</span>
                    @endif
                </p>
            </li>
        </ul>
    </x-qp.section>
    @endif

    @if ($fenetre)
        {{-- hors de l'en-tête sombre de la fiche : sinon la fenêtre reste sous le reste de la page --}}
        @teleport('body')
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-10" x-data @keydown.escape.window="$wire.fermer()">
            <div class="qp-carte w-full max-w-3xl p-6 text-gray-800" role="dialog" aria-modal="true" aria-labelledby="titre-jour-j">
                @if (session('succes'))
                    <p class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
                @endif

                @if ($fenetre === 'equipe')
                    <h2 id="titre-jour-j" class="text-lg font-bold text-qp-900">Équipe de service</h2>
                    <form wire:submit="enregistrerEquipe" class="mt-4">
                        <div class="max-h-[60vh] space-y-4 overflow-y-auto pe-1">
                            @forelse (\App\Services\JourJ\JourJService::parCategorie($tousServeurs) as $categorie => $groupe)
                                <fieldset wire:key="cat-{{ $categorie }}">
                                    <legend class="mb-1 text-xs font-semibold tracking-wider text-gray-500 uppercase">{{ $categorie }} <span class="font-normal">({{ $groupe->count() }})</span></legend>
                                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-5">
                                        @foreach ($groupe as $s)
                                            @php $photo = \App\Services\Equipe\PersonnelService::urlPhoto($s->photo); @endphp
                                            <label wire:key="srv-{{ $s->id }}" class="relative flex cursor-pointer flex-col items-center gap-1.5 rounded-xl border-2 border-transparent bg-gray-50 px-1.5 pt-3 pb-2 text-center text-sm transition select-none hover:bg-qp-50 has-checked:border-qp-600 has-checked:bg-qp-50 has-focus-visible:ring-2 has-focus-visible:ring-qp-400">
                                                @if ($s->type_acces === 'permanent' && $s->type_employe !== 'personnel')
                                                    {{-- chef d'équipe : affecté d'office à toutes les soirées --}}
                                                    <input type="checkbox" checked disabled title="Chef d'équipe : toujours affecté" class="peer absolute top-2 left-2 size-4 rounded border-gray-300 text-qp-700">
                                                @else
                                                    <input type="checkbox" wire:model="serveurs" value="{{ $s->id }}" class="peer absolute top-2 left-2 size-4 rounded border-gray-300 text-qp-700">
                                                @endif
                                                @if ($photo)
                                                    <img src="{{ $photo }}" alt="" loading="lazy" class="size-14 rounded-full object-cover shadow ring-2 ring-white grayscale-[35%] transition peer-checked:grayscale-0 peer-checked:ring-qp-600">
                                                @else
                                                    <span class="flex size-14 items-center justify-center rounded-full bg-marque-600 text-lg font-bold text-white uppercase shadow ring-2 ring-white transition peer-checked:ring-qp-600" aria-hidden="true">{{ mb_substr($s->nom, 0, 2) }}</span>
                                                @endif
                                                <span class="line-clamp-2 leading-tight font-medium text-gray-800 capitalize">{{ $s->nom }}</span>
                                                <i class="bi bi-check-circle-fill absolute top-1.5 right-1.5 hidden text-qp-700 peer-checked:block" aria-hidden="true"></i>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @empty
                                <p class="text-sm text-gray-500">Aucun membre du personnel enregistré (page Équipe & accès).</p>
                            @endforelse
                        </div>
                        <div class="mt-5 flex justify-end gap-2"><button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button><button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button></div>
                    </form>

                @elseif ($fenetre === 'entrees')
                    <h2 id="titre-jour-j" class="text-lg font-bold text-qp-900">Entrées <span class="text-sm font-normal text-gray-500">(ce que le couple apporte)</span></h2>
                    <form wire:submit="enregistrerEntrees" class="mt-4 space-y-2">
                        <div class="hidden grid-cols-[6rem_1fr_9rem_2rem] gap-2 text-xs font-semibold text-gray-600 sm:grid"><span>Quantité</span><span>Nature</span><span>Moment</span><span></span></div>
                        @foreach ($lignes as $i => $l)
                            <div wire:key="ligne-{{ $i }}" class="grid grid-cols-[6rem_1fr] gap-2 sm:grid-cols-[6rem_1fr_9rem_2rem]">
                                <input wire:model="lignes.{{ $i }}.quantite" aria-label="Quantité" placeholder="Ex : 40" class="qp-champ">
                                <input wire:model="lignes.{{ $i }}.nature" aria-label="Nature" placeholder="Ex : Gâteaux, jus, bouteilles d'eau…" class="qp-champ">
                                <select wire:model="lignes.{{ $i }}.moment" aria-label="Moment de la soirée" class="qp-champ">
                                    <option value="">Moment…</option>
                                    @foreach ($phases as $ph)<option value="{{ $ph['nom'] }}">{{ $ph['nom'] }}@if ($ph['debut'] !== null) ({{ \App\Services\Salles\PlanningSoiree::heure($ph['debut']) }})@endif</option>@endforeach
                                    @if ($l['moment'] !== '' && ! collect($phases)->contains('nom', $l['moment']))<option value="{{ $l['moment'] }}">{{ $l['moment'] }} (ancien)</option>@endif
                                </select>
                                <button type="button" wire:click="retirerLigne({{ $i }})" class="rounded-lg text-red-600 hover:bg-red-50" aria-label="Retirer la ligne"><i class="bi bi-x-lg"></i></button>
                                @error("lignes.$i.quantite") <p class="qp-erreur col-span-full">{{ $message }}</p> @enderror
                                @error("lignes.$i.nature") <p class="qp-erreur col-span-full">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                        <button type="button" wire:click="ajouterLigne" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-plus-lg"></i> Ajouter une ligne</button>
                        <div class="mt-5 flex justify-end gap-2"><button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button><button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button></div>
                    </form>

                @elseif ($fenetre === 'evaluation')
                    <h2 id="titre-jour-j" class="text-lg font-bold text-qp-900">Évaluation & décharge de fin de soirée</h2>
                    <form wire:submit="enregistrerEvaluation" class="mt-4 space-y-5">
                        @if ($entrees->isNotEmpty())
                            <div>
                                <p class="mb-2 text-sm font-semibold">Bilan des entrées (consommé / retourné au couple)</p>
                                <div class="overflow-x-auto"><table class="w-full text-sm">
                                    <thead><tr class="text-left text-xs text-gray-600"><th class="py-1">Nature</th><th class="py-1">Entrée</th><th class="py-1">Consommée</th><th class="py-1">Retournée</th></tr></thead>
                                    <tbody>
                                        @foreach ($entrees as $e)
                                            <tr wire:key="bilan-{{ $e->id }}">
                                                <td class="py-1 pe-2 font-semibold">{{ $e->nature }}</td><td class="py-1 pe-2">{{ $e->quantite }}</td>
                                                <td class="py-1 pe-2"><input wire:model="bilan.{{ $e->id }}.consommee" aria-label="Consommée : {{ $e->nature }}" class="qp-champ py-1.5"></td>
                                                <td class="py-1"><input wire:model="bilan.{{ $e->id }}.retournee" aria-label="Retournée : {{ $e->nature }}" class="qp-champ py-1.5"></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table></div>
                            </div>
                        @endif
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-qp.visages champ="noteSalle" titre="Note de la salle" />
                            <x-qp.visages champ="noteService" titre="Note du service" />
                            <div>
                                <label for="jj-recep" class="qp-label">Nom du réceptionnaire (qui récupère le reste)</label>
                                <input id="jj-recep" wire:model="receptionnaire" class="qp-champ" placeholder="Prénom et nom">
                                @error('receptionnaire') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <x-qp.relation-maries class="sm:col-span-2" />
                            <div>
                                <label for="jj-photo" class="qp-label">Photo (facultatif)</label>
                                <input id="jj-photo" type="file" wire:model="photo" accept="image/*" capture="environment" class="qp-champ py-1.5 text-sm">
                                <p wire:loading wire:target="photo" class="mt-1 text-xs text-gray-500">Envoi de la photo…</p>
                                @if ($evaluation?->photo_client && ! $photo)<p class="mt-1 text-xs text-gray-500">Une photo est déjà enregistrée ; une nouvelle la remplace.</p>@endif
                                @error('photo') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="jj-remarque" class="qp-label">Remarques</label>
                                <textarea id="jj-remarque" wire:model="remarque" rows="3" class="qp-champ"></textarea>
                                @error('remarque') <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="flex justify-end gap-2"><button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                            <button type="submit" wire:loading.attr="disabled" class="qp-bouton"><i class="bi bi-check-lg"></i> Valider la décharge</button></div>
                    </form>

                @elseif ($fenetre === 'decharge' && $evaluation)
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <h2 id="titre-jour-j" class="text-lg font-bold text-qp-900">Évaluation & Décharge de Responsabilité</h2>
                        <div class="flex gap-2">
                            <a href="{{ route('contrats.decharge', $c) }}" target="_blank" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-printer"></i> Imprimer</a>
                            <button type="button" wire:click="fermer" class="qp-bouton-clair py-1.5 text-sm" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                        </div>
                    </div>
                    @include('partials.decharge', ['contrat' => $c, 'evaluation' => $evaluation, 'entrees' => $entrees,
                        'photoUrl' => $evaluation->photo_client ? route('satisfaction.photo', $evaluation) : null])

                @elseif ($fenetre === 'compte')
                    <h2 id="titre-jour-j" class="text-lg font-bold text-qp-900">Espace client du couple</h2>
                    <div class="mt-4 space-y-4 text-sm">
                        @if (session('succes'))
                            <p class="rounded-lg bg-emerald-50 px-3 py-2 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
                        @endif
                        <p class="text-gray-600">Le couple se connecte sur <b>{{ \App\Services\WhatsApp\AccesEspaceClient::url() }}</b> avec un des numéros du contrat et le <b>code d'accès</b> de ce numéro.</p>
                        @if (! $ouvert)
                            <p class="rounded-lg bg-red-50 px-3 py-2 font-semibold text-red-800"><i class="bi bi-lock-fill"></i> L'espace client est fermé pour ce contrat : il n'apparaît plus dans l'espace du couple.</p>
                        @endif
                        @if ($comptes->isEmpty())
                            <p class="rounded-lg bg-amber-50 px-3 py-2 text-amber-900">Aucun numéro tunisien valide sur le contrat : ajoutez un téléphone pour que le couple puisse se connecter.</p>
                        @else
                            <ul class="divide-y divide-gray-100 rounded-lg border border-gray-200">
                                @foreach ($comptes as $n)
                                    <li wire:key="compte-{{ $n['telephone'] }}" class="flex flex-wrap items-center gap-2 px-3 py-2">
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-gray-900 tabular-nums"><i class="bi bi-phone text-qp-600"></i> {{ $n['compte']->telephoneLisible() }} <span class="text-xs font-normal text-gray-500">({{ $n['champ'] }})</span></p>
                                            <p class="text-xs text-gray-500">
                                                {{ $n['compte']->derniere_connexion ? 'Dernière connexion le '.$n['compte']->derniere_connexion->format('d/m/Y à H:i') : 'Jamais connecté' }}
                                                @if ($n['compte']->estBloque()) · <b class="text-red-700">bloqué 15 min (trop d'essais)</b> @endif
                                            </p>
                                        </div>
                                        <div class="text-end">
                                            <p class="text-[0.65rem] font-semibold tracking-wider text-gray-500 uppercase">Code d'accès</p>
                                            <p class="font-mono text-xl font-bold tracking-widest text-qp-800 select-all">{{ $n['compte']->code_acces }}</p>
                                        </div>
                                        <button type="button" x-data="{ copie: false }" x-on:click="navigator.clipboard.writeText(@js($n['compte']->lienDirect())).then(() => { copie = true; setTimeout(() => copie = false, 2000) })"
                                                class="qp-bouton-clair text-xs" title="Lien qui ouvre l'espace client sans taper le code">
                                            <i class="bi" x-bind:class="copie ? 'bi-check2' : 'bi-link-45deg'"></i> <span x-text="copie ? 'Copié' : 'Lien direct'"></span></button>
                                        <button type="button" wire:click="nouveauCode('{{ $n['telephone'] }}')" wire:confirm="Créer un nouveau code pour ce numéro ? L'ancien ne marchera plus." class="qp-bouton-clair text-xs" title="Nouveau code"><i class="bi bi-arrow-repeat"></i> Nouveau code</button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($acces)
                            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                                @if ($acces['web'])
                                    <p class="font-semibold text-emerald-900">Message prêt pour le {{ $acces['tel'] }} :</p>
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <a href="{{ $acces['web'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 font-semibold text-white hover:bg-emerald-700"><i class="bi bi-whatsapp"></i> Envoyer par WhatsApp Web</a>
                                        <a href="{{ $acces['app'] }}" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-600 px-3 py-1.5 font-semibold text-emerald-700 hover:bg-emerald-100"><i class="bi bi-phone"></i> Application</a>
                                    </div>
                                @else
                                    <p class="text-amber-800">Pas de numéro WhatsApp valide sur le contrat : donnez l'adresse autrement.</p>
                                @endif
                            </div>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click="donnerAcces" class="qp-bouton"><i class="bi bi-whatsapp"></i> Envoyer l'invitation</button>
                            <button type="button" wire:click="activerCompte({{ $ouvert ? 'false' : 'true' }})" @if ($ouvert) wire:confirm="Fermer l'espace client pour ce contrat ? Le couple ne le verra plus." @endif class="qp-bouton-clair {{ $ouvert ? 'text-red-700' : '' }}">
                                <i class="bi {{ $ouvert ? 'bi-lock' : 'bi-unlock' }}"></i> {{ $ouvert ? 'Fermer l\'espace' : 'Rouvrir l\'espace' }}</button>
                            <button type="button" wire:click="fermer" class="qp-bouton-clair ms-auto">Fermer</button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        @endteleport
    @endif
</div>
