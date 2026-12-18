// QR codes des documents imprimés (contrat : accès direct à l'espace client) : <div data-qr="https://…"></div>
import qrcode from 'qrcode-generator';

document.querySelectorAll('[data-qr]').forEach((el) => {
    const q = qrcode(0, 'M');
    q.addData(el.dataset.qr);
    q.make();
    el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
});
