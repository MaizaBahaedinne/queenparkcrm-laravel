/**
 * 📍 Carte de la base des lieux : un repère par lieu affiché ; un clic ouvre sa fiche ($wire.ouvrir(id)).
 */
export const carteLieux = (lieux) => {
    let carte = null;

    return {
        async init() {
            if (!this.$refs.carte) return;
            const [module] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
            const L = module.default ?? module;
            carte = L.map(this.$refs.carte).setView([36.7057, 10.2701], 9);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
                referrerPolicy: 'strict-origin-when-cross-origin',
            }).addTo(carte);
            const points = lieux.filter((l) => Number.isFinite(l.lat) && Number.isFinite(l.lng));
            points.forEach((l) => {
                L.circleMarker([l.lat, l.lng], { radius: 8, color: '#4b1f5c', weight: 2, fillColor: '#a679ba', fillOpacity: 0.9 })
                    .bindTooltip(l.nom)
                    .on('click', () => this.$wire.ouvrir(l.id))
                    .addTo(carte);
            });
            if (points.length > 1) carte.fitBounds(points.map((l) => [l.lat, l.lng]), { padding: [30, 30], maxZoom: 15 });
            else if (points.length === 1) carte.setView([points[0].lat, points[0].lng], 15);
        },
        destroy() {
            carte?.remove();
        },
    };
};
