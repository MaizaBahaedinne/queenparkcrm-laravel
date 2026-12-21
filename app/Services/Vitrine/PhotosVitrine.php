<?php

namespace App\Services\Vitrine;

use App\Exceptions\RegleMetier;
use App\Models\VitrinePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * 🌐 Photos du site vitrine : chaque photo envoyée est remise droite (EXIF), réduite à 1920 px
 * et enregistrée en WebP (environ 30 % plus léger qu'un JPEG, pour la vitesse du site sur mobile), ou en JPEG si le serveur
 * ne sait pas écrire le WebP (« salle_3_ab12cd34ef.webp », « galerie_0_… »). Le nom change à chaque envoi.
 */
class PhotosVitrine
{
    public const LARGEUR_MAX = 1920;

    public const MAX_PAR_ALBUM = 40;

    /** Ajoute une photo à une salle (id) ou à la galerie (null). */
    public function ajouter(UploadedFile $f, ?int $idSalle): VitrinePhoto
    {
        if (VitrinePhoto::where('id_salle', $idSalle)->count() >= self::MAX_PAR_ALBUM) {
            throw new RegleMetier('Pas plus de '.self::MAX_PAR_ALBUM.' photos par album.', 'photos');
        }
        $nom = $this->ecrire($f, $idSalle ? 'salle_'.$idSalle : 'galerie_0');

        return VitrinePhoto::create([
            'id_salle' => $idSalle,
            'fichier' => $nom,
            'ordre' => (int) VitrinePhoto::where('id_salle', $idSalle)->max('ordre') + 1,
        ]);
    }

    public function supprimer(VitrinePhoto $photo): void
    {
        $this->effacerFichier($photo->fichier);
        $photo->delete();
    }

    /** Monte (-1) ou descend (+1) une photo dans son album. */
    public function deplacer(VitrinePhoto $photo, int $sens): void
    {
        $album = VitrinePhoto::where('id_salle', $photo->id_salle)->orderBy('ordre')->orderBy('id')->get()->values();
        $i = $album->search(fn ($p) => $p->id === $photo->id);
        $j = $i + ($sens < 0 ? -1 : 1);
        if ($i === false || ! isset($album[$j])) {
            return;
        }
        [$album[$i], $album[$j]] = [$album[$j], $album[$i]];
        DB::transaction(fn () => $album->each(fn (VitrinePhoto $p, int $k) => $p->ordre !== $k + 1 ? $p->update(['ordre' => $k + 1]) : null));
    }

    /**
     * Enregistre une photo seule (fond d'un en-tête de page…) et renvoie son nom de fichier.
     *
     * @throws RegleMetier si ce n'est pas une photo lisible
     */
    public function ecrire(UploadedFile $f, string $prefixe): string
    {
        $chemin = $f->getRealPath();
        $info = $chemin ? @getimagesize($chemin) : false;
        $lecteurs = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
        if (! $info || ! isset($lecteurs[$info[2]])) {
            throw new RegleMetier("« {$f->getClientOriginalName()} » n'est pas une photo (JPG, PNG, WEBP).", 'photos');
        }
        if ($info[0] * $info[1] > 50_000_000) {
            throw new RegleMetier('Photo trop grande.', 'photos');
        }
        $src = @$lecteurs[$info[2]]($chemin);
        if (! $src) {
            throw new RegleMetier('Photo illisible.', 'photos');
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $rotation = [3 => 180, 6 => -90, 8 => 90][(int) (@exif_read_data($chemin)['Orientation'] ?? 1)] ?? 0;
            if ($rotation && ($tournee = imagerotate($src, $rotation, 0))) {
                $src = $tournee;
            }
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $k = min(1, self::LARGEUR_MAX / max($w, $h));
        $dw = max(1, (int) round($w * $k));
        $dh = max(1, (int) round($h * $k));
        $dst = imagecreatetruecolor($dw, $dh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dw, $dh, $w, $h);
        imageinterlace($dst, true);

        $dossier = Storage::disk('vitrine')->path('');
        if (! is_dir($dossier)) {
            @mkdir($dossier, 0755, true);
        }
        @chmod($dossier, 0755); // lisible par le serveur web, même si le dossier a été créé en 700
        $webp = function_exists('imagewebp');
        $nom = $prefixe.'_'.bin2hex(random_bytes(5)).($webp ? '.webp' : '.jpg');
        $chemin = Storage::disk('vitrine')->path($nom);
        if (! ($webp ? imagewebp($dst, $chemin, 80) : imagejpeg($dst, $chemin, 82))) {
            throw new RegleMetier('Photo non enregistrée.', 'photos');
        }
        @chmod($chemin, 0644);

        return $nom;
    }

    /** Efface un fichier du dossier des photos du site (sans effet s'il n'existe plus), et sa copie de partage. */
    public function effacerFichier(?string $nom): void
    {
        if ($nom) {
            Storage::disk('vitrine')->delete([basename($nom), self::nomPartage($nom)]);
        }
    }

    public const PARTAGE_LARGEUR = 1200;

    public const PARTAGE_HAUTEUR = 630;

    /**
     * 🔗 Image d'aperçu pour Facebook, WhatsApp, X… : ces services lisent mal le WebP.
     * Pour une photo du site (uploads/vitrine), renvoie une copie JPEG 1200×630 (recadrée au centre),
     * créée au premier appel puis réutilisée. Toute autre adresse est renvoyée telle quelle.
     */
    public static function urlPartage(string $url): string
    {
        $base = asset(VitrinePhoto::DOSSIER).'/';
        if (! str_starts_with($url, $base) || str_ends_with(strtolower($url), '.jpg')) {
            return $url;
        }
        $nom = basename(parse_url($url, PHP_URL_PATH) ?? '');
        $disque = Storage::disk('vitrine');
        $copie = self::nomPartage($nom);
        if ($nom === '' || (! $disque->exists($copie) && ! self::creerPartage($disque->path($nom), $disque->path($copie)))) {
            return $url;
        }

        return $base.$copie;
    }

    private static function nomPartage(string $nom): string
    {
        return 'partage_'.pathinfo(basename($nom), PATHINFO_FILENAME).'.jpg';
    }

    private static function creerPartage(string $source, string $cible): bool
    {
        $info = is_file($source) ? @getimagesize($source) : false;
        $lecteurs = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
        if (! $info || ! isset($lecteurs[$info[2]]) || ! function_exists($lecteurs[$info[2]]) || ! ($src = @$lecteurs[$info[2]]($source))) {
            return false;
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        // Recadrage au centre au format 1200×630 (1,91:1), sans déformer
        $ratio = self::PARTAGE_LARGEUR / self::PARTAGE_HAUTEUR;
        [$cw, $ch] = $w / $h > $ratio ? [(int) round($h * $ratio), $h] : [$w, (int) round($w / $ratio)];
        $dst = imagecreatetruecolor(self::PARTAGE_LARGEUR, self::PARTAGE_HAUTEUR);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $cw, 2), intdiv($h - $ch, 2), self::PARTAGE_LARGEUR, self::PARTAGE_HAUTEUR, $cw, $ch);
        if (! @imagejpeg($dst, $cible, 85)) {
            return false;
        }
        @chmod($cible, 0644);

        return true;
    }
}
