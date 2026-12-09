/**
 * 🌐 Site vitrine : petites animations (Alpine est fourni par Livewire, chargé sur chaque page).
 *  - les blocs « v-revele » apparaissent en douceur quand on les fait défiler ;
 *  - l'en-tête devient opaque après le haut de page.
 */
const reveler = () => {
    const blocs = document.querySelectorAll('.v-revele:not(.visible)');
    if (!('IntersectionObserver' in window)) {
        blocs.forEach((b) => b.classList.add('visible'));
        return;
    }
    const obs = new IntersectionObserver((entrees) => entrees.forEach((e) => {
        if (e.isIntersecting) {
            e.target.classList.add('visible');
            obs.unobserve(e.target);
        }
    }), { rootMargin: '0px 0px -10% 0px' });
    blocs.forEach((b) => obs.observe(b));
};

document.addEventListener('DOMContentLoaded', reveler);
document.addEventListener('livewire:navigated', reveler);
