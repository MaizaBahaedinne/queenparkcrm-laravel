/**
 * x-compteur="valeur" : le nombre monte de l'ancienne à la nouvelle valeur (0,8 s), à l'affichage et à chaque changement.
 * Rien n'est animé si l'utilisateur a demandé moins d'animations.
 *
 *  <p x-compteur="v[an] ?? 0">{{ $total }}</p>
 */
export function compteur(el, { expression }, { evaluateLater, effect, cleanup }) {
    const lire = evaluateLater(expression);
    const calme = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const format = new Intl.NumberFormat('fr-FR');
    let actuel = 0;
    let image = null;

    effect(() => lire((cible) => {
        cible = Number(cible) || 0;
        cancelAnimationFrame(image);
        if (calme) {
            el.textContent = format.format(cible);
            actuel = cible;
            return;
        }
        const depart = actuel;
        const debut = performance.now();
        const pas = (t) => {
            const p = Math.min(1, (t - debut) / 800);
            actuel = Math.round(depart + (cible - depart) * (1 - Math.pow(1 - p, 3)));
            el.textContent = format.format(actuel);
            if (p < 1) image = requestAnimationFrame(pas);
        };
        image = requestAnimationFrame(pas);
    }));
    cleanup(() => cancelAnimationFrame(image));
}
