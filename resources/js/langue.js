/**
 * Textes des scripts : en français, ou en arabe quand la page est en arabe (<html lang="ar"> : espace limousine).
 * Le texte français sert de clé, comme dans lang/ar.json.
 */
const AR = {
    m: 'م',
    km: 'كم',
    h: 'س',
    min: 'د',
    'moins d\'1 min': 'أقل من دقيقة',
    'La carte n\'a pas pu se charger. Vérifiez la connexion.': 'تعذّر تحميل الخريطة. تثبت من الاتصال بالإنترنت.',
    'Terminer la course maintenant ?': 'هل تريد إنهاء الرحلة الآن؟',
    'Remettre la course au début (préparation) ?': 'هل تريد إعادة الرحلة من البداية (التحضير)؟',
    'Lien copié.': 'تم نسخ الرابط.',
    'Lien à envoyer au client :': 'الرابط الذي سترسله إلى الحريف:',
    'Placer « :nom » à la position actuelle du client ?': 'هل تريد وضع « :nom » في الموقع الحالي للحريف؟',
    'ce point': 'هذه النقطة',
    'Faites-le seulement après l\'avoir appelé pour vérifier qu\'il est bien au point de prise en charge.': 'قم بذلك فقط بعد الاتصال به والتثبت من أنه في نقطة الانطلاق.',
    'zone approximative :': 'منطقة تقريبية:',
    'Client (en direct)': 'الحريف (مباشرة)',
    Clair: 'فاتح',
    Sombre: 'داكن',
    Système: 'النظام',
    'Mot de passe incorrect.': 'كلمة السر غير صحيحة.',
    'Connexion impossible : vérifiez internet et réessayez.': 'تعذّر الاتصال: تثبت من الإنترنت وأعد المحاولة.',
};

export const enArabe = () => document.documentElement.lang === 'ar';

export const t = (texte) => (enArabe() ? AR[texte] ?? texte : texte);
