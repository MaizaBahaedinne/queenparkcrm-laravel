/**
 * 🛰 Carte du suivi en direct de la limousine (fiche limousine) : voiture orientée, parcours, points du trajet.
 * Les données viennent du serveur ($wire.donnees()) toutes les « secondes » secondes ; le lien du boîtier GPS n'est jamais ici.
 */
export const suiviLimousine = (initial, secondes) => {
    let L = null;
    let carte = null;
    let voiture = null;
    let trace = null;
    let points = null;
    let minuteur = null;
    let cadre = false;
    let empreintePoints = '';
    let angleVoiture = null;

    const icone = (angle) => L.divIcon({
        className: '',
        iconSize: [40, 40],
        iconAnchor: [20, 20],
        html: `<div style="width:40px;height:40px;border-radius:9999px;background:#4b1f5c;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center">
                 <svg viewBox="0 0 24 24" width="22" height="22" style="transform:rotate(${angle}deg)"><path fill="#fff" d="M12 2l7 19-7-4-7 4z"/></svg></div>`,
    });

    return {
        d: initial,
        async init() {
            if (!this.$refs.carte) return;
            try {
                const [module] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
                L = module.default ?? module;
            } catch {
                return;
            }
            carte = L.map(this.$refs.carte, { zoomControl: true }).setView(this.d.queen_park, 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
                referrerPolicy: 'strict-origin-when-cross-origin',
            }).addTo(carte);
            trace = L.polyline([], { color: '#7c3aed', weight: 5, opacity: 0.75 }).addTo(carte);
            points = L.layerGroup().addTo(carte);
            this.dessiner();
            minuteur = setInterval(() => this.actualiser(), secondes * 1000);
        },
        destroy() {
            clearInterval(minuteur);
            carte?.remove();
        },
        async actualiser() {
            if (document.hidden) return;
            try {
                this.d = await this.$wire.donnees();
                this.dessiner();
            } catch {
                // réseau coupé : on garde la dernière carte
            }
        },
        dessiner() {
            if (!carte) return;
            trace.setLatLngs(this.d.trace);
            // les points ne sont redessinés que s'ils ont changé (sinon rien ne bouge à l'écran)
            const empreinte = JSON.stringify(this.d.points.map((p) => [p.lat, p.lng, p.nom, p.atteint_a]));
            if (empreinte !== empreintePoints) {
                empreintePoints = empreinte;
                points.clearLayers();
            }
            if (!points.getLayers().length) this.d.points.forEach((p, i) => {
                const atteint = !!p.atteint_a;
                // lieu sans point précis : sa zone (ville, gouvernorat) en pointillés
                const style = { color: '#b45309', weight: 2, dashArray: '6 6', fillOpacity: 0.06 };
                if (p.contour?.length) L.polygon(p.contour, style).addTo(points); // la ville elle-même
                else if (p.rayon > 0) L.circle([p.lat, p.lng], { radius: p.rayon, ...style }).addTo(points);
                L.marker([p.lat, p.lng], {
                    icon: L.divIcon({
                        className: '',
                        iconSize: [28, 28],
                        iconAnchor: [14, 14],
                        html: `<div style="width:28px;height:28px;border-radius:9999px;display:flex;align-items:center;justify-content:center;font:700 13px sans-serif;color:#fff;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.3);background:${atteint ? '#059669' : '#a679ba'}">${atteint ? '✓' : i + 1}</div>`,
                    }),
                }).bindTooltip(p.nom + (p.rayon > 0 ? ' · zone approximative : ' + p.zone : '') + (atteint ? ' · atteint à ' + p.atteint_a : '')).addTo(points);
            });
            const pos = this.d.position;
            if (pos) {
                if (!voiture) voiture = L.marker([pos.lat, pos.lng], { zIndexOffset: 1000 }).addTo(carte);
                voiture.setLatLng([pos.lat, pos.lng]);
                if (angleVoiture !== (pos.angle || 0)) {
                    angleVoiture = pos.angle || 0;
                    voiture.setIcon(icone(angleVoiture));
                }
                voiture.setOpacity(this.d.hors_ligne ? 0.55 : 1);
            }
            // premier affichage : tout le trajet et la voiture dans le cadre
            if (!cadre) {
                const tout = [...this.d.points.map((p) => [p.lat, p.lng]), ...this.d.trace, ...(pos ? [[pos.lat, pos.lng]] : [])];
                if (tout.length > 1) carte.fitBounds(tout, { padding: [30, 30], maxZoom: 16 });
                else if (pos) carte.setView([pos.lat, pos.lng], 15);
                cadre = true;
            }
        },
        recentrer() {
            if (carte && this.d.position) carte.setView([this.d.position.lat, this.d.position.lng], 16);
        },
    };
};
