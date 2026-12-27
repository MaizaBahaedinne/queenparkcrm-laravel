/**
 * 🔒 PC sans activité : après « inactivite » secondes sans souris / clavier, l'écran se verrouille
 * et demande le mot de passe ; sans réponse dans « delai » secondes, la session est fermée.
 * Téléphones et tablettes : jamais (la connexion reste ouverte).
 * Tous les onglets partagent l'activité et le verrou (localStorage) ; le serveur applique aussi le verrou (VerrouSession).
 */
import { enArabe, t } from './langue';

const ACTIVITE = 'qp-activite';
const VERROU = 'qp-verrou';
const EVENEMENTS = ['mousemove', 'mousedown', 'keydown', 'wheel', 'touchstart', 'scroll'];

export const estPC = () => window.matchMedia('(any-pointer: fine)').matches && !/Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent);

const lire = (cle) => Number(localStorage.getItem(cle)) || 0;

export const verrouSession = (c) => ({
    verrouille: false,
    reste: c.delai,
    motDePasse: '',
    erreur: '',
    envoi: false,
    minuteur: null,
    async init() {
        // Page servie verrouillée par le serveur (rechargement pendant le verrou)
        if (c.verrouilleServeur) {
            localStorage.setItem(VERROU, String(Date.now() - (c.delai - c.reste) * 1000));
            this.afficher();
        } else if (!estPC()) {
            return;
        } else {
            const debut = Math.max(lire(ACTIVITE), (c.connecteA || 0) * 1000);
            if (!debut) localStorage.setItem(ACTIVITE, String(Date.now()));
            if (lire(VERROU)) this.afficher();
        }

        this.arret = new AbortController(); // navigation Livewire : les écouteurs de l'ancienne page sont retirés
        const options = { passive: true, capture: true, signal: this.arret.signal };
        let derniereEcriture = 0;
        const activite = () => {
            if (this.verrouille || Date.now() - derniereEcriture < 5000) return;
            derniereEcriture = Date.now();
            localStorage.setItem(ACTIVITE, String(derniereEcriture));
        };
        EVENEMENTS.forEach((e) => window.addEventListener(e, activite, options));
        window.addEventListener('storage', (e) => {
            if (e.key !== VERROU) return;
            if (e.newValue) this.afficher();
            else this.masquer();
        }, { signal: this.arret.signal });
        this.minuteur = setInterval(() => this.verifier(), 1000);
        this.verifier();
    },
    destroy() {
        clearInterval(this.minuteur);
        this.arret?.abort();
    },
    /** Inactif depuis (ms) : dernière activité de n'importe quel onglet, ou la connexion. */
    inactifDepuis() {
        return Date.now() - Math.max(lire(ACTIVITE), (c.connecteA || 0) * 1000);
    },
    verifier() {
        if (!this.verrouille) {
            const inactif = this.inactifDepuis();
            if (inactif < c.inactivite * 1000) return;
            // PC rallumé ou onglet rouvert longtemps après : on ferme tout de suite
            if (inactif >= (c.inactivite + c.delai) * 1000) return this.deconnecter();
            this.verrouiller(Date.now() - (inactif - c.inactivite * 1000));
            return;
        }
        this.reste = Math.max(0, Math.ceil(c.delai - (Date.now() - lire(VERROU)) / 1000));
        if (!lire(VERROU) || this.reste <= 0) this.deconnecter();
    },
    verrouiller(depuis = Date.now()) {
        if (!lire(VERROU)) localStorage.setItem(VERROU, String(depuis));
        this.afficher();
        this.envoyer(c.urls.verrouiller, {}).catch(() => {});
    },
    afficher() {
        this.verrouille = true;
        this.reste = Math.max(0, Math.ceil(c.delai - (Date.now() - lire(VERROU)) / 1000));
        this.$nextTick(() => this.$refs.motDePasse?.focus());
    },
    masquer() {
        this.verrouille = false;
        this.motDePasse = '';
        this.erreur = '';
        if (c.verrouilleServeur) window.location.reload();
    },
    async deverrouiller() {
        if (!this.motDePasse || this.envoi) return;
        this.envoi = true;
        this.erreur = '';
        try {
            const r = await this.envoyer(c.urls.deverrouiller, { mot_de_passe: this.motDePasse });
            if (r.status === 401) return this.allerConnexion();
            if (r.ok) {
                localStorage.setItem(ACTIVITE, String(Date.now()));
                localStorage.removeItem(VERROU);
                this.masquer();
                return;
            }
            this.erreur = (!enArabe() && (await r.json().catch(() => ({}))).message) || t('Mot de passe incorrect.');
            this.motDePasse = '';
        } catch {
            this.erreur = t('Connexion impossible : vérifiez internet et réessayez.');
        } finally {
            this.envoi = false;
        }
    },
    async deconnecter() {
        clearInterval(this.minuteur);
        await this.envoyer(c.urls.deconnexion, {}).catch(() => {});
        this.allerConnexion();
    },
    allerConnexion() {
        localStorage.removeItem(VERROU);
        localStorage.removeItem(ACTIVITE);
        window.location.href = c.urls.connexion;
    },
    envoyer(url, donnees) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': c.csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(donnees),
        });
    },
    get compteur() {
        return `${Math.floor(this.reste / 60)}:${String(this.reste % 60).padStart(2, '0')}`;
    },
});

// Requêtes Livewire refusées pendant le verrou (423) : pas de fenêtre d'erreur ; session fermée (401) : page de connexion.
document.addEventListener('livewire:init', () => {
    window.Livewire.interceptRequest(({ onError }) => {
        onError(({ response, preventDefault }) => {
            if (response.status === 423) preventDefault();
            if (response.status === 401) {
                preventDefault();
                localStorage.removeItem(VERROU);
                window.location.href = '/connexion';
            }
        });
    });
});
