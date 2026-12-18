{{-- Aperçu d'un document imprimable (contrat, reçu, devis, facture, feuille d'annulation…) dans une fenêtre,
     sans quitter la page. Ouverture : $dispatch('ouvrir-document', { titre, url, imprimer }) ; imprimer = lance l'impression. --}}
<div x-data="{
        doc: null, pret: false, imprime: false,
        ouvrir(d) { this.pret = false; this.imprime = false; this.doc = d; document.body.classList.add('overflow-hidden'); },
        fermer() { window.qpDocumentFermeA = Date.now(); this.doc = null; document.body.classList.remove('overflow-hidden'); },
        imprimer() { this.$refs.cadre?.contentWindow?.print(); },
        charge() {
            const f = this.$refs.cadre;
            try {
                const s = f.contentDocument.createElement('style');
                // à l'écran seulement : à l'impression, ce décalage ferait déborder chaque feuille sur une page de plus
                s.textContent = '.barre{display:none!important} @media screen{body{background:#e5e7eb!important;padding-top:12px}}';
                f.contentDocument.head.appendChild(s);
                // après l'impression : proposer la suite (ex. la remise du contrat au client)
                f.contentWindow.addEventListener('afterprint', () => { this.imprime = true; });
            } catch (e) {}
            this.pret = true;
            if (this.doc?.imprimer) setTimeout(() => this.imprimer(), 350);
        },
    }"
    x-on:ouvrir-document.window="ouvrir($event.detail)" x-on:keydown.escape.window="doc && fermer()" class="print:hidden">
    <template x-if="doc">
        <div class="fixed inset-0 z-[80] flex items-center justify-center bg-marque-950/60 p-2 backdrop-blur-sm sm:p-6" x-on:click.self="fermer()" role="dialog" aria-modal="true" aria-labelledby="titre-document">
            <div class="flex h-full w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-surface shadow-2xl">
                <div class="flex flex-wrap items-center gap-2 border-b border-trait px-4 py-3">
                    <h2 id="titre-document" class="min-w-0 flex-1 truncate text-base font-bold text-qp-900"><i class="bi bi-file-earmark-text text-qp-500"></i> <span x-text="doc.titre"></span></h2>
                    <button type="button" x-on:click="imprimer()" :disabled="! pret" class="qp-bouton disabled:opacity-50"><i class="bi bi-printer"></i> Imprimer</button>
                    <a :href="doc.url" target="_blank" rel="noopener" class="qp-bouton-clair" title="Ouvrir dans un nouvel onglet"><i class="bi bi-box-arrow-up-right"></i><span class="sr-only">Nouvel onglet</span></a>
                    <button type="button" x-on:click="fermer()" class="qp-bouton-icone" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
                </div>
                <template x-if="doc.apres && imprime">
                    <div class="flex flex-wrap items-center gap-3 border-b border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                        <i class="bi bi-check-circle-fill text-lg text-emerald-600"></i>
                        <span class="flex-1 font-semibold">Document imprimé. Prochaine étape : expliquer le contrat au client et le connecter à son espace.</span>
                        <a :href="doc.apres.url" class="qp-bouton"><i class="bi bi-list-check"></i> <span x-text="doc.apres.libelle"></span></a>
                    </div>
                </template>
                <div class="relative flex-1 bg-gray-200">
                    <div x-show="! pret" class="absolute inset-0 flex items-center justify-center text-sm text-gray-500"><i class="bi bi-arrow-repeat me-2 animate-spin"></i> Préparation du document…</div>
                    <iframe x-ref="cadre" :src="doc.url" x-on:load="charge()" class="size-full border-0" :title="doc.titre"></iframe>
                </div>
            </div>
        </div>
    </template>
</div>
