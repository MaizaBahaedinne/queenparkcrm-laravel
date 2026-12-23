/**
 * Composants Alpine de Queen Park (Alpine est fourni par Livewire).
 */
import { appareilPhoto } from './appareil-photo';
import { calendrier } from './calendrier';
import { carte } from './carte';
import { carteItineraire } from './carte-itineraire';
import { carteLieux } from './carte-lieux';
import { compteur } from './compteur';
import { courseChauffeur, suiviCourseClient } from './course-limousine';
import { envoiFichiers } from './envoi-fichiers';
import { graphiqueContrats } from './graphique-contrats';
import { graphiqueStats } from './graphique-stats';
import { installerApp } from './installer-app';
import { nomsMaries } from './noms-maries';
import { notificationsPush } from './notifications-push';
import { positionLimousine } from './position-limousine';
import { preparerTelephone } from './preparer-telephone';
import qrcode from 'qrcode-generator';
import { recadrage } from './recadrage';
import { selfie } from './selfie';
import { suiviLimousine } from './suivi-limousine';
import { choixTheme } from './theme';
import { verrouSession } from './verrou-session';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('appareilPhoto', appareilPhoto);
    window.Alpine.data('calendrier', calendrier);
    window.Alpine.data('carte', carte);
    window.Alpine.data('carteItineraire', carteItineraire);
    window.Alpine.data('carteLieux', carteLieux);
    window.Alpine.data('envoiFichiers', envoiFichiers);
    window.Alpine.data('graphiqueContrats', graphiqueContrats);
    window.Alpine.data('graphiqueStats', graphiqueStats);
    window.Alpine.data('installerApp', installerApp);
    window.Alpine.data('notificationsPush', notificationsPush);
    window.Alpine.data('positionLimousine', positionLimousine);
    window.Alpine.data('preparerTelephone', preparerTelephone);
    window.Alpine.data('recadrage', recadrage);
    window.Alpine.data('selfie', selfie);
    window.Alpine.data('suiviLimousine', suiviLimousine);
    window.Alpine.directive('compteur', compteur);
    window.Alpine.directive('noms-maries', nomsMaries);
    window.Alpine.data('courseChauffeur', courseChauffeur);
    window.Alpine.data('suiviCourseClient', suiviCourseClient);
    window.Alpine.data('choixTheme', choixTheme);
    window.Alpine.data('verrouSession', verrouSession);
    // QR code dessiné dans la page (scan de la pièce d'identité par téléphone)
    window.Alpine.data('qrCode', (texte) => ({
        svg: '',
        init() {
            const q = qrcode(0, 'M');
            q.addData(texte);
            q.make();
            this.svg = q.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
        },
    }));
});

// Écran d'accueil de la fiche contrat : affiche des mariés dessinée par public/js/affiche-maries.js (chargé à la demande).
window.afficheEcran = (infos, script) => ({
    ouvert: false, pret: false, toile: null,
    ouvrir() { this.pret = false; this.ouvert = true; },
    charger() {
        if (window.QPAffiche) return Promise.resolve();
        return window.qpAfficheScript ??= new Promise((ok, ko) => {
            const s = document.createElement('script'); s.src = script; s.onload = ok; s.onerror = ko; document.head.appendChild(s);
        });
    },
    async dessiner(toile) {
        this.toile = toile;
        await this.charger();
        // QR code vers le site, dessiné case par case sur l'affiche
        if (infos.lienSite && !infos.qr) {
            const q = qrcode(0, 'M');
            q.addData(infos.lienSite);
            q.make();
            const n = q.getModuleCount();
            infos.qr = Array.from({ length: n }, (_, r) => Array.from({ length: n }, (_, c) => q.isDark(r, c)));
        }
        await window.QPAffiche.rendre(toile, infos, true);
        this.pret = true;
    },
    telecharger() {
        this.toile?.toBlob((image) => {
            const lien = document.createElement('a');
            lien.download = infos.fichier; lien.href = URL.createObjectURL(image); lien.click();
            setTimeout(() => URL.revokeObjectURL(lien.href), 5000);
        }, 'image/png');
    },
});
