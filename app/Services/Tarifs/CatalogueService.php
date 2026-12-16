<?php

namespace App\Services\Tarifs;

use App\Exceptions\RegleMetier;
use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\Model;
use App\Models\PackPhoto;
use App\Models\Reservation;
use App\Models\TarifMusiciens;
use App\Support\Telephone;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Tarifs & artistes (ancien artistes.php) : artistes, packs photo, chanteurs de la troupe, tarifs par nombre de musiciens.
 * Les réservations gardent le nom choisi (dans options_choisies) : renommer un élément le renomme aussi dans
 * les réservations ; le supprimer ne touche pas aux réservations, qui gardent le nom.
 */
class CatalogueService
{
    /**
     * type => modèle, type de réservation, clé dans options_choisies, préfixe des photos (null = pas de photo).
     *
     * @var array<string, array{modele: class-string<Model>, service: string, cle: string, photo: ?string}>
     */
    public const CATALOGUES = [
        'artiste' => ['modele' => Artiste::class, 'service' => 'prestation', 'cle' => 'artiste', 'photo' => 'artiste'],
        'pack' => ['modele' => PackPhoto::class, 'service' => 'photographe', 'cle' => 'pack', 'photo' => null],
        'chanteur' => ['modele' => Chanteur::class, 'service' => 'troupe', 'cle' => 'chanteurs', 'photo' => 'chanteur'],
    ];

    public function __construct(private readonly PhotoArtiste $photos) {}

    /** @return class-string<Model> */
    public static function modele(string $type): string
    {
        return self::CATALOGUES[$type]['modele'] ?? throw new RegleMetier('Liste inconnue.');
    }

    /**
     * @param  array{nom: string, prix: float|string, couleur: string, telephone: ?string}  $d
     * @return array{0: Model, 1: int} l'élément, et le nombre de réservations où le nom a été changé
     */
    public function enregistrer(string $type, ?int $id, array $d, ?UploadedFile $photo = null, ?string $cadre = null, bool $enleverPhoto = false): array
    {
        $modele = self::modele($type);
        $conf = self::CATALOGUES[$type];
        $nom = trim(preg_replace('/\s+/u', ' ', $d['nom']));
        $colonne = $modele::COLONNE_NOM;

        $doublon = $modele::query()->whereRaw("LOWER(TRIM(`$colonne`)) = ?", [mb_strtolower($nom)])->when($id, fn ($q) => $q->whereKeyNot($id))->exists();
        if ($doublon) {
            throw new RegleMetier("« $nom » existe déjà dans cette liste.", 'nom');
        }

        $valeurs = [
            $colonne => $nom,
            'prix' => round((float) $d['prix'], 3),
            'couleur' => $d['couleur'],
            // Numéro au format WhatsApp s'il est valide, sinon tel quel (affiché en rouge).
            'telephone' => ($t = trim((string) $d['telephone'])) === '' ? null : (Telephone::whatsappAncien($t) ?? $t),
        ];
        if ($type === 'artiste' && array_key_exists('type', $d)) {
            $valeurs['type'] = ($d['type'] ?? '') !== '' ? $d['type'] : null;
        }

        [$element, $renommes] = DB::transaction(function () use ($modele, $id, $valeurs, $conf, $colonne, $nom) {
            if (! $id) {
                return [$modele::create($valeurs + ['ordre' => (int) $modele::max('ordre') + 10]), 0];
            }
            $element = $modele::query()->lockForUpdate()->findOrFail($id);
            $ancien = (string) $element->{$colonne};
            $element->update($valeurs);

            return [$element, $this->renommerDansReservations($conf, $ancien, $nom)];
        });

        if ($conf['photo'] && ($photo || $enleverPhoto)) {
            $ancienne = $element->photo;
            $element->update(['photo' => $photo ? $this->photos->enregistrer($photo, $conf['photo'], $element->id, $cadre) : null]);
            $this->photos->supprimer($ancienne);
        }

        return [$element, $renommes];
    }

    public function recadrer(string $type, int $id, string $cadre): Model
    {
        $conf = self::CATALOGUES[$type] ?? null;
        $element = self::modele($type)::findOrFail($id);
        $nouveau = $conf['photo'] && $element->photo ? $this->photos->recadrer($element->photo, $conf['photo'], $id, $cadre) : null;
        if (! $nouveau) {
            throw new RegleMetier('Photo non recadrée.');
        }
        $element->update(['photo' => $nouveau]);

        return $element;
    }

    public function supprimer(string $type, int $id): void
    {
        $element = self::modele($type)::findOrFail($id);
        if (self::CATALOGUES[$type]['photo']) {
            $this->photos->supprimer($element->photo);
        }
        $element->delete();
    }

    /** Un seul tarif par nombre de musiciens. */
    public function enregistrerTarif(?int $id, int $nombre, float $prix): TarifMusiciens
    {
        if (TarifMusiciens::where('nombre', $nombre)->when($id, fn ($q) => $q->whereKeyNot($id))->exists()) {
            throw new RegleMetier("Un tarif pour $nombre musiciens existe déjà : modifiez-le.", 'nombre');
        }
        $valeurs = ['nombre' => $nombre, 'prix' => round($prix, 3)];
        if (! $id) {
            return TarifMusiciens::create($valeurs);
        }
        $tarif = TarifMusiciens::findOrFail($id);
        $tarif->update($valeurs);

        return $tarif;
    }

    /**
     * Le nom est écrit dans les réservations (options_choisies) : on le change aussi là, pour que les
     * anciennes réservations restent liées à l'élément (couleur, photo, cases cochées…).
     */
    private function renommerDansReservations(array $conf, string $ancien, string $nouveau): int
    {
        $pareil = fn ($a, $b) => mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b));
        if ($pareil($ancien, $nouveau)) { // même nom (aux majuscules près) : les réservations le retrouvent déjà
            return 0;
        }
        $cle = $conf['cle'];
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($ancien)).'%';
        $n = 0;

        Reservation::query()->where('type_service', $conf['service'])->where('options_choisies', 'like', $like)
            ->select(['id', 'options_choisies'])->lockForUpdate()->get()
            ->each(function (Reservation $r) use ($cle, $ancien, $nouveau, $pareil, &$n) {
                $o = json_decode((string) $r->options_choisies, true);
                if (! is_array($o) || ! isset($o[$cle])) {
                    return;
                }
                $avant = $o[$cle];
                $o[$cle] = is_array($avant)
                    ? array_map(fn ($v) => $pareil($v, $ancien) ? $nouveau : $v, $avant)
                    : ($pareil($avant, $ancien) ? $nouveau : $avant);
                if ($o[$cle] !== $avant) {
                    $r->update(['options_choisies' => json_encode($o, JSON_UNESCAPED_UNICODE)]);
                    $n++;
                }
            });

        return $n;
    }
}
