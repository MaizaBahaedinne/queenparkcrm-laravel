/**
 * Espace client : message avec photos / vidéos envoyées en morceaux (même qualité, reprise si la connexion coupe).
 *
 *  <form x-data="envoiFichiers({ url: '…', max: 10 })" x-on:submit.prevent="envoyer()">
 *
 * Chaque fichier : debut → morceau × n → fin (réponses JSON), puis $wire.ecrire(texte, jetons).
 */
export function envoiFichiers({ url, max }) {
    const jeton = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    async function appel(donnees) {
        const corps = new FormData();
        for (const [cle, valeur] of Object.entries(donnees)) corps.append(cle, valeur);
        let reponse;
        try {
            reponse = await fetch(url, { method: 'POST', body: corps, headers: { 'X-CSRF-TOKEN': jeton(), Accept: 'application/json' } });
        } catch {
            throw new Error('reseau');
        }
        if (reponse.status === 419) throw new Error('Session expirée : rechargez la page.');
        if (!reponse.ok && reponse.status !== 400) throw new Error('reseau');
        return reponse.json();
    }

    function duree(fichier) {
        if (!fichier.type.startsWith('video/')) return Promise.resolve('');
        return new Promise((resoudre) => {
            const v = document.createElement('video');
            v.preload = 'metadata';
            const fin = (d) => { URL.revokeObjectURL(v.src); resoudre(d); };
            v.onloadedmetadata = () => fin(Number.isFinite(v.duration) ? v.duration.toFixed(1) : '');
            v.onerror = () => fin('');
            setTimeout(() => fin(''), 8000);
            v.src = URL.createObjectURL(fichier);
        });
    }

    return {
        texte: '',
        fichiers: [],
        envoi: false,
        erreur: '',

        choisir(liste) {
            this.erreur = '';
            for (const f of liste) {
                if (this.fichiers.length >= max) {
                    this.erreur = `${max} photos / vidéos maximum par message.`;
                    break;
                }
                this.fichiers.push({ fichier: f, nom: f.name, video: f.type.startsWith('video/'), apercu: f.type.startsWith('image/') ? URL.createObjectURL(f) : '', progression: 0, jeton: null, erreur: '' });
            }
        },

        retirer(i) {
            const f = this.fichiers[i];
            if (f?.apercu) URL.revokeObjectURL(f.apercu);
            this.fichiers.splice(i, 1);
        },

        async televerser(f) {
            if (f.jeton && f.progression === 100) return;
            const d = await appel({ action: 'debut', nom: f.nom, taille: f.fichier.size, duree: await duree(f.fichier) });
            if (!d.ok) throw new Error(d.erreur);
            const taille = d.morceau;
            let debut = 0;
            let essais = 0;
            while (debut < f.fichier.size) {
                try {
                    const r = await appel({ action: 'morceau', jeton: d.jeton, debut, morceau: f.fichier.slice(debut, debut + taille) });
                    if (!r.ok) {
                        if (!r.reessayer) throw new Error(r.erreur);
                        throw new Error('reseau');
                    }
                    debut = r.recu;
                    essais = 0;
                    f.progression = Math.min(99, Math.round((debut / f.fichier.size) * 100));
                } catch (e) {
                    if (e.message !== 'reseau' || ++essais > 5) throw new Error(e.message === 'reseau' ? 'Connexion perdue. Réessayez.' : e.message);
                    await new Promise((r) => setTimeout(r, 1500 * essais));
                }
            }
            const fin = await appel({ action: 'fin', jeton: d.jeton });
            if (!fin.ok) throw new Error(fin.erreur);
            f.jeton = d.jeton;
            f.progression = 100;
        },

        async envoyer() {
            if (this.envoi) return;
            this.erreur = '';
            if (!this.texte.trim() && !this.fichiers.length) {
                this.erreur = 'Écrivez un message ou ajoutez une photo / vidéo.';
                return;
            }
            this.envoi = true;
            try {
                for (const f of this.fichiers) {
                    try {
                        f.erreur = '';
                        await this.televerser(f);
                    } catch (e) {
                        f.erreur = e.message;
                        throw new Error(`« ${f.nom} » : ${e.message}`);
                    }
                }
                const r = await this.$wire.ecrire(this.texte, this.fichiers.map((f) => f.jeton));
                if (!r.ok) throw new Error(r.erreur);
                this.fichiers.forEach((f) => f.apercu && URL.revokeObjectURL(f.apercu));
                this.texte = '';
                this.fichiers = [];
                this.$dispatch('discussion-envoyee');
            } catch (e) {
                this.erreur = e.message || 'Envoi impossible. Réessayez.';
            } finally {
                this.envoi = false;
            }
        },
    };
}
