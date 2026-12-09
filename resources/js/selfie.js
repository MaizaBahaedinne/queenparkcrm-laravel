/**
 * 🤳 Selfie sur place (décharge du jour J) : la caméra avant s'affiche dans un cercle, comme un avatar.
 * Un clic lance un compte à rebours de 3 secondes, puis l'image est prise et envoyée à Livewire.
 * Pas de choix de fichier : la photo vient forcément de la caméra, au moment de la décharge.
 *
 *  <div x-data="selfie('photo')"> … <video x-ref="video"> <canvas x-ref="canvas"> … </div>
 */
const TAILLE = 720; // image carrée enregistrée (px)

export function selfie(champ) {
    let minuteur = null;

    return {
        etat: 'arret', // arret · camera · compte · envoi · pris
        compte: 3,
        apercu: null,
        erreur: '',
        flash: false,
        flux: null,

        init() {
            this.ouvrir();
        },

        async ouvrir() {
            this.erreur = '';
            if (!navigator.mediaDevices?.getUserMedia) {
                this.erreur = window.isSecureContext
                    ? "Ce navigateur ne donne pas accès à la caméra."
                    : "La caméra ne marche qu'en connexion sécurisée (https).";
                return;
            }
            try {
                this.flux = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 1280 } }, audio: false });
                this.etat = 'camera';
                this.$nextTick(() => {
                    this.$refs.video.srcObject = this.flux;
                    this.$refs.video.play().catch(() => {});
                });
            } catch (e) {
                this.etat = 'arret';
                this.erreur = e?.name === 'NotAllowedError'
                    ? "L'accès à la caméra a été refusé : autorisez-le dans le navigateur puis réessayez."
                    : "Impossible d'ouvrir la caméra (" + (e?.message || e) + ').';
            }
        },

        /** Clic : 3… 2… 1… puis la photo. */
        declencher() {
            if (this.etat !== 'camera') return;
            this.etat = 'compte';
            this.compte = 3;
            minuteur = setInterval(() => {
                this.compte--;
                if (this.compte <= 0) {
                    clearInterval(minuteur);
                    minuteur = null;
                    this.capturer();
                }
            }, 1000);
        },

        capturer() {
            const video = this.$refs.video;
            const canvas = this.$refs.canvas;
            const cote = Math.min(video.videoWidth, video.videoHeight);
            if (!cote) {
                this.etat = 'camera';
                this.erreur = "La caméra n'est pas prête, réessayez.";
                return;
            }
            canvas.width = TAILLE;
            canvas.height = TAILLE;
            const ctx = canvas.getContext('2d');
            // Le carré du milieu, en miroir : la photo est comme ce que le client voyait dans le cercle
            ctx.translate(TAILLE, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, (video.videoWidth - cote) / 2, (video.videoHeight - cote) / 2, cote, cote, 0, 0, TAILLE, TAILLE);

            this.flash = true;
            setTimeout(() => { this.flash = false; }, 250);
            this.apercu = canvas.toDataURL('image/jpeg', 0.9);
            this.arreter();
            this.etat = 'envoi';

            canvas.toBlob((blob) => {
                if (!blob) {
                    this.erreur = "La photo n'a pas pu être préparée, réessayez.";
                    this.reprendre();
                    return;
                }
                this.$wire.upload(champ, new File([blob], 'selfie.jpg', { type: 'image/jpeg' }),
                    () => { this.etat = 'pris'; },
                    () => { this.erreur = "L'envoi du selfie a échoué, réessayez."; this.reprendre(); });
            }, 'image/jpeg', 0.9);
        },

        reprendre() {
            this.apercu = null;
            this.$wire.set(champ, null, false);
            this.ouvrir();
        },

        arreter() {
            clearInterval(minuteur);
            minuteur = null;
            this.flux?.getTracks().forEach((t) => t.stop());
            this.flux = null;
        },

        destroy() {
            this.arreter();
        },
    };
}
