<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Numéros de téléphone, au même format que l'ancienne application :
 *  - téléphones du contrat : « 22 123 456 (Le marié) » (numéro + à qui)
 *  - WhatsApp : format international « +21622123456 »
 */
final class Telephone
{
    /** « 22 123 456 » + « Le marié » → « 22 123 456 (Le marié) » */
    public static function avecNom(?string $numero, ?string $nom): ?string
    {
        $numero = trim((string) $numero);
        $nom = trim((string) $nom);
        if ($numero === '') {
            return null;
        }

        return $nom !== '' ? "{$numero} ({$nom})" : $numero;
    }

    /** « 22 123 456 (Le marié) » → ['22 123 456', 'Le marié'] */
    public static function decouper(?string $valeur): array
    {
        $valeur = trim((string) $valeur);
        if (preg_match('/^(.*?)\s*\(([^()]*)\)\s*$/u', $valeur, $m)) {
            return [trim($m[1]), trim($m[2])];
        }

        return [$valeur, ''];
    }

    /** Numéro tunisien : 8 chiffres commençant par 2 à 9, avec ou sans +216. */
    public static function estTunisienValide(?string $numero): bool
    {
        $chiffres = preg_replace('/\D+/', '', (string) $numero);
        $chiffres = preg_replace('/^(00216|216)(?=\d{8}$)/', '', $chiffres);

        return (bool) preg_match('/^[2-9]\d{7}$/', $chiffres);
    }

    /**
     * Numéro WhatsApp au format international, ou null si vide.
     *
     * @throws InvalidArgumentException si le numéro n'est pas valide
     */
    public static function whatsapp(?string $numero, string $iso = 'TN'): ?string
    {
        $num = preg_replace('/\D+/', '', (string) $numero);
        if ($num === '') {
            return null;
        }

        $code = '216';
        foreach (config('pays') as [$i, , $c]) {
            if ($i === strtoupper($iso)) {
                $code = $c;
                break;
            }
        }

        // numéro tapé avec l'indicatif (0033…, 33…) ou avec le 0 national (06…)
        if (str_starts_with($num, '00'.$code)) {
            $num = substr($num, strlen($code) + 2);
        } elseif (strlen($num) > 9 && str_starts_with($num, $code)) {
            $num = substr($num, strlen($code));
        }
        // le 0 national fait partie du numéro en Italie, à Saint-Marin et au Vatican
        if (! in_array($code, ['39', '378', '379'], true)) {
            $num = ltrim($num, '0');
        }

        $complet = $code.$num;
        $valide = $code === '216'
            ? (bool) preg_match('/^[2-9]\d{7}$/', $num)
            : strlen($complet) >= 8 && strlen($complet) <= 15 && strlen($num) >= 4;

        if (! $valide) {
            throw new InvalidArgumentException("+{$code} {$num} n'est pas un numéro valide".($code === '216' ? ' (8 chiffres pour la Tunisie, ex. 22 123 456)' : '').'.');
        }

        return '+'.$complet;
    }

    /** « +21622123456 » → ['TN', '22123456'] (pour pré-remplir le formulaire). */
    public static function decouperWhatsapp(?string $whatsapp): array
    {
        $num = ltrim((string) $whatsapp, '+');
        if ($num === '') {
            return ['TN', ''];
        }
        $pays = collect(config('pays'))->sortByDesc(fn ($p) => strlen($p[2]));
        foreach ($pays as [$iso, , $code]) {
            if (str_starts_with($num, $code)) {
                return [$iso, substr($num, strlen($code))];
            }
        }

        return ['TN', $num];
    }

    /**
     * Numéro WhatsApp au format de l'ancienne application (« 21622123456 », sans « + »), ou null s'il n'est pas valide.
     * Accepte « 22 123 456 (Le marié) » (premier numéro) et les numéros étrangers tapés avec + ou 00.
     */
    public static function whatsappAncien(?string $tel): ?string
    {
        $tel = trim((string) $tel);
        if (preg_match('/(?:\+|00)?\d[\d\s.\-]{6,}\d/', $tel, $m)) {
            $tel = $m[0];
        }
        $international = $tel !== '' && ($tel[0] === '+' || str_starts_with($tel, '00'));
        $d = preg_replace('/\D+/', '', $tel);
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        }
        if (strlen($d) === 8) {
            $d = '216'.$d;
        }
        if (str_starts_with($d, '216')) {
            return preg_match('/^216[2-9]\d{7}$/', $d) ? $d : null;
        }

        return $international && preg_match('/^[1-9]\d{7,14}$/', $d) ? $d : null;
    }
}
