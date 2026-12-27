/**
 * 🚘 Course de la limousine en direct (comme Uber / Bolt).
 *  - courseChauffeur : écran plein du chauffeur (en arabe : carte, itinéraire, heure d'arrivée à chaque point,
 *    position du client en direct) ; la position du téléphone du chauffeur part au serveur toutes les quelques secondes ;
 *  - partageClient : page du client, qui partage sa position et voit arriver la limousine.
 * La carte est en français (fond OpenStreetMap France : noms des lieux en français quand ils existent).
 */

import { enArabe, t } from './langue';

const VIOLET = '#4B1F5C';
const CHAMPAGNE = '#C3A477';
const BLEU = '#2563eb';

/** Fond de carte et contrôles en français. */
export const carteFr = async (el, centre, zoom = 13, boutonsZoom = true) => {
    const [module] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
    const L = module.default ?? module;
    const carte = L.map(el, { zoomControl: false, attributionControl: false }).setView(centre, zoom);
    if (boutonsZoom) L.control.zoom({ position: 'topright', zoomInTitle: 'Zoom avant', zoomOutTitle: 'Zoom arrière' }).addTo(carte);
    L.control.attribution({ prefix: false, position: 'bottomleft' })
        .addAttribution('© contributeurs <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> · fond OSM France')
        .addTo(carte);
    L.tileLayer('https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', {
        subdomains: 'abc',
        maxZoom: 19,
        referrerPolicy: 'strict-origin-when-cross-origin',
    }).addTo(carte);

    return { L, carte };
};

/** Distance en mètres entre deux points [lat, lng]. */
export const metres = (a, b) => {
    const r = (x) => (x * Math.PI) / 180;
    const h = Math.sin(r(b[0] - a[0]) / 2) ** 2 + Math.cos(r(a[0])) * Math.cos(r(b[0])) * Math.sin(r(b[1] - a[1]) / 2) ** 2;

    return 6371000 * 2 * Math.asin(Math.min(1, Math.sqrt(h)));
};

/** 340 → « 340 m », 1250 → « 1,3 km » */
export const distanceTexte = (m) => {
    if (m === null || m === undefined || Number.isNaN(m)) return '';
    if (m < 1000) return (m < 100 ? Math.max(10, Math.round(m / 10) * 10) : Math.round(m / 50) * 50) + ' ' + t('m');

    return (m / 1000).toFixed(m < 10000 ? 1 : 0).replace('.', ',') + ' ' + t('km');
};

/** 75 → « 1 h 15 », 8 → « 8 min » */
export const dureeTexte = (min) => {
    if (min === null || min === undefined) return '';
    if (min < 1) return t('moins d\'1 min');
    const h = Math.floor(min / 60);

    if (h && enArabe()) return h + ' ' + t('h') + (min % 60 ? ' ' + (min % 60) + ' ' + t('min') : '');

    return h ? h + ' h ' + String(min % 60).padStart(2, '0') : min + ' ' + t('min');
};

const pastille = (L, texte, fond, taille = 30, bord = '#fff') => L.divIcon({
    className: '',
    iconSize: [taille, taille],
    iconAnchor: [taille / 2, taille / 2],
    html: `<div style="width:${taille}px;height:${taille}px;border-radius:9999px;display:flex;align-items:center;justify-content:center;font:700 ${Math.round(taille / 2.3)}px system-ui,sans-serif;color:#fff;background:${fond};border:3px solid ${bord};box-shadow:0 2px 8px rgba(0,0,0,.35)">${texte}</div>`,
});

const iconeVoiture = (L, cap) => L.divIcon({
    className: '',
    iconSize: [44, 44],
    iconAnchor: [22, 22],
    html: `<div style="width:44px;height:44px;border-radius:9999px;background:${VIOLET};border:3px solid #fff;box-shadow:0 3px 10px rgba(0,0,0,.4);display:flex;align-items:center;justify-content:center">
             <svg viewBox="0 0 24 24" width="24" height="24" style="transform:rotate(${cap ?? 0}deg);transition:transform .4s"><path fill="#fff" d="M12 2l7 19-7-4-7 4z"/></svg></div>`,
});

const iconeClient = (L) => L.divIcon({
    className: '',
    iconSize: [22, 22],
    iconAnchor: [11, 11],
    html: `<div class="qp-client-direct" style="width:22px;height:22px;border-radius:9999px;background:${BLEU};border:3px solid #fff;box-shadow:0 0 0 0 rgba(37,99,235,.6);animation:qp-pulse 1.6s infinite"></div>`,
});

// halo du client en direct
if (globalThis.document && !document.getElementById('qp-pulse-style')) {
    const s = document.createElement('style');
    s.id = 'qp-pulse-style';
    s.textContent = '@keyframes qp-pulse{0%{box-shadow:0 0 0 0 rgba(37,99,235,.55)}70%{box-shadow:0 0 0 18px rgba(37,99,235,0)}100%{box-shadow:0 0 0 0 rgba(37,99,235,0)}}';
    document.head.appendChild(s);
}

const garderEcranAllume = async () => {
    try {
        return await navigator.wakeLock?.request('screen');
    } catch {
        return null;
    }
};

export const courseChauffeur = (initial) => {
    let L = null;
    let carte = null;
    let couches = null;
    let voiture = null;
    let client = null;
    let precisionClient = null;
    let lienClient = null;
    let route = null;
    let routeFond = null;
    let ligneDirecte = null;
    let observateur = null;
    let surveillance = null;
    let minuteur = null;
    let verrou = null;
    let dernierEnvoi = 0;
    let dernierePosEnvoyee = null;
    let empreinte = '';
    let cadre = false;

    return {
        d: initial,
        ouvert: false,
        moi: null, // [lat, lng] du téléphone
        cap: null,
        gps: 'attente', // attente · ok · refuse · indisponible
        suivre: true,
        envoi: false,
        lien: null,
        message: '',
        listeOuverte: false,
        grand: false, // panneau du bas : réduit (l'essentiel) ou agrandi (étapes, client, options)
        hauteurPanneau: 0,
        glisse: null,

        get point() {
            return this.d.points[this.d.courant] ?? null;
        },
        get dernier() {
            return this.d.courant >= this.d.points.length - 1;
        },
        get instruction() {
            const liste = this.d.instructions || [];
            const i = liste.length > 1 ? liste[1] : liste[0];
            if (!i) return null;
            const ici = this.moi || (this.d.chauffeur ? [this.d.chauffeur.lat, this.d.chauffeur.lng] : null);

            return { ...i, distance: ici ? distanceTexte(metres(ici, [i.lat, i.lng])) : '' };
        },
        /** Pas d'itinéraire par la route (pas encore de position envoyée, ou serveur de route injoignable). */
        get sansTrace() {
            return this.d.etape === 'en_route' && !this.d.sur_place && this.point?.lat != null && !(this.d.trace || []).length;
        },
        get puis() {
            return (this.d.instructions || [])[2] ?? null;
        },
        distanceTexte,
        dureeTexte,

        async ouvrir() {
            this.ouvert = true;
            document.documentElement.style.overflow = 'hidden';
            await this.$nextTick();
            if (!carte) {
                try {
                    ({ L, carte } = await carteFr(this.$refs.carte, this.d.queen_park, 13, false)); // zoom aux doigts
                } catch {
                    this.message = t('La carte n\'a pas pu se charger. Vérifiez la connexion.');

                    return;
                }
                couches = L.layerGroup().addTo(carte);
                routeFond = L.polyline([], { color: '#fff', weight: 10, opacity: 0.9 }).addTo(carte);
                route = L.polyline([], { color: VIOLET, weight: 6, opacity: 0.95 }).addTo(carte);
                ligneDirecte = L.polyline([], { color: VIOLET, weight: 4, opacity: 0.8, dashArray: '2 10', lineCap: 'round' }).addTo(carte);
                carte.on('dragstart', () => { this.suivre = false; });
            } else {
                carte.invalidateSize();
            }
            // hauteur du panneau du bas : les boutons de la carte restent juste au-dessus
            if (!observateur) {
                observateur = new ResizeObserver(() => { this.hauteurPanneau = this.$refs.panneau.offsetHeight; });
                observateur.observe(this.$refs.panneau);
            }
            this.dessiner();
            this.demarrerGps();
            minuteur = setInterval(() => this.actualiser(), 10000);
            verrou = await garderEcranAllume();
        },

        /** Panneau du bas réduit / agrandi ; la carte garde la voiture visible au-dessus. */
        agrandir(oui) {
            this.grand = oui;
            if (!oui) this.$refs.panneau.scrollTop = 0;
            this.$nextTick(() => setTimeout(() => {
                const ici = this.moi || (this.d.chauffeur ? [this.d.chauffeur.lat, this.d.chauffeur.lng] : null);
                if (this.suivre && ici && this.d.etape === 'en_route') this.centrerSur(ici);
            }, 220));
        },

        debutGlisse(e) {
            this.glisse = { y: e.touches[0].clientY, haut: this.$refs.panneau.scrollTop <= 0 };
        },

        /** Glisser vers le haut : agrandir ; vers le bas (en haut de la liste) : réduire. */
        finGlisse(e) {
            if (!this.glisse) return;
            const dy = e.changedTouches[0].clientY - this.glisse.y;
            if (dy < -40 && !this.grand) this.agrandir(true);
            else if (dy > 40 && this.grand && this.glisse.haut) this.agrandir(false);
            this.glisse = null;
        },

        fermer() {
            this.ouvert = false;
            document.documentElement.style.overflow = '';
            if (surveillance !== null) navigator.geolocation.clearWatch(surveillance);
            surveillance = null;
            clearInterval(minuteur);
            verrou?.release?.();
            verrou = null;
        },

        destroy() {
            this.fermer();
            carte?.remove();
        },

        demarrerGps() {
            if (!navigator.geolocation) {
                this.gps = 'indisponible';

                return;
            }
            surveillance = navigator.geolocation.watchPosition(
                (p) => this.nouvellePosition(p),
                (e) => { this.gps = e.code === 1 ? 'refuse' : 'indisponible'; },
                { enableHighAccuracy: true, maximumAge: 3000, timeout: 20000 },
            );
        },

        async nouvellePosition(p) {
            this.gps = 'ok';
            this.moi = [p.coords.latitude, p.coords.longitude];
            if (p.coords.heading !== null && !Number.isNaN(p.coords.heading) && (p.coords.speed ?? 0) > 1) this.cap = p.coords.heading;
            this.dessinerVoiture();
            const bouge = !dernierePosEnvoyee || metres(dernierePosEnvoyee, this.moi) > 40;
            if (Date.now() - dernierEnvoi < (bouge ? 5000 : 15000)) return;
            dernierEnvoi = Date.now();
            dernierePosEnvoyee = this.moi;
            try {
                this.d = await this.$wire.position(p.coords.latitude, p.coords.longitude, p.coords.accuracy, this.cap, p.coords.speed);
                this.dessiner();
            } catch {
                // réseau coupé : la carte garde la dernière position
            }
        },

        async actualiser() {
            if (document.hidden || Date.now() - dernierEnvoi < 8000) return;
            try {
                this.d = await this.$wire.donnees();
                this.dessiner();
            } catch {
                // réseau coupé
            }
        },

        async faire(quoi) {
            if (this.envoi) return;
            if (quoi === 'terminer' && !confirm(t('Terminer la course maintenant ?'))) return;
            if (quoi === 'reprendre' && !confirm(t('Remettre la course au début (préparation) ?'))) return;
            this.envoi = true;
            try {
                this.d = await this.$wire.action(quoi);
                if (quoi === 'demarrer' || quoi === 'repartir') this.suivre = true;
                this.dessiner();
            } finally {
                this.envoi = false;
            }
            // itinéraire tout de suite depuis la position actuelle, sans attendre le prochain envoi GPS
            if (this.moi && this.d.etape === 'en_route') {
                dernierEnvoi = Date.now();
                dernierePosEnvoyee = this.moi;
                try {
                    this.d = await this.$wire.position(this.moi[0], this.moi[1], null, this.cap, null);
                    this.dessiner();
                } catch {
                    // réseau coupé
                }
            }
        },

        async envoyerLien(par) {
            this.lien ??= await this.$wire.lienClient();
            const url = par === 'sms' ? this.lien.sms : this.lien.whatsapp;
            if (url) window.open(url, '_blank', 'noopener');
            this.d.partage = true;
        },

        async copierLien() {
            this.lien ??= await this.$wire.lienClient();
            try {
                await navigator.clipboard.writeText(this.lien.url);
                this.annoncer(t('Lien copié.'));
            } catch {
                prompt(t('Lien à envoyer au client :'), this.lien.url);
            }
        },

        async utiliserPositionClient() {
            if (!confirm(t('Placer « :nom » à la position actuelle du client ?').replace(':nom', () => this.point?.nom ?? t('ce point'))
                + '\n\n' + t('Faites-le seulement après l\'avoir appelé pour vérifier qu\'il est bien au point de prise en charge.'))) return;
            const r = await this.$wire.utiliserPositionClient();
            this.annoncer(r.message ?? '');
            delete r.message;
            this.d = r;
            empreinte = '';
            this.dessiner();
        },

        annoncer(texte) {
            this.message = texte;
            setTimeout(() => { if (this.message === texte) this.message = ''; }, 5000);
        },

        navigation(app) {
            const p = this.point;
            if (!p || p.lat === null) return;
            const url = app === 'waze'
                ? `https://waze.com/ul?ll=${p.lat},${p.lng}&navigate=yes`
                : `https://www.google.com/maps/dir/?api=1&destination=${p.lat},${p.lng}&travelmode=driving`;
            window.open(url, '_blank', 'noopener');
        },

        /** Hauteur cachée par le panneau du bas (et par la barre du haut). */
        marges() {
            const bas = this.$refs.panneau?.offsetHeight ?? 0;
            const haut = this.$refs.haut?.offsetHeight ?? 0;

            return { haut: haut + 20, bas: bas + 20 };
        },

        /** Centre la carte sur un point, dans la partie visible (au-dessus du panneau). */
        centrerSur(ici, zoom = null) {
            const { haut, bas } = this.marges();
            const z = zoom ?? carte.getZoom();
            const decale = carte.unproject(carte.project(ici, z).add([0, (bas - haut) / 2]), z);
            carte.setView(decale, z, { animate: true });
        },

        recentrer() {
            this.suivre = true;
            const ici = this.moi || (this.d.chauffeur ? [this.d.chauffeur.lat, this.d.chauffeur.lng] : null);
            if (carte && ici) this.centrerSur(ici, 16);
        },

        toutVoir() {
            this.suivre = false;
            this.cadrer();
        },

        cadrer() {
            if (!carte) return;
            const tout = [
                ...this.d.points.filter((p) => p.lat !== null && p.statut !== 'fait').map((p) => [p.lat, p.lng]),
                ...(this.moi ? [this.moi] : this.d.chauffeur ? [[this.d.chauffeur.lat, this.d.chauffeur.lng]] : []),
                ...(this.d.client ? [[this.d.client.lat, this.d.client.lng]] : []),
            ];
            const { haut, bas } = this.marges();
            if (tout.length > 1) carte.fitBounds(tout, { paddingTopLeft: [40, haut], paddingBottomRight: [70, bas], maxZoom: 16 });
            else if (tout.length === 1) this.centrerSur(tout[0], 15);
        },

        dessinerVoiture() {
            if (!carte) return;
            const ici = this.moi || (this.d.chauffeur ? [this.d.chauffeur.lat, this.d.chauffeur.lng] : null);
            if (!ici) return;
            if (!voiture) voiture = L.marker(ici, { icon: iconeVoiture(L, this.cap), zIndexOffset: 1000 }).addTo(carte);
            voiture.setLatLng(ici);
            voiture.setIcon(iconeVoiture(L, this.cap ?? this.d.chauffeur?.cap));
            // en attendant l'itinéraire : pointillés en ligne droite vers le point en cours
            ligneDirecte.setLatLngs(this.sansTrace ? [ici, [this.point.lat, this.point.lng]] : []);
            if (this.suivre && this.d.etape === 'en_route') this.centrerSur(ici, Math.max(carte.getZoom(), 15));
        },

        dessiner() {
            if (!carte) return;
            // points du trajet (redessinés seulement s'ils changent)
            const e = JSON.stringify(this.d.points.map((p) => [p.lat, p.lng, p.statut]));
            if (e !== empreinte) {
                empreinte = e;
                couches.clearLayers();
                this.d.points.forEach((p, i) => {
                    if (p.lat === null) return;
                    const fait = p.statut === 'fait';
                    const courant = p.statut === 'en_cours' || p.statut === 'sur_place';
                    const texte = fait ? '✓' : p.type === 'arrivee' ? '★' : p.type === 'retour' ? '↩' : i + 1;
                    // pas de point précis : la zone (ville, gouvernorat) en pointillés
                    const style = { color: '#b45309', weight: 2, dashArray: '6 6', fillOpacity: 0.07 };
                    if (p.approx && !fait && p.contour?.length) L.polygon(p.contour, style).addTo(couches); // la ville elle-même
                    else if (p.approx && !fait) L.circle([p.lat, p.lng], { radius: p.rayon, ...style }).addTo(couches);
                    L.marker([p.lat, p.lng], {
                        icon: pastille(L, texte, fait ? '#059669' : courant ? VIOLET : '#a679ba', courant ? 38 : 30, courant ? CHAMPAGNE : '#fff'),
                        zIndexOffset: courant ? 500 : 0,
                    }).bindTooltip(p.nom + (p.approx ? ' · ' + t('zone approximative :') + ' ' + p.zone : '')).addTo(couches);
                });
            }
            route.setLatLngs(this.d.trace || []);
            routeFond.setLatLngs(this.d.trace || []);

            // client en direct : point bleu, cercle de précision, pointillés vers le point en cours
            const c = this.d.client;
            if (c) {
                if (!client) {
                    client = L.marker([c.lat, c.lng], { icon: iconeClient(L), zIndexOffset: 900 }).bindTooltip(t('Client (en direct)')).addTo(carte);
                    precisionClient = L.circle([c.lat, c.lng], { radius: c.precision || 0, color: BLEU, weight: 1, fillOpacity: 0.08 }).addTo(carte);
                    lienClient = L.polyline([], { color: BLEU, weight: 2, dashArray: '6 6' }).addTo(carte);
                }
                client.setLatLng([c.lat, c.lng]);
                precisionClient.setLatLng([c.lat, c.lng]).setRadius(c.precision || 0);
                const p = this.point;
                lienClient.setLatLngs(p && p.lat !== null ? [[c.lat, c.lng], [p.lat, p.lng]] : []);
            } else if (client) {
                [client, precisionClient, lienClient].forEach((x) => x.remove());
                client = precisionClient = lienClient = null;
            }

            this.dessinerVoiture();
            if (!cadre) {
                this.cadrer();
                cadre = true;
            }
        },
    };
};

export const partageClient = (initial) => {
    let L = null;
    let carte = null;
    let voiture = null;
    let moiMarqueur = null;
    let cible = null;
    let surveillance = null;
    let minuteur = null;
    let dernierEnvoi = 0;
    let cadre = 0;

    return {
        d: initial,
        partage: false,
        moi: null,
        erreur: '',

        dureeTexte,

        async init() {
            if (this.d.statut === 'expire') return;
            try {
                const centre = this.d.cible ?? (this.d.chauffeur ? [this.d.chauffeur.lat, this.d.chauffeur.lng] : [36.8, 10.18]);
                ({ L, carte } = await carteFr(this.$refs.carte, centre, 13));
                setTimeout(() => carte.invalidateSize(), 300); // la carte prend sa hauteur après la mise en page
            } catch {
                // la page marche sans carte
            }
            this.dessiner();
            minuteur = setInterval(() => this.actualiser(), 10000);
            window.addEventListener('pagehide', () => this.couper());
        },

        destroy() {
            this.couper();
            clearInterval(minuteur);
            carte?.remove();
        },

        couper() {
            if (surveillance !== null) navigator.geolocation.clearWatch(surveillance);
            surveillance = null;
        },

        partager() {
            this.erreur = '';
            if (!navigator.geolocation) {
                this.erreur = 'Votre téléphone ne permet pas de partager la position depuis ce navigateur.';

                return;
            }
            surveillance = navigator.geolocation.watchPosition(
                async (p) => {
                    this.partage = true;
                    this.moi = [p.coords.latitude, p.coords.longitude];
                    this.dessiner();
                    if (Date.now() - dernierEnvoi < 8000) return;
                    dernierEnvoi = Date.now();
                    try {
                        this.d = await this.$wire.envoyer(p.coords.latitude, p.coords.longitude, p.coords.accuracy);
                        if (this.d.statut === 'termine' || this.d.statut === 'expire') this.couper();
                        this.dessiner();
                    } catch {
                        // réseau coupé : nouvel essai à la prochaine position
                    }
                },
                (e) => {
                    this.partage = false;
                    this.erreur = e.code === 1
                        ? 'La localisation est refusée. Autorisez-la pour ce site dans les réglages du navigateur, puis réessayez.'
                        : 'Position introuvable. Activez la localisation (GPS) du téléphone, puis réessayez.';
                },
                { enableHighAccuracy: true, maximumAge: 5000, timeout: 30000 },
            );
        },

        async arreter() {
            this.couper();
            this.partage = false;
            this.moi = null;
            try {
                this.d = await this.$wire.arreter();
            } catch {
                // rien
            }
            this.dessiner();
        },

        async actualiser() {
            if (document.hidden || Date.now() - dernierEnvoi < 8000) return;
            try {
                this.d = await this.$wire.etat();
                if (this.d.statut === 'expire') this.couper();
                this.dessiner();
            } catch {
                // réseau coupé
            }
        },

        dessiner() {
            if (!carte) return;
            const ch = this.d.chauffeur;
            if (ch) {
                if (!voiture) voiture = L.marker([ch.lat, ch.lng], { icon: iconeVoiture(L, ch.cap), zIndexOffset: 1000 }).bindTooltip('Votre limousine').addTo(carte);
                voiture.setLatLng([ch.lat, ch.lng]).setIcon(iconeVoiture(L, ch.cap));
            } else if (voiture) {
                voiture.remove();
                voiture = null;
            }
            if (this.d.cible) {
                if (!cible) cible = L.marker(this.d.cible, { icon: pastille(L, '★', VIOLET, 30, CHAMPAGNE) }).bindTooltip('Point de prise en charge').addTo(carte);
                cible.setLatLng(this.d.cible);
            }
            if (this.moi) {
                if (!moiMarqueur) moiMarqueur = L.marker(this.moi, { icon: iconeClient(L), zIndexOffset: 900 }).bindTooltip('Vous').addTo(carte);
                moiMarqueur.setLatLng(this.moi);
            } else if (moiMarqueur) {
                moiMarqueur.remove();
                moiMarqueur = null;
            }
            // recadré à chaque fois qu'un nouvel élément apparaît (limousine, point, vous)
            const tout = [...(ch ? [[ch.lat, ch.lng]] : []), ...(this.d.cible ? [this.d.cible] : []), ...(this.moi ? [this.moi] : [])];
            if (tout.length > cadre) {
                if (tout.length > 1) carte.fitBounds(tout, { padding: [50, 50], maxZoom: 16 });
                else carte.setView(tout[0], 15);
                cadre = tout.length;
            }
        },
    };
};

/**
 * Accueil de l'espace client : la course en direct (limousine, route devant elle, points faits / à venir).
 * Vérifie toutes les 15 secondes ; la carte se crée quand la course commence.
 */
export const suiviCourseClient = (initial) => {
    let L = null;
    let carte = null;
    let voiture = null;
    let route = null;
    let routeFond = null;
    let marqueurs = [];
    let minuteur = null;
    let cadre = '';

    return {
        d: initial,
        dureeTexte,

        init() {
            this.preparer();
            minuteur = setInterval(() => this.actualiser(), 15000);
        },

        destroy() {
            clearInterval(minuteur);
            carte?.remove();
        },

        async preparer() {
            if (this.d.statut === 'bientot' || carte) return this.dessiner();
            await this.$nextTick(); // la carte doit être visible pour prendre sa taille
            try {
                const p = this.d.points.find((x) => x.lat !== null);
                ({ L, carte } = await carteFr(this.$refs.carte, p ? [p.lat, p.lng] : [36.8, 10.18], 12));
                setTimeout(() => carte.invalidateSize(), 300);
            } catch {
                // l'avancement s'affiche aussi sans carte
            }
            this.dessiner();
        },

        async actualiser() {
            if (document.hidden) return;
            try {
                this.d = await this.$wire.etat();
                await this.preparer();
            } catch {
                // réseau coupé : nouvel essai dans 15 s
            }
        },

        dessiner() {
            if (!carte) return;
            marqueurs.forEach((m) => m.remove());
            marqueurs = [];
            this.d.points.forEach((p, i) => {
                if (p.lat === null) return;
                const fond = p.statut === 'fait' ? '#059669' : p.statut === 'a_venir' ? '#9ca3af' : VIOLET;
                const texte = p.statut === 'fait' ? '✓' : p.type === 'arrivee' ? '★' : p.type === 'retour' ? '↩' : String(i + 1);
                marqueurs.push(L.marker([p.lat, p.lng], { icon: pastille(L, texte, fond, 30, p.statut === 'en_cours' || p.statut === 'sur_place' ? CHAMPAGNE : '#fff') })
                    .bindTooltip(p.nom + (p.eta && p.statut !== 'fait' ? ' · ≈ ' + p.eta : ''))
                    .addTo(carte));
            });
            const trace = this.d.trace ?? [];
            if (trace.length > 1) {
                if (!route) {
                    routeFond = L.polyline(trace, { color: '#fff', weight: 9, opacity: 0.9 }).addTo(carte);
                    route = L.polyline(trace, { color: VIOLET, weight: 5, opacity: 0.95 }).addTo(carte);
                }
                routeFond.setLatLngs(trace);
                route.setLatLngs(trace);
            } else if (route) {
                route.remove();
                routeFond.remove();
                route = routeFond = null;
            }
            const ch = this.d.chauffeur;
            if (ch) {
                if (!voiture) voiture = L.marker([ch.lat, ch.lng], { icon: iconeVoiture(L, ch.cap), zIndexOffset: 1000 }).bindTooltip('Votre limousine').addTo(carte);
                voiture.setLatLng([ch.lat, ch.lng]).setIcon(iconeVoiture(L, ch.cap));
            } else if (voiture) {
                voiture.remove();
                voiture = null;
            }
            // cadrage : la limousine et le prochain point (ou tout le trajet) ; recadré quand le point visé change
            const courant = this.d.points.find((p) => p.statut === 'en_cours' || p.statut === 'sur_place');
            const tout = [...(ch ? [[ch.lat, ch.lng]] : []), ...(courant && courant.lat !== null ? [[courant.lat, courant.lng]] : [])];
            const vue = tout.length ? tout : this.d.points.filter((p) => p.lat !== null).map((p) => [p.lat, p.lng]);
            const cle = this.d.statut + '|' + (courant?.nom ?? '') + '|' + (ch ? 1 : 0);
            if (vue.length && cle !== cadre) {
                if (vue.length > 1) carte.fitBounds(vue, { padding: [50, 50], maxZoom: 16 });
                else carte.setView(vue[0], 15);
                cadre = cle;
            }
        },
    };
};
