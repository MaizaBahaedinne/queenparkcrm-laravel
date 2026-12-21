<?php

namespace App\Services\Vitrine;

use App\Models\Salle;
use App\Models\VitrineArticle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Importe les articles préparés dans database/data/blog : un fichier .md par article, en trois langues,
 * et sa couverture dans images/{slug}.jpg. Un article déjà présent n'est pas touché (l'équipe a pu le modifier),
 * sauf avec $forcer.
 *
 * Format d'un fichier :
 *   ---
 *   slug: retroplanning-mariage
 *   date: 2027-01-03
 *   type: guide | mariage_reel | actualite
 *   salle: Soltana            (facultatif)
 *   publie: oui | non         (non = brouillon, à compléter)
 *   ---
 *   === fr
 *   titre: …
 *   resume: …
 *
 *   texte en Markdown…
 *   === ar
 *   …
 */
class ImportBlog
{
    public function __construct(private PhotosVitrine $photos) {}

    public static function dossier(): string
    {
        return database_path('data/blog');
    }

    /** @return array{crees: int, mis_a_jour: int, ignores: int, images: int} */
    public function importer(bool $forcer = false): array
    {
        $bilan = ['crees' => 0, 'mis_a_jour' => 0, 'ignores' => 0, 'images' => 0];
        foreach (glob(self::dossier().'/*.md') ?: [] as $fichier) {
            $a = self::lire($fichier);
            $article = VitrineArticle::where('slug', $a['slug'])->first();
            if ($article && ! $forcer) {
                $bilan['ignores']++;

                continue;
            }
            $champs = [
                'type' => $a['type'],
                'publie' => $a['publie'],
                'publie_le' => Carbon::parse($a['date'].' 09:00', 'Africa/Tunis'),
                'id_salle' => $a['salle'] ? Salle::where('nom', $a['salle'])->orderBy('id')->value('id') : null,
                'auteur' => 'Équipe Queen Park',
            ];
            foreach (['fr', 'ar', 'en'] as $l) {
                $champs['titre_'.$l] = $a[$l]['titre'] ?? null;
                $champs['resume_'.$l] = $a[$l]['resume'] ?? null;
                $champs['contenu_'.$l] = $a[$l]['contenu'] ?? null;
            }
            $article ? $article->update($champs) : $article = VitrineArticle::create(['slug' => $a['slug']] + $champs);
            $bilan[$article->wasRecentlyCreated ? 'crees' : 'mis_a_jour']++;

            $image = self::dossier().'/images/'.$a['slug'].'.jpg';
            if (! $article->image && is_file($image)) {
                $article->update(['image' => $this->photos->ecrire(new UploadedFile($image, basename($image), 'image/jpeg', null, true), 'blog_'.$article->id)]);
                $bilan['images']++;
            }
        }

        return $bilan;
    }

    /** @return array<string, mixed> */
    public static function lire(string $fichier): array
    {
        $texte = str_replace("\r\n", "\n", (string) file_get_contents($fichier));
        if (! preg_match('/\A---\n(.*?)\n---\n(.*)\z/s', $texte, $m)) {
            throw new RuntimeException(basename($fichier).' : en-tête --- manquant.');
        }
        $tete = [];
        foreach (explode("\n", $m[1]) as $ligne) {
            if (str_contains($ligne, ':')) {
                [$cle, $valeur] = array_map('trim', explode(':', $ligne, 2));
                $tete[$cle] = $valeur;
            }
        }
        $a = [
            'slug' => $tete['slug'] ?? '',
            'date' => $tete['date'] ?? '',
            'type' => $tete['type'] ?? 'guide',
            'salle' => ($tete['salle'] ?? '') ?: null,
            'publie' => ($tete['publie'] ?? 'oui') === 'oui',
        ];
        if (! preg_match('/^[a-z0-9-]+$/', $a['slug']) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $a['date']) || ! isset(VitrineArticle::TYPES[$a['type']])) {
            throw new RuntimeException(basename($fichier).' : slug, date ou type invalide.');
        }
        foreach (preg_split('/^=== (fr|ar|en)\s*$/m', $m[2], -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $i => $morceau) {
            if (in_array($morceau, ['fr', 'ar', 'en'], true)) {
                $langue = $morceau;

                continue;
            }
            if (! isset($langue)) {
                continue;
            }
            $lignes = explode("\n", trim($morceau));
            $titre = preg_replace('/^titre:\s*/u', '', array_shift($lignes) ?? '');
            $resume = preg_replace('/^resume:\s*/u', '', array_shift($lignes) ?? '');
            $a[$langue] = ['titre' => trim($titre), 'resume' => trim($resume), 'contenu' => trim(implode("\n", $lignes))];
            unset($langue);
        }
        if (empty($a['fr']['titre']) || empty($a['fr']['contenu'])) {
            throw new RuntimeException(basename($fichier).' : le français est obligatoire.');
        }

        return $a;
    }
}
