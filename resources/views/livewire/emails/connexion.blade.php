<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-qp-900"><i class="bi bi-envelope-at-fill text-qp-700"></i> Connexion e-mail</h1>
            <p class="text-sm text-gray-500">La boîte mail du domaine qui envoie les e-mails écrits depuis la page « E-mails ».</p>
        </div>
        <a href="{{ route('emails') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> E-mails</a>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[3fr_2fr]">
        <form wire:submit="enregistrer" class="qp-carte space-y-4 p-5" autocomplete="off">
            <h2 class="flex items-center gap-2 font-bold text-qp-900">1. Boîte mail d'envoi
                <span class="rounded-full px-2 py-0.5 text-xs {{ $pret ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">{{ $pret ? 'Enregistrée' : 'Pas connectée' }}</span></h2>
            <div class="flex flex-wrap items-center gap-3 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2.5 text-sm text-sky-900">
                <span class="grow"><b>OVH MX Plan</b> : serveur <code>ssl0.ovh.net</code>, port 465 (SSL). L'identifiant est l'adresse complète de la boîte.</span>
                <button type="button" wire:click="ovh" class="qp-bouton-clair shrink-0"><i class="bi bi-magic"></i> Remplir pour OVH</button>
            </div>
            <div class="grid gap-4 md:grid-cols-[2fr_1fr]">
                <div>
                    <label class="qp-label" for="e-hote">Serveur d'envoi (SMTP)</label>
                    <input id="e-hote" wire:model="hote" class="qp-champ font-mono text-sm" placeholder="ssl0.ovh.net">
                    @error('hote') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="qp-label" for="e-port">Port</label>
                    <select id="e-port" wire:model="port" class="qp-champ">
                        <option value="465">465 (SSL)</option>
                        <option value="587">587 (STARTTLS)</option>
                    </select>
                    @error('port') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="qp-label" for="e-adresse">Adresse de la boîte</label>
                    <input id="e-adresse" wire:model="adresse" type="email" class="qp-champ" placeholder="contact@queenpark.tn">
                    @error('adresse') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="qp-label" for="e-mdp">Mot de passe de la boîte</label>
                    <input id="e-mdp" wire:model="motDePasse" type="password" autocomplete="new-password" class="qp-champ"
                        placeholder="{{ $motDePasseEnregistre ? 'Déjà enregistré. Laissez vide pour le garder.' : 'Mot de passe de la boîte mail' }}">
                    <p class="mt-1 text-xs text-gray-500">Gardé chiffré sur le serveur, jamais dans la base ni sur GitHub.</p>
                    @error('motDePasse') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label class="qp-label" for="e-nom">Nom d'expéditeur</label>
                <input id="e-nom" wire:model="nom" maxlength="60" class="qp-champ" placeholder="Queen Park">
                <p class="mt-1 text-xs text-gray-500">Ce que le client voit dans sa boîte de réception.</p>
                @error('nom') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="qp-label" for="e-sign">Signature (ajoutée en bas de chaque e-mail)</label>
                <textarea id="e-sign" wire:model="signature" rows="3" maxlength="500" class="qp-champ" placeholder="L'équipe Queen Park&#10;Tél. …"></textarea>
                @error('signature') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
        </form>

        @if ($pret)
            <form wire:submit="tester" class="qp-carte p-5">
                <h2 class="mb-2 font-bold text-qp-900">2. Test</h2>
                <label class="qp-label" for="e-test">Votre adresse : un e-mail de test y est envoyé.</label>
                <div class="flex gap-2">
                    <input id="e-test" type="email" wire:model="adresseTest" placeholder="vous@exemple.com" class="qp-champ">
                    <button type="submit" wire:loading.attr="disabled" wire:target="tester" class="qp-bouton shrink-0"><i class="bi bi-send"></i> Envoyer un test</button>
                </div>
                @error('adresseTest') <p class="qp-erreur">{{ $message }}</p> @enderror
            </form>
        @else
            <div class="qp-carte p-5 text-sm text-gray-600"><i class="bi bi-info-circle"></i> Enregistrez l'adresse et le mot de passe : le test apparaîtra ici.</div>
        @endif
    </div>
</div>
