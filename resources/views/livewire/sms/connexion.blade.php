@php use App\Services\WhatsApp\Sms; @endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-key text-sky-600"></i> Connexion SMS</h1>
            <p class="text-sm text-gray-500">Le pack SMS « Queen Park » : les mêmes messages que WhatsApp, envoyés par SMS.</p>
        </div>
        <a href="{{ route('sms') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Messages SMS</a>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif
    @if ($reponse)
        <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700"><b>Réponse du fournisseur :</b> {{ $reponse }}</div>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[3fr_2fr]">
        <form wire:submit="enregistrer" class="qp-carte space-y-4 p-5" autocomplete="off">
            <h2 class="flex items-center gap-2 font-bold text-qp-900">1. Fournisseur SMS et code
                <span class="rounded-full px-2 py-0.5 text-xs {{ $pret ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">{{ $pret ? 'Enregistré' : 'Pas connecté' }}</span></h2>
            <div class="flex flex-wrap items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm text-red-900">
                <span class="grow">Fournisseur <b>TunisieSMS</b> : un clic remplit l'adresse et les options. Il reste à coller le code (clé API) et à vérifier le nom d'expéditeur.</span>
                <button type="button" wire:click="tunisieSms" class="qp-bouton-clair shrink-0"><i class="bi bi-magic"></i> Remplir pour TunisieSMS</button>
            </div>
            <p class="text-sm text-gray-600">
                Autre fournisseur : dans son espace, cherchez « API » ou « HTTP ». Copiez l'adresse d'envoi ici et remplacez :
                le code par <code>{cle}</code>, le numéro par <code>{to}</code>, l'expéditeur par <code>{from}</code> et le texte par <code>{message}</code>.<br>
                Exemple : <code class="break-all">https://fournisseur.tn/api/send?key={cle}&amp;to={to}&amp;from={from}&amp;text={message}</code>
            </p>
            <div>
                <label class="qp-label" for="s-url">Adresse d'envoi (API)</label>
                <input id="s-url" wire:model="url" class="qp-champ font-mono text-sm" placeholder="https://…{cle}…{to}…{from}…{message}">
                @error('url') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="qp-label" for="s-cle">Code (clé API) du pack SMS</label>
                <input id="s-cle" type="password" wire:model="cle" autocomplete="new-password" class="qp-champ"
                    placeholder="{{ $cleEnregistree ? 'Déjà enregistré. Laissez vide pour le garder.' : 'Collez ici le code donné par le fournisseur' }}">
                <p class="mt-1 text-xs text-gray-500">Le code est gardé chiffré sur le serveur, jamais dans la base ni sur GitHub.</p>
                @error('cle') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="qp-label" for="s-exp">Nom d'expéditeur</label>
                    <input id="s-exp" wire:model="expediteur" maxlength="11" class="qp-champ">
                    <p class="mt-1 text-xs text-gray-500">Le nom validé chez le fournisseur, écrit exactement pareil (11 caractères au plus). Chez TunisieSMS : « {{ Sms::EXPEDITEUR }} », p minuscule.</p>
                    @error('expediteur') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="qp-label" for="s-fmt">Format du numéro</label>
                    <select id="s-fmt" wire:model="formatTel" class="qp-champ">
                        @foreach (Sms::FORMATS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="qp-label" for="s-succes">Mot de réussite (facultatif)</label>
                    <input id="s-succes" wire:model="succes" class="qp-champ" placeholder="ex. success">
                    <p class="mt-1 text-xs text-gray-500">Si la réponse du fournisseur doit contenir ce mot.</p>
                </div>
            </div>
            <details class="rounded-lg border border-gray-200 p-3" @if ($methode !== 'GET' || $entete !== '') open @endif>
                <summary class="cursor-pointer text-sm font-semibold text-gray-700">Options avancées (si le fournisseur demande POST ou un en-tête)</summary>
                <div class="mt-3 grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="qp-label" for="s-meth">Méthode</label>
                        <select id="s-meth" wire:model.live="methode" class="qp-champ">
                            @foreach (Sms::METHODES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="qp-label" for="s-ent">En-têtes (un par ligne)</label>
                        <textarea id="s-ent" wire:model="entete" rows="2" class="qp-champ font-mono text-sm" placeholder="Authorization: Bearer {cle}"></textarea>
                    </div>
                    <div class="md:col-span-3">
                        <label class="qp-label" for="s-corps">Corps de la demande (POST)</label>
                        <textarea id="s-corps" wire:model="corps" rows="3" class="qp-champ font-mono text-sm"
                            placeholder='POST formulaire : une ligne par champ, ex. to={to}&#10;POST JSON : {"to": "{to}", "from": "{from}", "text": "{message}"}'></textarea>
                        @error('corps') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </div>
            </details>
            <label class="flex items-start gap-2 text-sm"><input type="checkbox" wire:model="sansEmoji" class="mt-0.5 size-4 rounded border-gray-300 text-qp-700">
                Enlever les émojis des SMS (un émoji fait passer un SMS de 160 à 70 caractères : ça coûte plus)</label>
            <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
        </form>

        <div class="space-y-6">
            @if ($pret)
                <form wire:submit="tester" class="qp-carte p-5">
                    <h2 class="mb-2 font-bold text-qp-900">2. Test</h2>
                    <label class="qp-label" for="s-tel">Votre numéro : un SMS de test part du pack (1 SMS).</label>
                    <div class="flex gap-2">
                        <input id="s-tel" type="tel" wire:model="telTest" placeholder="22 123 456" class="qp-champ">
                        <button type="submit" wire:loading.attr="disabled" wire:target="tester" class="qp-bouton shrink-0"><i class="bi bi-send"></i> Envoyer un test</button>
                    </div>
                    @error('telTest') <p class="qp-erreur">{{ $message }}</p> @enderror
                </form>

                <form wire:submit="enregistrerDestinataires" class="qp-carte p-5">
                    <h2 class="mb-1 font-bold text-qp-900">3. Qui reçoit aussi un SMS ?</h2>
                    <p class="mb-3 text-sm text-gray-600">Chaque message WhatsApp de ces personnes part aussi en SMS (mêmes textes).</p>
                    <div class="space-y-2">
                        @foreach (Sms::CATEGORIES as $cat => $libelle)
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="categories.{{ $cat }}" class="size-4 rounded border-gray-300 text-qp-700"> {{ $libelle }}</label>
                        @endforeach
                    </div>
                    <button type="submit" class="qp-bouton-clair mt-4"><i class="bi bi-check-lg"></i> Enregistrer</button>
                </form>

                <div class="qp-carte p-5">
                    <h2 class="mb-1 flex items-center gap-2 font-bold text-qp-900">4. Messages téléphone
                        <span class="rounded-full px-2 py-0.5 text-xs {{ $actif ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">{{ $actif ? 'Allumés' : 'Éteints' }}</span></h2>
                    <p class="mb-3 text-sm text-gray-600">Allumez après un test réussi. Seuls les nouveaux messages partent en SMS (pas les anciens).</p>
                    <button type="button" wire:click="basculer" class="{{ $actif ? 'qp-bouton-clair text-red-700' : 'qp-bouton' }}">
                        <i class="bi {{ $actif ? 'bi-power' : 'bi-lightning-charge' }}"></i> {{ $actif ? 'Éteindre' : 'Allumer les SMS' }}</button>
                </div>
            @else
                <div class="qp-carte p-5 text-sm text-gray-600"><i class="bi bi-info-circle"></i> Enregistrez l'adresse et le code : le test, les destinataires et l'allumage apparaîtront ici.</div>
            @endif
        </div>
    </div>
</div>
