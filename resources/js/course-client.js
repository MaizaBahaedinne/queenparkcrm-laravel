/**
 * Page publique du client (lien secret envoyé par le chauffeur) : partage de sa position pendant la course.
 */
import { partageClient } from './course-limousine';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('partageClient', partageClient);
});
