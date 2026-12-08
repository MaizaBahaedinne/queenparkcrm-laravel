@php
    use App\Support\Format;
    $p = $prospect;
    $statuts = config('queenpark.crm.statuts');
    $typesEchange = config('queenpark.crm.echanges');
    $s = $p->infosStatut();
    $etapes = array_keys($statuts);
    $rang = array_search($p->statut, $etapes, true);
@endphp
<div>
    <a href="{{ route('crm.prospects') }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Prospects</a>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="qp-titre">{{ $p->nomComplet() }}</h1>
            <p class="text-sm text-gray-500">Ajouté le {{ $p->created_at?->format('d/m/Y') }}@if ($p->cree_par) par {{ $p->cree_par }}@endif</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <span class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-semibold {{ $s['classes'] }}"><i class="bi {{ $s['icone'] }}"></i> {{ $s['label'] }}</span>
            <button type="button" wire:click="modifier" class="qp-bouton-clair"><i class="bi bi-pencil"></i> Modifier</button>
        </div>
    </div>

    @if (session('succes'))
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    {{-- Parcours : un clic change le statut --}}
    <div class="qp-carte mt-5 p-4">
        <p class="mb-3 text-xs font-semibold tracking-wide text-gray-500 uppercase">Parcours</p>
        <div class="flex flex-wrap gap-2">
            @foreach ($statuts as $cle => $st)
                @php $fait = $cle !== 'perdu' && $p->statut !== 'perdu' && $rang !== false && array_search($cle, $etapes, true) <= $rang; @endphp
                <button type="button" wire:click="statut('{{ $cle }}')" @disabled($p->statut === $cle) @class([
                    'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-semibold transition',
                    $st['classes'].' border-transparent ring-2 ring-offset-1 ring-marque-600' => $p->statut === $cle,
                    $st['classes'].' border-transparent opacity-80 hover:opacity-100' => $p->statut !== $cle && $fait,
                    'border-gray-200 bg-surface text-gray-500 hover:bg-gray-50' => $p->statut !== $cle && ! $fait,
                ])>
                    <i class="bi {{ $st['icone'] }}"></i> {{ $st['label'] }}
                </button>
            @endforeach
        </div>
        @if ($p->statut === 'perdu' && $p->motif_perte)
            <p class="mt-3 text-sm text-gray-600">Raison : <b>{{ $p->motif_perte }}</b></p>
        @endif
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-3">
        <div class="space-y-5">
            {{-- Informations --}}
            <section class="qp-carte p-5">
                <h2 class="mb-3 font-semibold text-qp-900"><i class="bi bi-person-vcard"></i> Contact & projet</h2>
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                    <dt class="text-gray-500">Téléphone</dt>
                    <dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $p->telephone) }}" class="font-semibold text-qp-800 hover:underline">{{ $p->telephone }}</a>@if ($p->telephone2)<br><a href="tel:{{ preg_replace('/[^\d+]/', '', $p->telephone2) }}" class="text-qp-800 hover:underline">{{ $p->telephone2 }}</a>@endif</dd>
                    @if ($p->email)
                        <dt class="text-gray-500">E-mail</dt>
                        <dd class="break-all">{{ $p->email }}
                            @can('email')<a href="{{ route('emails', ['prospect' => $p->id]) }}" wire:navigate class="ms-1 whitespace-nowrap font-semibold text-qp-700 hover:underline"><i class="bi bi-envelope"></i> Écrire</a>@endcan</dd>
                    @endif
                    <dt class="text-gray-500">Source</dt><dd>{{ $p->source ?: '—' }}</dd>
                    <dt class="text-gray-500">Wilaya</dt><dd>{{ $p->wilaya ?: '—' }}</dd>
                    <dt class="text-gray-500">Événement</dt><dd>{{ $p->type_evenement ?: '—' }}</dd>
                    <dt class="text-gray-500">Date souhaitée</dt><dd>{{ $p->date_souhaitee ? ucfirst(Format::date($p->date_souhaitee)) : '—' }}</dd>
                    <dt class="text-gray-500">Salle</dt><dd>{{ $p->salle?->nom ?: '—' }}</dd>
                    <dt class="text-gray-500">Invités</dt><dd>{{ $p->nombre_invites ?: '—' }}</dd>
                    <dt class="text-gray-500">Budget</dt><dd>{{ $p->budget ? Format::montant($p->budget) : '—' }}</dd>
                    <dt class="text-gray-500">Relance</dt>
                    <dd>@if ($p->date_relance && $p->estOuvert())<span @class(['font-semibold', 'text-red-600' => $p->date_relance->lte(today())])><i class="bi bi-alarm"></i> {{ $p->date_relance->format('d/m/Y') }}</span>@else — @endif</dd>
                </dl>
                @if ($p->notes)
                    <p class="mt-3 whitespace-pre-line rounded-lg bg-gray-50 p-3 text-sm text-gray-700">{{ $p->notes }}</p>
                @endif
            </section>

            {{-- Pré-réservation (devis) --}}
            <section class="qp-carte p-5">
                <h2 class="mb-3 font-semibold text-qp-900"><i class="bi bi-file-earmark-text"></i> Pré-réservation (devis)</h2>
                @if ($reservation)
                    <a href="{{ route('contrats.fiche', $reservation) }}" wire:navigate class="block rounded-lg border border-qp-100 p-3 hover:bg-qp-50">
                        <p class="font-semibold text-qp-800">Salle N° {{ $reservation->numero ?: $reservation->id }} · {{ $reservation->date_reservation?->format('d/m/Y') }}</p>
                        <p class="text-sm text-gray-600">
                            @if ($reservation->estAnnulee()) <span class="text-red-600">Annulée</span>
                            @elseif ($reservation->estPreContrat()) Pré-réservation · limite {{ $reservation->date_limite?->format('d/m/Y') }}
                            @else <span class="font-semibold text-emerald-700">Contrat signé</span> @endif
                            · {{ Format::montant($reservation->prix_total) }}
                        </p>
                    </a>
                @elseif ($p->estOuvert())
                    @if (auth()->user()->can('gerer') && auth()->user()->can('salle'))
                        <a href="{{ $this->lienDevis() }}" wire:navigate class="qp-bouton w-full justify-center"><i class="bi bi-file-earmark-plus"></i> Créer la pré-réservation (devis)</a>
                        <p class="mt-2 text-xs text-gray-500">Le formulaire est rempli avec ce prospect ; il reste à choisir l'horaire, la salle et le prix.</p>
                    @else
                        <p class="text-sm text-gray-500">Pas encore de pré-réservation. (Créer une pré-réservation demande l'accès aux salles.)</p>
                    @endif
                @else
                    <p class="text-sm text-gray-500">Aucune.</p>
                @endif
            </section>
        </div>

        {{-- Échanges --}}
        <section class="qp-carte p-5 xl:col-span-2">
            <h2 class="mb-3 font-semibold text-qp-900"><i class="bi bi-chat-left-dots"></i> Échanges</h2>
            @if ($p->estOuvert())
                <form wire:submit="ajouterEchange" class="mb-5 space-y-3 rounded-xl bg-qp-50/60 p-4">
                    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Type d'échange">
                        @foreach (['appel', 'whatsapp', 'visite', 'note'] as $t)
                            <label @class(['inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1 text-sm font-semibold',
                                'border-marque-800 bg-marque-800 text-white' => $typeEchange === $t, 'border-gray-200 bg-surface text-gray-700' => $typeEchange !== $t])>
                                <input type="radio" wire:model.live="typeEchange" value="{{ $t }}" class="sr-only"><i class="bi {{ $typesEchange[$t]['icone'] }}"></i> {{ $typesEchange[$t]['label'] }}
                            </label>
                        @endforeach
                    </div>
                    <div>
                        <label for="texte-echange" class="sr-only">Compte rendu</label>
                        <textarea id="texte-echange" wire:model="texteEchange" rows="2" maxlength="2000" class="qp-champ" placeholder="Ce qui a été dit, ce qu'il attend…"></textarea>
                        @error('texteEchange') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <label for="relance" class="qp-label">Prochaine relance</label>
                            <input id="relance" type="date" wire:model="relance" min="{{ today()->toDateString() }}" class="qp-champ w-auto">
                            @error('relance') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="qp-bouton" wire:loading.attr="disabled"><i class="bi bi-plus-lg"></i> Noter l'échange</button>
                    </div>
                </form>
            @endif

            <ol class="relative space-y-4 border-l-2 border-qp-100 ps-5">
                @forelse ($echanges as $e)
                    @php $te = $typesEchange[$e->type] ?? $typesEchange['note']; @endphp
                    <li wire:key="e-{{ $e->id }}" class="relative">
                        <span class="absolute -left-[31px] flex size-6 items-center justify-center rounded-full bg-surface text-xs text-qp-700 ring-2 ring-qp-100"><i class="bi {{ $te['icone'] }}"></i></span>
                        <p class="text-xs text-gray-500"><b class="text-gray-700">{{ $te['label'] }}</b> · {{ $e->created_at?->format('d/m/Y H:i') }}@if ($e->par) · {{ $e->par }}@endif</p>
                        <p @class(['mt-0.5 whitespace-pre-line text-sm', 'text-gray-500 italic' => $e->type === 'statut', 'text-gray-800' => $e->type !== 'statut'])>{{ $e->texte }}</p>
                    </li>
                @empty
                    <li class="text-sm text-gray-500">Aucun échange.</li>
                @endforelse
            </ol>
        </section>
    </div>

    {{-- Perdu : raison --}}
    @if ($perteOuverte)
        <div class="fixed inset-0 z-50 flex items-start justify-center bg-marque-950/50 p-4 sm:py-16" x-on:keydown.escape.window="$wire.set('perteOuverte', false)">
            <form wire:submit="confirmerPerte" class="qp-carte w-full max-w-md p-6" role="dialog" aria-modal="true" aria-labelledby="titre-perte">
                <h2 id="titre-perte" class="text-lg font-bold text-qp-900"><i class="bi bi-x-circle"></i> Prospect perdu</h2>
                <label for="motif" class="qp-label mt-4">Pourquoi ?</label>
                <select id="motif" wire:model="motif" class="qp-champ" required>
                    <option value="">— Choisir —</option>
                    @foreach (config('queenpark.crm.motifs_perte') as $m)<option>{{ $m }}</option>@endforeach
                </select>
                @error('motif') <p class="qp-erreur">{{ $message }}</p> @enderror
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="$set('perteOuverte', false)" class="qp-bouton-clair">Annuler</button>
                    <button type="submit" class="qp-bouton">Confirmer</button>
                </div>
            </form>
        </div>
    @endif

    @include('livewire.crm.partials.formulaire', ['titre' => 'Modifier le prospect'])
</div>
