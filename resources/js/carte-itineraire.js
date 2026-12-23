/**
 * 🗺 Itinéraire de la limousine sur la carte (lecture seule) : tracé de chaque tronçon avec sa durée,
 * et pour chaque point d'arrêt l'heure d'arrivée estimée. Données préparées par CalculItineraire::carte().
 */
const FONDS = { depart: '#6b7280', etape: '#4B1F5C', arrivee: '#059669', retour: '#0284c7' };

/** Point au milieu du tracé (à mi-distance), pour y écrire la durée du tronçon. */
const milieuDe = (trace) => {
    const d = (a, b) => Math.hypot(a[0] - b[0], (a[1] - b[1]) * Math.cos((a[0] * Math.PI) / 180));
    const total = trace.slice(1).reduce((s, p, i) => s + d(trace[i], p), 0);
    let reste = total / 2;
    for (let i = 1; i < trace.length; i++) {
        const l = d(trace[i - 1], trace[i]);
        if (l >= reste && l > 0) {
            const f = reste / l;
            return [trace[i - 1][0] + (trace[i][0] - trace[i - 1][0]) * f, trace[i - 1][1] + (trace[i][1] - trace[i - 1][1]) * f];
        }
        reste -= l;
    }
    return trace[0];
};

const echapper = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

export const carteItineraire = (donnees) => {
    let carte = null;

    return {
        async init() {
            if (!this.$refs.carte) return;
            const [module] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
            const L = module.default ?? module;
            carte = L.map(this.$refs.carte, { scrollWheelZoom: false });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
                referrerPolicy: 'strict-origin-when-cross-origin',
            }).addTo(carte);

            const limites = [];
            // Une couleur par tronçon. Quand des tracés passent par la même route, les premiers sont plus larges :
            // le suivant se dessine au milieu et les deux couleurs restent visibles.
            const nb = donnees.troncons.length;
            donnees.troncons.forEach((t, k) => {
                if (t.trace.length < 2) return;
                const largeur = t.groupe === 'approche' ? 4 : Math.min(14, 4 + 2 * (nb - 1 - k));
                L.polyline(t.trace, { color: '#fff', weight: largeur + 3, opacity: 0.9 }).addTo(carte);
                L.polyline(t.trace, { color: t.couleur, weight: largeur, opacity: 0.95, dashArray: t.groupe === 'approche' ? '8 8' : t.groupe === 'retour' ? '12 6' : null }).addTo(carte);
                limites.push(...t.trace);
                // durée du tronçon, au milieu du tracé
                const milieu = milieuDe(t.trace);
                L.marker(milieu, {
                    interactive: false,
                    keyboard: false,
                    icon: L.divIcon({
                        className: '',
                        iconSize: null,
                        html: `<span style="transform:translate(-50%,-50%);border-color:${t.couleur}" class="absolute whitespace-nowrap rounded-full border-2 bg-white px-2 py-0.5 text-[11px] font-bold text-gray-800 shadow">${echapper(t.libelle)}</span>`,
                    }),
                }).addTo(carte);
            });

            let n = 0;
            donnees.points.forEach((p) => {
                const signe = p.type === 'etape' ? String(++n) : p.type === 'arrivee' ? '⚑' : p.type === 'retour' ? '↩' : 'QP';
                const heures = [
                    p.arrivee ? `arrivée ≈ <b>${p.arrivee}</b>` : '',
                    p.depart ? `${p.type === 'depart' ? 'départ' : 'repart'} <b>${p.depart}</b>` : '',
                    p.transfert ? `retour à <b>${p.transfert}</b>` : '',
                ].filter(Boolean).join(' · ');
                L.marker([p.lat, p.lng], {
                    zIndexOffset: p.type === 'depart' ? 0 : 1000,
                    icon: L.divIcon({
                        className: '',
                        iconSize: [28, 28],
                        iconAnchor: [14, 14],
                        tooltipAnchor: [0, 0],
                        html: `<span style="background:${FONDS[p.type]}" class="flex size-7 items-center justify-center rounded-full border-2 border-white text-xs font-bold text-white shadow-md">${signe}</span>`,
                    }),
                })
                    // détail au clic ; sur la carte, seulement l'heure (lisible même quand les arrêts sont proches)
                    .bindPopup(`<div class="text-xs leading-snug"><b>${echapper(p.nom)}</b>${p.approx ? ' <span class="text-amber-700">(position approx.)</span>' : ''}${heures ? '<br>' + heures : ''}</div>`)
                    .bindTooltip(`<span class="text-xs font-bold tabular-nums">${p.type === 'depart' ? 'départ ' + (p.depart ?? '') : '≈ ' + (p.arrivee ?? '?')}</span>`, {
                        permanent: !!(p.arrivee || p.depart),
                        direction: 'right',
                        offset: [14, 0],
                        opacity: 0.95,
                    })
                    .addTo(carte);
                limites.push([p.lat, p.lng]);
            });

            if (limites.length) carte.fitBounds(limites, { padding: [40, 40], maxZoom: 15 });
        },
        destroy() {
            carte?.remove();
        },
    };
};
