<?php

namespace App\Services\Limousine;

/** Instructions de conduite en arabe pour l'écran du chauffeur (mêmes manœuvres OSRM que InstructionsFr). */
final class InstructionsAr
{
    private const DIRECTIONS = [
        'left' => 'يسارًا', 'right' => 'يمينًا', 'slight left' => 'قليلًا نحو اليسار', 'slight right' => 'قليلًا نحو اليمين',
        'sharp left' => 'بحدة نحو اليسار', 'sharp right' => 'بحدة نحو اليمين', 'straight' => 'إلى الأمام',
    ];

    private const ORDINAUX = [1 => 'الأول', 2 => 'الثاني', 3 => 'الثالث', 4 => 'الرابع', 5 => 'الخامس', 6 => 'السادس'];

    /** @param array<string, mixed> $e */
    public static function texte(array $e): string
    {
        $m = $e['maneuver'] ?? [];
        $dir = (string) ($m['modifier'] ?? '');
        $direction = self::DIRECTIONS[$dir] ?? '';
        $rue = InstructionsFr::rue($e, true);
        $sur = $rue !== '' ? ' في '.$rue : '';
        $vers = $rue !== '' ? ' نحو '.$rue : '';
        $cote = $direction !== '' ? ' '.$direction : '';
        $tourner = $direction === '' || $dir === 'straight' ? 'واصل إلى الأمام' : 'انعطف '.$direction;
        $sortie = self::ORDINAUX[(int) ($m['exit'] ?? 0)] ?? '';

        return match ((string) ($m['type'] ?? '')) {
            'depart' => 'انطلق'.($rue !== '' ? ' عبر '.$rue : ''),
            'arrive' => match ($dir) {
                'left' => 'لقد وصلت: الوجهة على اليسار',
                'right' => 'لقد وصلت: الوجهة على اليمين',
                default => 'لقد وصلت إلى الوجهة',
            },
            'roundabout', 'rotary' => 'في مفترق الطرق الدائري، خذ المخرج'.($sortie !== '' ? ' '.$sortie : '').$vers,
            'exit roundabout', 'exit rotary' => 'اخرج من مفترق الطرق الدائري'.$vers,
            'roundabout turn' => 'في مفترق الطرق الدائري، '.$tourner.$vers,
            'merge' => 'ادخل إلى الطريق'.$cote.$vers,
            'on ramp' => 'خذ مدخل الطريق'.$cote.$vers,
            'off ramp' => 'خذ المخرج'.$cote.$vers,
            'fork' => 'عند التفرع، '.($direction === '' || $dir === 'straight' ? 'واصل إلى الأمام' : 'اتجه '.$direction).$vers,
            'end of road' => 'في نهاية الطريق، '.$tourner.$vers,
            'new name' => $rue !== '' ? 'واصل'.$sur : '',
            'continue', 'turn' => $dir === 'uturn' ? 'قم بالدوران للخلف'.$sur : $tourner.$sur,
            'notification' => '',
            default => $direction !== '' ? $tourner.$sur : ($rue !== '' ? 'واصل'.$sur : ''),
        };
    }
}
