/**
 * 🔊 Lecture vocale d'un article du blog, avec la voix du navigateur (rien n'est envoyé ailleurs).
 *  - la langue suit la page (fr, ar, en) ; sans voix installée pour cette langue, le bouton reste caché ;
 *  - le texte est découpé en phrases courtes (Chrome coupe les lectures longues) ;
 *  - le paragraphe lu est surligné et ramené à l'écran ;
 *  - « pause » arrête et retient la phrase en cours : plus fiable que pause()/resume() sur Android.
 */
const synthese = 'speechSynthesis' in window ? window.speechSynthesis : null;

const LONGUEUR_MAX = 220;

const choisirVoix = (langue) => {
    const voix = synthese.getVoices().filter((v) => v.lang.toLowerCase().replace('_', '-').startsWith(langue));
    if (!voix.length) return null;
    const preferee = { fr: 'fr-fr', en: 'en-gb', ar: 'ar-sa' }[langue];
    const score = (v) => (v.lang.toLowerCase().replace('_', '-') === preferee ? 2 : 0) + (/natural|google|premium|enhanced/i.test(v.name) ? 1 : 0) + (v.localService ? 0.5 : 0);
    return voix.sort((a, b) => score(b) - score(a))[0];
};

const decouper = (texte) => {
    const phrases = texte.replace(/\s+/g, ' ').trim().match(/[^.!?؟…:;]+[.!?؟…:;]*\s*/g) ?? [];
    const morceaux = [];
    let courant = '';
    for (const phrase of phrases) {
        const parties = phrase.length > LONGUEUR_MAX ? phrase.split(/(?<=[,،])\s*/) : [phrase];
        for (const p of parties) {
            if ((courant + p).length > LONGUEUR_MAX && courant) {
                morceaux.push(courant.trim());
                courant = '';
            }
            courant += p + ' ';
        }
    }
    if (courant.trim()) morceaux.push(courant.trim());
    return morceaux;
};

const lecteurArticle = (langue) => ({
    disponible: false,
    etat: 'arret', // arret | lecture | pause
    voix: null,
    segments: [],
    index: 0,
    progression: 0,

    init() {
        if (!synthese) return;
        // Les voix arrivent par vagues (Edge ajoute ses voix en ligne, dont l'arabe, quelques secondes après) :
        // on réessaie à chaque arrivée, et le bouton apparaît dès qu'une voix de la langue est là.
        const chercher = () => {
            if (this.etat !== 'arret' && this.voix) return;
            this.voix = choisirVoix(langue);
            this.disponible = Boolean(this.voix);
        };
        chercher();
        synthese.addEventListener('voiceschanged', chercher);
        [500, 1500, 3000, 6000].forEach((t) => setTimeout(chercher, t));
        window.addEventListener('pagehide', () => synthese?.cancel());
        document.addEventListener('livewire:navigating', () => this.arreter());
    },

    preparer() {
        const blocs = [this.$refs.chapeau, ...this.$refs.texte.querySelectorAll('h2, h3, h4, p, li, blockquote')]
            .filter((el) => el && !el.querySelector('p, li') && el.textContent.trim());
        this.segments = blocs.flatMap((el) => decouper(el.textContent).map((texte) => ({ el, texte })));
    },

    basculer() {
        if (this.etat === 'lecture') return this.suspendre();
        if (!this.segments.length) this.preparer();
        if (this.etat === 'arret') this.index = 0;
        this.etat = 'lecture';
        this.lire();
    },

    lire() {
        synthese.cancel();
        const segment = this.segments[this.index];
        if (!segment) return this.arreter();
        this.surligner(segment.el);
        this.progression = Math.round((this.index / this.segments.length) * 100);
        const phrase = new SpeechSynthesisUtterance(segment.texte);
        phrase.voice = this.voix;
        phrase.lang = this.voix.lang;
        phrase.rate = 1;
        phrase.onend = () => {
            if (this.etat !== 'lecture') return;
            this.index++;
            this.lire();
        };
        phrase.onerror = (e) => {
            if (e.error !== 'interrupted' && e.error !== 'canceled') this.arreter();
        };
        synthese.speak(phrase);
    },

    suspendre() {
        this.etat = 'pause';
        synthese.cancel();
    },

    arreter() {
        this.etat = 'arret';
        this.index = 0;
        this.progression = 0;
        synthese?.cancel();
        this.surligner(null);
    },

    surligner(el) {
        this.$root.querySelectorAll('.v-lu').forEach((b) => b.classList.remove('v-lu'));
        if (!el) return;
        el.classList.add('v-lu');
        const r = el.getBoundingClientRect();
        if (r.top < 90 || r.bottom > window.innerHeight - 40) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    },
});

document.addEventListener('alpine:init', () => window.Alpine.data('lecteurArticle', lecteurArticle));
