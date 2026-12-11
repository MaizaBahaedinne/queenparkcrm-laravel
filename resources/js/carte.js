/**
 * Choix d'un lieu sur une carte (Leaflet, chargé seulement à la première ouverture).
 *
 *  <div wire:ignore x-data="carte({ centre: [lat, lng] })" x-on:ouvrir-carte.window="ouvrir($event.detail)">
 *
 * ouvrir({ cible, nom, coords }) → l'utilisateur cherche une adresse (OpenStreetMap / Nominatim, Tunisie)
 * ou clique sur la carte → valider() appelle $wire.placerSurCarte(cible, nom, 'lat,lng', enregistrer).
 */
const TUNISIE = [[30.2, 7.4], [37.6, 11.7]];
const dansTunisie = (lat, lng) => lat >= TUNISIE[0][0] && lat <= TUNISIE[1][0] && lng >= TUNISIE[0][1] && lng <= TUNISIE[1][1];

export function carte({ centre }) {
    let L = null;
    let instance = null;
    let marqueur = null;

    return {
        ouvert: false,
        cible: null,
        nom: '',
        coords: '',
        recherche: '',
        resultats: [],
        enregistrer: false,
        chargement: false,
        erreur: '',

        async ouvrir({ cible, nom = '', coords = '' }) {
            Object.assign(this, { cible, nom: nom || '', coords: coords || '', recherche: nom || '', resultats: [], enregistrer: false, erreur: '' });
            this.ouvert = true;
            await this.$nextTick();

            if (!L) {
                const [module] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
                L = module.default ?? module;
            }
            if (!instance) {
                instance = L.map(this.$refs.carte).setView(centre, 11);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap',
                }).addTo(instance);
                // Toujours en Tunisie : la carte ne sort pas du pays, un clic ailleurs est refusé.
                instance.setMaxBounds(TUNISIE).setMinZoom(6);
                instance.on('click', (e) => {
                    if (!dansTunisie(e.latlng.lat, e.latlng.lng)) {
                        this.erreur = 'Choisissez un endroit en Tunisie.';
                        return;
                    }
                    this.erreur = '';
                    this.placer(e.latlng.lat, e.latlng.lng);
                });
            }
            setTimeout(() => {
                instance.invalidateSize();
                const point = this.coords ? this.coords.split(',').map(Number) : null;
                if (point && point.every(Number.isFinite)) {
                    this.placer(point[0], point[1]);
                    instance.setView(point, 15);
                } else {
                    marqueur?.remove();
                    marqueur = null;
                    instance.setView(centre, 11);
                }
            }, 60);
        },

        placer(lat, lng) {
            this.coords = `${lat.toFixed(6)},${lng.toFixed(6)}`;
            if (marqueur) {
                marqueur.setLatLng([lat, lng]);
            } else {
                // cercle plutôt que l'icône par défaut (pas d'image à charger)
                marqueur = L.circleMarker([lat, lng], { radius: 10, color: '#4b1f5c', weight: 3, fillColor: '#a679ba', fillOpacity: 0.8 }).addTo(instance);
            }
        },

        async chercher() {
            const q = this.recherche.trim();
            if (q.length < 3) {
                this.erreur = 'Tapez au moins 3 lettres.';
                return;
            }
            this.chargement = true;
            this.erreur = '';
            try {
                const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=6&countrycodes=tn&accept-language=fr&q=' + encodeURIComponent(q);
                const reponse = await fetch(url, { headers: { Accept: 'application/json' } });
                this.resultats = reponse.ok ? await reponse.json() : [];
                if (!this.resultats.length) this.erreur = 'Aucun résultat : cliquez directement sur la carte.';
            } catch {
                this.erreur = 'Recherche impossible (connexion ?) : cliquez directement sur la carte.';
            } finally {
                this.chargement = false;
            }
        },

        choisirResultat(r) {
            const lat = Number(r.lat);
            const lng = Number(r.lon);
            if (!dansTunisie(lat, lng)) {
                this.erreur = 'Choisissez un endroit en Tunisie.';
                return;
            }
            this.placer(lat, lng);
            instance.setView([lat, lng], 16);
            if (!this.nom.trim()) this.nom = String(r.display_name).split(',').slice(0, 2).join(',').trim();
            this.resultats = [];
        },

        valider() {
            if (!this.coords || !this.nom.trim()) return;
            this.$wire.placerSurCarte(this.cible, this.nom.trim(), this.coords, this.enregistrer);
            this.fermer();
        },

        fermer() {
            this.ouvert = false;
        },
    };
}
