<?php

namespace App\Support;

/**
 * 🎬 Vidéo d'un réseau social, à partir du lien copié dans l'application ou le navigateur :
 * Instagram (reel, publication), TikTok, Facebook (vidéo, reel, watch) et YouTube (vidéo, short).
 * Renvoie l'adresse du lecteur officiel du réseau à mettre dans la page (iframe) : aucune clé d'API n'est nécessaire.
 */
class VideoSociale
{
    public const RESEAUX = ['instagram' => ['Instagram', 'bi-instagram'], 'tiktok' => ['TikTok', 'bi-tiktok'], 'facebook' => ['Facebook', 'bi-facebook'], 'youtube' => ['YouTube', 'bi-youtube']];

    /** @return array{reseau: string, id: string, embed: string, vertical: bool, lien: string}|null null si le lien n'est pas une vidéo reconnue */
    public static function analyser(string $url): ?array
    {
        $url = trim($url);
        if (! preg_match('~^https?://~i', $url)) {
            $url = 'https://'.$url;
        }
        $p = parse_url($url);
        $hote = strtolower(preg_replace('/^(www\.|m\.|mobile\.|web\.)/', '', (string) ($p['host'] ?? '')));
        $chemin = rtrim((string) ($p['path'] ?? ''), '/');
        parse_str((string) ($p['query'] ?? ''), $q);

        return match (true) {
            $hote === 'instagram.com' => self::instagram($chemin),
            in_array($hote, ['tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com'], true) => self::tiktok($chemin),
            in_array($hote, ['facebook.com', 'fb.watch', 'fb.com'], true) => self::facebook($hote, $chemin, $q),
            in_array($hote, ['youtube.com', 'youtu.be', 'youtube-nocookie.com'], true) => self::youtube($hote, $chemin, $q),
            default => null,
        };
    }

    private static function instagram(string $chemin): ?array
    {
        if (! preg_match('~^/(?:[\w.]+/)?(reels?|p|tv)/([\w-]{5,40})$~', $chemin, $m)) {
            return null;
        }
        $type = $m[1] === 'p' ? 'p' : 'reel';

        return self::resultat('instagram', $m[2], "https://www.instagram.com/{$type}/{$m[2]}/embed/", $type !== 'p', "https://www.instagram.com/{$type}/{$m[2]}/");
    }

    private static function tiktok(string $chemin): ?array
    {
        // Les liens courts (vm.tiktok.com/…) ne contiennent pas le numéro de la vidéo : il faut le lien complet.
        if (! preg_match('~/(?:video|v|embed(?:/v2)?|player/v1)/(\d{8,25})~', $chemin, $m)) {
            return null;
        }

        return self::resultat('tiktok', $m[1], "https://www.tiktok.com/player/v1/{$m[1]}?music_info=1&description=1&rel=0", true, "https://www.tiktok.com/video/{$m[1]}");
    }

    private static function facebook(string $hote, string $chemin, array $q): ?array
    {
        $reel = false;
        if ($hote === 'fb.watch' && preg_match('~^/([\w-]{4,30})$~', $chemin, $m)) {
            [$id, $lien] = [$m[1], "https://fb.watch/{$m[1]}/"];
        } elseif (preg_match('~^/reel/(\d{5,25})$~', $chemin, $m)) {
            [$id, $lien, $reel] = [$m[1], "https://www.facebook.com/reel/{$m[1]}", true];
        } elseif (preg_match('~/videos/(?:[\w.-]+/)?(\d{5,25})$~', $chemin, $m) || ($chemin === '/watch' && preg_match('~^\d{5,25}$~', (string) ($q['v'] ?? ''), $m))) {
            $id = $m[1] ?? $m[0];
            $lien = "https://www.facebook.com/watch/?v={$id}";
        } else {
            return null;
        }

        return self::resultat('facebook', $id, 'https://www.facebook.com/plugins/video.php?href='.rawurlencode($lien).'&show_text=false', $reel, $lien);
    }

    private static function youtube(string $hote, string $chemin, array $q): ?array
    {
        $short = false;
        if ($hote === 'youtu.be' && preg_match('~^/([\w-]{11})$~', $chemin, $m)) {
            $id = $m[1];
        } elseif (preg_match('~^/(shorts|embed|live)/([\w-]{11})$~', $chemin, $m)) {
            [$id, $short] = [$m[2], $m[1] === 'shorts'];
        } elseif ($chemin === '/watch' && preg_match('~^[\w-]{11}$~', (string) ($q['v'] ?? ''))) {
            $id = $q['v'];
        } else {
            return null;
        }

        return self::resultat('youtube', $id, "https://www.youtube-nocookie.com/embed/{$id}?rel=0&modestbranding=1&autoplay=1", $short, $short ? "https://www.youtube.com/shorts/{$id}" : "https://www.youtube.com/watch?v={$id}");
    }

    private static function resultat(string $reseau, string $id, string $embed, bool $vertical, string $lien): array
    {
        return compact('reseau', 'id', 'embed', 'vertical', 'lien');
    }
}
