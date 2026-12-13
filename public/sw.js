/*
 * Queen Park — service worker de l'application installée (PWA).
 * Règle : les pages (données des clients, réservations) ne sont JAMAIS gardées en cache ; elles viennent toujours du serveur.
 * Seuls les fichiers du site (styles, scripts, icônes, images du site) sont gardés pour aller plus vite.
 * Sans connexion, une page « Hors ligne » remplace la page demandée.
 */
const VERSION = 'qp-v1';
const HORS_LIGNE = '/hors-ligne.html';
const A_L_AVANCE = [HORS_LIGNE, '/images/pwa/icone-192.png'];

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(VERSION).then((c) => c.addAll(A_L_AVANCE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys()
            .then((cles) => Promise.all(cles.filter((c) => c !== VERSION).map((c) => caches.delete(c))))
            .then(() => self.clients.claim()),
    );
});

/** Fichiers du site, sans données personnelles : /build (noms avec empreinte), icônes et images du site. */
function fichierDuSite(url) {
    return url.pathname.startsWith('/build/') || url.pathname.startsWith('/images/') || url.pathname.startsWith('/js/');
}

self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Pages : toujours le réseau ; hors connexion, la page « Hors ligne »
    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(() => caches.match(HORS_LIGNE)));
        return;
    }

    // Fichiers du site : le cache d'abord, mis à jour en arrière-plan
    if (fichierDuSite(url)) {
        e.respondWith(
            caches.open(VERSION).then(async (cache) => {
                const enCache = await cache.match(req);
                const reseau = fetch(req).then((rep) => {
                    if (rep.ok && rep.type === 'basic') cache.put(req, rep.clone());
                    return rep;
                }).catch(() => enCache);
                return enCache || reseau;
            }),
        );
    }
    // Le reste (Livewire, API, documents, photos des clients…) : directement le réseau, sans cache
});
