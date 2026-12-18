// QR codes : <div data-qr="https://…"></div> (contrat : accès direct à l'espace client ; écran client de la remise du contrat).
// Les QR ajoutés après le chargement (Livewire) sont dessinés eux aussi.
import qrcode from 'qrcode-generator';

const dessiner = (el) => {
    if (el.dataset.qrFait === el.dataset.qr) return;
    const q = qrcode(0, 'M');
    q.addData(el.dataset.qr);
    q.make();
    el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
    el.dataset.qrFait = el.dataset.qr;
};
const tout = () => document.querySelectorAll('[data-qr]').forEach(dessiner);

tout();
new MutationObserver(tout).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-qr'] });
