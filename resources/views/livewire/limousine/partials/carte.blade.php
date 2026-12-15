{{-- Fenêtre « choisir sur la carte » (Leaflet + recherche OpenStreetMap). Ouverte par l'événement ouvrir-carte. --}}
<div wire:ignore x-data="carte({ centre: [36.7057, 10.2701] })" x-on:ouvrir-carte.window="ouvrir($event.detail)" x-on:keydown.escape.window="fermer()">
    <div x-show="ouvert" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-marque-950/50 p-4">
        <div class="qp-carte flex max-h-[95vh] w-full max-w-4xl flex-col overflow-hidden" role="dialog" aria-modal="true" aria-labelledby="titre-carte">
            <div class="flex items-center justify-between border-b border-qp-100 px-5 py-3">
                <h2 id="titre-carte" class="font-semibold text-qp-900"><i class="bi bi-geo-alt text-qp-600"></i> Choisir le lieu sur la carte</h2>
                <button type="button" x-on:click="fermer()" class="rounded-lg p-1.5 text-gray-500 hover:bg-gray-100" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="space-y-3 overflow-y-auto p-5">
                <form x-on:submit.prevent="chercher()" class="flex gap-2">
                    <label for="recherche-carte" class="sr-only">Rechercher une adresse</label>
                    <input x-model="recherche" id="recherche-carte" type="search" placeholder="Rechercher : quartier, rue, salle… (Tunisie)" class="qp-champ">
                    <button type="submit" class="qp-bouton shrink-0" :disabled="chargement"><i class="bi bi-search"></i> Chercher</button>
                </form>
                <p x-show="erreur" x-text="erreur" class="text-sm text-red-700"></p>
                <ul x-show="resultats.length" class="divide-y divide-gray-100 rounded-lg border border-gray-200 text-sm">
                    <template x-for="r in resultats" :key="r.place_id">
                        <li><button type="button" x-on:click="choisirResultat(r)" class="w-full px-3 py-2 text-left hover:bg-qp-50" x-text="r.display_name"></button></li>
                    </template>
                </ul>
                <div x-ref="carte" class="relative isolate z-0 h-[420px] w-full rounded-lg border border-gray-200"></div>
                <p class="text-xs text-gray-500"><i class="bi bi-hand-index"></i> Cliquez sur la carte pour placer le point.</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="nom-lieu-carte" class="qp-label">Adresse du lieu</label>
                        <input x-model="nom" id="nom-lieu-carte" maxlength="255" class="qp-champ" placeholder="Ex. Rue des Jasmins, Ennasr">
                    </div>
                    <div>
                        <p class="qp-label">Point</p>
                        <p class="rounded-lg bg-gray-50 px-3 py-2.5 font-mono text-sm" x-text="coords || 'Aucun point placé'"></p>
                    </div>
                </div>
                @unless ($sansEnregistrer ?? false)
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="checkbox" x-model="enregistrer" class="size-4 rounded border-gray-300 text-qp-800 focus:ring-qp-300">
                        Garder ce lieu dans la base des lieux (coiffeur, hôtel, salle… <b>pas la maison d'un client</b>)
                    </label>
                @endunless
            </div>
            <div class="flex justify-end gap-2 border-t border-qp-100 px-5 py-3">
                <button type="button" x-on:click="fermer()" class="qp-bouton-clair">Annuler</button>
                <button type="button" x-on:click="valider()" class="qp-bouton" :disabled="!coords || !nom.trim()"><i class="bi bi-check-lg"></i> Valider ce lieu</button>
            </div>
        </div>
    </div>
</div>
