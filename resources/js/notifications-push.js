/**
 * 📱 Notifications push : abonne ce téléphone / cet ordinateur (après l'accord de l'utilisateur).
 * L'abonnement est envoyé au composant Livewire (méthode « abonner »).
 */
import { dejaInstallee, iOS } from './installer-app';

function cleEnOctets(base64) {
    const rembourrage = '='.repeat((4 - (base64.length % 4)) % 4);
    const brut = atob((base64 + rembourrage).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(brut, (c) => c.charCodeAt(0));
}

export function nomAppareil() {
    const ua = navigator.userAgent;
    const systeme = iOS() ? 'iPhone / iPad' : /Android/.test(ua) ? 'Android' : /Windows/.test(ua) ? 'Windows' : /Mac/.test(ua) ? 'Mac' : 'Appareil';
    const navigateur = /Edg\//.test(ua) ? 'Edge' : /Firefox\//.test(ua) ? 'Firefox' : /Chrome\//.test(ua) ? 'Chrome' : /Safari\//.test(ua) ? 'Safari' : '';
    return `${systeme}${navigateur ? ' · ' + navigateur : ''}`;
}

/** État du push sur cet appareil : impossible | ios (installer d'abord) | refuse | inactif | actif */
export async function etatPush() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        return iOS() && !dejaInstallee() ? 'ios' : 'impossible';
    }
    if (Notification.permission === 'denied') return 'refuse';
    const sw = await navigator.serviceWorker.getRegistration('/');
    const abonnement = sw ? await sw.pushManager.getSubscription() : null;
    return abonnement && Notification.permission === 'granted' ? 'actif' : 'inactif';
}

/** Abonnement existant (pour le renvoyer au serveur) ou null. */
export async function abonnementActuel() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) return null;
    const sw = await navigator.serviceWorker.getRegistration('/');
    return sw ? sw.pushManager.getSubscription() : null;
}

/** Demande l'autorisation puis abonne l'appareil. Renvoie le nouvel état. */
export async function activerPush(clePublique, $wire) {
    if ((await Notification.requestPermission()) !== 'granted') return 'refuse';
    const sw = (await navigator.serviceWorker.getRegistration('/')) ?? (await navigator.serviceWorker.register('/sw.js', { scope: '/' }));
    await navigator.serviceWorker.ready;
    const abonnement = (await sw.pushManager.getSubscription())
        ?? (await sw.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: cleEnOctets(clePublique) }));
    await $wire.abonner(abonnement.toJSON(), nomAppareil());
    return 'actif';
}

export const notificationsPush = (clePublique) => ({
    etat: 'verification', // verification | impossible | ios | refuse | inactif | actif | encours
    async init() {
        this.etat = await etatPush();
        // déjà abonné : on renvoie l'abonnement (il a pu changer, ou être oublié du serveur)
        const abonnement = this.etat === 'actif' ? await abonnementActuel() : null;
        if (abonnement) this.$wire.abonner(abonnement.toJSON(), nomAppareil(), true);
    },
    async activer() {
        this.etat = 'encours';
        try {
            this.etat = await activerPush(clePublique, this.$wire);
        } catch (e) {
            this.etat = 'inactif';
            alert("Impossible d'activer les notifications sur cet appareil.");
        }
    },
});
