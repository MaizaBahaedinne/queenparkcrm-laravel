<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-facebook text-[#1877F2]"></i> Connexion Facebook & Instagram</h1>
            <p class="text-sm text-gray-500">L'IA répond aux messages et aux commentaires de la page et du compte Instagram, et enregistre les demandes dans le CRM.</p>
        </div>
        <a href="{{ route('meta.conversations') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Conversations</a>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-2">
        <div class="space-y-6">
            <form wire:submit="enregistrer" class="qp-carte space-y-4 p-5" autocomplete="off">
                <h2 class="flex flex-wrap items-center gap-2 font-bold text-qp-900">1. Page et clés
                    @if ($page)
                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-800">Connecté</span>
                        <span class="text-sm font-normal text-gray-600">{{ $page['name'] ?? '' }}@if (! empty($page['instagram_business_account']['username'])) · Instagram {{ '@'.$page['instagram_business_account']['username'] }}@endif</span>
                    @else
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">Pas connecté</span>
                    @endif
                </h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="qp-label" for="m-page">ID de la page Facebook</label>
                        <input id="m-page" wire:model="pageId" inputmode="numeric" class="qp-champ">
                        @error('pageId') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="qp-label" for="m-ig">ID du compte Instagram professionnel</label>
                        <input id="m-ig" wire:model="instagramId" inputmode="numeric" class="qp-champ" placeholder="Facultatif">
                        @error('instagramId') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </div>
                @foreach ([['pageToken', 'page_token', 'Jeton d\'accès de la page (Page Access Token)'], ['appSecret', 'app_secret', 'Clé secrète de l\'application Meta (App Secret)'], ['cleIa', 'cle_ia', 'Clé API Claude (Anthropic)']] as [$champ, $cle, $libelle])
                    <div>
                        <label class="qp-label" for="m-{{ $champ }}">{{ $libelle }}</label>
                        <input id="m-{{ $champ }}" type="password" wire:model="{{ $champ }}" autocomplete="new-password" class="qp-champ"
                            placeholder="{{ $c[$cle] !== '' ? 'Déjà enregistré. Laissez vide pour garder.' : 'Collez-la ici' }}">
                        @error($champ) <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <p class="text-xs text-gray-500">Les clés sont gardées chiffrées sur le serveur, jamais dans la base ni sur GitHub.</p>
                <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
            </form>

            <div class="qp-carte p-5">
                <h2 class="mb-1 flex items-center gap-2 font-bold text-qp-900">3. Assistant
                    <span class="rounded-full px-2 py-0.5 text-xs {{ $c['actif'] ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">{{ $c['actif'] ? 'Allumé' : 'Éteint' }}</span></h2>
                <p class="mb-3 text-sm text-gray-600">Allumé, l'IA répond seule. Éteint, les messages sont gardés dans « Conversations » sans réponse automatique. Quand quelqu'un de l'équipe répond depuis Meta Business Suite, l'IA se tait {{ \App\Services\Meta\Traitement::PAUSE_EQUIPE }} heures dans cette conversation.</p>
                <button type="button" wire:click="basculer" @disabled(! $pret)
                    @unless ($c['actif']) wire:confirm="Allumer l'assistant ? L'IA va répondre seule aux messages et aux commentaires Facebook et Instagram." @endunless
                    class="{{ $c['actif'] ? 'qp-bouton-clair text-red-700' : 'qp-bouton' }} disabled:opacity-50">
                    <i class="bi {{ $c['actif'] ? 'bi-power' : 'bi-robot' }}"></i> {{ $c['actif'] ? 'Éteindre' : 'Allumer' }}</button>
                @unless ($pret) <p class="mt-2 text-xs text-gray-500">Renseignez d'abord la page, le jeton, la clé secrète et la clé Claude.</p> @endunless
            </div>

            <form wire:submit="importer" class="qp-carte p-5">
                <h2 class="mb-1 font-bold text-qp-900">4. Anciens messages et commentaires</h2>
                <p class="mb-3 text-sm text-gray-600">Copie dans « Conversations » les messages Messenger et Instagram déjà reçus (les 20 derniers de chaque conversation, limite de Meta) et les commentaires des publications de la période, avec la réponse de la page s'il y en a une. Aucune réponse n'est envoyée. L'IA les relit ensuite : les personnes qui ont demandé une fête à venir et laissé leur numéro deviennent des prospects à rappeler.</p>
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="qp-label" for="m-periode">Depuis</label>
                        <select id="m-periode" wire:model="periode" class="qp-champ">
                            @foreach ([1 => '1 mois', 3 => '3 mois', 6 => '6 mois', 12 => '1 an', 0 => 'Tout'] as $mois => $libelle)
                                <option value="{{ $mois }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" @disabled(! \App\Services\Meta\Graph::pret($c)) class="qp-bouton disabled:opacity-50" wire:loading.attr="disabled" wire:target="importer">
                        <span wire:loading.remove wire:target="importer"><i class="bi bi-cloud-download"></i> Importer</span>
                        <span wire:loading wire:target="importer"><i class="bi bi-arrow-repeat animate-spin"></i> Import en cours…</span>
                    </button>
                </div>
                @error('periode') <p class="qp-erreur">{{ $message }}</p> @enderror
            </form>
        </div>

        <div class="qp-carte space-y-3 p-5 text-sm">
            <h2 class="font-bold text-qp-900">2. Webhook à coller chez Meta</h2>
            <p class="text-gray-600">Meta Developers → votre application → Webhooks : abonnez l'objet <b>Page</b> (champs <code>messages</code>, <code>message_echoes</code>, <code>feed</code>) et l'objet <b>Instagram</b> (champs <code>messages</code>, <code>comments</code>).</p>
            <div>
                <p class="qp-label">URL de rappel</p>
                <div class="flex gap-2"><input readonly value="{{ $urlWebhook }}" class="qp-champ font-mono text-xs" onclick="this.select()"></div>
            </div>
            <div>
                <p class="qp-label">Jeton de vérification</p>
                <input readonly value="{{ $c['verify_token'] }}" class="qp-champ font-mono text-xs" onclick="this.select()">
            </div>
            <p class="text-xs text-gray-500">Permissions demandées à Meta : pages_messaging, pages_manage_metadata, pages_read_engagement, pages_manage_engagement, instagram_basic, instagram_manage_messages, instagram_manage_comments.</p>
        </div>
    </div>
</div>
