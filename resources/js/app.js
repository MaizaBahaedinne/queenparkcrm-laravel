/**
 * Composants Alpine de Queen Park (Alpine est fourni par Livewire).
 */
import { appareilPhoto } from './appareil-photo';
import { calendrier } from './calendrier';
import { carte } from './carte';
import { compteur } from './compteur';
import { envoiFichiers } from './envoi-fichiers';
import { graphiqueContrats } from './graphique-contrats';
import { graphiqueStats } from './graphique-stats';
import { positionLimousine } from './position-limousine';
import { recadrage } from './recadrage';
import { selfie } from './selfie';
import { choixTheme } from './theme';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('appareilPhoto', appareilPhoto);
    window.Alpine.data('calendrier', calendrier);
    window.Alpine.data('carte', carte);
    window.Alpine.data('envoiFichiers', envoiFichiers);
    window.Alpine.data('graphiqueContrats', graphiqueContrats);
    window.Alpine.data('graphiqueStats', graphiqueStats);
    window.Alpine.data('positionLimousine', positionLimousine);
    window.Alpine.data('recadrage', recadrage);
    window.Alpine.data('selfie', selfie);
    window.Alpine.directive('compteur', compteur);
    window.Alpine.data('choixTheme', choixTheme);
});
