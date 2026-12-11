@php
    use App\Models\SavDemande;
    use App\Support\LienReservation;
    $nom = fn ($r) => $r ? ($r->noms_maries ?: trim($r->prenom_client.' '.$r->nom_client) ?: '—') : '—';
    $d = $this->demande;
@endphp
<div>
    <div class="mb-6">
        <h1 class="qp-titre"><i class="bi bi-life-preserver text-qp-600"></i> Service après-vente</h1>
        <p class="text-sm text-gray-500">Les demandes envoyées par les clients depuis leur espace. {{ $nonLues ? $nonLues.' à lire.' : 'Tout est lu.' }}</p>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
        <div>
            <div class="mb-3 inline-flex rounded-xl border border-qp-100 bg-surface p-1 shadow-sm" role="tablist" aria-label="Demandes">
                @foreach (['a_traiter' => 'À traiter', 'toutes' => 'Toutes', 'closes' => 'Résolues / fermées'] as $valeur => $libelle)
                    <button type="button" wire:click="filtrer('{{ $valeur }}')" role="tab" aria-selected="{{ $filtre === $valeur ? 'true' : 'false' }}"
                        class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $filtre === $valeur ? 'bg-marque-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}">{{ $libelle }}</button>
                @endforeach
            </div>
            @if ($demandes->isEmpty())
                <div class="qp-carte py-12 text-center text-gray-500"><i class="bi bi-inbox mb-2 block text-4xl text-gray-300"></i> Aucune demande.</div>
            @else
                <ul class="space-y-2">
                    @foreach ($demandes as $x)
                        @php [$libStatut, $classeStatut] = $x->statut(); @endphp
                        <li wire:key="sav-{{ $x->id }}">
                            <button type="button" wire:click="ouvrir({{ $x->id }})" @class(['qp-carte flex w-full items-start gap-3 border-l-4 p-3 text-start transition hover:border-qp-300',
                                'border-l-amber-500' => ! $x->lu_equipe, 'border-l-gray-200' => $x->lu_equipe, 'ring-2 ring-qp-300' => $ouverte === $x->id])>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-gray-900">{{ $x->sujet }}</p>
                                    <p class="truncate text-xs text-gray-500">{{ $x->libelleCategorie() }} · {{ $nom($x->reservation) }} · {{ $x->updated_at->format('d/m H:i') }}</p>
                                </div>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-bold {{ $classeStatut }}">{{ $libStatut }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-3">{{ $demandes->links() }}</div>
            @endif
        </div>

        <div>
            @if ($d)
                @php $r = $d->reservation; @endphp
                <section class="qp-carte p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-bold text-qp-900">{{ $d->sujet }}</h2>
                            <p class="text-sm text-gray-500">{{ $d->libelleCategorie() }} · ouverte le {{ $d->created_at->format('d/m/Y à H:i') }} · tél. {{ $d->telephone }}</p>
                            @if ($r)
                                <a href="{{ LienReservation::fiche($r->type_service, $r->id) }}" wire:navigate class="text-sm font-semibold text-qp-700 hover:underline">
                                    {{ $nom($r) }} · {{ \App\Support\Format::service($r->type_service) }}{{ $r->salle ? ' '.$r->salle->nom : '' }} · {{ $r->date_reservation->format('d/m/Y') }}
                                </a>
                            @endif
                        </div>
                        <button type="button" wire:click="fermer" class="qp-bouton-icone" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-1.5" role="group" aria-label="Statut">
                        @foreach (SavDemande::STATUTS as $cle => [$libelle, $classes])
                            <button type="button" wire:click="changerStatut('{{ $cle }}')" @class(['rounded-full px-3 py-1 text-xs font-bold transition', $classes.' ring-2 ring-offset-1 ring-qp-400' => $d->statut === $cle, 'bg-gray-50 text-gray-500 hover:bg-gray-100' => $d->statut !== $cle])
                                aria-pressed="{{ $d->statut === $cle ? 'true' : 'false' }}">{{ $libelle }}</button>
                        @endforeach
                    </div>

                    <ol class="mt-5 space-y-3">
                        @foreach ($d->messages as $m)
                            <li wire:key="sav-m-{{ $m->id }}" @class(['max-w-[85%] rounded-2xl px-4 py-2.5', 'ms-auto bg-marque-700 text-white' => $m->auteur === 'equipe', 'bg-qp-50 text-gray-800' => $m->auteur !== 'equipe'])>
                                <p class="text-xs font-semibold opacity-75">{{ $m->auteur === 'equipe' ? ($m->auteur_nom ?: 'Équipe') : 'Client' }} · {{ $m->created_at->format('d/m H:i') }}</p>
                                <p class="whitespace-pre-line">{{ $m->texte }}</p>
                            </li>
                        @endforeach
                    </ol>

                    <form wire:submit="repondre" class="mt-5 space-y-2">
                        <label for="sav-reponse" class="qp-label">Répondre au client</label>
                        <textarea wire:model="reponse" id="sav-reponse" rows="3" maxlength="2000" class="qp-champ"></textarea>
                        @error('reponse') <p class="qp-erreur">{{ $message }}</p> @enderror
                        <div class="flex justify-end"><button type="submit" class="qp-bouton" wire:loading.attr="disabled"><i class="bi bi-send"></i> Envoyer</button></div>
                    </form>
                </section>
            @else
                <div class="qp-carte hidden py-16 text-center text-gray-400 lg:block"><i class="bi bi-hand-index mb-2 block text-4xl"></i> Choisissez une demande.</div>
            @endif
        </div>
    </div>
</div>
