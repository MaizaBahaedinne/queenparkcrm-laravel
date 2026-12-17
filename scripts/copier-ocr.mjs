// Copie les fichiers de lecture de texte (Tesseract) dans public/vendor/ocr : servis par Queen Park, pas par un CDN.
// Lancé par « npm run build ». Langues : arabe (nom, adresse, date de la CIN) et chiffres (numéro).
import { copyFileSync, mkdirSync } from 'node:fs';

const dest = 'public/vendor/ocr';
mkdirSync(`${dest}/langues`, { recursive: true });
const fichiers = {
    'node_modules/tesseract.js/dist/worker.min.js': 'worker.min.js',
    'node_modules/tesseract.js-core/tesseract-core-lstm.wasm.js': 'tesseract-core-lstm.wasm.js',
    'node_modules/tesseract.js-core/tesseract-core-simd-lstm.wasm.js': 'tesseract-core-simd-lstm.wasm.js',
    'node_modules/tesseract.js-core/tesseract-core-relaxedsimd-lstm.wasm.js': 'tesseract-core-relaxedsimd-lstm.wasm.js',
    'node_modules/@tesseract.js-data/ara/4.0.0_best_int/ara.traineddata.gz': 'langues/ara.traineddata.gz',
    'node_modules/@tesseract.js-data/eng/4.0.0_best_int/eng.traineddata.gz': 'langues/eng.traineddata.gz',
};
for (const [de, vers] of Object.entries(fichiers)) copyFileSync(de, `${dest}/${vers}`);
console.log(`OCR : ${Object.keys(fichiers).length} fichiers copiés dans ${dest}`);
