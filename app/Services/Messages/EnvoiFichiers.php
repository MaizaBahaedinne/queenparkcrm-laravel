<?php

namespace App\Services\Messages;

use App\Exceptions\RegleMetier;
use App\Models\FichierMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Photos et vidéos envoyées par le client avec ses messages (ancien config/messages_fichiers.php + televerser.php).
 *
 *  - Le fichier est gardé TEL QUEL (mêmes octets = même qualité), envoyé en morceaux de 8 Mo :
 *    debut (nom, taille, durée) → morceau… (reprise possible après une coupure) → fin (vérification du vrai type).
 *  - Statuts : en_cours → pret (assemblé) → lie (rattaché à un message). Ce qui n'est pas lié après 1 jour est supprimé.
 *  - Vidéo : 3 minutes au plus (vérifié dans le navigateur, puis ici pour MP4 / MOV / 3GP / M4V).
 */
class EnvoiFichiers
{
    public const MAX_FICHIERS = 10;

    public const MAX_PHOTO = 50 * 1024 * 1024;

    public const MAX_VIDEO = 700 * 1024 * 1024;

    public const MAX_JOUR = 3 * 1024 * 1024 * 1024;

    public const MAX_DUREE = 180;

    public const MORCEAU = 8 * 1024 * 1024;

    public const EXTENSIONS = [
        'jpg' => 'photo', 'jpeg' => 'photo', 'png' => 'photo', 'webp' => 'photo', 'gif' => 'photo', 'heic' => 'photo', 'heif' => 'photo',
        'mp4' => 'video', 'mov' => 'video', 'm4v' => 'video', '3gp' => 'video', 'webm' => 'video',
    ];

    private function disque()
    {
        return Storage::disk('messages_clients');
    }

    /** Commence un envoi. Retour : [jeton, taille d'un morceau]. */
    public function debut(int $idReservation, string $nom, int $taille, ?float $duree): array
    {
        $this->nettoyer();
        $nom = trim(str_replace(["\0", '/', '\\'], '', $nom));
        $ext = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
        $type = self::EXTENSIONS[$ext] ?? null;
        if ($nom === '' || ! $type) {
            throw new RegleMetier("« $nom » : format non accepté. Photos : JPG, PNG, HEIC, WEBP. Vidéos : MP4, MOV, 3GP, WEBM.");
        }
        $max = $type === 'photo' ? self::MAX_PHOTO : self::MAX_VIDEO;
        if ($taille <= 0 || $taille > $max) {
            throw new RegleMetier("« $nom » est trop lourd (max ".self::taille($max).').');
        }
        if ($type === 'video' && $duree !== null && $duree > self::MAX_DUREE + 1) {
            throw new RegleMetier("« $nom » dure ".self::duree($duree).' : 3 minutes maximum.');
        }
        $aujourdhui = (int) DB::table('clients_messages_fichiers')->where('id_reservation', $idReservation)->where('date_creation', '>', now()->subDay())->sum('taille');
        if ($aujourdhui + $taille > self::MAX_JOUR) {
            throw new RegleMetier("Limite d'envoi du jour atteinte (".self::taille(self::MAX_JOUR).'). Réessayez demain ou appelez-nous.');
        }
        $jeton = bin2hex(random_bytes(16));
        $fichier = "$jeton.$ext.part";
        $this->disque()->put($fichier, '');
        FichierMessage::create(['id_reservation' => $idReservation, 'jeton' => $jeton, 'nom_original' => mb_substr($nom, 0, 255), 'fichier' => $fichier,
            'type' => $type, 'taille' => $taille, 'duree' => $duree, 'statut' => 'en_cours', 'date_creation' => now()]);

        return [$jeton, self::MORCEAU];
    }

    /** Ajoute un morceau. Retour : octets reçus (si le morceau était déjà là, le navigateur reprend au bon endroit). */
    public function morceau(int $idReservation, string $jeton, int $debut, UploadedFile $morceau): int
    {
        $f = $this->ligne($idReservation, $jeton);
        if ($f->statut !== 'en_cours') {
            throw new RegleMetier('Envoi déjà terminé.');
        }
        $chemin = $this->disque()->path(basename($f->fichier));
        clearstatcache(true, $chemin);
        $deja = (int) @filesize($chemin);
        if ($debut !== $deja) {
            return $deja;
        }
        $n = (int) $morceau->getSize();
        if ($n <= 0 || $n > self::MORCEAU || $deja + $n > $f->taille) {
            throw new RegleMetier('Morceau invalide.');
        }
        $out = fopen($chemin, 'ab');
        $in = fopen($morceau->getRealPath(), 'rb');
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
        clearstatcache(true, $chemin);
        $recu = (int) filesize($chemin);
        $f->forceFill(['recu' => $recu])->save();

        return $recu;
    }

    /** Termine l'envoi : taille complète, vrai type de fichier, durée réelle de la vidéo, petite image pour les photos. */
    public function fin(int $idReservation, string $jeton): FichierMessage
    {
        $f = $this->ligne($idReservation, $jeton);
        if ($f->statut !== 'en_cours') {
            return $f;
        }
        $part = $this->disque()->path(basename($f->fichier));
        clearstatcache(true, $part);
        $refus = function (string $msg) use ($f, $part) {
            @unlink($part);
            $f->delete();

            throw new RegleMetier($msg);
        };
        if ((int) @filesize($part) !== (int) $f->taille) {
            $refus("« {$f->nom_original} » : envoi incomplet, recommencez.");
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($part);
        $ext = strtolower(pathinfo($f->nom_original, PATHINFO_EXTENSION));
        $bonType = $f->type === 'photo'
            ? (str_starts_with($mime, 'image/') || (in_array($ext, ['heic', 'heif'], true) && in_array($mime, ['application/octet-stream', 'image/heic', 'image/heif'], true)))
            : (str_starts_with($mime, 'video/') || ($ext === '3gp' && $mime === 'application/octet-stream'));
        if (! $bonType || str_contains($mime, 'svg')) {
            $refus("« {$f->nom_original} » n'est pas une vraie ".($f->type === 'photo' ? 'photo' : 'vidéo').'.');
        }
        if (in_array($ext, ['heic', 'heif'], true) && $mime === 'application/octet-stream') {
            $mime = 'image/heic';
        }
        $duree = $f->duree;
        if ($f->type === 'video' && in_array($ext, ['mp4', 'mov', 'm4v', '3gp'], true) && ($d = self::dureeMp4($part)) !== null) {
            $duree = $d;
        }
        if ($f->type === 'video' && $duree !== null && $duree > self::MAX_DUREE + 1) {
            $refus("« {$f->nom_original} » dure ".self::duree($duree).' : 3 minutes maximum.');
        }
        $final = substr(basename($f->fichier), 0, -5); // sans « .part »
        rename($part, $this->disque()->path($final));
        $apercu = $f->type === 'photo' ? $this->apercu($this->disque()->path($final), $mime) : null;
        $f->forceFill(['fichier' => $final, 'apercu' => $apercu, 'mime' => $mime, 'duree' => $duree, 'recu' => $f->taille, 'statut' => 'pret'])->save();

        return $f;
    }

    /**
     * Rattache à un message les fichiers prêts de CE contrat (jamais ceux d'un autre).
     *
     * @param  list<string>  $jetons
     * @return list<int> ids rattachables
     */
    public function prets(int $idReservation, array $jetons): array
    {
        $jetons = array_slice(array_values(array_unique(array_filter($jetons, fn ($j) => is_string($j) && preg_match('/^[a-f0-9]{32}$/', $j)))), 0, self::MAX_FICHIERS);

        return $jetons ? FichierMessage::where('id_reservation', $idReservation)->where('statut', 'pret')->whereNull('id_message')->whereIn('jeton', $jetons)->pluck('id')->all() : [];
    }

    private function ligne(int $idReservation, string $jeton): FichierMessage
    {
        return FichierMessage::where('jeton', $jeton)->where('id_reservation', $idReservation)->first()
            ?? throw new RegleMetier('Envoi introuvable.');
    }

    /** Envois abandonnés depuis plus d'un jour : fichiers et lignes supprimés. */
    public function nettoyer(): void
    {
        FichierMessage::where('statut', '<>', 'lie')->where('date_creation', '<', now()->subDay())->get()->each(function (FichierMessage $f) {
            foreach ([$f->fichier, $f->apercu] as $n) {
                if ($n) {
                    $this->disque()->delete(basename($n));
                }
            }
            $f->delete();
        });
    }

    /** Petite image JPEG (480 px de large), tournée selon la photo du téléphone. */
    private function apercu(string $chemin, string $mime): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }
        $im = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($chemin),
            'image/png' => @imagecreatefrompng($chemin),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($chemin) : false,
            'image/gif' => @imagecreatefromgif($chemin),
            default => false,
        };
        if (! $im) {
            return null;
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($chemin)['Orientation'] ?? 1);
            $im = match ($o) {
                3 => imagerotate($im, 180, 0), 6 => imagerotate($im, -90, 0), 8 => imagerotate($im, 90, 0), default => $im
            };
        }
        $w = imagesx($im);
        $h = imagesy($im);
        $W = min(480, $w);
        $H = (int) round($h * $W / max(1, $w));
        $out = imagecreatetruecolor($W, $H);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $im, 0, 0, 0, 0, $W, $H, $w, $h);
        $nom = 'apercu_'.bin2hex(random_bytes(12)).'.jpg';
        imagejpeg($out, $this->disque()->path($nom), 82);

        return $nom;
    }

    /** Durée d'une vidéo MP4 / MOV / 3GP / M4V (boîte moov/mvhd), sans lire tout le fichier ; null si illisible. */
    public static function dureeMp4(string $chemin): ?float
    {
        $f = @fopen($chemin, 'rb');
        if (! $f) {
            return null;
        }
        $lire = function (int $debut, int $fin) use ($f, &$lire): ?float {
            $pos = $debut;
            while ($pos + 8 <= $fin) {
                fseek($f, $pos);
                $h = fread($f, 8);
                if (strlen($h) < 8) {
                    return null;
                }
                ['size' => $size, 'type' => $type] = unpack('Nsize/a4type', $h);
                $entete = 8;
                if ($size === 1) {
                    $size = unpack('J', fread($f, 8))[1];
                    $entete = 16;
                } elseif ($size === 0) {
                    $size = $fin - $pos;
                }
                if ($size < $entete) {
                    return null;
                }
                if ($type === 'moov') {
                    return $lire($pos + $entete, min($fin, $pos + $size));
                }
                if ($type === 'mvhd') {
                    $v = ord(fread($f, 1));
                    fread($f, 3);
                    if ($v === 1) {
                        fread($f, 16);
                        $echelle = unpack('N', fread($f, 4))[1];
                        $duree = unpack('J', fread($f, 8))[1];
                    } else {
                        fread($f, 8);
                        $echelle = unpack('N', fread($f, 4))[1];
                        $duree = unpack('N', fread($f, 4))[1];
                    }

                    return $echelle > 0 ? $duree / $echelle : null;
                }
                $pos += $size;
            }

            return null;
        };
        $d = $lire(0, (int) filesize($chemin));
        fclose($f);

        return $d;
    }

    public static function taille(float|int $o): string
    {
        return match (true) {
            $o >= 1073741824 => number_format($o / 1073741824, 2, ',', ' ').' Go',
            $o >= 1048576 => number_format($o / 1048576, 1, ',', ' ').' Mo',
            default => number_format($o / 1024, 0, ',', ' ').' Ko',
        };
    }

    public static function duree(float $s): string
    {
        $s = (int) round($s);

        return sprintf('%d:%02d', intdiv($s, 60), $s % 60);
    }
}
