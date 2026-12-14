{{-- 📱 Préparer mon téléphone : installer l'application, notifications, caméra, localisation (mobile seulement) --}}
<div x-data="preparerTelephone(@js($clePublique))">
    <div x-cloak x-show="ouvert" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-black/50 p-3 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="titre-preparer">
        <div class="w-full max-w-md rounded-2xl bg-surface p-5 text-sm text-gray-700 shadow-2xl">
            <h2 id="titre-preparer" class="text-lg font-bold text-qp-900"><i class="bi bi-phone"></i> Préparer votre téléphone</h2>
            <p class="mt-1 text-gray-500">Quelques étapes pour bien utiliser Queen Park sur votre mobile.</p>

            <ol class="mt-4 space-y-3">
                {{-- 1. Installer --}}
                <li class="rounded-xl border p-3" :class="installee ? 'border-emerald-200 bg-emerald-50' : 'border-qp-100'">
                    <div class="flex items-center gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-white" :class="installee ? 'bg-emerald-600' : 'bg-qp-700'">
                            <i class="bi" :class="installee ? 'bi-check-lg' : 'bi-download'"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-gray-900">Installer l'application</p>
                            <p class="text-xs text-gray-500" x-text="installee ? 'Installée.' : 'Une icône Queen Park sur votre écran d\'accueil.'"></p>
                        </div>
                        <button type="button" x-show="!installee" x-on:click="installer()" class="qp-bouton shrink-0">Installer</button>
                    </div>
                    <div x-show="!installee && aideInstallation" x-transition class="mt-3 rounded-lg bg-qp-50 p-3 text-xs">
                        <template x-if="ios">
                            <ol class="list-decimal space-y-1 ps-4">
                                <li>Dans <b>Safari</b>, touchez <i class="bi bi-box-arrow-up"></i> <b>Partager</b> (en bas).</li>
                                <li>Choisissez <b>« Sur l'écran d'accueil »</b>, puis <b>Ajouter</b>.</li>
                                <li>Ouvrez Queen Park depuis l'icône de l'écran d'accueil.</li>
                            </ol>
                        </template>
                        <template x-if="!ios">
                            <ol class="list-decimal space-y-1 ps-4">
                                <li>Dans <b>Chrome</b>, touchez <i class="bi bi-three-dots-vertical"></i> (en haut à droite).</li>
                                <li>Choisissez <b>« Installer l'application »</b> ou <b>« Ajouter à l'écran d'accueil »</b>.</li>
                                <li>Ouvrez Queen Park depuis l'icône de l'écran d'accueil.</li>
                            </ol>
                        </template>
                    </div>
                </li>

                {{-- 2. Notifications --}}
                <li x-show="push !== 'sans'" class="rounded-xl border p-3" :class="push === 'actif' ? 'border-emerald-200 bg-emerald-50' : 'border-qp-100'">
                    <div class="flex items-center gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-white" :class="push === 'actif' ? 'bg-emerald-600' : 'bg-qp-700'">
                            <i class="bi" :class="push === 'actif' ? 'bi-check-lg' : 'bi-bell'"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-gray-900">Autoriser les notifications</p>
                            <p class="text-xs text-gray-500" x-show="push === 'actif'">Activées.</p>
                            <p class="text-xs text-gray-500" x-show="push === 'inactif' || push === 'encours' || push === 'verification'">Réservations, paiements, messages des clients…</p>
                            <p class="text-xs text-amber-800" x-show="push === 'ios'">Installez d'abord l'application (étape 1), puis ouvrez-la depuis l'écran d'accueil.</p>
                            <p class="text-xs text-amber-800" x-show="push === 'refuse'">Bloquées : autorisez-les dans les réglages du téléphone (Notifications → Queen Park / Chrome), puis rouvrez l'application.</p>
                            <p class="text-xs text-gray-500" x-show="push === 'impossible'">Ce navigateur ne peut pas recevoir de notifications.</p>
                        </div>
                        <button type="button" x-show="push === 'inactif' || push === 'encours'" x-on:click="activerNotifications()" x-bind:disabled="push === 'encours'" class="qp-bouton shrink-0">Autoriser</button>
                    </div>
                </li>

                {{-- 3. Caméra --}}
                <li class="rounded-xl border p-3" :class="camera === 'actif' ? 'border-emerald-200 bg-emerald-50' : 'border-qp-100'">
                    <div class="flex items-center gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-white" :class="camera === 'actif' ? 'bg-emerald-600' : 'bg-qp-700'">
                            <i class="bi" :class="camera === 'actif' ? 'bi-check-lg' : 'bi-camera'"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-gray-900">Autoriser la caméra</p>
                            <p class="text-xs text-gray-500" x-show="camera === 'actif'">Autorisée.</p>
                            <p class="text-xs text-gray-500" x-show="camera === 'inactif' || camera === 'encours' || camera === 'verification'">Pour le selfie d'entrée et les photos.</p>
                            <p class="text-xs text-amber-800" x-show="camera === 'refuse'">Bloquée : autorisez la caméra pour Queen Park dans les réglages du téléphone, puis rouvrez l'application.</p>
                            <p class="text-xs text-gray-500" x-show="camera === 'impossible'">Pas de caméra disponible ici.</p>
                        </div>
                        <button type="button" x-show="camera === 'inactif' || camera === 'encours'" x-on:click="activerCamera()" x-bind:disabled="camera === 'encours'" class="qp-bouton shrink-0">Autoriser</button>
                    </div>
                </li>

                {{-- 4. Localisation --}}
                <li class="rounded-xl border p-3" :class="localisation === 'actif' ? 'border-emerald-200 bg-emerald-50' : 'border-qp-100'">
                    <div class="flex items-center gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-white" :class="localisation === 'actif' ? 'bg-emerald-600' : 'bg-qp-700'">
                            <i class="bi" :class="localisation === 'actif' ? 'bi-check-lg' : 'bi-geo-alt'"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-gray-900">Autoriser la localisation</p>
                            <p class="text-xs text-gray-500" x-show="localisation === 'actif'">Autorisée.</p>
                            <p class="text-xs text-gray-500" x-show="localisation === 'inactif' || localisation === 'encours' || localisation === 'verification'">Pour partager votre position (limousine, trajets).</p>
                            <p class="text-xs text-amber-800" x-show="localisation === 'refuse'">Bloquée : autorisez la localisation pour Queen Park dans les réglages du téléphone, puis rouvrez l'application.</p>
                            <p class="text-xs text-gray-500" x-show="localisation === 'impossible'">Localisation non disponible ici.</p>
                        </div>
                        <button type="button" x-show="localisation === 'inactif' || localisation === 'encours'" x-on:click="activerLocalisation()" x-bind:disabled="localisation === 'encours'" class="qp-bouton shrink-0">Autoriser</button>
                    </div>
                </li>
            </ol>

            <p x-show="toutEstPret()" class="mt-4 text-center font-semibold text-emerald-700"><i class="bi bi-check-circle-fill"></i> Tout est prêt !</p>
            <div class="mt-4 flex justify-end">
                <button type="button" x-on:click="plusTard()" class="qp-bouton-clair" x-text="toutEstPret() ? 'Fermer' : 'Plus tard'"></button>
            </div>
        </div>
    </div>
</div>
