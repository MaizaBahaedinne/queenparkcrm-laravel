/**
 * 📱 « Préparer mon téléphone » : à la connexion sur un mobile, guide en 3 étapes
 * 1. installer l'application, 2. autoriser les notifications, 3. autoriser la caméra (selfie d'entrée, photos),
 * 4. autoriser la localisation (position de la limousine).
 * Revient à chaque session tant qu'une étape manque (« Plus tard » la cache jusqu'à la prochaine connexion).
 */
import { dejaInstallee, etat as installation, iOS } from './installer-app';
import { abonnementActuel, activerPush, etatPush, nomAppareil } from './notifications-push';

const CLE_PLUS_TARD = 'qp-telephone-plus-tard';
const CLE_CAMERA = 'qp-camera-ok';
const CLE_LOCALISATION = 'qp-localisation-ok';

const estMobile = () => window.matchMedia('(pointer: coarse)').matches && Math.min(screen.width, screen.height) < 900;

async function etatCamera() {
    if (!navigator.mediaDevices?.getUserMedia) return 'impossible';
    try {
        const p = await navigator.permissions?.query({ name: 'camera' });
        if (p?.state === 'granted') return 'actif';
        if (p?.state === 'denied') return 'refuse';
        // « prompt » : sur iPhone, l'application installée oublie l'autorisation à chaque redémarrage ;
        // déjà acceptée une fois sur ce téléphone → on ne redemande pas ici (iOS la redemandera à l'usage)
    } catch {
        // Safari / Firefox : « camera » pas toujours connu de l'API permissions
    }
    return localStorage.getItem(CLE_CAMERA) ? 'actif' : 'inactif';
}

async function etatLocalisation() {
    if (!('geolocation' in navigator)) return 'impossible';
    try {
        const p = await navigator.permissions?.query({ name: 'geolocation' });
        if (p?.state === 'granted') return 'actif';
        if (p?.state === 'denied') return 'refuse';
        // « prompt » : sur iPhone, l'application installée oublie l'autorisation à chaque redémarrage ;
        // déjà acceptée une fois sur ce téléphone → on ne redemande pas ici (iOS la redemandera à l'usage)
    } catch {
        // API permissions absente : on se fie à la dernière autorisation réussie
    }
    return localStorage.getItem(CLE_LOCALISATION) ? 'actif' : 'inactif';
}

export const preparerTelephone = (clePublique) => ({
    ouvert: false,
    ios: iOS(),
    installee: dejaInstallee(),
    peutInstaller: false,
    aideInstallation: false,
    push: 'verification', // impossible | ios | refuse | inactif | actif | encours | sans (push pas configuré)
    camera: 'verification', // impossible | refuse | inactif | actif | encours
    localisation: 'verification', // impossible | refuse | inactif | actif | encours
    async init() {
        if (!estMobile()) return;
        this.peutInstaller = installation.invite !== null;
        window.addEventListener('qp-installable', () => {
            this.peutInstaller = installation.invite !== null;
            this.installee = dejaInstallee();
        });
        this.push = clePublique ? await etatPush() : 'sans';
        this.camera = await etatCamera();
        this.localisation = await etatLocalisation();
        // déjà abonné : on renvoie l'abonnement au serveur (sans message)
        if (this.push === 'actif') {
            const a = await abonnementActuel();
            if (a) this.$wire.abonner(a.toJSON(), nomAppareil(), true);
        }
        this.ouvert = !this.toutEstPret() && !sessionStorage.getItem(CLE_PLUS_TARD);
    },
    toutEstPret() {
        return this.installee && ['actif', 'sans', 'impossible'].includes(this.push) && ['actif', 'impossible'].includes(this.camera)
            && ['actif', 'impossible'].includes(this.localisation);
    },
    async installer() {
        if (installation.invite) {
            const invite = installation.invite;
            installation.invite = null;
            await invite.prompt();
            const choix = await invite.userChoice;
            this.peutInstaller = false;
            if (choix.outcome === 'accepted') this.installee = true;
        } else {
            this.aideInstallation = !this.aideInstallation;
        }
    },
    async activerNotifications() {
        this.push = 'encours';
        try {
            this.push = await activerPush(clePublique, this.$wire);
        } catch {
            this.push = 'inactif';
        }
        this.verifierFin();
    },
    async activerCamera() {
        this.camera = 'encours';
        try {
            const flux = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            flux.getTracks().forEach((t) => t.stop());
            localStorage.setItem(CLE_CAMERA, '1');
            this.camera = 'actif';
        } catch (e) {
            this.camera = e?.name === 'NotAllowedError' ? 'refuse' : 'inactif';
        }
        this.verifierFin();
    },
    activerLocalisation() {
        this.localisation = 'encours';
        navigator.geolocation.getCurrentPosition(
            () => {
                localStorage.setItem(CLE_LOCALISATION, '1');
                this.localisation = 'actif';
                this.verifierFin();
            },
            (e) => {
                this.localisation = e.code === e.PERMISSION_DENIED ? 'refuse' : 'inactif';
            },
            { enableHighAccuracy: false, timeout: 20000, maximumAge: 600000 },
        );
    },
    verifierFin() {
        if (this.toutEstPret()) setTimeout(() => (this.ouvert = false), 1500);
    },
    plusTard() {
        sessionStorage.setItem(CLE_PLUS_TARD, '1');
        this.ouvert = false;
    },
});
