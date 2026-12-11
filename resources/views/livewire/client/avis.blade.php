@php
    use App\Services\EspaceClient\EspaceClientService;
    $etoiles = fn (int $n) => str_repeat('★', $n).str_repeat('☆', 5 - $n);
@endphp
<div class="space-y-6">
    <div>
        <a href="{{ route('client.accueil') }}" wire:navigate class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Accueil</a>
        <h1 class="mt-1 text-2xl font-bold text-qp-900"><i class="bi bi-star me-1"></i> Mes avis</h1>
        <p class="text-sm text-gray-500">Votre avis sur la salle et le service nous aide à nous améliorer.</p>
    </div>

    @if (session('succes'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
    @endif

    @forelse ($this->fetes as ['contrat' => $c, 'avis' => $a])
        <section wire:key="avis-{{ $c->id }}" class="qp-carte p-6">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="font-semibold text-qp-900">{{ $c->salle?->nom ?? 'Salle' }} · {{ $c->date_reservation->format('d/m/Y') }}</h2>
                    <p class="text-sm text-gray-500">{{ $c->noms_maries ?: trim($c->prenom_client.' '.$c->nom_client) }}</p>
                </div>
                @if ($a && $edite !== $c->id)
                    <button type="button" wire:click="editer({{ $c->id }})" class="qp-bouton-clair"><i class="bi bi-pencil"></i> Modifier</button>
                @endif
            </div>

            @if ($edite === $c->id)
                <form wire:submit="donnerAvis" class="mt-4 space-y-4">
                    <x-qp.visages champ="noteSalle" titre="La salle" arabe="القاعة" />
                    <x-qp.visages champ="noteService" titre="Le service" arabe="الخدمة" />
                    <div>
                        <label for="reclamation-{{ $c->id }}" class="qp-label">Une réclamation ? <span class="font-normal text-gray-500">(facultatif)</span></label>
                        <textarea id="reclamation-{{ $c->id }}" wire:model="reclamation" rows="3" maxlength="{{ EspaceClientService::LONGUEUR_RECLAMATION }}" class="qp-champ w-full"></textarea>
                        @error('reclamation') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    @error('general') <p class="qp-erreur">{{ $message }}</p> @enderror
                    <button type="submit" class="qp-bouton w-full justify-center py-3" wire:loading.attr="disabled"><i class="bi bi-send"></i> Envoyer mon avis</button>
                </form>
            @elseif ($a)
                <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-500">La salle</dt><dd class="text-lg text-amber-500" aria-label="{{ $a->note_salle }} sur 5">{{ $etoiles((int) $a->note_salle) }}</dd></div>
                    <div><dt class="text-gray-500">Le service</dt><dd class="text-lg text-amber-500" aria-label="{{ $a->note_service }} sur 5">{{ $etoiles((int) $a->note_service) }}</dd></div>
                    @if ($a->reclamation)
                        <div class="sm:col-span-2"><dt class="text-gray-500">Réclamation</dt><dd class="whitespace-pre-line">{{ $a->reclamation }}</dd></div>
                    @endif
                </dl>
            @else
                <button type="button" wire:click="editer({{ $c->id }})" class="qp-bouton mt-4"><i class="bi bi-star"></i> Donner mon avis</button>
            @endif
        </section>
    @empty
        <div class="qp-carte p-10 text-center text-gray-500">
            <i class="bi bi-star mb-2 block text-4xl text-gray-300"></i>
            @if ($this->aVenir->isNotEmpty())
                Vous pourrez donner votre avis après votre fête du {{ $this->aVenir->sortBy('date_reservation')->first()->date_reservation->format('d/m/Y') }}.
            @else
                Aucune fête terminée pour l'instant.
            @endif
        </div>
    @endforelse
</div>
