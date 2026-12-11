/**
 * 💍 Affiche des mariés (écran d'accueil) : dessinée en 1080 × 1920, puis tournée pour l'écran vertical (image 1920 × 1080).
 * d = { prefixe, salle, noms: [nom1, nom2?], jour, mois, annee, logo }
 */
window.QPAffiche = (function () {
    var L = 1080, H = 1920, OR = ['#8a6314', '#d9b44a', '#f3dc8f', '#c2952b', '#8a6314'];

    function hasard(graine) { return function () { graine = (graine * 16807) % 2147483647; return (graine - 1) / 2147483646; }; }
    function arabe(t) { return /[؀-ۿ]/.test(t); }
    function police(t, taille) { return arabe(t) ? '700 ' + taille + 'px "Amiri", "Times New Roman", serif' : '600 ' + taille + 'px "Playfair Display", Georgia, serif'; }
    function or(c, x1, y1, x2, y2) { var g = c.createLinearGradient(x1, y1, x2, y2); OR.forEach(function (k, i) { g.addColorStop(i / (OR.length - 1), k); }); return g; }

    // --- fleurs ---
    function petale(c, long, large, base, bout) {
        var g = c.createLinearGradient(0, 0, 0, -long);
        g.addColorStop(0, base); g.addColorStop(.55, bout); g.addColorStop(1, '#fffdfa');
        c.beginPath(); c.moveTo(0, 0);
        c.bezierCurveTo(-large * .75, -long * .25, -large * .8, -long * .95, -large * .12, -long);
        c.bezierCurveTo(0, -long * .96, 0, -long * .96, large * .12, -long);
        c.bezierCurveTo(large * .8, -long * .95, large * .75, -long * .25, 0, 0);
        c.fillStyle = g; c.fill();
    }
    function rose(c, x, y, r, rnd, ton) {
        c.save(); c.translate(x, y); c.rotate(rnd() * 6.28);
        c.shadowColor = 'rgba(120,80,60,.28)'; c.shadowBlur = r * .09; c.shadowOffsetY = r * .02;
        [[9, 1, .62], [8, .84, .58], [7, .67, .5], [6, .5, .42], [5, .34, .32], [4, .2, .2]].forEach(function (a, k) {
            for (var i = 0; i < a[0]; i++) {
                c.save(); c.rotate((i + k * .5) * 6.283 / a[0] + (rnd() - .5) * .18);
                petale(c, r * a[1] * (.94 + rnd() * .1), r * a[2], ton[0], ton[1]); c.restore();
            }
        });
        c.restore();
    }
    function feuille(c, long, large, vert) {
        var g = c.createLinearGradient(-large, 0, large, 0);
        g.addColorStop(0, vert[0]); g.addColorStop(.5, vert[1]); g.addColorStop(.52, vert[0]); g.addColorStop(1, vert[2]);
        c.beginPath(); c.moveTo(0, 0); c.bezierCurveTo(-large, -long * .35, -large * .7, -long * .8, 0, -long); c.bezierCurveTo(large * .7, -long * .8, large, -long * .35, 0, 0);
        c.fillStyle = g; c.fill();
    }
    // branche courbe : feuilles par paires, de plus en plus petites
    function branche(c, x, y, angle, long, courbe, taille, vert, rnd, dore) {
        c.save(); c.translate(x, y); c.rotate(angle);
        var n = Math.round(long / (taille * .62)), px = 0, py = 0, a = 0;
        c.lineCap = 'round';
        for (var i = 0; i < n; i++) {
            var nx = px + Math.sin(a) * long / n, ny = py - Math.cos(a) * long / n, t = 1 - i / n * .6;
            c.strokeStyle = dore ? '#c9a13b' : vert[0]; c.lineWidth = dore ? 2.2 : 3.2 * t;
            c.beginPath(); c.moveTo(px, py); c.lineTo(nx, ny); c.stroke();
            [-1, 1].forEach(function (s) {
                c.save(); c.translate(nx, ny); c.rotate(a + s * (.85 + rnd() * .25));
                if (dore) { c.beginPath(); c.moveTo(0, 0); c.lineTo(0, -taille * .55 * t); c.stroke(); c.beginPath(); c.arc(0, -taille * .6 * t, 5 * t + 1.5, 0, 6.3); c.fillStyle = '#d9b44a'; c.fill(); }
                else feuille(c, taille * t, taille * .3 * t, vert);
                c.restore();
            });
            px = nx; py = ny; a += courbe / n;
        }
        if (!dore) { c.translate(px, py); c.rotate(a); feuille(c, taille * .5, taille * .15, vert); }
        c.restore();
    }
    function bouquet(c, x, y, rot, ech, graine, bas) { // bas : longueur des branches côté logo
        var rnd = hasard(graine), sauge = ['#8fa287', '#b4c3aa', '#7b8f74'], clair = ['#b3c1a8', '#d3ddca', '#a3b398'];
        var blanc = ['#e6cfb8', '#fbf3e8'], rosé = ['#d9a08f', '#f6ddd2'], creme = ['#dcc093', '#f9ecd2'];
        c.save(); c.translate(x, y); c.rotate(rot); c.scale(ech, ech);
        // (0,0) = le coin ; le bouquet s'étend vers +x et +y
        [[120, 96, 1.58, 480, .06, 66, clair], [96, 120, 3.13, 560, -.06, 66, clair], [160, 150, 1.86, 350, .12, 72, sauge], [150, 160, 2.85, 370, -.12, 72, sauge], [170, 170, 2.36, 235, .15, 64, clair]]
            .forEach(function (b) { branche(c, b[0], b[1], b[2], b[3] * (b[2] > 2.5 ? bas : 1), b[4], b[5], b[6], rnd); });
        branche(c, 160, 120, 1.7, 450, .04, 54, sauge, rnd, true);
        branche(c, 120, 160, 3.01, 500 * bas, -.04, 54, sauge, rnd, true);
        branche(c, 180, 180, 2.1, 255, .1, 50, sauge, rnd, true);
        branche(c, 180, 180, 2.62, 255, -.1, 50, sauge, rnd, true);
        rose(c, 318, 92, 74, rnd, rosé); rose(c, 92, 330, 78, rnd, blanc); rose(c, 250, 226, 72, rnd, creme);
        rose(c, 205, 85, 92, rnd, blanc); rose(c, 88, 205, 96, rnd, rosé); rose(c, 150, 145, 124, rnd, blanc);
        rose(c, 408, 72, 44, rnd, blanc); rose(c, 66, 428, 46, rnd, creme);
        c.restore();
    }

    // --- ornements ---
    function cadre(c, m, r, ep) { c.beginPath(); c.roundRect(m, m, L - 2 * m, H - 2 * m, r); c.lineWidth = ep; c.strokeStyle = or(c, m, m, L - m, H - m); c.stroke(); }
    function filet(c, y, demi) {
        var g = c.createLinearGradient(L / 2 - demi, 0, L / 2 + demi, 0);
        g.addColorStop(0, 'rgba(194,149,43,0)'); g.addColorStop(.5, '#c2952b'); g.addColorStop(1, 'rgba(194,149,43,0)');
        c.fillStyle = g; c.fillRect(L / 2 - demi, y - 1.5, demi * 2, 3);
        c.save(); c.translate(L / 2, y); c.rotate(Math.PI / 4); c.fillStyle = '#c2952b'; c.fillRect(-8, -8, 16, 16); c.restore();
    }
    function alliances(c, y) {
        c.save(); c.lineWidth = 11;
        var x1 = L / 2 - 38, x2 = L / 2 + 38, r = 58;
        function anneau(x, a, b) { c.strokeStyle = or(c, x - r, y - r, x + r, y + r); c.beginPath(); c.arc(x, y, r, a, b); c.stroke(); }
        c.shadowColor = 'rgba(110,80,20,.35)'; c.shadowBlur = 8; c.shadowOffsetY = 4;
        anneau(x1, 0, 6.2832); anneau(x2, 0, 6.2832);
        c.shadowColor = 'transparent'; anneau(x1, -.95, -.45); // l'anneau gauche repasse devant en haut → entrelacés
        // diamant
        c.translate(x1 - 14, y - r - 22); c.rotate(-.22);
        c.beginPath(); c.moveTo(-24, -10); c.lineTo(-13, -24); c.lineTo(13, -24); c.lineTo(24, -10); c.lineTo(0, 20); c.closePath();
        var g = c.createLinearGradient(-24, -24, 24, 20); g.addColorStop(0, '#ffffff'); g.addColorStop(.5, '#dcebf2'); g.addColorStop(1, '#a9c7d6');
        c.fillStyle = g; c.fill(); c.lineWidth = 2; c.strokeStyle = '#b08a2c'; c.stroke();
        c.beginPath(); c.moveTo(-24, -10); c.lineTo(24, -10); c.moveTo(-9, -10); c.lineTo(0, 20); c.lineTo(9, -10); c.lineTo(0, -24); c.lineTo(-9, -10); c.lineWidth = 1.2; c.stroke();
        c.restore();
    }
    // plus grande taille qui tient dans la largeur ; un nom vraiment long passe sur deux lignes
    function ajuster(c, t, max, large) {
        function taille(x) { c.font = police(x, 100); return Math.min(max, Math.floor(large / c.measureText(x).width * 100)); }
        var s = taille(t), mots = t.split(/\s+/);
        if (s >= 130 || mots.length < 2) return { lignes: [t], s: s };
        var mieux = { lignes: [t], s: s };
        for (var i = 1; i < mots.length; i++) {
            var a = mots.slice(0, i).join(' '), b = mots.slice(i).join(' '), k = Math.min(taille(a), taille(b), 170);
            if (k > mieux.s) mieux = { lignes: [a, b], s: k };
        }
        return mieux;
    }
    // bloc d'un nom : taille, lignes et hauteur réelle des lettres
    function bloc(c, t, max, haut) {
        var f = ajuster(c, t, max, 800), m;
        function mesurer() {
            f.m = f.lignes.map(function (l) { c.font = police(l, f.s); return c.measureText(l); });
            f.h = f.m[0].actualBoundingBoxAscent + (f.lignes.length - 1) * f.s * .92 + f.m[f.m.length - 1].actualBoundingBoxDescent;
        }
        mesurer(); if (f.h > haut) { f.s = Math.floor(f.s * haut / f.h); mesurer(); }
        return f;
    }
    function ecrire(c, f, haut) {
        c.fillStyle = '#3d4735';
        f.lignes.forEach(function (l, i) { c.font = police(l, f.s); c.fillText(l, L / 2, haut + f.m[0].actualBoundingBoxAscent + i * f.s * .92); });
    }

    function dessiner(c, d, logo) {
        var g = c.createRadialGradient(L / 2, H * .46, 100, L / 2, H / 2, H * .62);
        g.addColorStop(0, '#ffffff'); g.addColorStop(.6, '#fbf8f0'); g.addColorStop(1, '#efe8d8');
        c.fillStyle = g; c.fillRect(0, 0, L, H);
        cadre(c, 46, 60, 6); cadre(c, 64, 46, 1.8);
        bouquet(c, L, 0, Math.PI / 2, .84, 77, 1);
        bouquet(c, 0, H, -Math.PI / 2, .8, 4021, .6);

        c.textAlign = 'center'; c.textBaseline = 'alphabetic';
        // salle
        c.direction = 'rtl';
        c.fillStyle = or(c, 250, 0, 830, 0);
        c.font = '400 62px "Aref Ruqaa", serif'; c.fillText(d.prefixe, L / 2, 342);
        var s = 124; c.font = '700 ' + s + 'px "Aref Ruqaa", serif'; while (c.measureText(d.salle).width > 780) c.font = '700 ' + (s -= 4) + 'px "Aref Ruqaa", serif';
        c.fillText(d.salle, L / 2, 505);
        c.direction = 'ltr';
        filet(c, 588, 250);

        // mariés : noms et alliances empilés, centrés entre les deux filets
        var blocs = d.noms.slice(0, 2).map(function (n) { return bloc(c, n, d.noms.length > 1 ? 190 : 230, d.noms.length > 1 ? 212 : 300); }), AL = 172;
        var lettres = blocs.reduce(function (t, b) { return t + b.h; }, 0), ESP = Math.min(72, (690 - AL - lettres) / blocs.length);
        var y = 970 - (lettres + AL + ESP * blocs.length) / 2;
        if (blocs.length === 1) { alliances(c, y + 105); ecrire(c, blocs[0], y + AL + ESP); }
        else { ecrire(c, blocs[0], y); y += blocs[0].h + ESP; alliances(c, y + 105); ecrire(c, blocs[1], y + AL + ESP); }

        // date
        filet(c, 1352, 250);
        c.fillStyle = '#3d4735'; c.font = '600 46px "Playfair Display", serif';
        if ('letterSpacing' in c) c.letterSpacing = '9px';
        c.fillText(d.mois, L / 2 + 4, 1425); c.fillText(d.annee, L / 2 + 4, 1610);
        if ('letterSpacing' in c) c.letterSpacing = '0px';
        c.fillStyle = or(c, L / 2 - 80, 0, L / 2 + 80, 0); c.font = '700 128px "Playfair Display", serif'; c.fillText(d.jour, L / 2, 1545);

        if (logo) { var h = 150, w = h * logo.naturalWidth / logo.naturalHeight; c.drawImage(logo, (L - w) / 2, 1668, w, h); }
    }

    return {
        /** Dessine dans le canvas ; tourne = true : couchée pour l'écran vertical */
        rendre: async function (canvas, d, tourne) {
            var textes = d.noms.join('') + d.salle + d.prefixe;
            await Promise.all(['700 90px "Amiri"', '400 90px "Aref Ruqaa"', '700 90px "Aref Ruqaa"', '600 90px "Playfair Display"', '700 90px "Playfair Display"']
                .map(function (f) { return document.fonts.load(f, textes + 'AÉ0').catch(function () {}); }));
            var logo = await new Promise(function (ok) { var i = new Image(); i.onload = function () { ok(i); }; i.onerror = function () { ok(null); }; i.src = d.logo; });
            canvas.width = tourne ? H : L; canvas.height = tourne ? L : H;
            var c = canvas.getContext('2d');
            if (tourne) { c.translate(0, L); c.rotate(-Math.PI / 2); }
            dessiner(c, d, logo);
        }
    };
})();
