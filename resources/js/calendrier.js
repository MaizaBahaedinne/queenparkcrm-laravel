/**
 * Calendrier des réservations (FullCalendar 6, chargé seulement sur les pages qui l'utilisent).
 *
 *  <div x-data="calendrier({ source: '/salles/evenements', ouvrir: '/contrats/', creer: true })" wire:ignore>
 *
 * - clic sur un événement → fiche du contrat (ouvrir: null → rien, ex. compte partenaire)
 * - clic sur un jour à venir → $wire.choisirDate('YYYY-MM-DD') (fenêtre « contrat ou pré-contrat »)
 * - « Aller à » (<x-qp.aller-date />) : saute au mois de la date choisie et la surligne, comme l'ancien planning
 */
export function calendrier({ source, ouvrir, creer = false }) {
    return {
        instance: null,
        recherche: '',

        async init() {
            const [{ Calendar }, dayGrid, interaction, { default: fr }] = await Promise.all([
                import('@fullcalendar/core'),
                import('@fullcalendar/daygrid'),
                import('@fullcalendar/interaction'),
                import('@fullcalendar/core/locales/fr'),
            ]);

            const aujourdhui = new Date();
            aujourdhui.setHours(0, 0, 0, 0);

            this.instance = new Calendar(this.$refs.zone, {
                plugins: [dayGrid.default, interaction.default],
                locale: fr,
                initialView: 'dayGridMonth',
                height: 'auto',
                displayEventTime: false,
                dayMaxEvents: 4,
                headerToolbar: { left: 'prev,next today', center: 'title', right: '' },
                events: source,
                dayCellClassNames: (info) => (this.recherche && this.jour(info.date) === this.recherche ? ['jour-recherche'] : []),
                eventDidMount: (info) => {
                    if (info.event.extendedProps.description) {
                        info.el.setAttribute('title', info.event.extendedProps.description);
                    }
                },
                eventClick: (info) => {
                    info.jsEvent.preventDefault();
                    if (ouvrir) window.Livewire.navigate(ouvrir + info.event.id);
                },
                dateClick: (info) => {
                    if (!creer || info.date < aujourdhui) return;
                    this.$wire.choisirDate(info.dateStr);
                },
            });
            this.instance.render();
        },

        aller(date) {
            if (this.instance && date) this.instance.gotoDate(date);
        },

        /** Date locale au format YYYY-MM-DD. */
        jour(d) {
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        },

        chercher(date) {
            this.recherche = date || '';
            if (!this.instance) return;
            if (date) this.instance.gotoDate(date);
            this.$refs.zone.querySelectorAll('.jour-recherche').forEach((el) => el.classList.remove('jour-recherche'));
            const cellule = date && this.$refs.zone.querySelector(`.fc-day[data-date="${date}"]`);
            if (cellule) {
                cellule.classList.add('jour-recherche');
                cellule.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        },

        destroy() {
            this.instance?.destroy();
        },
    };
}
