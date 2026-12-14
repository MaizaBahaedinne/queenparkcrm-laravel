/*
 * Queen Park — service worker de l'application installée (PWA).
 * Règle : les pages (données des clients, réservations) ne sont JAMAIS gardées en cache ; elles viennent toujours du serveur.
 * Seuls les fichiers du site (styles, scripts, icônes, images du site) sont gardés pour aller plus vite.
 * Sans connexion, une page « Hors ligne » remplace la page demandée.
 */
const VERSION = 'qp-v2';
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

// 🔔 Notifications push (réservations, paiements, messages des clients…) : affichées même application fermée
self.addEventListener('push', (e) => {
    let m = {};
    try { m = e.data ? e.data.json() : {}; } catch { m = { titre: e.data ? e.data.text() : '' }; }
    e.waitUntil(self.registration.showNotification(m.titre || 'Queen Park', {
        body: m.texte || '',
        icon: '/images/pwa/icone-192.png',
        badge: '/images/pwa/icone-192.png',
        tag: m.tag || undefined,
        data: { lien: m.lien || '/' },
    }));
});

// Toucher la notification : ouvre la page concernée (dans une fenêtre déjà ouverte si possible)
self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const lien = (e.notification.data && e.notification.data.lien) || '/';
    const url = new URL(lien.startsWith('/') ? lien : '/', self.location.origin).href;
    e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((fenetres) => {
        const f = fenetres.find((c) => c.url.startsWith(self.location.origin) && 'navigate' in c);
        return f ? f.navigate(url).then((c) => (c || f).focus()) : self.clients.openWindow(url);
    }));
});
