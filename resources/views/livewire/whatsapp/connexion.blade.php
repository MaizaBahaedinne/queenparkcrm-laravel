<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-qp-900"><i class="bi bi-plug text-emerald-600"></i> Connexion WhatsApp</h1>
            <p class="text-sm text-gray-500">L'API WhatsApp de Meta : les messages partent tout seuls, sans clic.</p>
        </div>
        <a href="{{ route('whatsapp') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Messages WhatsApp</a>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[2fr_3fr]">
        <div class="space-y-6">
            <form wire:submit="enregistrer" class="qp-carte space-y-4 p-5" autocomplete="off">
                <h2 class="flex flex-wrap items-center gap-2 font-bold text-qp-900">1. Clé Meta
                    @if ($numero)
                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-800">Connecté</span>
                        <span class="text-sm font-normal text-gray-600">{{ trim(($numero['verified_name'] ?? '').' '.($numero['display_phone_number'] ?? '')) }}</span>
                    @else
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">Pas connecté</span>
                    @endif
                </h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="qp-label" for="w-pid">Phone Number ID</label>
                        <input id="w-pid" wire:model="phoneNumberId" inputmode="numeric" class="qp-champ">
                        @error('phoneNumberId') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="qp-label" for="w-waba">ID du compte WhatsApp (de messagerie)</label>
                        <input id="w-waba" wire:model="wabaId" inputmode="numeric" class="qp-champ">
                        @error('wabaId') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="qp-label" for="w-token">Token d'accès</label>
                    <input id="w-token" type="password" wire:model="token" autocomplete="new-password" class="qp-champ"
                        placeholder="{{ $tokenEnregistre ? 'Déjà enregistré. Laissez vide pour le garder.' : 'Collez le token ici' }}">
                    <p class="mt-1 text-xs text-gray-500">Le token est gardé chiffré sur le serveur, jamais dans la base ni sur GitHub.</p>
                    @error('token') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
            </form>

            @if ($numero)
                <form wire:submit="tester" class="qp-carte p-5">
                    <h2 class="mb-2 font-bold text-qp-900">2. Test</h2>
                    <label class="qp-label" for="w-tel">Votre numéro WhatsApp. Avec un numéro de test Meta, il doit être dans la liste des destinataires chez Meta.</label>
                    <div class="flex gap-2">
                        <input id="w-tel" type="tel" wire:model="telTest" placeholder="22 123 456" class="qp-champ">
                        <button type="submit" wire:loading.attr="disabled" wire:target="tester" class="qp-bouton shrink-0"><i class="bi bi-send"></i> Envoyer un test</button>
                    </div>
                    @error('telTest') <p class="qp-erreur">{{ $message }}</p> @enderror
                </form>
            @endif

            @if ($pret)
                <div class="qp-carte p-5">
                    <h2 class="mb-1 flex items-center gap-2 font-bold text-qp-900">4. Envoi automatique
                        <span class="rounded-full px-2 py-0.5 text-xs {{ $actif ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">{{ $actif ? 'Allumé' : 'Éteint' }}</span></h2>
                    <p class="mb-3 text-sm text-gray-600">À allumer seulement avec le vrai numéro Queen Park et les textes approuvés. Les fêtes 🌙 attendent alors le bouton « Préparer maintenant ».</p>
                    <button type="button" wire:click="basculer" @disabled(! $actif && ! $nbApprouves)
                        @unless ($actif) wire:confirm="Allumer l'envoi automatique ? {{ $enAttente }} message(s) en attente vont partir tout de suite, puis les prochains partiront tout seuls." @endunless
                        class="{{ $actif ? 'qp-bouton-clair text-red-700' : 'qp-bouton' }} disabled:opacity-50">
                        <i class="bi {{ $actif ? 'bi-power' : 'bi-lightning-charge' }}"></i> {{ $actif ? 'Éteindre' : 'Allumer' }}</button>
                    @if (! $actif && ! $nbApprouves)<p class="mt-2 text-xs text-gray-500">Il faut au moins un texte approuvé par Meta.</p>@endif
                </div>
            @endif
        </div>

        @if ($numero)
            <div class="qp-carte p-5">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-bold text-qp-900">3. Textes approuvés par Meta ({{ $nbApprouves }} / {{ $lignes->count() }})</h2>
                    <button type="button" wire:click="soumettre('tous')" wire:loading.attr="disabled" class="qp-bouton py-1.5 text-sm"><i class="bi bi-cloud-upload"></i> Envoyer tous les textes</button>
                </div>
                <p class="mb-3 text-sm text-gray-600">Un texte pas encore approuvé s'envoie à la main. Si vous modifiez un texte, renvoyez-le à Meta.</p>
                <ul class="divide-y divide-gray-100">
                    @foreach ($lignes as $l)
                        <li wire:key="tpl-{{ $l->code }}" class="flex flex-wrap items-center gap-3 py-2.5 text-sm">
                            <span class="min-w-0 flex-1">{{ $l->titre }}
                                @if ($l->raison)<span class="block text-xs text-red-700">{{ $l->raison }}</span>@endif</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $l->etat[1] }}">{{ $l->etat[0] }}</span>
                            @if ($l->aEnvoyer)
                                <button type="button" wire:click="soumettre('{{ $l->code }}')" class="qp-bouton-clair py-1 text-xs">Envoyer à Meta</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @elseif (! $pret)
            <div class="qp-carte p-5 text-sm text-gray-600">
                <p class="mb-2 font-semibold text-gray-800"><i class="bi bi-info-circle"></i> Comment faire</p>
                <p>Chez Meta (developers.facebook.com › votre application › WhatsApp › Configuration de l'API), copiez le « Phone Number ID », l'ID du compte WhatsApp et un token d'accès permanent. Tant que la connexion n'est pas faite, les messages s'envoient d'un clic depuis la page WhatsApp.</p>
            </div>
        @endif
    </div>
</div>
