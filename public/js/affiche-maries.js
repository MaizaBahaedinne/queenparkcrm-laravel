/**
 * 💍 Affiche des mariés (écran d'accueil de la salle) : dessinée en 1080 × 1920, puis tournée pour l'écran vertical (image 1920 × 1080).
 * Charte Queen Park : haut violet sur la photo de la salle (nom de l'espace en arabe), pastille champagne du type d'événement, prénoms en violet,
 * trois cartes jour / date / heure, puis le pied : QR code vers le site, téléphones, réseaux sociaux.
 *
 * d = { prefixe, salle, photo (photo de la salle, en fond du haut), type, noms: [nom1, nom2?], jourSemaine, jour, mois, annee, heure, logo, q,
 *       telephones: [..], reseau: 'queenparktunisie', reseaux: ['instagram', 'facebook', 'tiktok'], site, qr: [[bool]] }
 */
window.QPAffiche = (function () {
    var L = 1080, H = 1920;
    var VIOLET = '#4b1f5c', NUIT = '#211527', OR = '#c3a477', OR_FONCE = '#8a6d46', IVOIRE = '#ede5dc', PERLE = '#f8f5f0';
    var ICONES = { telephone: '', instagram: '', facebook: '', tiktok: '', site: '' };

    function arabe(t) { return /[؀-ۿ]/.test(t); }
    function dore(c, x1, x2) {
        var g = c.createLinearGradient(x1, 0, x2, 0);
        ['#9c7b4c', '#e3c897', '#c3a477', '#f1dfba', '#9c7b4c'].forEach(function (k, i) { g.addColorStop(i / 4, k); });
        return g;
    }
    function espace(c, px) { if ('letterSpacing' in c) c.letterSpacing = px + 'px'; }
    // plus grande taille (≤ max) pour que le texte tienne dans la largeur
    function taille(c, texte, poids, famille, max, large) {
        var s = max;
        do { c.font = poids + ' ' + s + 'px ' + famille; s -= 2; } while (c.measureText(texte).width > large && s > 20);
        return s + 2;
    }
    function rond(c, x, y, l, h, r) { c.beginPath(); c.roundRect(x, y, l, h, r); }

    // ── Haut violet : logo, nom de l'espace en arabe ──
    function haut(c, d, q, photo) {
        c.save();
        c.beginPath(); c.moveTo(0, 0); c.lineTo(L, 0); c.lineTo(L, 690);
        c.bezierCurveTo(L, 790, L * .72, 860, L / 2, 860); c.bezierCurveTo(L * .28, 860, 0, 790, 0, 690); c.closePath();
        c.fillStyle = VIOLET; c.fill(); c.clip();
        // Photo de la salle en fond (recadrée pour couvrir), sous un voile violet qui garde le texte lisible
        if (photo) {
            var e = Math.max(L / photo.naturalWidth, 860 / photo.naturalHeight);
            c.drawImage(photo, (L - photo.naturalWidth * e) / 2, (860 - photo.naturalHeight * e) / 2, photo.naturalWidth * e, photo.naturalHeight * e);
        }
        var g = c.createLinearGradient(0, 0, L * .55, 900);
        g.addColorStop(0, photo ? 'rgba(90,42,108,.78)' : '#5a2a6c'); g.addColorStop(.45, photo ? 'rgba(75,31,92,.72)' : VIOLET); g.addColorStop(1, photo ? 'rgba(33,21,39,.9)' : NUIT);
        c.fillStyle = g; c.fillRect(0, 0, L, 900);
        if (q) { c.globalAlpha = .1; var hq = 760, lq = hq * q.naturalWidth / q.naturalHeight; c.drawImage(q, L - lq * .62, 40, lq, hq); c.globalAlpha = 1; }
        c.restore();

        if (q) { var h = 150, l = h * q.naturalWidth / q.naturalHeight; c.drawImage(q, (L - l) / 2, 92, l, h); }
        c.textAlign = 'center'; c.textBaseline = 'alphabetic';
        c.fillStyle = OR; c.font = '500 24px Poppins, sans-serif'; espace(c, 14);
        c.fillText('QUEEN PARK', L / 2 + 7, 288); espace(c, 0);

        c.direction = 'rtl';
        c.fillStyle = dore(c, 380, 700); c.font = '400 56px "Aref Ruqaa", serif'; c.fillText(d.prefixe, L / 2, 396);
        var s = taille(c, d.salle, 700, '"Aref Ruqaa", serif', 150, 860);
        c.fillStyle = '#ffffff'; c.font = '700 ' + s + 'px "Aref Ruqaa", serif'; c.fillText(d.salle, L / 2, 560);
        c.direction = 'ltr';
    }

    // ── Pastille du type d'événement, à cheval sur la courbe ──
    function type(c, d) {
        if (!d.type) return;
        var t = d.type.toUpperCase();
        c.font = '600 32px Poppins, sans-serif'; espace(c, 14);
        var l = Math.min(860, c.measureText(t).width + 110), x = (L - l) / 2, y = 812;
        c.save(); c.shadowColor = 'rgba(33,21,39,.35)'; c.shadowBlur = 40; c.shadowOffsetY = 16;
        rond(c, x, y, l, 92, 46); c.fillStyle = OR; c.fill(); c.restore();
        c.fillStyle = NUIT; c.textAlign = 'center'; c.fillText(t, L / 2 + 7, y + 58); espace(c, 0);
    }

    // ── Prénoms : grands, en violet ; « & » doré en italique ──
    function noms(c, d) {
        var liste = d.noms.slice(0, 2), deux = liste.length > 1, max = deux ? 150 : 180;
        var police = function (n) { return arabe(n) ? '"Amiri", serif' : 'Poppins, sans-serif'; };
        var tailles = liste.map(function (n) { return taille(c, n, arabe(n) ? 700 : 600, police(n), max, 900); });
        var y0 = deux ? 1025 : 1160;
        c.textAlign = 'center'; c.fillStyle = VIOLET;
        liste.forEach(function (n, i) {
            c.font = (arabe(n) ? 700 : 600) + ' ' + tailles[i] + 'px ' + police(n);
            c.fillText(n, L / 2, i === 0 ? y0 + tailles[0] * .36 : 1300);
        });
        if (deux) { c.fillStyle = dore(c, 480, 600); c.font = 'italic 400 130px "Cormorant Garamond", Georgia, serif'; c.fillText('&', L / 2, 1180); }
    }

    // ── Trois cartes : jour, date, heure ──
    function cartes(c, d) {
        var y = 1376, h = 150, g = 22, xs = [104, 0, 0], ls = [250, 360, 250];
        xs[1] = xs[0] + ls[0] + g; xs[2] = xs[1] + ls[1] + g;
        var contenu = [[d.jourSemaine, d.jour], ['Date', d.mois + ' ' + d.annee], ['Heure', d.heure || '—']];
        contenu.forEach(function (k, i) {
            c.save(); c.shadowColor = 'rgba(75,31,92,.22)'; c.shadowBlur = 36; c.shadowOffsetY = 14;
            rond(c, xs[i], y, ls[i], h, 30); c.fillStyle = '#ffffff'; c.fill(); c.restore();
            rond(c, xs[i], y, ls[i], h, 30); c.strokeStyle = IVOIRE; c.lineWidth = 2; c.stroke();
            c.textAlign = 'center'; c.fillStyle = OR_FONCE; c.font = '500 21px Poppins, sans-serif'; espace(c, 6);
            c.fillText(String(k[0]).toUpperCase(), xs[i] + ls[i] / 2 + 3, y + 50); espace(c, 0);
            var s = taille(c, k[1], 600, 'Poppins, sans-serif', 60, ls[i] - 36);
            c.fillStyle = VIOLET; c.font = '600 ' + s + 'px Poppins, sans-serif'; c.fillText(k[1], xs[i] + ls[i] / 2, y + 116);
        });
    }

    // ── Pied : QR code vers le site, téléphones, réseaux sociaux ──
    function pied(c, d) {
        var y = 1566;
        var g = c.createLinearGradient(104, 0, L - 104, 0);
        g.addColorStop(0, 'rgba(195,164,119,0)'); g.addColorStop(.5, OR); g.addColorStop(1, 'rgba(195,164,119,0)');
        c.fillStyle = g; c.fillRect(104, y, L - 208, 2);

        // QR code dans une carte blanche
        var qx = 104, qy = y + 38, ql = 220;
        c.save(); c.shadowColor = 'rgba(75,31,92,.2)'; c.shadowBlur = 30; c.shadowOffsetY = 10;
        rond(c, qx, qy, ql, ql, 26); c.fillStyle = '#ffffff'; c.fill(); c.restore();
        if (d.qr && d.qr.length) {
            var n = d.qr.length, m = 20, cel = (ql - 2 * m) / n;
            c.fillStyle = NUIT;
            for (var r = 0; r < n; r++) for (var k = 0; k < n; k++) if (d.qr[r][k]) c.fillRect(qx + m + k * cel, qy + m + r * cel, cel + .4, cel + .4);
        }

        // Coordonnées
        var x = qx + ql + 60, ligne = y + 90;
        c.textAlign = 'left';
        function info(icone, texte, taillePolice, couleur, poids) {
            c.fillStyle = OR; c.font = '34px "bootstrap-icons"'; c.fillText(icone, x, ligne);
            c.fillStyle = couleur; c.font = (poids || 500) + ' ' + taillePolice + 'px Poppins, sans-serif'; c.fillText(texte, x + 56, ligne - 2);
        }
        (d.telephones || []).slice(0, 2).forEach(function (t) { info(ICONES.telephone, t, 40, VIOLET, 600); ligne += 62; });
        if (d.reseau) {
            c.fillStyle = OR; c.font = '34px "bootstrap-icons"';
            var ix = x;
            (d.reseaux || []).forEach(function (r) { if (ICONES[r]) { c.fillText(ICONES[r], ix, ligne); ix += 50; } });
            c.fillStyle = NUIT; c.font = '500 30px Poppins, sans-serif'; c.fillText('@' + d.reseau, ix + 10, ligne - 3);
            ligne += 58;
        }
        if (d.site) info(ICONES.site, d.site, 30, NUIT, 500);
        c.fillStyle = OR_FONCE; c.font = '500 18px Poppins, sans-serif'; espace(c, 5);
        c.textAlign = 'center'; c.fillText('SCANNEZ · NOTRE SITE', qx + ql / 2 + 2, qy + ql + 38); espace(c, 0);
    }

    function dessiner(c, d, images) {
        c.fillStyle = PERLE; c.fillRect(0, 0, L, H);
        haut(c, d, images.q, images.photo);
        type(c, d);
        noms(c, d);
        cartes(c, d);
        pied(c, d);
    }

    function image(src) {
        return new Promise(function (ok) { if (!src) return ok(null); var i = new Image(); i.onload = function () { ok(i); }; i.onerror = function () { ok(null); }; i.src = src; });
    }

    return {
        /** Dessine dans le canvas ; tourne = true : couchée pour l'écran vertical */
        rendre: async function (canvas, d, tourne) {
            var textes = d.noms.join('') + d.salle + d.prefixe + (d.type || '') + 'AÉ0@&';
            await Promise.all(['700 90px "Amiri"', '400 90px "Aref Ruqaa"', '700 90px "Aref Ruqaa"', '600 90px Poppins', '500 90px Poppins',
                'italic 400 90px "Cormorant Garamond"', '34px "bootstrap-icons"']
                .map(function (f) { return document.fonts.load(f, textes + Object.values(ICONES).join('')).catch(function () {}); }));
            var q = await image(d.q), photo = await image(d.photo);
            canvas.width = tourne ? H : L; canvas.height = tourne ? L : H;
            var c = canvas.getContext('2d');
            if (tourne) { c.translate(0, L); c.rotate(-Math.PI / 2); }
            dessiner(c, d, { q: q, photo: photo });
        }
    };
})();
