/**
 * 📱 Scan de la pièce d'identité (CIN tunisienne) avec la caméra du téléphone, page ouverte par le QR code du contrat.
 *
 * Tout est lu sur le téléphone (Tesseract, fichiers servis par Queen Park, public/vendor/ocr) : aucune image n'est envoyée.
 *  1. recto : le numéro à 8 chiffres est cherché en continu ; lu deux fois de suite → photo prise, nom et prénom lus ;
 *  2. verso : l'adresse et la date de délivrance sont cherchées en continu → photo prise ;
 *  3. vérification : les champs restent modifiables, puis « Envoyer au PC » ($wire.envoyer).
 */
import { createWorker, PSM } from 'tesseract.js';
import { enFrancais } from './translitteration.js';

const RATIO = 85.6 / 54; // format carte bancaire (ID-1)
const PAUSE = 350;

const MOIS = {
    'جانفي': 1, 'جانفى': 1, 'يناير': 1, 'فيفري': 2, 'فيفرى': 2, 'فبراير': 2, 'مارس': 3, 'افريل': 4, 'ابريل': 4, 'ماي': 5, 'مايو': 5,
    'جوان': 6, 'يونيو': 6, 'جويليه': 7, 'يوليو': 7, 'اوت': 8, 'اغسطس': 8, 'سبتمبر': 9, 'اكتوبر': 10, 'نوفمبر': 11, 'ديسمبر': 12,
};

// Gouvernorats (forme normalisée, sans « ال ») → wilaya de l'application
const GOUVERNORATS = [
    ['تونس', 'Tunis'], ['اريانه', 'Ariana'], ['بن عروس', 'Ben Arous'], ['منوبه', 'La Manouba'], ['نابل', 'Nabeul'], ['زغوان', 'Zaghouan'],
    ['بنزرت', 'Bizerte'], ['باجه', 'Béja'], ['جندوبه', 'Jendouba'], ['كاف', 'Le Kef'], ['سليانه', 'Siliana'], ['سوسه', 'Sousse'],
    ['منستير', 'Monastir'], ['مهديه', 'Mahdia'], ['صفاقس', 'Sfax'], ['قيروان', 'Kairouan'], ['قصرين', 'Kasserine'], ['سيدي بوزيد', 'Sidi Bouzid'],
    ['قابس', 'Gabès'], ['مدنين', 'Médenine'], ['تطاوين', 'Tataouine'], ['قفصه', 'Gafsa'], ['توزر', 'Tozeur'], ['قبلي', 'Kébili'],
];

const pause = (ms) => new Promise((ok) => setTimeout(ok, ms));

/** Chiffres arabes-indiens → 0-9. */
export function chiffresLatins(t) {
    return String(t ?? '').replace(/[٠-٩]/g, (c) => c.charCodeAt(0) - 0x0660).replace(/[۰-۹]/g, (c) => c.charCodeAt(0) - 0x06f0);
}

/** Arabe sans voyelles ni variantes (أ إ آ → ا, ى → ي, ة → ه, tatweel). */
export function normaliser(t) {
    return comparable(sansVoyelles(t));
}

/** Chiffres latins, sans voyelles ni tatweel : les lettres restent celles de la carte. */
const sansVoyelles = (t) => chiffresLatins(t).replace(/[ً-ْـ]/g, '');

/** Même longueur que le texte reçu : une position trouvée ici vaut dans le texte d'origine. */
const comparable = (t) => t.replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');

/** Lignes non vides : [texte de la carte, texte comparable]. */
const lignesDe = (texte) => sansVoyelles(texte).split('\n').map((l) => l.trim()).filter(Boolean).map((l) => [l, comparable(l)]);

/** Numéro de CIN : 8 chiffres sur une ligne. */
export function numero(texte) {
    for (const ligne of chiffresLatins(texte).split('\n')) {
        const seul = ligne.replace(/\D/g, '');
        if (seul.length === 8) return seul;
        const m = ligne.match(/(?<!\d)\d{8}(?!\d)/);
        if (m) return m[0];
    }
    return '';
}

const lettresArabes = (t) => t.replace(/[^ء-ي\s]/g, ' ').replace(/\s+/g, ' ').trim();

/** Valeur d'une étiquette (« اللقب : بن صالح ») : la suite de la ligne, ou la ligne suivante. */
function apres(lignes, etiquettes, exclure = []) {
    for (let i = 0; i < lignes.length; i++) {
        const [carte, l] = lignes[i];
        const e = etiquettes.find((x) => l.includes(x));
        if (!e || exclure.some((x) => l.includes(x))) continue;
        const reste = carte.slice(l.indexOf(e) + e.length).replace(/^[\s:：.\-]+/, '').trim();
        return reste || (lignes[i + 1]?.[0] ?? '').trim();
    }
    return '';
}

export function lireRecto(texte) {
    const lignes = lignesDe(texte);
    return {
        nom_client: lettresArabes(apres(lignes, ['اللقب', 'لقب'])),
        prenom_client: lettresArabes(apres(lignes, ['الاسم', 'اسم'], ['لقب', 'الام'])),
    };
}

/** Date « 15 جوان 2015 », « 2015 جوان 15 » ou « 15/06/2015 » → 2015-06-15. */
export function lireDate(texte) {
    const t = normaliser(texte);
    const mois = Object.keys(MOIS).join('|');
    const essais = [
        [new RegExp(`(\\d{1,2})\\s*(${mois})\\s*((?:19|20)\\d{2})`), (m) => [m[3], MOIS[m[2]], m[1]]],
        [new RegExp(`((?:19|20)\\d{2})\\s*(${mois})\\s*(\\d{1,2})`), (m) => [m[1], MOIS[m[2]], m[3]]],
        [/(\d{1,2})\s*[/.\-]\s*(\d{1,2})\s*[/.\-]\s*((?:19|20)\d{2})/, (m) => [m[3], m[2], m[1]]],
    ];
    for (const [re, parts] of essais) {
        const m = t.match(re);
        if (!m) continue;
        const [a, mo, j] = parts(m).map(Number);
        const d = new Date(Date.UTC(a, mo - 1, j));
        if (mo >= 1 && mo <= 12 && d.getUTCDate() === j && d <= new Date()) {
            return `${a}-${String(mo).padStart(2, '0')}-${String(j).padStart(2, '0')}`;
        }
    }
    return '';
}

/** Gouvernorat cité le plus loin dans l'adresse. */
export function lireWilaya(adresse) {
    const t = ` ${normaliser(adresse)} `;
    let meilleur = null;
    for (const [ar, w] of GOUVERNORATS) {
        const re = new RegExp(`(?:ال)?${ar}(?![\\u0621-\\u064A])`, 'g'); // fin de mot : « المنزهتونس » (mots collés par la lecture) compte
        let m;
        while ((m = re.exec(t))) {
            if (!meilleur || m.index > meilleur.i) meilleur = { i: m.index, w };
        }
    }
    return meilleur?.w ?? '';
}

/** Gouvernorat collé au mot précédent par la lecture (« المنزهتونس ») → « المنزه تونس ». */
export function decoller(adresse) {
    const variantes = (ar) => ar.replace(/ا/g, '[اأإآ]').replace(/ه/g, '[هة]').replace(/ي/g, '[يى]');
    const noms = GOUVERNORATS.map(([ar]) => variantes(ar)).join('|');
    return adresse.replace(new RegExp(`(?<![ء-ي])([ء-ي]{2,}?)((?:ال)?(?:${noms}))(?![ء-ي])`, 'g'), (tout, debut, nom) => (/^(ال|و|ب|ل)$/.test(debut) ? tout : `${debut} ${nom}`));
}

export function lireVerso(texte) {
    const lignes = lignesDe(texte);
    const brute = apres(lignes, ['العنوان', 'عنوان']);
    const adresse = brute.replace(/[^ء-ي0-9\s\-/،,]/g, ' ').replace(/\s+/g, ' ').trim();
    return { adresse: decoller(adresse), wilaya: lireWilaya(adresse), date_delivrance: lireDate(texte) };
}

export function scanCin(ocr) {
    return {
        etape: 'recto', // recto · verso · verif · envoi
        message: '',
        erreur: '',
        pret: false,
        occupe: false,
        demande: false,
        actif: false,
        recto: null,
        verso: null,
        dernier: '',
        seul: false, // « Refaire » un côté : retour direct à la vérification
        guide: {},
        champs: { cin: '', nom_client: '', prenom_client: '', adresse: '', wilaya: '', date_delivrance: '' },
        arabe: { nom_client: '', prenom_client: '', adresse: '' }, // texte lu sur la carte, montré sous les champs en français
        flux: null,
        chiffres: null,
        arabe: null,

        init() {
            this.camera();
            this.chargerOcr();
            document.addEventListener('visibilitychange', () => document.hidden || this.etape === 'verif' || this.camera());
        },

        async camera() {
            this.erreur = '';
            if (!navigator.mediaDevices?.getUserMedia) {
                this.erreur = window.isSecureContext ? "Ce navigateur ne donne pas accès à la caméra." : "La caméra ne marche qu'en connexion sécurisée (https).";
                return;
            }
            try {
                this.arreterCamera();
                this.flux = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false,
                });
                const v = this.$refs.video;
                v.srcObject = this.flux;
                await v.play().catch(() => {});
                v.onloadedmetadata = () => this.calculerGuide();
                this.calculerGuide();
                this.boucle();
            } catch (e) {
                this.erreur = e?.name === 'NotAllowedError'
                    ? "L'accès à la caméra a été refusé : autorisez-le dans le navigateur, puis rechargez la page."
                    : "La caméra n'a pas pu s'ouvrir.";
            }
        },

        arreterCamera() {
            this.flux?.getTracks().forEach((p) => p.stop());
            this.flux = null;
        },

        async chargerOcr() {
            const options = { workerPath: ocr.worker, corePath: ocr.core, langPath: ocr.langues, gzip: true, cacheMethod: 'write' };
            try {
                this.chiffres = await createWorker('eng', 1, options);
                await this.chiffres.setParameters({ tessedit_char_whitelist: '0123456789', tessedit_pageseg_mode: PSM.SPARSE_TEXT });
                this.arabe = await createWorker('ara', 1, options);
                await this.arabe.setParameters({ tessedit_pageseg_mode: PSM.AUTO, preserve_interword_spaces: '1' });
                this.pret = true;
            } catch (e) {
                this.erreur = "La lecture automatique n'a pas pu démarrer : prenez la photo puis remplissez les champs à la main.";
                this.pret = false;
            }
        },

        /** Cadre de la carte dans l'image de la caméra (même calcul que le guide affiché). */
        zone() {
            const v = this.$refs.video;
            const W = v?.videoWidth, H = v?.videoHeight;
            if (!W || !H) return null;
            let l = W * 0.9, h = l / RATIO;
            if (h > H * 0.9) { h = H * 0.9; l = h * RATIO; }
            return { x: (W - l) / 2, y: (H - h) / 2, l, h, W, H };
        },

        calculerGuide() {
            const z = this.zone();
            if (z) this.guide = { left: `${(z.x / z.W) * 100}%`, top: `${(z.y / z.H) * 100}%`, width: `${(z.l / z.W) * 100}%`, height: `${(z.h / z.H) * 100}%`, aspect: `${z.W} / ${z.H}` };
        },

        image(largeur) {
            const z = this.zone();
            if (!z) return null;
            const c = document.createElement('canvas');
            c.width = largeur;
            c.height = Math.round(largeur / RATIO);
            c.getContext('2d').drawImage(this.$refs.video, z.x, z.y, z.l, z.h, 0, 0, c.width, c.height);
            return c;
        },

        /** Lecture en continu ; une seule lecture à la fois. */
        async boucle() {
            if (this.actif) return;
            this.actif = true;
            while (['recto', 'verso'].includes(this.etape)) {
                await pause(PAUSE);
                if (!this.flux || this.occupe || document.hidden) continue;
                if (!this.pret) {
                    this.message = 'Préparation de la lecture… (la première fois peut prendre quelques secondes)';
                    if (this.demande) { this.demande = false; this.prendreSansLecture(); }
                    continue;
                }
                this.occupe = true;
                try {
                    await (this.etape === 'recto' ? this.lireRectoEnDirect() : this.lireVersoEnDirect());
                } catch (e) {
                    // image illisible : on réessaie
                } finally {
                    this.occupe = false;
                }
            }
            this.actif = false;
        },

        async lireRectoEnDirect() {
            const forcee = this.demande;
            this.demande = false;
            const toile = this.image(forcee ? 1600 : 1000);
            if (!toile) return;
            const n = numero((await this.chiffres.recognize(toile)).data.text);
            if (!forcee && !(n && n === this.dernier)) {
                this.dernier = n;
                this.message = n ? `Numéro lu : ${n} — ne bougez pas…` : 'Placez le recto de la pièce dans le cadre';
                return;
            }
            this.message = 'Lecture du nom…';
            const grande = forcee ? toile : this.image(1600);
            const r = lireRecto((await this.arabe.recognize(grande)).data.text);
            this.recto = grande.toDataURL('image/jpeg', 0.6);
            if (n) this.champs.cin = n;
            for (const k of ['nom_client', 'prenom_client']) {
                if (r[k]) { this.arabe[k] = r[k]; this.champs[k] = enFrancais(r[k]); }
            }
            navigator.vibrate?.(80);
            this.dernier = '';
            if (this.seul) return this.terminerPrise();
            this.etape = 'verso';
            this.message = 'Retournez la pièce : placez le verso dans le cadre';
        },

        async lireVersoEnDirect() {
            const forcee = this.demande;
            this.demande = false;
            const toile = this.image(1600);
            if (!toile) return;
            const lu = lireVerso((await this.arabe.recognize(toile)).data.text);
            if (!forcee && !lu.date_delivrance) {
                this.message = lu.adresse ? 'Adresse lue — cherche la date de délivrance…' : 'Placez le verso de la pièce dans le cadre';
                return;
            }
            this.verso = toile.toDataURL('image/jpeg', 0.6);
            if (lu.adresse) { this.arabe.adresse = lu.adresse; this.champs.adresse = enFrancais(lu.adresse, 'adresse'); }
            for (const k of ['wilaya', 'date_delivrance']) if (lu[k]) this.champs[k] = lu[k];
            navigator.vibrate?.(80);
            this.terminerPrise();
        },

        /** Lecture pas encore prête : la photo est gardée, les champs se remplissent à la main. */
        prendreSansLecture() {
            const toile = this.image(1200);
            if (!toile) return;
            if (this.etape === 'recto') { this.recto = toile.toDataURL('image/jpeg', 0.6); this.seul ? this.terminerPrise() : (this.etape = 'verso'); }
            else { this.verso = toile.toDataURL('image/jpeg', 0.6); this.terminerPrise(); }
        },

        prendre() {
            this.demande = true;
            this.message = 'Lecture de la photo…';
        },

        passerVerso() {
            this.terminerPrise();
        },

        terminerPrise() {
            this.etape = 'verif';
            this.message = '';
            this.arreterCamera();
        },

        refaire(cote) {
            this.seul = true;
            this.etape = cote;
            this.dernier = '';
            this.demande = false;
            this.message = '';
            this.$nextTick(() => this.camera());
        },

        async envoyer() {
            this.etape = 'envoi';
            const ok = await this.$wire.envoyer({ ...this.champs });
            this.etape = ok ? 'envoye' : 'expire';
            this.arreterCamera();
            await Promise.allSettled([this.chiffres?.terminate(), this.arabe?.terminate()]);
        },
    };
}

globalThis.document?.addEventListener('alpine:init', () => {
    window.Alpine.data('scanCin', scanCin);
});
