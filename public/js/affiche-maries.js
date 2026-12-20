/**
 * 💍 Affiche des mariés (écran d'accueil de la salle) : dessinée en 1080 × 1920, puis tournée pour l'écran vertical (image 1920 × 1080).
 * Charte Queen Park : haut violet réduit sur la photo de la salle (« فضاء » + nom de l'espace en arabe sur une ligne), pastille champagne du type d'événement, prénoms en violet,
 * trois cartes jour / date / heure, puis un bandeau aubergine : petit QR code vers le site, téléphones, réseaux sociaux.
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

    // ── Haut violet (photo de la salle sous un voile) : logo, nom de l'espace en arabe ──
    var BAS = 640, BORD = 540;
    function haut(c, d, q, photo) {
        c.save();
        c.beginPath(); c.moveTo(0, 0); c.lineTo(L, 0); c.lineTo(L, BORD);
        c.bezierCurveTo(L, BORD + 70, L * .72, BAS, L / 2, BAS); c.bezierCurveTo(L * .28, BAS, 0, BORD + 70, 0, BORD); c.closePath();
        c.fillStyle = VIOLET; c.fill(); c.clip();
        if (photo) {
            var e = Math.max(L / photo.naturalWidth, BAS / photo.naturalHeight);
            c.drawImage(photo, (L - photo.naturalWidth * e) / 2, (BAS - photo.naturalHeight * e) / 2, photo.naturalWidth * e, photo.naturalHeight * e);
        }
        var g = c.createLinearGradient(0, 0, L * .4, BAS);
        g.addColorStop(0, photo ? 'rgba(90,42,108,.8)' : '#5a2a6c'); g.addColorStop(.5, photo ? 'rgba(75,31,92,.74)' : VIOLET); g.addColorStop(1, photo ? 'rgba(33,21,39,.9)' : NUIT);
        c.fillStyle = g; c.fillRect(0, 0, L, BAS);
        c.restore();

        if (q) { var h = 112, l = h * q.naturalWidth / q.naturalHeight; c.drawImage(q, (L - l) / 2, 54, l, h); }
        c.textAlign = 'center'; c.textBaseline = 'alphabetic';
        c.fillStyle = OR; c.font = '500 22px Poppins, sans-serif'; espace(c, 14);
        c.fillText('QUEEN PARK', L / 2 + 7, 214); espace(c, 0);

        // « فضاء » doré + nom de l'espace en blanc, sur une seule ligne, même police
        var police = '"El Messiri", "Amiri", serif', pre = d.prefixe ? d.prefixe + ' ' : '';
        var s = taille(c, pre + d.salle, 700, police, 190, 960);
        c.font = '700 ' + s + 'px ' + police; c.direction = 'rtl'; c.textAlign = 'right';
        var lp = pre ? c.measureText(pre).width : 0, droite = (L + lp + c.measureText(d.salle).width) / 2, y = 405 + s * .3;
        if (pre) { c.fillStyle = dore(c, droite - lp, droite); c.fillText(pre, droite, y); }
        c.fillStyle = '#ffffff'; c.fillText(d.salle, droite - lp, y);
        c.direction = 'ltr'; c.textAlign = 'center';
    }

    // ── Pastille du type d'événement, à cheval sur la courbe ──
    function type(c, d) {
        if (!d.type) return;
        var t = d.type.toUpperCase();
        c.font = '600 30px Poppins, sans-serif'; espace(c, 14);
        var l = Math.min(860, c.measureText(t).width + 110), x = (L - l) / 2, y = BAS - 44;
        c.save(); c.shadowColor = 'rgba(33,21,39,.35)'; c.shadowBlur = 40; c.shadowOffsetY = 16;
        rond(c, x, y, l, 88, 44); c.fillStyle = OR; c.fill(); c.restore();
        c.fillStyle = NUIT; c.textAlign = 'center'; c.fillText(t, L / 2 + 7, y + 55); espace(c, 0);
    }

    // ── Prénoms : très grands, en violet ; « & » doré en italique ──
    function noms(c, d) {
        var liste = d.noms.slice(0, 2), deux = liste.length > 1, max = deux ? 200 : 230;
        var police = function (n) { return arabe(n) ? '"Amiri", serif' : 'Poppins, sans-serif'; };
        var tailles = liste.map(function (n) { return taille(c, n, arabe(n) ? 700 : 600, police(n), max, 960); });
        c.textAlign = 'center'; c.fillStyle = VIOLET;
        liste.forEach(function (n, i) {
            c.font = (arabe(n) ? 700 : 600) + ' ' + tailles[i] + 'px ' + police(n);
            c.fillText(n, L / 2, deux ? (i === 0 ? 960 : 1280) : 1100);
        });
        if (deux) { c.fillStyle = dore(c, 470, 610); c.font = 'italic 400 150px "Cormorant Garamond", Georgia, serif'; c.fillText('&', L / 2, 1112); }
    }

    // ── Trois cartes : jour, date, heure ──
    function cartes(c, d) {
        var y = 1392, h = 150, g = 22, xs = [104, 0, 0], ls = [250, 360, 250];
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

    // ── Pied : bandeau aubergine arrondi, petit QR code vers le site, puis téléphones et réseaux ──
    function pied(c, d) {
        var sommet = 1650, bord = 1700;
        c.save();
        c.beginPath(); c.moveTo(0, H); c.lineTo(0, bord);
        c.bezierCurveTo(0, bord - 40, L * .28, sommet, L / 2, sommet); c.bezierCurveTo(L * .72, sommet, L, bord - 40, L, bord); c.lineTo(L, H); c.closePath();
        var g = c.createLinearGradient(0, sommet, 0, H); g.addColorStop(0, VIOLET); g.addColorStop(1, NUIT);
        c.fillStyle = g; c.fill();
        c.restore();

        // QR code (petit) dans une carte blanche
        var ql = 150, qx = 104, qy = 1728;
        rond(c, qx, qy, ql, ql, 20); c.fillStyle = '#ffffff'; c.fill();
        if (d.qr && d.qr.length) {
            var n = d.qr.length, m = 12, cel = (ql - 2 * m) / n;
            c.fillStyle = NUIT;
            for (var r = 0; r < n; r++) for (var k = 0; k < n; k++) if (d.qr[r][k]) c.fillRect(qx + m + k * cel, qy + m + r * cel, cel + .4, cel + .4);
        }

        var x = qx + ql + 44;
        c.textAlign = 'left';
        c.fillStyle = OR; c.font = '500 17px Poppins, sans-serif'; espace(c, 5);
        c.fillText('SCANNEZ · DÉCOUVREZ NOTRE SITE', x, qy + 24); espace(c, 0);

        var tel = (d.telephones || []).slice(0, 2).join('   ·   ');
        if (tel) {
            c.fillStyle = OR; c.font = '26px "bootstrap-icons"'; c.fillText(ICONES.telephone, x, qy + 82);
            c.fillStyle = '#ffffff'; c.font = '600 ' + taille(c, tel, 600, 'Poppins, sans-serif', 30, L - x - 140) + 'px Poppins, sans-serif';
            c.fillText(tel, x + 42, qy + 80);
        }

        var ix = x, ligne = qy + 138;
        c.fillStyle = OR; c.font = '26px "bootstrap-icons"';
        if (d.reseau) {
            (d.reseaux || []).forEach(function (r) { if (ICONES[r]) { c.fillText(ICONES[r], ix, ligne); ix += 38; } });
            c.fillStyle = IVOIRE; c.font = '500 24px Poppins, sans-serif'; c.fillText('@' + d.reseau, ix + 6, ligne - 2);
            ix += 6 + c.measureText('@' + d.reseau).width + 40;
        }
        if (d.site) {
            c.fillStyle = OR; c.font = '26px "bootstrap-icons"'; c.fillText(ICONES.site, ix, ligne);
            c.fillStyle = IVOIRE; c.font = '500 24px Poppins, sans-serif'; c.fillText(d.site, ix + 38, ligne - 2);
        }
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
            await Promise.all(['700 90px "Amiri"', '700 90px "El Messiri"', '600 90px Poppins', '500 90px Poppins',
                'italic 400 90px "Cormorant Garamond"', '26px "bootstrap-icons"']
                .map(function (f) { return document.fonts.load(f, textes + Object.values(ICONES).join('')).catch(function () {}); }));
            var q = await image(d.q), photo = await image(d.photo);
            canvas.width = tourne ? H : L; canvas.height = tourne ? L : H;
            var c = canvas.getContext('2d');
            if (tourne) { c.translate(0, L); c.rotate(-Math.PI / 2); }
            dessiner(c, d, { q: q, photo: photo });
        }
    };
})();
