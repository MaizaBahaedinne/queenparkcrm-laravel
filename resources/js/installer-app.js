/**
 * 📱 Installation de l'application (PWA).
 * Le navigateur annonce une seule fois qu'on peut installer (beforeinstallprompt) : on garde l'annonce ici,
 * dès le chargement, pour la retrouver après chaque navigation Livewire.
 */
export const etat = { invite: null };

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    etat.invite = e;
    window.dispatchEvent(new CustomEvent('qp-installable'));
});
window.addEventListener('appinstalled', () => {
    etat.invite = null;
    window.dispatchEvent(new CustomEvent('qp-installable'));
});

export const dejaInstallee = () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
export const iOS = () => /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

export function installerApp() {
    return {
        visible: false,
        aideIos: false,
        init() {
            this.majVisible();
            window.addEventListener('qp-installable', () => this.majVisible());
        },
        majVisible() {
            this.visible = !dejaInstallee() && (etat.invite !== null || iOS());
        },
        async installer() {
            if (etat.invite) {
                const invite = etat.invite;
                etat.invite = null;
                await invite.prompt();
                await invite.userChoice;
                this.majVisible();
            } else if (iOS()) {
                this.aideIos = !this.aideIos;
            }
        },
    };
}
