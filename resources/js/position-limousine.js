/**
 * Espace client : le couple place le point 1, 2… du trajet de sa limousine (carte Leaflet ou « ma position »).
 *
 *  <div x-data="positionLimousine({ positions: [[lat, lng] | null, …] })">
 *
 * enregistrer() appelle $wire.placer(point, lat, lng).
 */
export function positionLimousine({ positions }) {
    let L = null;
    let instance = null;
    let repere = null;

    return {
        point: 0,
        lat: null,
        lng: null,
        info: 'Touchez la carte à l’endroit exact. Touchez ailleurs pour corriger.',
        recherche: false,
        envoi: false,

        async init() {
            if (instance) return;
            try {
                const [module] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
                L = module.default ?? module;
                instance = L.map(this.$refs.carte).setView([36.8065, 10.1815], 11);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap',
                    referrerPolicy: 'strict-origin-when-cross-origin',
                }).addTo(instance);
                instance.on('click', (e) => this.placer(e.latlng.lat, e.latlng.lng));
            } catch {
                this.info = 'La carte ne s’affiche pas. Utilisez « ma position ».';
            }
            this.montrer();
            this.$watch('point', () => this.montrer());
        },

        placer(lat, lng, zoom) {
            this.lat = lat;
            this.lng = lng;
            if (!instance) return;
            if (!repere) {
                repere = L.circleMarker([lat, lng], { radius: 11, color: '#4b1f5c', weight: 3, fillColor: '#a679ba', fillOpacity: 0.85 }).addTo(instance);
            } else {
                repere.setLatLng([lat, lng]);
            }
            if (zoom) instance.setView([lat, lng], zoom);
        },

        montrer() {
            const p = positions[this.point] ?? null;
            if (p) {
                this.placer(p[0], p[1], 16);
                return;
            }
            repere?.remove();
            repere = null;
            this.lat = this.lng = null;
        },

        maPosition() {
            const non = 'Votre position n’est pas disponible. Autorisez la localisation, ou touchez la carte à l’endroit exact.';
            if (!navigator.geolocation || !window.isSecureContext) {
                this.info = non;
                return;
            }
            this.recherche = true;
            this.info = 'Recherche de votre position…';
            navigator.geolocation.getCurrentPosition(
                (p) => {
                    this.recherche = false;
                    this.placer(p.coords.latitude, p.coords.longitude, 17);
                    this.info = `Position trouvée (à ${Math.round(p.coords.accuracy)} m près). Touchez la carte pour corriger, puis enregistrez.`;
                },
                () => {
                    this.recherche = false;
                    this.info = non;
                },
                { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 },
            );
        },

        async enregistrer() {
            if (this.lat === null || this.envoi) return;
            this.envoi = true;
            try {
                const r = await this.$wire.placer(this.point, this.lat, this.lng);
                if (r?.ok) positions[this.point] = [this.lat, this.lng];
            } finally {
                this.envoi = false;
            }
        },
    };
}
