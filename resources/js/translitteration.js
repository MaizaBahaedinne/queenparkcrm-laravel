/**
 * 🔤 Arabe → lettres latines, à la tunisienne (la CIN est en arabe, l'application en français).
 *
 * 1. dictionnaire : prénoms et noms courants, mots d'adresse, lieux (orthographe d'usage : محمد → Mohamed) ;
 * 2. sinon, transcription phonétique (l'arabe n'écrit pas les voyelles courtes : le résultat est à vérifier).
 */

// Les clés sont comparées après normalisation (أ إ آ → ا, ى → ي, ة → ه).
const NOMS = {
    'محمد': 'Mohamed', 'احمد': 'Ahmed', 'محمود': 'Mahmoud', 'علي': 'Ali', 'عمر': 'Omar', 'عثمان': 'Othman', 'يوسف': 'Youssef',
    'ابراهيم': 'Ibrahim', 'اسماعيل': 'Ismail', 'حسن': 'Hassen', 'حسين': 'Hssine', 'الحسين': 'Lahssine', 'حمزه': 'Hamza', 'خالد': 'Khaled',
    'كريم': 'Karim', 'سامي': 'Sami', 'وليد': 'Walid', 'هيثم': 'Haythem', 'بلال': 'Bilel', 'انيس': 'Anis', 'ايمن': 'Aymen', 'مهدي': 'Mehdi',
    'المهدي': 'Mehdi', 'نزار': 'Nizar', 'رياض': 'Riadh', 'طارق': 'Tarek', 'صابر': 'Saber', 'حاتم': 'Hatem', 'نبيل': 'Nabil', 'منير': 'Mounir',
    'فتحي': 'Fethi', 'الهادي': 'Hedi', 'هادي': 'Hedi', 'الحبيب': 'Habib', 'حبيب': 'Habib', 'منصف': 'Moncef', 'المنصف': 'Moncef', 'لطفي': 'Lotfi',
    'رضا': 'Ridha', 'فوزي': 'Faouzi', 'نجيب': 'Najib', 'سليم': 'Slim', 'سفيان': 'Sofiene', 'ياسين': 'Yassine', 'امين': 'Amine', 'الامين': 'Lamine',
    'عماد': 'Imed', 'مراد': 'Mourad', 'زياد': 'Ziad', 'اسامه': 'Oussama', 'شكري': 'Chokri', 'جمال': 'Jamel', 'كمال': 'Kamel', 'عادل': 'Adel',
    'فيصل': 'Faycel', 'معز': 'Moez', 'بشير': 'Bechir', 'البشير': 'Bechir', 'صالح': 'Salah', 'الصادق': 'Sadok', 'صادق': 'Sadok', 'عبد': 'Abdel',
    'عبدالله': 'Abdallah', 'عبدالرحمان': 'Abderrahmen', 'عبدالرحمن': 'Abderrahmen', 'عبدالكريم': 'Abdelkarim', 'عبدالعزيز': 'Abdelaziz',
    'عبدالقادر': 'Abdelkader', 'الطاهر': 'Taher', 'طاهر': 'Taher', 'المختار': 'Mokhtar', 'مختار': 'Mokhtar', 'الناصر': 'Naceur', 'ناصر': 'Naceur',
    'رامي': 'Rami', 'غسان': 'Ghassen', 'اشرف': 'Achraf', 'هشام': 'Hichem', 'وائل': 'Wael', 'سيف': 'Seif', 'الدين': 'Eddine', 'نور': 'Nour',
    'فاطمه': 'Fatma', 'سارة': 'Sarra', 'ساره': 'Sarra', 'امينه': 'Amina', 'امنه': 'Amna', 'مريم': 'Mariem', 'خديجه': 'Khadija', 'عائشه': 'Aicha',
    'عايشه': 'Aicha', 'سلمي': 'Salma', 'ايمان': 'Imen', 'اسماء': 'Asma', 'هاله': 'Hela', 'مني': 'Mouna', 'سنيه': 'Sonia', 'رانيه': 'Rania',
    'ريم': 'Rim', 'نادیه': 'Nadia', 'ناديه': 'Nadia', 'ليلي': 'Leila', 'سميره': 'Samira', 'منيره': 'Mounira', 'نجلاء': 'Najla', 'وفاء': 'Wafa',
    'هدي': 'Houda', 'سهام': 'Siham', 'سلوي': 'Salwa', 'زينب': 'Zeineb', 'شيماء': 'Chaima', 'يسرى': 'Yosra', 'يسري': 'Yosra', 'انس': 'Anas',
    'اميره': 'Amira', 'نسرين': 'Nesrine', 'ياسمين': 'Yasmine', 'دنيا': 'Donia', 'ملاك': 'Malek', 'مالك': 'Malek', 'اسيا': 'Assia', 'رحمه': 'Rahma',
    'غاده': 'Ghada', 'لبني': 'Lobna', 'سناء': 'Sana', 'انصاف': 'Insaf', 'جميله': 'Jamila', 'حياه': 'Hayet', 'حياة': 'Hayet', 'نعيمه': 'Naima',
    'هند': 'Hend', 'ابتسام': 'Ibtissem', 'سوسن': 'Sawsen', 'رباب': 'Rabab', 'ريحانه': 'Rihana', 'امال': 'Amel', 'منال': 'Manel', 'نوال': 'Nawel',
    // noms de famille et particules
    'بن': 'Ben', 'بنت': 'Bent', 'ابن': 'Ben', 'بو': 'Bou', 'الطرابلسي': 'Trabelsi', 'الجبالي': 'Jebali', 'الغربي': 'Gharbi', 'الشريف': 'Cherif',
    'السعيدي': 'Saidi', 'الهمامي': 'Hammami', 'الزواري': 'Zouari', 'العياري': 'Ayari', 'الدريدي': 'Dridi', 'الخياري': 'Khiari', 'المانسي': 'Mansi',
    'الحمدي': 'Hamdi', 'الماجري': 'Mejri', 'الجلاصي': 'Jlassi', 'الرياحي': 'Riahi', 'العبيدي': 'Abidi', 'الكعبي': 'Kaabi', 'الصيد': 'Essid',
    'الشابي': 'Chebbi', 'المرزوقي': 'Marzouki', 'التونسي': 'Tounsi', 'السوسي': 'Soussi', 'الصفاقسي': 'Sfaxi', 'القاسمي': 'Gasmi', 'عمار': 'Ammar',
    'سعيد': 'Said', 'الشاذلي': 'Chedly', 'منصور': 'Mansour', 'المنصوري': 'Mansouri', 'عياد': 'Ayed', 'عاشور': 'Achour', 'حمدي': 'Hamdi',
};

const ADRESSE = {
    'نهج': 'Rue', 'شارع': 'Avenue', 'حي': 'Cité', 'طريق': 'Route', 'زنقه': 'Impasse', 'عماره': 'Immeuble', 'شقه': 'Appartement',
    'طابق': 'Étage', 'ساحه': 'Place', 'عدد': 'N°', 'رقم': 'N°', 'نهج.': 'Rue', 'مدينه': 'Ville', 'قريه': 'Village', 'منطقه': 'Zone',
    'اقامه': 'Résidence', 'الاقامه': 'Résidence', 'مركز': 'Centre', 'المركز': 'Centre', 'الجديده': 'Jedida', 'الحبيب': 'Habib', 'بورقيبه': 'Bourguiba',
    'الحريه': 'de la Liberté', 'الجمهوريه': 'de la République', 'الاستقلال': "de l'Indépendance", 'فلسطين': 'de Palestine', 'الياسمين': 'des Jasmins',
    'الزيتون': 'des Oliviers', 'الورود': 'des Roses', 'النخيل': 'des Palmiers', 'البحر': 'de la Mer', 'المحطه': 'de la Gare', 'الجامع': 'de la Mosquée',
    // lieux (gouvernorats, villes, quartiers courants)
    'تونس': 'Tunis', 'اريانه': 'Ariana', 'بن عروس': 'Ben Arous', 'منوبه': 'Manouba', 'نابل': 'Nabeul', 'زغوان': 'Zaghouan', 'بنزرت': 'Bizerte',
    'باجه': 'Béja', 'جندوبه': 'Jendouba', 'الكاف': 'Le Kef', 'سليانه': 'Siliana', 'سوسه': 'Sousse', 'المنستير': 'Monastir', 'المهديه': 'Mahdia',
    'صفاقس': 'Sfax', 'القيروان': 'Kairouan', 'القصرين': 'Kasserine', 'سيدي بوزيد': 'Sidi Bouzid', 'قابس': 'Gabès', 'مدنين': 'Médenine',
    'تطاوين': 'Tataouine', 'قفصه': 'Gafsa', 'توزر': 'Tozeur', 'قبلي': 'Kébili', 'المنزه': 'El Menzah', 'المرسي': 'La Marsa', 'حلق الوادي': 'La Goulette',
    'قرطاج': 'Carthage', 'الكرم': 'Le Kram', 'باردو': 'Le Bardo', 'المنار': 'El Manar', 'النصر': 'Ennasr', 'سكره': 'La Soukra', 'رواد': 'Raoued',
    'حمام الانف': 'Hammam Lif', 'حمام الشط': 'Hammam Chott', 'رادس': 'Radès', 'المروج': 'El Mourouj', 'الزهراء': 'Ezzahra', 'مقرين': 'Mégrine',
    'فوشانه': 'Fouchana', 'المحمديه': 'Mohamedia', 'الحمامات': 'Hammamet', 'قليبيه': 'Kélibia', 'منزل تميم': 'Menzel Temime', 'دوار هيشر': 'Douar Hicher',
    'حمام سوسه': 'Hammam Sousse', 'القلعه الكبري': 'Kalâa Kebira', 'اكوده': 'Akouda', 'مساكن': 'Msaken', 'القصيبه': 'Ksibet', 'قصر هلال': 'Ksar Hellal',
    'المكنين': 'Moknine', 'جمال': 'Jemmal', 'الشابه': 'Chebba', 'ساقيه الزيت': 'Sakiet Ezzit', 'جربه': 'Djerba', 'جرجيس': 'Zarzis', 'المتلوي': 'Metlaoui',
    'العوينه': 'El Aouina', 'البحيره': 'Les Berges du Lac', 'التضامن': 'Ettadhamen', 'المنيهله': 'Mnihla', 'الوردية': 'El Ouardia', 'الورديه': 'El Ouardia',
};

const LETTRES = {
    'ا': 'a', 'ب': 'b', 'ت': 't', 'ث': 'th', 'ج': 'j', 'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'dh', 'ر': 'r', 'ز': 'z', 'س': 's', 'ش': 'ch',
    'ص': 's', 'ض': 'dh', 'ط': 't', 'ظ': 'dh', 'ع': 'a', 'غ': 'gh', 'ف': 'f', 'ق': 'k', 'ك': 'k', 'ل': 'l', 'م': 'm', 'ن': 'n', 'ه': 'h',
    'ة': 'a', 'و': 'ou', 'ي': 'i', 'ى': 'a', 'ء': '', 'أ': 'a', 'إ': 'i', 'آ': 'a', 'ئ': 'i', 'ؤ': 'ou',
};
const VOYELLES_LONGUES = new Set(['ا', 'و', 'ي', 'ى', 'ة', 'آ', 'ع']);

const cle = (t) => t.replace(/[ً-ْـ]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
const majuscule = (m) => (m ? m[0].toUpperCase() + m.slice(1) : m);

/** Transcription d'un mot inconnu (voyelles courtes devinées au début et à la fin du mot). */
export function phonetique(mot) {
    let m = mot;
    let prefixe = '';
    if (m.startsWith('ال') && m.length > 3) {
        prefixe = 'El ';
        m = m.slice(2);
    }
    const l = [...m];
    let sortie = '';
    l.forEach((c, i) => {
        const avant = l[i - 1];
        const apres = l[i + 1];
        let s = LETTRES[c] ?? c;
        if (c === 'و') s = i === 0 || VOYELLES_LONGUES.has(avant) ? 'w' : 'ou';
        if (c === 'ي') s = i === 0 || (VOYELLES_LONGUES.has(avant) && apres) ? 'y' : 'i';
        if (c === 'ه' && i === l.length - 1) s = VOYELLES_LONGUES.has(avant) ? 'h' : 'a';
        if (c === 'س' && avant && apres && VOYELLES_LONGUES.has(avant) && VOYELLES_LONGUES.has(apres)) s = 'ss';
        sortie += s;
        // deux consonnes au début ou à la fin du mot : une voyelle entre les deux
        const consonnes = !VOYELLES_LONGUES.has(c) && apres && !VOYELLES_LONGUES.has(apres);
        if (consonnes && (i === 0 || i === l.length - 2)) sortie += 'a';
    });
    // noms de famille « ال…ي » (الطرابلسي → Trabelsi, المزوغي → Mazoughi) et lettres solaires : sans « El », comme l'usage tunisien
    if (prefixe && (/^[tdsrznl]/.test(sortie) || l[l.length - 1] === 'ي')) prefixe = '';
    if (/in$/.test(sortie)) sortie += 'e'; // ياسمين → Yasmine

    return prefixe + majuscule(sortie);
}

/** Texte arabe → français : dictionnaires (expressions de 2 mots, puis mots), sinon phonétique. Le reste (chiffres, latin) est gardé. */
export function enFrancais(texte, dictionnaire = 'nom') {
    const dico = dictionnaire === 'adresse' ? { ...NOMS, ...ADRESSE } : NOMS;
    const mots = String(texte ?? '').replace(/[،,]/g, ' , ').split(/\s+/).filter(Boolean);
    const sortie = [];
    for (let i = 0; i < mots.length; i++) {
        const deux = i + 1 < mots.length ? dico[cle(`${mots[i]} ${mots[i + 1]}`)] : null;
        if (deux) { sortie.push(deux); i++; continue; }
        const m = mots[i];
        if (!/[ء-ي]/.test(m)) { sortie.push(m); continue; }
        const k = cle(m);
        sortie.push(dico[k] ?? (k.startsWith('ال') ? dico[k.slice(2)] : undefined) ?? phonetique(m));
    }

    return sortie.join(' ').replace(/\s+,/g, ',').replace(/\s+/g, ' ').trim();
}
