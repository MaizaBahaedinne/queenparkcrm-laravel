/**
 * 📈 Graphiques de la page Statistiques (barres, courbes, anneaux) : ils ne font que dessiner
 * les chiffres déjà calculés par le serveur, envoyés tels quels depuis la vue Blade.
 *
 *  <div x-data="graphiqueStats({ type, labels, series, argent, horizontal, empile, centre })"><canvas x-ref="toile"></canvas></div>
 *
 *  series : [{ label, data, couleur, type?: 'line', pile?: 'a', remplir?: true, pointille?: true }]
 *  argent : montants en DT (infobulle « 1 234,500 DT », axe abrégé « 12 k »)
 *  centre : texte au centre d'un anneau (le total, par ex.)
 */

let Chart = null;
const sombre = () => document.documentElement.classList.contains('dark');

export async function chargerChart() {
    if (!Chart) {
        Chart = (await import('chart.js/auto')).default; // chargé seulement sur les pages qui ont un graphique
        Chart.defaults.font.family = "'Poppins', ui-sans-serif, system-ui, sans-serif";
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#64748b';
    }
    return Chart;
}

const montant = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
const entier = new Intl.NumberFormat('fr-FR');
const abrege = new Intl.NumberFormat('fr-FR', { notation: 'compact', maximumFractionDigits: 1 });

/** Couleur avec transparence : '#10b981' → 'rgba(16,185,129,a)'. */
function transparent(hex, a) {
    const n = parseInt(hex.slice(1), 16);
    return `rgba(${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255}, ${a})`;
}

/** Texte au centre de l'anneau (deux lignes : valeur puis libellé). */
const pluginCentre = {
    id: 'qpCentre',
    afterDraw(chart, _args, opts) {
        if (!opts?.valeur) return;
        const { ctx, chartArea: z } = chart;
        const x = (z.left + z.right) / 2;
        const y = (z.top + z.bottom) / 2;
        ctx.save();
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = sombre() ? '#e9e3f0' : '#1e293b';
        ctx.font = `600 ${opts.valeur.length > 9 ? 14 : 18}px Poppins, sans-serif`;
        ctx.fillText(opts.valeur, x, y - (opts.libelle ? 9 : 0));
        if (opts.libelle) {
            ctx.fillStyle = '#94a3b8';
            ctx.font = '400 11px Poppins, sans-serif';
            ctx.fillText(opts.libelle, x, y + 12);
        }
        ctx.restore();
    },
};

export function graphiqueStats(spec) {
    let graphique = null;
    const changerTheme = () => graphique?.update('none'); // quadrillage et bordures suivent le thème

    return {
        async init() {
            await chargerChart();
            this.dessiner();
            window.addEventListener('qp-theme', changerTheme);
        },

        destroy() {
            graphique?.destroy();
            window.removeEventListener('qp-theme', changerTheme);
        },

        dessiner() {
            const anneau = spec.type === 'doughnut';
            const valeur = (v) => (spec.argent ? `${montant.format(v)} DT` : entier.format(v));
            const grille = () => (sombre() ? '#2e2739' : '#eef0f4');

            const datasets = anneau
                ? [{
                    data: spec.series[0].data,
                    backgroundColor: spec.series[0].couleurs,
                    hoverBackgroundColor: spec.series[0].couleurs,
                    borderColor: () => (sombre() ? '#221c2e' : '#ffffff'),
                    borderWidth: 3, hoverOffset: 6, borderRadius: 4,
                }]
                : spec.series.map((s, i) => {
                    const ligne = (s.type || spec.type) === 'line';
                    return {
                        label: s.label,
                        data: s.data,
                        type: s.type || spec.type,
                        stack: s.pile ?? `s${i}`,
                        order: ligne ? 0 : 1, // les courbes passent devant les barres
                        backgroundColor: ligne ? transparent(s.couleur, 0.12) : s.couleur,
                        hoverBackgroundColor: s.couleur,
                        borderColor: s.couleur,
                        ...(ligne
                            ? { borderWidth: 2.5, tension: 0.4, fill: !!s.remplir, pointRadius: 3, pointHoverRadius: 5, pointBackgroundColor: s.couleur, borderDash: s.pointille ? [6, 4] : [] }
                            : { borderRadius: 6, borderSkipped: false, maxBarThickness: spec.horizontal ? 18 : 22, categoryPercentage: 0.6, barPercentage: 0.9 }),
                    };
                });

            const axeValeurs = {
                beginAtZero: true, stacked: !!spec.empile, border: { display: false },
                grid: { color: grille, drawTicks: false },
                ticks: { color: '#94a3b8', padding: 8, precision: 0, callback: (v) => (spec.argent ? abrege.format(v) : entier.format(v)) },
            };
            const axeLibelles = { stacked: !!spec.empile, grid: { display: false }, border: { display: false }, ticks: { color: '#94a3b8', autoSkip: !spec.horizontal } };

            graphique = new Chart(this.$refs.toile, {
                type: anneau ? 'doughnut' : 'bar',
                data: { labels: spec.labels, datasets },
                plugins: anneau ? [pluginCentre] : [],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: spec.horizontal ? 'y' : 'x',
                    cutout: anneau ? '72%' : undefined,
                    animation: anneau
                        ? { animateRotate: true, duration: 1000, easing: 'easeOutQuart' }
                        : { duration: 900, easing: 'easeOutQuart', delay: (c) => (c.type === 'data' && c.mode === 'default' ? c.dataIndex * 30 : 0) },
                    interaction: anneau ? undefined : { mode: 'index', intersect: false },
                    plugins: {
                        qpCentre: spec.centre || null,
                        legend: {
                            display: spec.legende !== false && (anneau || datasets.length > 1),
                            position: anneau ? 'right' : 'bottom',
                            labels: {
                                sort: (a, b) => a.datasetIndex - b.datasetIndex, // dans l'ordre des séries, pas celui du dessin
                                usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 14, color: '#94a3b8' },
                        },
                        tooltip: {
                            backgroundColor: '#1e293b', padding: 12, cornerRadius: 8, boxPadding: 4, usePointStyle: true,
                            titleFont: { weight: '600' }, footerFont: { weight: '400' }, footerColor: '#cbd5e1',
                            callbacks: {
                                label: (c) => {
                                    const v = anneau ? c.parsed : (spec.horizontal ? c.parsed.x : c.parsed.y);
                                    if (anneau) {
                                        const total = c.dataset.data.reduce((a, b) => a + b, 0);
                                        return ` ${c.label} : ${valeur(v)} (${total ? Math.round((v / total) * 100) : 0} %)`;
                                    }
                                    return ` ${c.dataset.label} : ${valeur(v)}`;
                                },
                                footer: (items) => (spec.pied && items.length ? spec.pied[items[0].dataIndex] ?? '' : ''),
                            },
                        },
                    },
                    scales: anneau ? {} : (spec.horizontal ? { x: axeValeurs, y: axeLibelles } : { x: axeLibelles, y: axeValeurs }),
                },
            });
        },
    };
}
