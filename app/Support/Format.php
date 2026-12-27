<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class Format
{
    /** 1234.5 → « 1 234,500 TND » (le dinar a 3 décimales). */
    public static function montant(float|int|string|null $valeur, bool $devise = true): string
    {
        $texte = number_format((float) $valeur, 3, ',', ' ');

        return $devise ? $texte.' '.config('queenpark.devise') : $texte;
    }

    /** Langue des dates : arabe de Tunisie (جانفي، فيفري…) sur un écran en arabe, sinon français. */
    public static function langueDates(): string
    {
        return app()->getLocale() === 'ar' ? 'ar_TN' : 'fr';
    }

    /** « samedi 12 juin 2027 » */
    public static function date(?CarbonInterface $date, string $format = 'l j F Y'): string
    {
        return $date ? $date->locale(self::langueDates())->translatedFormat($format) : '—';
    }

    /** « 18:00:00 » → « 18h00 » */
    public static function heure(?string $heure): string
    {
        return $heure ? str_replace(':', 'h', substr($heure, 0, 5)) : '—';
    }

    public const LIBELLES_SERVICE = [
        'salle' => 'Salle',
        'limousine' => 'Limousine',
        'troupe' => 'Troupe',
        'prestation' => 'Prestation',
        'photographe' => 'Photographe',
    ];

    public static function service(?string $type): string
    {
        return self::LIBELLES_SERVICE[$type] ?? ucfirst((string) $type);
    }
}
