/**
 * 📊 Évolution mensuelle des contrats (tableau de bord) : payés + en attente empilés, annulés à côté.
 * Une barre = un mois de l'année choisie, ou une année (« Toutes les années »).
 * Clic sur une barre ou un total → $wire.ouvrirListe(statut, année, mois).
 *
 *  <div wire:ignore x-data="graphiqueContrats({ donnees, choix })">
 */

let Chart = null;
const MOIS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
const COURTS = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];

export const SERIES = [
    { cle: 'paye', label: 'Payées (reste 0)', couleur: '#198754' },
    { cle: 'attente', label: 'En attente (reste à payer)', couleur: '#fd7e14' },
    { cle: 'annule', label: 'Annulées', couleur: '#dc3545' },
];

export function graphiqueContrats({ donnees, choix }) {
    let graphique = null;
    let colonnes = [];

    return {
        choix: String(choix),
        series: SERIES,
        totaux: { paye: 0, attente: 0, annule: 0 },

        async init() {
            Chart ??= (await import('chart.js/auto')).default; // chargé seulement sur le tableau de bord
            this.dessiner();
            this.$watch('choix', () => this.dessiner());
        },

        destroy() {
            graphique?.destroy();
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
                        label: s.label, cle: s.cle, backgroundColor: s.couleur, borderRadius: 4,
                        data: colonnes.map((c) => c[s.cle]),
                        stack: s.cle === 'annule' ? 'annule' : 'valide',
                    })),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 300 },
                    plugins: {
                        legend: { position: 'top', labels: { font: { weight: 'bold' } } },
                        tooltip: {
                            mode: 'index', intersect: false,
                            callbacks: {
                                title: (items) => { const c = colonnes[items[0].dataIndex]; return c.mois ? `${MOIS[c.mois - 1]} ${c.annee}` : c.annee; },
                                footer: (items) => { const c = colonnes[items[0].dataIndex]; return `Valides : ${c.paye + c.attente} · Clic = liste`; },
                            },
                        },
                    },
                    scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } },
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
