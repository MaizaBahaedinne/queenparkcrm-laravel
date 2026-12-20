<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-messenger text-[#1877F2]"></i> Facebook & Instagram</h1>
            <p class="text-sm text-gray-500">
                Assistant IA :
                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $actif ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">{{ $actif ? 'allumé, il répond seul' : 'éteint' }}</span>
            </p>
        </div>
        <div class="flex gap-2">
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm">
                @foreach (['messages' => 'Messages', 'commentaires' => 'Commentaires'] as $cle => $libelle)
                    <button type="button" wire:click="$set('vue', '{{ $cle }}')" class="rounded-md px-3 py-1.5 font-medium {{ $vue === $cle ? 'bg-qp-700 text-white' : 'text-gray-600 hover:bg-gray-50' }}">{{ $libelle }}</button>
                @endforeach
            </div>
            @can('connexions')
                <a href="{{ route('meta.connexion') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-gear"></i> Connexion</a>
            @endcan
        </div>
    </div>

    @if ($vue === 'commentaires')
        <div class="qp-carte divide-y divide-gray-100">
            @forelse ($commentaires as $e)
                @php($d = $e->donnees)
                <div class="p-4 text-sm" wire:key="com-{{ $e->id }}">
                    <div class="mb-1 flex flex-wrap items-center gap-2">
                        <i class="bi {{ $e->canal === 'instagram' ? 'bi-instagram text-pink-600' : 'bi-facebook text-[#1877F2]' }}"></i>
                        <span class="font-semibold text-qp-900">{{ $d['auteur'] ?? '' ?: 'Inconnu' }}</span>
                        <span class="text-xs text-gray-400">{{ $e->created_at?->format($e->created_at->isCurrentYear() ? 'd/m H:i' : 'd/m/Y H:i') }}</span>
                        @if ($e->statut === 'importe')
                            @php($repondu = ! empty($d['reponse']['public']))
                            <span class="rounded-full px-2 py-0.5 text-xs {{ $repondu ? 'bg-gray-100 text-gray-600' : 'bg-amber-100 text-amber-800' }}">{{ $repondu ? 'Ancien · répondu' : 'Ancien · sans réponse' }}</span>
                        @else
                            <span class="rounded-full px-2 py-0.5 text-xs {{ match ($e->statut) { 'traite' => 'bg-emerald-100 text-emerald-800', 'equipe' => 'bg-amber-100 text-amber-800', 'erreur' => 'bg-red-100 text-red-800', default => 'bg-gray-100 text-gray-600' } }}">
                                {{ ['traite' => 'Répondu', 'equipe' => 'Pour l\'équipe', 'erreur' => 'Erreur', 'ignore' => 'Ignoré', 'a_traiter' => 'En attente'][$e->statut] ?? $e->statut }}</span>
                        @endif
                        @if (! empty($d['lien']))<a href="{{ $d['lien'] }}" target="_blank" rel="noopener" class="ms-auto text-xs text-qp-700 hover:underline"><i class="bi bi-box-arrow-up-right"></i> Voir la publication</a>@endif
                    </div>
                    <p class="text-gray-800">« {{ $d['texte'] ?? '' }} »</p>
                    @if (! empty($d['reponse']['public']))<p class="mt-1 text-gray-600"><i class="bi bi-reply text-gray-400"></i> Public : {{ $d['reponse']['public'] }}</p>@endif
                    @if (! empty($d['reponse']['prive']))<p class="mt-1 text-gray-600"><i class="bi bi-envelope text-gray-400"></i> Privé : {{ $d['reponse']['prive'] }}</p>@endif
                    @if ($e->erreur)<p class="mt-1 text-xs text-red-700">{{ $e->erreur }}</p>@endif
                </div>
            @empty
                <p class="p-6 text-center text-sm text-gray-500">Aucun commentaire reçu pour l'instant.</p>
            @endforelse
        </div>
    @else
        <div class="grid items-start gap-6 lg:grid-cols-[22rem_1fr]">
            <div class="qp-carte max-h-[75vh] divide-y divide-gray-100 overflow-y-auto">
                @forelse ($conversations as $c)
                    @php($dernier = $c->messages->first())
                    <button type="button" wire:click="choisir({{ $c->id }})" wire:key="conv-{{ $c->id }}"
                        class="block w-full p-3 text-start hover:bg-qp-50 {{ $conversation === $c->id ? 'bg-qp-50' : '' }}">
                        <div class="flex items-center gap-2">
                            <i class="bi {{ $c->canal === 'instagram' ? 'bi-instagram text-pink-600' : 'bi-messenger text-[#1877F2]' }}"></i>
                            <span class="truncate font-semibold text-qp-900">{{ $c->nom ?: 'Client' }}</span>
                            @if (! $c->iaPeutRepondre())<span class="ms-auto shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] text-amber-800">Équipe</span>@endif
                            @if ($c->iaPeutRepondre() && $c->raison_equipe && ! $c->id_prospect)<span class="ms-auto shrink-0 rounded-full bg-sky-100 px-2 py-0.5 text-[11px] text-sky-800">À relancer</span>@endif
                            @if ($c->id_prospect)<span class="{{ $c->iaPeutRepondre() ? 'ms-auto' : '' }} shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] text-emerald-800">Prospect</span>@endif
                        </div>
                        @if ($dernier)
                            <p class="mt-0.5 truncate text-xs text-gray-500">{{ ['ia' => 'IA : ', 'equipe' => 'Équipe : '][$dernier->auteur] ?? '' }}{{ $dernier->texte }}</p>
                        @endif
                        <p class="text-[11px] text-gray-400">{{ $c->derniere_activite?->diffForHumans() }}</p>
                    </button>
                @empty
                    <p class="p-6 text-center text-sm text-gray-500">Aucune conversation pour l'instant.</p>
                @endforelse
            </div>

            <div class="qp-carte p-5">
                @if ($this->courante)
                    @php($conv = $this->courante)
                    <div class="mb-4 flex flex-wrap items-center gap-2 border-b border-gray-100 pb-3">
                        <h2 class="font-bold text-qp-900">{{ $conv->nom ?: 'Client' }}</h2>
                        <span class="text-xs text-gray-500">{{ $conv->canal === 'instagram' ? 'Instagram' : 'Messenger' }}</span>
                        @if ($conv->prospect)
                            <a href="{{ route('crm.prospects.fiche', $conv->prospect) }}" wire:navigate class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 hover:underline"><i class="bi bi-person-check"></i> Prospect {{ $conv->prospect->nom }}</a>
                        @endif
                        <div class="ms-auto">
                            @if ($conv->iaPeutRepondre())
                                <button type="button" wire:click="reprendre" class="qp-bouton-clair text-sm"><i class="bi bi-person-raised-hand"></i> Reprendre la main</button>
                            @else
                                <button type="button" wire:click="rendreALIa" class="qp-bouton-clair text-sm"><i class="bi bi-robot"></i> Rendre à l'IA</button>
                            @endif
                        </div>
                    </div>
                    @if ($conv->iaPeutRepondre() && $conv->raison_equipe)
                        <p class="mb-3 rounded-lg bg-sky-50 px-3 py-2 text-xs text-sky-800"><i class="bi bi-telephone-outbound"></i> {{ $conv->raison_equipe }}</p>
                    @endif
                    @if (! $conv->iaPeutRepondre())
                        <p class="mb-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800"><i class="bi bi-info-circle"></i>
                            L'IA ne répond pas{{ $conv->raison_equipe ? ' : '.$conv->raison_equipe : '' }}{{ $conv->ia_active && $conv->pause_jusqu_a ? ' (l\'équipe a répondu, reprise de l\'IA '.$conv->pause_jusqu_a->diffForHumans().')' : '' }}</p>
                    @endif
                    <div class="max-h-[55vh] space-y-2 overflow-y-auto">
                        @foreach ($conv->messages as $m)
                            <div wire:key="msg-{{ $m->id }}" class="flex {{ $m->auteur === 'client' ? 'justify-start' : 'justify-end' }}">
                                <div class="max-w-[80%] rounded-2xl px-3 py-2 text-sm {{ match ($m->auteur) { 'client' => 'bg-gray-100 text-gray-900', 'ia' => 'bg-qp-700 text-white', default => 'bg-amber-100 text-amber-950' } }}">
                                    <p class="whitespace-pre-line" dir="auto">{{ $m->texte }}</p>
                                    <p class="mt-1 text-[10px] opacity-70">{{ ['client' => 'Client', 'ia' => 'IA', 'equipe' => 'Équipe'][$m->auteur] ?? '' }} · {{ $m->created_at?->format($m->created_at->isCurrentYear() ? 'd/m H:i' : 'd/m/Y H:i') }}@if ($m->statut === 'erreur') · non envoyé : {{ $m->erreur }}@endif</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <form wire:submit="envoyer" class="mt-4 flex gap-2">
                        <textarea wire:model="reponse" rows="2" class="qp-champ" dir="auto" placeholder="Répondre au nom de l'équipe (l'IA se tait {{ \App\Services\Meta\Traitement::PAUSE_EQUIPE }} h)"></textarea>
                        <button type="submit" wire:loading.attr="disabled" wire:target="envoyer" class="qp-bouton shrink-0 self-end"><i class="bi bi-send"></i> Envoyer</button>
                    </form>
                    @error('reponse') <p class="qp-erreur">{{ $message }}</p> @enderror
                @else
                    <p class="py-16 text-center text-sm text-gray-500"><i class="bi bi-chat-dots mb-2 block text-3xl text-gray-300"></i> Choisissez une conversation.</p>
                @endif
            </div>
        </div>
    @endif
</div>
