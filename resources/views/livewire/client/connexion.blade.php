@php
    $numeroLisible = $numero !== '' ? substr($numero, 0, 2).' '.substr($numero, 2, 3).' '.substr($numero, 5) : '';
    $canaux = ['whatsapp' => 'par WhatsApp', 'sms' => 'par SMS', 'journal' => '(mode développement : voir le journal)'];
@endphp
<div class="mx-auto max-w-md">
    <div class="qp-carte overflow-hidden">
        <div class="bg-marque-800 px-8 py-7 text-center text-white">
            <img src="{{ asset('images/q-menu.png') }}" alt="" class="mx-auto h-14 w-auto">
            <h1 class="mt-3 text-2xl font-bold">Votre espace client</h1>
            <p class="mt-1 text-sm text-marque-200">Contrats, paiements, messages, préparation du mariage et service après-vente.</p>
        </div>

        <div class="p-8">
            @if ($etape === 'telephone')
                <form wire:submit="continuer" class="space-y-5">
                    <div>
                        <label for="telephone" class="qp-label">Votre numéro de téléphone</label>
                        <div class="flex">
                            <span class="inline-flex items-center rounded-s-lg border border-e-0 border-gray-300 bg-gray-50 px-3 text-sm font-semibold text-gray-600">+216</span>
                            <input wire:model="telephone" id="telephone" type="tel" inputmode="tel" autocomplete="tel-national" placeholder="22 123 456" autofocus required maxlength="30" class="qp-champ rounded-s-none">
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Le numéro donné à Queen Park lors de la réservation (le vôtre, celui du marié, de la mariée…).</p>
                        @error('telephone') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="qp-bouton w-full" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="continuer">Continuer <i class="bi bi-arrow-right"></i></span>
                        <span wire:loading wire:target="continuer">Vérification…</span>
                    </button>
                </form>
            @else
                <div class="mb-5 flex items-center justify-between rounded-lg bg-qp-50 px-3 py-2 text-sm">
                    <span><i class="bi bi-phone text-qp-700"></i> <b>+216 {{ $numeroLisible }}</b></span>
                    <button type="button" wire:click="changerDeNumero" class="font-semibold text-qp-700 hover:underline">Changer</button>
                </div>

                @if ($etape === 'mot_de_passe')
                    <form wire:submit="connecter" class="space-y-5">
                        <div>
                            <label for="mot_de_passe" class="qp-label">Mot de passe</label>
                            <input wire:model="mot_de_passe" id="mot_de_passe" type="password" autocomplete="current-password" autofocus required class="qp-champ">
                            @error('mot_de_passe') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="qp-bouton w-full" wire:loading.attr="disabled">Se connecter</button>
                        <button type="button" wire:click="envoyerCode" class="w-full text-center text-sm font-semibold text-qp-700 hover:underline">Mot de passe oublié ? Recevoir un code</button>
                    </form>
                @elseif ($etape === 'code')
                    <form wire:submit="verifierCode" class="space-y-5">
                        <p class="text-sm text-gray-600"><i class="bi bi-shield-lock text-qp-700"></i> Un code à 6 chiffres vient de vous être envoyé {{ $canaux[$canal] ?? '' }}. Il est valable {{ \App\Services\EspaceClient\CodesConnexion::MINUTES_VALIDITE }} minutes.</p>
                        <div>
                            <label for="code" class="qp-label">Code reçu</label>
                            <input wire:model="code" id="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" autofocus required
                                   class="qp-champ text-center font-mono text-2xl tracking-[0.5em]" placeholder="••••••">
                            @error('code') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="qp-bouton w-full" wire:loading.attr="disabled">Valider le code</button>
                        <button type="button" wire:click="envoyerCode" class="w-full text-center text-sm font-semibold text-qp-700 hover:underline">Je n'ai rien reçu : renvoyer un code</button>
                    </form>
                @else
                    <form wire:submit="choisirMotDePasse" class="space-y-5">
                        <p class="rounded-lg bg-emerald-50 p-3 text-sm font-semibold text-emerald-800"><i class="bi bi-check-circle"></i> Numéro vérifié. Choisissez votre mot de passe : vous l'utiliserez pour vos prochaines connexions.</p>
                        <div>
                            <label for="nouveau" class="qp-label">Mot de passe <span class="font-normal text-gray-400">(8 caractères minimum)</span></label>
                            <input wire:model="nouveau" id="nouveau" type="password" autocomplete="new-password" minlength="8" autofocus required class="qp-champ">
                            @error('nouveau') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="nouveau_confirmation" class="qp-label">Confirmer le mot de passe</label>
                            <input wire:model="nouveau_confirmation" id="nouveau_confirmation" type="password" autocomplete="new-password" required class="qp-champ">
                        </div>
                        <button type="submit" class="qp-bouton w-full" wire:loading.attr="disabled">Enregistrer et entrer</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
    <p class="mt-4 text-center text-xs text-gray-500"><i class="bi bi-lock"></i> Queen Park ne vous demandera jamais votre code par téléphone.</p>
</div>
