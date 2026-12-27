/**
 * 🌗 Thème Clair / Sombre / Système. Le choix est gardé dans le navigateur (localStorage « qp-theme »).
 * « Système » suit le réglage de l'ordinateur ou du téléphone, même s'il change pendant que la page est ouverte.
 * La classe « dark » est posée sur <html> dès le <head> (layouts/partials/theme.blade.php) pour éviter un flash clair.
 * Chaque changement envoie l'évènement « qp-theme » (les graphiques se redessinent).
 */
import { t as traduire } from './langue';

const CLE = 'qp-theme';
const systeme = window.matchMedia('(prefers-color-scheme: dark)');

export const preference = () => localStorage.getItem(CLE) || 'system';
export const estSombre = () => document.documentElement.classList.contains('dark');

export function appliquerTheme() {
    const p = preference();
    const sombre = p === 'dark' || (p === 'system' && systeme.matches);
    if (sombre !== estSombre()) {
        document.documentElement.classList.toggle('dark', sombre);
        window.dispatchEvent(new CustomEvent('qp-theme', { detail: { sombre } }));
    }
}

systeme.addEventListener('change', appliquerTheme);
document.addEventListener('livewire:navigated', appliquerTheme);

/** Menu du thème dans la barre du haut. */
export function choixTheme() {
    return {
        theme: preference(),
        ouvert: false,
        choix: [
            ['light', traduire('Clair'), 'bi-sun'],
            ['dark', traduire('Sombre'), 'bi-moon-stars'],
            ['system', traduire('Système'), 'bi-display'],
        ],
        icone() {
            return this.theme === 'system' ? 'bi-circle-half' : (this.theme === 'dark' ? 'bi-moon-stars' : 'bi-sun');
        },
        choisir(t) {
            this.theme = t;
            t === 'system' ? localStorage.removeItem(CLE) : localStorage.setItem(CLE, t);
            appliquerTheme();
            this.ouvert = false;
        },
    };
}
