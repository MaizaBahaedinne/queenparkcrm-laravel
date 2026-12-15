<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * 🎤 Noms des chanteurs d'une troupe, propres : l'ancienne application les gardait parfois en liste JSON
 * (« ["adel tlili","Amira said"] ») ou séparés par des virgules ; découpés tels quels, il restait crochets et guillemets.
 * Chaque nom reprend l'orthographe de la liste « Chanteurs » quand il y figure.
 */
class Chanteurs
{
    /**
     * @param  iterable<mixed>|string|null  $brut  liste, texte JSON, texte séparé par des virgules…
     * @param  array<string, string>|null  $officiels  nom en minuscules → nom officiel (lu dans la table « chanteurs » si null)
     * @return list<string>
     */
    public static function nettoyer(iterable|string|null $brut, ?array $officiels = null): array
    {
        $officiels ??= self::officiels();
        $noms = [];
        foreach (self::morceaux($brut) as $morceau) {
            foreach (preg_split('/\s*[,;\n\r|]+\s*/u', $morceau) ?: [] as $nom) {
                $nom = trim((string) preg_replace('/\s+/u', ' ', $nom), " \t\"'[](){}\\");
                if ($nom === '' || ! preg_match('/\pL/u', $nom)) {
                    continue;
                }
                $nom = $officiels[mb_strtolower($nom)] ?? $nom;
                if (! in_array(mb_strtolower($nom), array_map('mb_strtolower', $noms), true)) {
                    $noms[] = $nom;
                }
            }
        }

        return $noms;
    }

    /** @return array<string, string> */
    public static function officiels(): array
    {
        $o = [];
        foreach (DB::table('chanteurs')->pluck('nom_chanteur') as $c) {
            $o[mb_strtolower(trim((string) $c))] = trim((string) $c);
        }

        return $o;
    }

    /** @return list<string> textes à découper (une liste JSON, même coupée en morceaux, est d'abord relue) */
    private static function morceaux(iterable|string|null $brut): array
    {
        if ($brut === null) {
            return [];
        }
        $liste = is_string($brut) ? [$brut] : [];
        if (! is_string($brut)) {
            foreach ($brut as $v) {
                is_iterable($v) ? array_push($liste, ...self::morceaux($v)) : $liste[] = (string) $v;
            }
        }
        $texte = trim(implode(',', $liste));
        if (str_starts_with($texte, '[') && is_array($json = json_decode($texte, true))) {
            return array_map('strval', array_filter(array_merge(...array_map(fn ($v) => is_array($v) ? $v : [$v], $json)), 'is_scalar'));
        }

        return $liste;
    }
}
