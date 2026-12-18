{{-- Écran tourné vers le client (deuxième écran) : plein écran, sans menu, aux couleurs Queen Park. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Queen Park' }}</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/qr-document.js'])
    @livewireStyles
    <style>
        /* Passage d'une étape à l'autre : un rideau champagne balaie l'écran, puis le contenu entre en fondu */
        @keyframes qp-rideau { 0% { transform: translateX(-100%); } 45%, 55% { transform: translateX(0); } 100% { transform: translateX(100%); } }
        @keyframes qp-rideau-fin { to { visibility: hidden; } }
        .qp-rideau { background: linear-gradient(100deg, transparent 0%, rgba(195,164,119,.0) 20%, rgba(195,164,119,.55) 46%, #C3A477 50%, rgba(195,164,119,.55) 54%, rgba(195,164,119,0) 80%, transparent 100%);
            animation: qp-rideau 1.1s cubic-bezier(.65,0,.35,1) both, qp-rideau-fin 0s 1.1s forwards; }
        @keyframes qp-entree { from { opacity: 0; transform: translateY(5vh) scale(.97); filter: blur(10px); } to { opacity: 1; transform: none; filter: none; } }
        .qp-entree { animation: qp-entree 1s cubic-bezier(.2,.8,.2,1) .45s both; }
        .qp-entree h1 { animation: qp-entree .9s cubic-bezier(.2,.8,.2,1) .6s both; }
        @keyframes qp-puce { from { opacity: 0; transform: translateX(6vw); } to { opacity: 1; transform: none; } }
        .qp-puce { animation: qp-puce .7s cubic-bezier(.2,.8,.2,1) both; animation-delay: calc(.9s + var(--i, 0) * .18s); }
        /* Photos : léger zoom lent (effet « Ken Burns ») */
        @keyframes qp-kenburns { from { transform: scale(1.02) translate(0, 0); } to { transform: scale(1.14) translate(-2%, -1.5%); } }
        .qp-kenburns { animation: qp-kenburns 14s ease-in-out infinite alternate; }
        @media (prefers-reduced-motion: reduce) { .qp-rideau { display: none; } .qp-entree, .qp-entree h1, .qp-puce, .qp-kenburns { animation: none; } }
    </style>
    <script>
        // Démo de l'espace client dans le téléphone : chaque page s'affiche, défile doucement jusqu'en bas,
        // puis la suivante arrive ; on recommence au début.
        window.demoTelephone = (pages) => ({
            pages, i: 0, pret: false, echelle: 1, couleur: '#3b1a4a', arret: false, minuteur: null,
            init() {
                this.$nextTick(() => {
                    const boite = this.$root.querySelector('[x-ref=boite]');
                    const mesurer = () => { this.echelle = boite.clientHeight / 868; };
                    mesurer();
                    new ResizeObserver(mesurer).observe(boite);
                    this.charger();
                });
            },
            destroy() { this.arret = true; clearTimeout(this.minuteur); },
            charger() { this.pret = false; setTimeout(() => { this.$root.querySelector('iframe').src = this.pages[this.i][1]; }, 350); },
            attendre(ms) { return new Promise((r) => { this.minuteur = setTimeout(r, ms); }); },
            async charge() {
                const f = this.$root.querySelector('iframe');
                const d = f.contentDocument;
                if (! d || this.arret) return;
                const st = d.createElement('style');
                st.textContent = 'html{scrollbar-width:none} ::-webkit-scrollbar{display:none} *{cursor:default!important}';
                d.head.appendChild(st);
                const entete = d.querySelector('header');
                if (entete) this.couleur = getComputedStyle(entete).backgroundColor;
                this.pret = true;
                await this.attendre(2200);
                const w = f.contentWindow;
                const max = Math.max(0, d.documentElement.scrollHeight - w.innerHeight);
                const duree = Math.min(10000, Math.max(2500, max * 7));
                const t0 = performance.now();
                await new Promise((fin) => {
                    const pas = (t) => {
                        if (this.arret) return fin();
                        const k = Math.min(1, (t - t0) / duree);
                        w.scrollTo(0, max * (k < .5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2));
                        k < 1 ? requestAnimationFrame(pas) : fin();
                    };
                    requestAnimationFrame(pas);
                });
                await this.attendre(1800);
                if (this.arret) return;
                this.i = (this.i + 1) % this.pages.length;
                this.charger();
            },
        });

        // Extrait du contrat : la page du contrat est chargée dans un cadre, puis agrandie sur la partie
        // marquée data-remise="{cle}" ; le reste est assombri autour d'un liseré champagne.
        window.extraitContrat = (cle) => ({
            pret: false,
            async cadrer() {
                const f = this.$refs.cadre;
                const d = f.contentDocument;
                if (! d) return;
                const style = d.createElement('style');
                style.textContent = '.barre,.pli{display:none!important} html,body{margin:0!important;padding:0!important} html{overflow:hidden!important;background:#908a93!important} body{overflow:visible!important;width:max-content!important;background:#fff!important}'
                    + ' .feuille{margin:0!important;box-shadow:none!important} body{transform-origin:0 0;transition:transform 1.1s cubic-bezier(.4,0,.2,1)}'
                    + ' .qp-trou{position:absolute;pointer-events:none;z-index:9999;border-radius:3mm;box-shadow:0 0 0 1.2mm #C3A477,0 0 0 400vmax rgba(33,21,39,.5);opacity:0;transition:opacity .6s .9s}';
                d.head.appendChild(style);
                await d.fonts?.ready;
                const cibles = [...d.querySelectorAll('[data-remise]')].filter((el) => el.dataset.remise.split(' ').includes(cle));
                const feuille = d.querySelector('.feuille');
                if (! cibles.length || ! feuille) { this.pret = true; return; }
                // rectangle qui englobe toutes les parties du point (coordonnées de la page, sans zoom)
                const r = cibles.map((el) => el.getBoundingClientRect()).reduce((a, b) => ({
                    left: Math.min(a.left, b.left), top: Math.min(a.top, b.top), right: Math.max(a.right, b.right), bottom: Math.max(a.bottom, b.bottom),
                }));
                const marge = 10;
                const trou = d.createElement('div');
                trou.className = 'qp-trou';
                Object.assign(trou.style, { left: (r.left - marge) + 'px', top: (r.top - marge) + 'px', width: (r.right - r.left + 2 * marge) + 'px', height: (r.bottom - r.top + 2 * marge) + 'px' });
                d.body.appendChild(trou);
                const W = f.clientWidth, H = f.clientHeight;
                const place = (s, cx, cy) => { d.body.style.transform = `translate(${W / 2 - cx * s}px, ${H / 2 - cy * s}px) scale(${s})`; };
                // d'abord la feuille entière, puis le zoom sur la partie expliquée
                const fr = feuille.getBoundingClientRect();
                d.body.style.transition = 'none';
                place(Math.min(W / fr.width, H / fr.height), fr.left + fr.width / 2, fr.top + fr.height / 2);
                this.pret = true;
                setTimeout(() => {
                    d.body.style.transition = '';
                    const s = Math.min((W * 0.86) / (r.right - r.left + 2 * marge), (H * 0.8) / (r.bottom - r.top + 2 * marge), 2.4);
                    place(s, (r.left + r.right) / 2, (r.top + r.bottom) / 2);
                    trou.style.opacity = '1';
                }, 900);
            },
        });
    </script>
</head>
<body class="min-h-screen overflow-hidden bg-[#211527] text-white antialiased">
    {{ $slot }}
    @livewireScripts
</body>
</html>
