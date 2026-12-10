<?php

namespace App\Services\Vitrine;

use App\Exceptions\RegleMetier;
use App\Models\VitrineMedia;
use App\Support\VideoSociale;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 🌐 Photos et vidéos des pages du site : un artiste (« artiste-12 »), le photographe, la limousine.
 * Photos réduites comme celles des salles ; vidéos : lien d'une publication Instagram, TikTok, Facebook ou YouTube.
 */
class MediasVitrine
{
    public const PAGES = ['photographe', 'limousine'];

    public const MAX = 40;

    public function __construct(private PhotosVitrine $photos) {}

    public static function cibleValide(string $cible): bool
    {
        return in_array($cible, self::PAGES, true) || preg_match('/^artiste-\d+$/', $cible) === 1;
    }

    public function liste(string $cible): Collection
    {
        return VitrineMedia::where('cible', $cible)->orderBy('ordre')->orderBy('id')->get();
    }

    public function ajouterPhoto(UploadedFile $f, string $cible): VitrineMedia
    {
        $this->verifier($cible);

        return VitrineMedia::create(['cible' => $cible, 'type' => 'photo', 'fichier' => $this->photos->ecrire($f, str_replace('-', '_', $cible)), 'ordre' => $this->suivant($cible)]);
    }

    public function ajouterVideo(string $url, string $cible): VitrineMedia
    {
        $this->verifier($cible);
        $v = VideoSociale::analyser($url)
            ?? throw new RegleMetier('Lien non reconnu : copiez le lien complet de la vidéo Instagram, TikTok, Facebook ou YouTube (bouton « Partager » → « Copier le lien »).', 'video');
        if (VitrineMedia::where('cible', $cible)->where('reseau', $v['reseau'])->where('url', $v['lien'])->exists()) {
            throw new RegleMetier('Cette vidéo est déjà sur la page.', 'video');
        }

        return VitrineMedia::create(['cible' => $cible, 'type' => 'video', 'url' => $v['lien'], 'reseau' => $v['reseau'], 'ordre' => $this->suivant($cible)]);
    }

    public function supprimer(VitrineMedia $m): void
    {
        $this->photos->effacerFichier($m->fichier);
        $m->delete();
    }

    /** Monte (-1) ou descend (+1) un média sur sa page. */
    public function deplacer(VitrineMedia $m, int $sens): void
    {
        $liste = $this->liste($m->cible)->values();
        $i = $liste->search(fn ($x) => $x->id === $m->id);
        $j = $i + ($sens < 0 ? -1 : 1);
        if ($i === false || ! isset($liste[$j])) {
            return;
        }
        [$liste[$i], $liste[$j]] = [$liste[$j], $liste[$i]];
        DB::transaction(fn () => $liste->each(fn (VitrineMedia $x, int $k) => $x->ordre !== $k + 1 ? $x->update(['ordre' => $k + 1]) : null));
    }

    /** Supprime toutes les photos et vidéos d'une page (artiste supprimé). */
    public function viderPage(string $cible): void
    {
        $this->liste($cible)->each(fn (VitrineMedia $m) => $this->supprimer($m));
    }

    private function verifier(string $cible): void
    {
        if (! self::cibleValide($cible)) {
            throw new RegleMetier('Page inconnue.', 'video');
        }
        if (VitrineMedia::where('cible', $cible)->count() >= self::MAX) {
            throw new RegleMetier('Pas plus de '.self::MAX.' photos et vidéos par page.', 'video');
        }
    }

    private function suivant(string $cible): int
    {
        return (int) VitrineMedia::where('cible', $cible)->max('ordre') + 1;
    }
}
