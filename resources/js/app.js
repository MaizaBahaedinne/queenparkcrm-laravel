/**
 * Composants Alpine de Queen Park (Alpine est fourni par Livewire).
 */
import { appareilPhoto } from './appareil-photo';
import { calendrier } from './calendrier';
import { carte } from './carte';
import { envoiFichiers } from './envoi-fichiers';
import { graphiqueContrats } from './graphique-contrats';
import { positionLimousine } from './position-limousine';
import { recadrage } from './recadrage';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('appareilPhoto', appareilPhoto);
    window.Alpine.data('calendrier', calendrier);
    window.Alpine.data('carte', carte);
    window.Alpine.data('envoiFichiers', envoiFichiers);
    window.Alpine.data('graphiqueContrats', graphiqueContrats);
    window.Alpine.data('positionLimousine', positionLimousine);
    window.Alpine.data('recadrage', recadrage);
});
