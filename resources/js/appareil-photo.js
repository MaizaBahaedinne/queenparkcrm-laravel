/**
 * Prendre une photo avec la caméra (ordinateur ou téléphone) et l'envoyer à Livewire comme un fichier choisi.
 * Utilisation : x-data="appareilPhoto('photo')" (nom de la propriété Livewire qui reçoit le fichier).
 */
export function appareilPhoto(champ) {
    return {
        ouverte: false,
        prise: false,
        erreur: '',
        flux: null,

        async ouvrir() {
            this.erreur = '';
            this.prise = false;
            try {
                this.flux = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
                this.ouverte = true;
                this.$nextTick(() => { this.$refs.video.srcObject = this.flux; });
            } catch (e) {
                this.erreur = "Impossible d'ouvrir l'appareil photo (" + (e?.message || e) + ').';
            }
        },

        prendre() {
            const video = this.$refs.video;
            const canvas = this.$refs.canvas;
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            canvas.toBlob((blob) => {
                if (!blob) return;
                this.$wire.upload(champ, new File([blob], 'photo.png', { type: 'image/png' }));
                this.prise = true;
                this.arreter();
            }, 'image/png');
        },

        arreter() {
            this.flux?.getTracks().forEach((t) => t.stop());
            this.flux = null;
            this.ouverte = false;
        },

        destroy() {
            this.arreter();
        },
    };
}
