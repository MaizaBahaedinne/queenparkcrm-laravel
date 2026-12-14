/**
 * 📱 Notifications push : abonne ce téléphone / cet ordinateur (après l'accord de l'utilisateur).
 * L'abonnement est envoyé au composant Livewire (méthode « abonner »).
 */
function cleEnOctets(base64) {
    const rembourrage = '='.repeat((4 - (base64.length % 4)) % 4);
    const brut = atob((base64 + rembourrage).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(brut, (c) => c.charCodeAt(0));
}

function nomAppareil() {
    const ua = navigator.userAgent;
    const systeme = /iPhone|iPad/.test(ua) ? 'iPhone / iPad' : /Android/.test(ua) ? 'Android' : /Windows/.test(ua) ? 'Windows' : /Mac/.test(ua) ? 'Mac' : 'Appareil';
    const navigateur = /Edg\//.test(ua) ? 'Edge' : /Firefox\//.test(ua) ? 'Firefox' : /Chrome\//.test(ua) ? 'Chrome' : /Safari\//.test(ua) ? 'Safari' : '';
    return `${systeme}${navigateur ? ' · ' + navigateur : ''}`;
}

export const notificationsPush = (clePublique) => ({
    etat: 'verification', // verification | impossible | ios | refuse | inactif | actif | encours
    async init() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            const ios = /iPhone|iPad/.test(navigator.userAgent) && !window.matchMedia('(display-mode: standalone)').matches;
            this.etat = ios ? 'ios' : 'impossible';
            return;
        }
        if (Notification.permission === 'denied') { this.etat = 'refuse'; return; }
        const sw = await navigator.serviceWorker.getRegistration('/');
        const abonnement = sw ? await sw.pushManager.getSubscription() : null;
        this.etat = abonnement ? 'actif' : 'inactif';
        // déjà abonné : on renvoie l'abonnement (il a pu changer, ou être oublié du serveur)
        if (abonnement) this.$wire.abonner(abonnement.toJSON(), nomAppareil());
    },
    async activer() {
        this.etat = 'encours';
        try {
            if ((await Notification.requestPermission()) !== 'granted') { this.etat = 'refuse'; return; }
            const sw = (await navigator.serviceWorker.getRegistration('/')) ?? (await navigator.serviceWorker.register('/sw.js', { scope: '/' }));
            await navigator.serviceWorker.ready;
            const abonnement = (await sw.pushManager.getSubscription())
                ?? (await sw.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: cleEnOctets(clePublique) }));
            await this.$wire.abonner(abonnement.toJSON(), nomAppareil());
            this.etat = 'actif';
        } catch (e) {
            this.etat = 'inactif';
            alert("Impossible d'activer les notifications sur cet appareil.");
        }
    },
});
