/**
 * 📊 Évolution mensuelle des contrats (tableau de bord) : payés + en attente empilés, annulés à côté.
 * Une barre = un mois de l'année choisie, ou une année (« Toutes les années »).
 * Clic sur une barre ou un total → $wire.ouvrirListe(statut, année, mois).
 *
 *  <div wire:ignore x-data="graphiqueContrats({ donnees, choix })">
 */

let Chart = null;
const sombre = () => document.documentElement.classList.contains('dark');
const MOIS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
const COURTS = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];

export const SERIES = [
    { cle: 'paye', label: 'Payées (reste 0)', couleur: '#10b981' },
    { cle: 'attente', label: 'En attente (reste à payer)', couleur: '#f59e0b' },
    { cle: 'annule', label: 'Annulées', couleur: '#f43f5e' },
];

export function graphiqueContrats({ donnees, choix }) {
    let graphique = null;
    let colonnes = [];
    const changerTheme = () => graphique?.update(); // les couleurs du quadrillage suivent le thème

    return {
        choix: String(choix),
        series: SERIES,
        totaux: { paye: 0, attente: 0, annule: 0 },

        async init() {
            if (!Chart) {
                Chart = (await import('chart.js/auto')).default; // chargé seulement sur le tableau de bord
                Chart.defaults.font.family = "'Poppins', ui-sans-serif, system-ui, sans-serif";
                Chart.defaults.font.size = 12;
                Chart.defaults.color = '#64748b';
            }
            this.dessiner();
            this.$watch('choix', () => this.dessiner());
            window.addEventListener('qp-theme', changerTheme);
        },

        destroy() {
            graphique?.destroy();
            window.removeEventListener('qp-theme', changerTheme);
        },

        colonnes() {
            if (this.choix === 'tout') {
                return Object.keys(donnees).sort().map((an) => {
                    const t = { label: an, annee: an, mois: 0, paye: 0, attente: 0, annule: 0 };
                    Object.values(donnees[an]).forEach((m) => { t.paye += m.paye; t.attente += m.attente; t.annule += m.annule; });
                    return t;
                });
            }
            const an = donnees[this.choix] || {};
            return COURTS.map((label, i) => ({ label, annee: this.choix, mois: i + 1, ...(an[i + 1] || { paye: 0, attente: 0, annule: 0 }) }));
        },

        ouvrir(cle, annee, mois) {
            this.$wire.ouvrirListe(cle, String(annee), mois);
        },

        dessiner() {
            colonnes = this.colonnes();
            this.totaux = { paye: 0, attente: 0, annule: 0 };
            colonnes.forEach((c) => SERIES.forEach((s) => { this.totaux[s.cle] += c[s.cle]; }));

            graphique?.destroy();
            graphique = new Chart(this.$refs.toile, {
                type: 'bar',
                data: {
                    labels: colonnes.map((c) => c.label),
                    datasets: SERIES.map((s) => ({
                        label: s.label, cle: s.cle, backgroundColor: s.couleur, hoverBackgroundColor: s.couleur,
                        borderRadius: 6, borderSkipped: false, maxBarThickness: 14, categoryPercentage: 0.55, barPercentage: 0.9,
                        data: colonnes.map((c) => c[s.cle]),
                        stack: s.cle === 'annule' ? 'annule' : 'valide',
                    })),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    // Les barres montent depuis le bas, l'une après l'autre
                    animation: { duration: 900, easing: 'easeOutQuart', delay: (c) => (c.type === 'data' && c.mode === 'default' ? c.dataIndex * 35 : 0) },
                    plugins: {
                        legend: { display: false }, // les totaux cliquables sous le graphique servent de légende
                        tooltip: {
                            mode: 'index', intersect: false, backgroundColor: '#1e293b', padding: 12, cornerRadius: 8, boxPadding: 4,
                            usePointStyle: true, titleFont: { weight: '600' }, footerFont: { weight: '400' }, footerColor: '#cbd5e1',
                            callbacks: {
                                title: (items) => { const c = colonnes[items[0].dataIndex]; return c.mois ? `${MOIS[c.mois - 1]} ${c.annee}` : c.annee; },
                                footer: (items) => { const c = colonnes[items[0].dataIndex]; return `Valides : ${c.paye + c.attente} · Clic = liste`; },
                            },
                        },
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { color: '#94a3b8' } },
                        y: {
                            stacked: true, beginAtZero: true, border: { display: false },
                            grid: { color: () => (sombre() ? '#2e2739' : '#eef0f4'), drawTicks: false }, ticks: { precision: 0, color: '#94a3b8', padding: 8 },
                        },
                    },
                    onHover: (ev, el) => { ev.native.target.style.cursor = el.length ? 'pointer' : 'default'; },
                    onClick: (ev, el) => {
                        if (!el.length) return;
                        const c = colonnes[el[0].index];
                        this.ouvrir(graphique.data.datasets[el[0].datasetIndex].cle, c.annee, c.mois);
                    },
                },
            });
        },
    };
}
