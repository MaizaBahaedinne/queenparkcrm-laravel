@php
    use App\Models\SavDemande;
    $d = $this->demande;
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('client.accueil') }}" wire:navigate class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Accueil</a>
            <h1 class="mt-1 text-2xl font-bold text-qp-900"><i class="bi bi-life-preserver me-1"></i> Service après-vente</h1>
            <p class="text-sm text-gray-500">Une réclamation, un objet oublié, la caution, vos photos ou une facture : ouvrez une demande, l'équipe vous répond ici.</p>
        </div>
        @unless ($nouvelle)
            <button type="button" wire:click="commencer" class="qp-bouton"><i class="bi bi-plus-lg"></i> Nouvelle demande</button>
        @endunless
    </div>

    @if (session('succes'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
    @endif

    @if ($nouvelle)
        <form wire:submit="envoyer" class="qp-carte space-y-4 p-6">
            <h2 class="font-semibold text-qp-900">Nouvelle demande</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="sav-contrat" class="qp-label">Contrat concerné</label>
                    <select wire:model="idContrat" id="sav-contrat" class="qp-champ">
                        @foreach ($this->choix as $id => $libelle)
                            <option value="{{ $id }}">{{ $libelle }}</option>
                        @endforeach
                    </select>
                    @error('idContrat') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sav-categorie" class="qp-label">Type de demande</label>
                    <select wire:model="categorie" id="sav-categorie" class="qp-champ">
                        <option value="">— Choisir —</option>
                        @foreach (SavDemande::CATEGORIES as $cle => $libelle)
                            <option value="{{ $cle }}">{{ $libelle }}</option>
                        @endforeach
                    </select>
                    @error('categorie') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label for="sav-sujet" class="qp-label">Sujet</label>
                <input wire:model="sujet" id="sav-sujet" maxlength="150" class="qp-champ" placeholder="Ex. : veste oubliée dans la salle">
                @error('sujet') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="sav-message" class="qp-label">Votre message</label>
                <textarea wire:model="message" id="sav-message" rows="5" maxlength="2000" class="qp-champ"></textarea>
                @error('message') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                <button type="submit" class="qp-bouton" wire:loading.attr="disabled"><i class="bi bi-send"></i> Envoyer</button>
            </div>
        </form>
    @elseif ($d)
        @php [$libStatut, $classeStatut] = $d->statut(); @endphp
        <section class="qp-carte p-6">
            <button type="button" wire:click="fermer" class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Toutes mes demandes</button>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <h2 class="text-lg font-bold text-qp-900">{{ $d->sujet }}</h2>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $classeStatut }}">{{ $libStatut }}</span>
            </div>
            <p class="text-sm text-gray-500">{{ $d->libelleCategorie() }} · {{ $this->choix[$d->id_reservation] ?? '' }} · ouverte le {{ $d->created_at->format('d/m/Y à H:i') }}</p>

            <ol class="mt-5 space-y-3">
                @foreach ($d->messages as $m)
                    <li wire:key="sav-m-{{ $m->id }}" @class(['max-w-[85%] rounded-2xl px-4 py-2.5', 'ms-auto bg-marque-700 text-white' => $m->auteur === 'client', 'bg-qp-50 text-gray-800' => $m->auteur !== 'client'])>
                        <p class="text-xs font-semibold opacity-75">{{ $m->auteur === 'client' ? 'Vous' : 'Queen Park'.($m->auteur_nom ? ' · '.$m->auteur_nom : '') }} · {{ $m->created_at->format('d/m H:i') }}</p>
                        <p class="whitespace-pre-line">{{ $m->texte }}</p>
                    </li>
                @endforeach
            </ol>

            @if ($d->statut !== 'fermee')
                <form wire:submit="repondre" class="mt-5 flex items-end gap-2">
                    <div class="flex-1">
                        <label for="sav-reponse" class="sr-only">Votre réponse</label>
                        <textarea wire:model="reponse" id="sav-reponse" rows="2" maxlength="2000" class="qp-champ" placeholder="{{ $d->statut === 'resolue' ? 'Écrire pour rouvrir la demande…' : 'Votre réponse…' }}"></textarea>
                        @error('reponse') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="qp-bouton" wire:loading.attr="disabled" aria-label="Envoyer"><i class="bi bi-send"></i></button>
                </form>
            @else
                <p class="mt-5 text-sm text-gray-500"><i class="bi bi-lock"></i> Demande fermée. Pour autre chose, ouvrez une nouvelle demande.</p>
            @endif
        </section>
    @elseif ($this->demandes->isEmpty())
        <div class="qp-carte p-10 text-center text-gray-500">
            <i class="bi bi-life-preserver mb-2 block text-4xl text-gray-300"></i>
            Aucune demande pour l'instant.
        </div>
    @else
        <ul class="space-y-2">
            @foreach ($this->demandes as $x)
                @php [$libStatut, $classeStatut] = $x->statut(); @endphp
                <li wire:key="sav-{{ $x->id }}">
                    <button type="button" wire:click="ouvrir({{ $x->id }})" class="qp-carte flex w-full items-center gap-3 p-4 text-start transition hover:border-qp-300">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-qp-900">{{ $x->sujet }} @unless ($x->lu_client) <span class="ms-1 rounded-full bg-marque-600 px-2 py-0.5 text-xs text-white">Nouvelle réponse</span> @endunless</p>
                            <p class="truncate text-sm text-gray-500">{{ $x->libelleCategorie() }} · {{ $this->choix[$x->id_reservation] ?? '' }} · {{ $x->updated_at->format('d/m/Y') }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $classeStatut }}">{{ $libStatut }}</span>
                        <i class="bi bi-chevron-right text-gray-400"></i>
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
