/**
 * 🌐 Site vitrine : animations (Alpine est fourni par Livewire, chargé sur chaque page).
 *  - les blocs « v-revele » et les photos « v-rideau » apparaissent quand on les fait défiler ;
 *  - les chiffres « data-compteur » comptent jusqu'à leur valeur ;
 *  - après chaque mise à jour Livewire (étapes du simulateur…), les nouveaux blocs sont pris en compte.
 */
import './lecteur-article';

const doux = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const compter = (el) => {
    const m = el.textContent.trim().match(/^(\D*)([\d\s  .,]+)(.*)$/);
    const n = m ? parseInt(m[2].replace(/\D/g, ''), 10) : NaN;
    if (!doux || Number.isNaN(n) || n < 10) return;
    const [avant, apres] = [m[1], m[3]];
    const duree = 1800;
    const debut = performance.now();
    const pas = (t) => {
        const k = Math.min(1, (t - debut) / duree);
        const v = Math.round(n * (1 - Math.pow(1 - k, 4)));
        el.textContent = avant + v.toLocaleString('fr-FR').replace(/ /g, ' ') + apres;
        if (k < 1) requestAnimationFrame(pas);
    };
    requestAnimationFrame(pas);
};

let obs = null;
const reveler = () => {
    const blocs = document.querySelectorAll('.v-revele:not(.visible), .v-rideau:not(.visible), [data-compteur]:not([data-compte])');
    if (!('IntersectionObserver' in window)) {
        blocs.forEach((b) => b.classList.add('visible'));
        return;
    }
    obs ??= new IntersectionObserver((entrees) => entrees.forEach((e) => {
        if (!e.isIntersecting) return;
        const el = e.target;
        if (el.hasAttribute('data-compteur')) {
            el.setAttribute('data-compte', '');
            compter(el);
        } else {
            el.classList.add('visible');
        }
        obs.unobserve(el);
    }), { rootMargin: '0px 0px -8% 0px' });
    blocs.forEach((b) => obs.observe(b));
};

document.addEventListener('DOMContentLoaded', reveler);
document.addEventListener('livewire:navigated', reveler);
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ succeed }) => succeed(() => requestAnimationFrame(reveler)));
});
