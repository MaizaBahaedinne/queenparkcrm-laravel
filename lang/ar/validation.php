<?php

// Règles utilisées par le menu du compte (profil, mot de passe) sur un écran en arabe.
return [
    'required' => 'خانة :attribute إجبارية.',
    'confirmed' => 'التأكيد لا يطابق :attribute.',
    'image' => 'يجب أن يكون الملف صورة.',
    'mimes' => 'يجب أن يكون الملف من نوع: :values.',
    'min' => ['string' => ':attribute: :min أحرف على الأقل.'],
    'max' => ['string' => ':attribute: :max حرفًا على الأكثر.', 'file' => 'حجم الملف يجب ألا يتجاوز :max كيلوبايت.'],
];
