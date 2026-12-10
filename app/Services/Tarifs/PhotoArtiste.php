<?php

namespace App\Services\Tarifs;

use App\Exceptions\RegleMetier;
use App\Models\Artiste;
use App\Models\Chanteur;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Photos des artistes (prestation) et des chanteurs (troupe), comme l'ancienne application :
 *  - un carré de 240×240 px (JPEG léger) pour l'affichage, nommé « artiste_3_ab12cd34ef.jpg » ;
 *  - l'original réduit à 1200 px (« …_o.jpg ») pour pouvoir recadrer plus tard sans perte.
 * Le nom change à chaque photo, le navigateur peut donc la garder en cache.
 * Le cadre vient de l'outil de recadrage : « x,y,côté » en fractions de la largeur / hauteur de la photo.
 */
class PhotoArtiste
{
    public const TAILLE = 240;

    private const ORIGINAL_MAX = 1200;

    public static function chemin(string $fichier): string
    {
        return Storage::disk('artistes')->path($fichier);
    }

    public static function estValide(?string $fichier): bool
    {
        return (bool) preg_match('/^[a-z]+_\d+_[a-f0-9]+\.jpg$/', basename((string) $fichier));
    }

    /**
     * Photo d'un chanteur ou d'un artiste à partir du nom écrit dans le contrat (comme l'ancienne application :
     * comparaison sans majuscules ni espaces en trop). null si pas de photo. Une seule lecture par requête.
     */
    public static function parNom(string $type, ?string $nom): ?string
    {
        $photos = once(function () {
            $liste = ['chanteur' => [], 'artiste' => []];
            foreach (['chanteur' => Chanteur::class, 'artiste' => Artiste::class] as $t => $modele) {
                foreach ($modele::whereNotNull('photo')->where('photo', '<>', '')->get([$modele::COLONNE_NOM, 'photo']) as $x) {
                    if ($url = self::url($x->photo)) {
                        $liste[$t][self::cle($x->{$modele::COLONNE_NOM})] = $url;
                    }
                }
            }

            return $liste;
        });

        return $photos[$type][self::cle($nom)] ?? null;
    }

    private static function cle(?string $nom): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', html_entity_decode((string) $nom, ENT_QUOTES, 'UTF-8'))));
    }

    public static function url(?string $fichier): ?string
    {
        return self::estValide($fichier) ? asset('uploads/artistes/'.basename($fichier)) : null;
    }

    /** L'original gardé pour le recadrage (les anciennes photos n'en ont pas : le carré lui-même). */
    public static function original(?string $fichier): ?string
    {
        if (! self::estValide($fichier)) {
            return null;
        }
        $o = substr(basename($fichier), 0, -4).'_o.jpg';

        return Storage::disk('artistes')->exists($o) ? $o : basename($fichier);
    }

    public static function urlOriginal(?string $fichier): ?string
    {
        $o = self::original($fichier);

        return $o ? asset('uploads/artistes/'.$o) : null;
    }

    /**
     * Enregistre la photo envoyée et retourne le nom du fichier.
     *
     * @throws RegleMetier si ce n'est pas une photo lisible
     */
    public function enregistrer(UploadedFile $f, string $prefixe, int $id, ?string $cadre = null): string
    {
        $chemin = $f->getRealPath();
        $info = $chemin ? @getimagesize($chemin) : false;
        $lecteurs = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp', IMAGETYPE_GIF => 'imagecreatefromgif'];
        if (! $info || ! isset($lecteurs[$info[2]])) {
            throw new RegleMetier("Ce fichier n'est pas une photo (JPG, PNG, WEBP).", 'photo');
        }
        if ($info[0] * $info[1] > 50_000_000) {
            throw new RegleMetier('Photo trop grande.', 'photo');
        }
        $src = @$lecteurs[$info[2]]($chemin);
        if (! $src) {
            throw new RegleMetier('Photo illisible.', 'photo');
        }

        // Photo de téléphone tournée (EXIF) : remise droite, comme le navigateur l'affiche dans l'outil de recadrage.
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $rotation = [3 => 180, 6 => -90, 8 => 90][(int) (@exif_read_data($chemin)['Orientation'] ?? 1)] ?? 0;
            if ($rotation && ($tournee = imagerotate($src, $rotation, 0))) {
                $src = $tournee;
            }
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $nom = $this->ecrireCarre($src, $this->cadre($cadre, $w, $h) ?? $this->cadreParDefaut($w, $h), $prefixe, $id);

        // Original réduit, fond blanc pour les PNG transparents.
        $k = min(1, self::ORIGINAL_MAX / max($w, $h));
        $ow = max(1, (int) round($w * $k));
        $oh = max(1, (int) round($h * $k));
        $o = imagecreatetruecolor($ow, $oh);
        imagefill($o, 0, 0, imagecolorallocate($o, 255, 255, 255));
        imagecopyresampled($o, $src, 0, 0, 0, 0, $ow, $oh, $w, $h);
        imagejpeg($o, self::chemin(substr($nom, 0, -4).'_o.jpg'), 85);

        return $nom;
    }

    /** Recadre une photo déjà enregistrée à partir de son original. Retourne le nouveau nom (l'ancien carré est supprimé), ou null. */
    public function recadrer(string $actuel, string $prefixe, int $id, ?string $cadre): ?string
    {
        $original = self::original($actuel);
        $src = $original ? @imagecreatefromjpeg(self::chemin($original)) : false;
        if (! $src) {
            return null;
        }
        $carre = $this->cadre($cadre, imagesx($src), imagesy($src));
        if (! $carre) {
            return null;
        }
        $nom = $this->ecrireCarre($src, $carre, $prefixe, $id);

        // L'original suit le nouveau nom (photo sans original : l'ancien carré devient l'original).
        @rename(self::chemin($original), self::chemin(substr($nom, 0, -4).'_o.jpg'));
        if ($original !== basename($actuel)) {
            @unlink(self::chemin(basename($actuel)));
        }

        return $nom;
    }

    public function supprimer(?string $fichier): void
    {
        if (! self::estValide($fichier)) {
            return;
        }
        Storage::disk('artistes')->delete([basename($fichier), substr(basename($fichier), 0, -4).'_o.jpg']);
    }

    /** « x,y,côté » (fractions) → [x, y, côté] en pixels, ou null si le texte n'est pas un cadre. */
    private function cadre(?string $cadre, int $w, int $h): ?array
    {
        if (! preg_match('/^(0|1|0?\.\d+),(0|1|0?\.\d+),(0|1|0?\.\d+)$/', trim((string) $cadre), $m)) {
            return null;
        }
        $cote = max(16, min((int) round((float) $m[3] * $w), $w, $h));
        $x = (int) round(min(max(0, (float) $m[1] * $w), $w - $cote));
        $y = (int) round(min(max(0, (float) $m[2] * $h), $h - $cote));

        return [$x, $y, $cote];
    }

    /** Carré centré, un peu vers le haut (le visage). */
    private function cadreParDefaut(int $w, int $h): array
    {
        $cote = min($w, $h);

        return [(int) (($w - $cote) / 2), $h > $w ? (int) (($h - $cote) / 4) : 0, $cote];
    }

    private function ecrireCarre(GdImage $src, array $carre, string $prefixe, int $id): string
    {
        [$x, $y, $cote] = $carre;
        $t = self::TAILLE;
        $dst = imagecreatetruecolor($t, $t);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, $x, $y, $t, $t, $cote, $cote);

        $dossier = Storage::disk('artistes')->path('');
        if (! is_dir($dossier)) {
            @mkdir($dossier, 0775, true);
        }
        $nom = $prefixe.'_'.$id.'_'.bin2hex(random_bytes(5)).'.jpg';
        if (! imagejpeg($dst, self::chemin($nom), 84)) {
            throw new RegleMetier('Photo non enregistrée.', 'photo');
        }

        return $nom;
    }
}
