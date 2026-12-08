/**
 * Outil de recadrage d'une photo d'artiste : on glisse la photo et on zoome pour que le visage remplisse le rond.
 * Le carré choisi est rendu en fractions « x,y,côté » de la photo ; le serveur découpe dans l'original.
 *
 * Utilisation : x-data="recadrage", puis
 *  - ouvrirFichier($event, champ) : photo choisie dans un <input type=file> → le cadre va dans $wire[champ] ;
 *  - ouvrirPhoto(url, fin)        : photo déjà enregistrée → fin(cadre).
 */
const F = 300; // taille de la zone, en px

export function recadrage() {
    return {
        ouvert: false,
        zoom: 1,
        W: 0,
        H: 0,
        base: 1,
        ox: 0,
        oy: 0,
        tir: null,
        fin: null,

        ouvrirFichier(event, champ) {
            const fichier = event.target.files?.[0];
            this.$wire.set(champ, '', false);
            if (!fichier) return;
            this.ouvrir(URL.createObjectURL(fichier), (c) => this.$wire.set(champ, c, false));
        },

        ouvrirPhoto(url, fin) {
            this.ouvrir(url + '?t=' + Date.now(), fin);
        },

        ouvrir(src, fin) {
            this.fin = fin;
            const img = this.$refs.image;
            img.onload = () => {
                this.W = img.naturalWidth;
                this.H = img.naturalHeight;
                this.base = F / Math.min(this.W, this.H);
                this.zoom = 1;
                this.ox = (F - this.W * this.base) / 2;
                this.oy = this.H > this.W ? -(this.H * this.base - F) / 4 : 0; // départ : centré, un peu vers le haut
                this.borner();
                this.ouvert = true;
            };
            img.src = src;
        },

        borner() {
            const s = this.base * this.zoom;
            this.ox = Math.min(0, Math.max(F - this.W * s, this.ox));
            this.oy = Math.min(0, Math.max(F - this.H * s, this.oy));
            this.$refs.image.style.transform = `translate(${this.ox}px, ${this.oy}px) scale(${s})`;
        },

        zoomer(nz, cx = F / 2, cy = F / 2) {
            const s0 = this.base * this.zoom;
            nz = Math.min(6, Math.max(1, nz));
            const s1 = this.base * nz;
            this.ox = cx - ((cx - this.ox) * s1) / s0;
            this.oy = cy - ((cy - this.oy) * s1) / s0;
            this.zoom = nz;
            this.borner();
        },

        molette(e) {
            const r = this.$refs.zone.getBoundingClientRect();
            this.zoomer(this.zoom * (e.deltaY < 0 ? 1.1 : 1 / 1.1), e.clientX - r.left, e.clientY - r.top);
        },

        saisir(e) {
            this.tir = { x: e.clientX, y: e.clientY, ox: this.ox, oy: this.oy };
            this.$refs.zone.setPointerCapture(e.pointerId);
        },

        glisser(e) {
            if (!this.tir) return;
            this.ox = this.tir.ox + e.clientX - this.tir.x;
            this.oy = this.tir.oy + e.clientY - this.tir.y;
            this.borner();
        },

        lacher() {
            this.tir = null;
        },

        valider() {
            const s = this.base * this.zoom;
            const c = [-this.ox / s / this.W, -this.oy / s / this.H, F / s / this.W]
                .map((v) => Math.min(1, Math.max(0, v)).toFixed(5))
                .join(',');
            const fin = this.fin;
            this.fin = null;
            this.ouvert = false;
            fin?.(c);
        },

        annuler() {
            this.fin = null;
            this.ouvert = false;
        },
    };
}
