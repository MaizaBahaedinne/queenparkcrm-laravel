@php $statuts = config('queenpark.crm.statuts'); @endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-envelope-fill text-qp-700"></i> E-mails</h1>
            <p class="text-sm text-gray-500">
                @if ($pret)
                    Envoyés depuis <b>{{ $expediteur }}</b>
                @else
                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-bold text-gray-700">Pas connecté</span> la boîte mail d'envoi n'est pas réglée
                @endif
                · {{ $mois }} e-mail{{ $mois > 1 ? 's' : '' }} envoyé{{ $mois > 1 ? 's' : '' }} ce mois
            </p>
        </div>
        @can('connexions')
            <a href="{{ route('emails.connexion') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-envelope-at"></i> Connexion e-mail</a>
        @endcan
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif
    @unless ($pret)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <i class="bi bi-info-circle"></i> Pour envoyer, un administrateur règle d'abord la boîte mail (Administration → Connexion e-mail).
        </div>
    @endunless

    <div class="grid items-start gap-6 xl:grid-cols-[2fr_3fr]">
        {{-- Écrire --}}
        <form wire:submit="envoyer" class="qp-carte space-y-4 p-5" autocomplete="off">
            <h2 class="font-bold text-qp-900"><i class="bi bi-pencil-square"></i> Écrire un e-mail</h2>

            @if ($this->contrat || $this->prospect)
                <div class="flex items-start justify-between gap-3 rounded-lg border border-qp-200 bg-qp-50 px-3 py-2.5 text-sm">
                    @if ($this->contrat)
                        <div><i class="bi bi-file-earmark-text text-qp-700"></i> Client du contrat
                            <a href="{{ route('contrats.fiche', $this->contrat->id) }}" wire:navigate class="font-semibold text-qp-800 hover:underline">{{ $this->contrat->nom_complet }}</a>
                            <span class="text-gray-500">· {{ $this->contrat->date_reservation?->format('d/m/Y') }}</span></div>
                    @else
                        <div><i class="bi bi-person-plus text-qp-700"></i> Prospect
                            <a href="{{ route('crm.prospects.fiche', $this->prospect->id) }}" wire:navigate class="font-semibold text-qp-800 hover:underline">{{ $this->prospect->nomComplet() }}</a>
                            <span class="text-gray-500">· noté dans ses échanges</span></div>
                    @endif
                    <button type="button" wire:click="retirer" class="shrink-0 text-gray-500 hover:text-red-600" title="Écrire à une autre adresse"><i class="bi bi-x-lg"></i></button>
                </div>
            @else
                <div class="relative">
                    <label for="m-cherche" class="qp-label">Chercher un client ou un prospect</label>
                    <input id="m-cherche" wire:model.live.debounce.300ms="recherche" type="search" class="qp-champ" placeholder="Nom, téléphone ou e-mail…">
                    @php $r = $this->resultats; @endphp
                    @if (mb_strlen(trim($recherche)) >= 2)
                        <div class="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-lg border border-gray-200 bg-surface text-sm shadow-lg">
                            @foreach ($r['contrats'] as $c)
                                <button type="button" wire:click="choisirContrat({{ $c->id }})" class="block w-full px-3 py-2 text-left hover:bg-qp-50">
                                    <i class="bi bi-file-earmark-text text-qp-700"></i> <b>{{ $c->nom_complet }}</b> <span class="text-gray-500">· contrat du {{ $c->date_reservation?->format('d/m/Y') }}</span><br>
                                    <span class="text-xs text-gray-500">{{ $c->email }}</span>
                                </button>
                            @endforeach
                            @foreach ($r['prospects'] as $p)
                                <button type="button" wire:click="choisirProspect({{ $p->id }})" class="block w-full px-3 py-2 text-left hover:bg-qp-50">
                                    <i class="bi bi-person-plus text-qp-700"></i> <b>{{ $p->nomComplet() }}</b> <span class="text-gray-500">· prospect {{ mb_strtolower($statuts[$p->statut]['label'] ?? '') }}</span><br>
                                    <span class="text-xs text-gray-500">{{ $p->email }}</span>
                                </button>
                            @endforeach
                            @if ($r['contrats']->isEmpty() && $r['prospects']->isEmpty())
                                <p class="px-3 py-2 text-gray-500">Aucun client ni prospect avec une adresse e-mail. Tapez l'adresse ci-dessous.</p>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="m-a" class="qp-label">À (adresse e-mail) <span class="text-red-600">*</span></label>
                    <input id="m-a" wire:model="destinataire" type="email" maxlength="150" class="qp-champ" placeholder="nom@exemple.com" required>
                    @error('destinataire') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="m-nom" class="qp-label">Nom</label>
                    <input id="m-nom" wire:model="nom" maxlength="150" class="qp-champ">
                </div>
            </div>
            @if ($modelesEmail->isNotEmpty())
                <div>
                    <label for="m-modele" class="qp-label">Partir d'un modèle</label>
                    <select id="m-modele" wire:model.live="modeleEmail" class="qp-champ">
                        <option value="">Aucun : message libre</option>
                        @foreach ($modelesEmail as $m)<option value="{{ $m->id }}">{{ $m->titre }}</option>@endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Rempli avec le client choisi ; le texte reste modifiable.
                        @can('messages-modeles')<a href="{{ route('modeles', ['onglet' => 'email']) }}" wire:navigate class="font-semibold text-qp-700 hover:underline">Gérer les modèles</a>@endcan</p>
                </div>
            @endif
            <div>
                <label for="m-sujet" class="qp-label">Sujet <span class="text-red-600">*</span></label>
                <input id="m-sujet" wire:model="sujet" maxlength="200" class="qp-champ" placeholder="Ex. Votre devis Queen Park" required>
                @error('sujet') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="m-texte" class="qp-label">Message <span class="text-red-600">*</span></label>
                <textarea id="m-texte" wire:model="message" rows="10" class="qp-champ" placeholder="Bonjour,&#10;&#10;…" required></textarea>
                <p class="mt-1 text-xs text-gray-500">La signature réglée dans « Connexion e-mail » est ajoutée en bas.</p>
                @error('message') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="envoyer" @disabled(! $pret)>
                <i class="bi bi-send" wire:loading.remove wire:target="envoyer"></i><i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="envoyer"></i> Envoyer</button>
        </form>

        {{-- Historique --}}
        <section class="qp-carte p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-bold text-qp-900"><i class="bi bi-clock-history"></i> Historique</h2>
                <input wire:model.live.debounce.300ms="filtre" type="search" class="qp-champ max-w-xs" placeholder="Chercher (adresse, nom, sujet)…" aria-label="Chercher dans l'historique">
            </div>
            <div class="divide-y divide-gray-100">
                @forelse ($historique as $m)
                    <details class="group py-3" wire:key="email-{{ $m->id }}">
                        <summary class="flex cursor-pointer list-none flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                            @if ($m->statut === 'envoye')
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">Envoyé</span>
                            @else
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Pas parti</span>
                            @endif
                            <span class="font-semibold text-gray-900">{{ $m->sujet }}</span>
                            <span class="text-gray-600">→ {{ $m->nom ? $m->nom.' ·' : '' }} {{ $m->destinataire }}</span>
                            <span class="ms-auto text-xs text-gray-500">{{ \Illuminate\Support\Carbon::parse($m->created_at)->format('d/m/Y H:i') }} · {{ $m->envoye_par }}</span>
                        </summary>
                        <div class="mt-2 rounded-lg bg-gray-50 p-3 text-sm">
                            @if ($m->erreur)<p class="mb-2 font-medium text-red-700"><i class="bi bi-exclamation-triangle"></i> {{ $m->erreur }}</p>@endif
                            <p class="whitespace-pre-line text-gray-700">{{ $m->message }}</p>
                            <p class="mt-2 flex gap-3 text-xs">
                                @if ($m->id_reservation)<a href="{{ route('contrats.fiche', $m->id_reservation) }}" wire:navigate class="font-semibold text-qp-700 hover:underline">Voir le contrat</a>@endif
                                @if ($m->id_prospect)<a href="{{ route('crm.prospects.fiche', $m->id_prospect) }}" wire:navigate class="font-semibold text-qp-700 hover:underline">Voir le prospect</a>@endif
                            </p>
                        </div>
                    </details>
                @empty
                    <p class="py-6 text-center text-sm text-gray-500">Aucun e-mail pour l'instant.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $historique->links() }}</div>
        </section>
    </div>
</div>
