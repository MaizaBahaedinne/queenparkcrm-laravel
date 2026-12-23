<?php

namespace App\Services\EspaceClient;

use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\VitrinePhoto;
use App\Services\Tarifs\PhotoArtiste;
use App\Services\Vitrine\Heros;
use App\Services\Vitrine\SiteVitrine;
use App\Support\DetailsService;

/**
 * 🖼 Photo de fond des en-têtes (heros) de l'espace client, prise sur le site vitrine :
 *  - contrat de salle : une photo de la salle réservée (Site vitrine → Salles), sinon l'image de la page « Nos salles » ;
 *  - limousine, photographe : leurs photos sur le site, sinon l'image de leur page ;
 *  - artiste : sa photo, sinon l'image de la page « Artistes » ;
 *  - troupe : l'image de la page « Services », sinon la photo d'un chanteur.
 * Sans photo du service : celle de la salle du contrat lié, sinon l'image de l'accueil du site.
 */
class PhotoHero
{
    /** @var array<string, ?string> */
    private array $memo = [];

    public function __construct(private Heros $heros, private SiteVitrine $site) {}

    public function pour(Reservation $r): ?string
    {
        $cle = $r->type_service.':'.$r->id;
        if (array_key_exists($cle, $this->memo)) {
            return $this->memo[$cle];
        }
        $photo = match ($r->type_service) {
            'salle' => $this->salle(self::attribut($r, 'service_id')) ?? $this->heros->pour('salles', 'fr')['image'],
            'limousine' => $this->service('limousine'),
            'photographe' => $this->service('photographe'),
            'troupe' => $this->troupe(),
            'prestation' => $this->artiste(DetailsService::depuis($r)->artiste) ?? $this->heros->pour('artistes', 'fr')['image'],
            default => null,
        };
        // sans photo du service : la salle du contrat lié
        if ($photo === null && $r->type_service !== 'salle') {
            $parent = $r->relationLoaded('contratSalle') ? $r->getRelation('contratSalle') : null;
            $idParent = $parent?->id ?? self::attribut($r, 'id_contrat_salle');
            $photo = $idParent ? $this->salle($parent && array_key_exists('service_id', $parent->getAttributes())
                ? (int) $parent->service_id : (int) Reservation::whereKey($idParent)->value('service_id')) : null;
        }

        return $this->memo[$cle] = $photo ?? $this->heros->pour('accueil', 'fr')['image'];
    }

    /** Colonne lue sans erreur, même quand la réservation a été chargée avec quelques colonnes seulement. */
    private static function attribut(Reservation $r, string $colonne): ?int
    {
        if (! $r->exists) {
            return null;
        }
        $v = array_key_exists($colonne, $r->getAttributes()) ? $r->getAttributes()[$colonne] : Reservation::whereKey($r->id)->value($colonne);

        return $v ? (int) $v : null;
    }

    /** Première photo de la salle sur le site (ou d'une salle du même nom). */
    public function salle(?int $idSalle): ?string
    {
        if (! $idSalle) {
            return null;
        }
        $photo = VitrinePhoto::where('id_salle', $idSalle)->orderBy('ordre')->orderBy('id')->first();
        if (! $photo && ($nom = Salle::whereKey($idSalle)->value('nom'))) {
            $photo = VitrinePhoto::whereIn('id_salle', Salle::where('nom', $nom)->pluck('id'))->orderBy('ordre')->orderBy('id')->first();
        }

        return $photo?->url();
    }

    /** Première photo d'une page du site vitrine (photographe, limousine), sinon l'image de sa page. */
    public function service(string $page): ?string
    {
        return $this->site->medias($page)->firstWhere('type', 'photo')?->urlPhoto()
            ?? $this->heros->pour($page, 'fr')['image']
            ?? ($page === 'photographe' ? $this->site->photosSite(1)->first()?->url() : null);
    }

    /** Photo de la troupe : celle de la page « Services » du site, sinon la photo d'un chanteur. */
    public function troupe(): ?string
    {
        return $this->heros->pour('services', 'fr')['image']
            ?? Chanteur::whereNotNull('photo')->where('photo', '<>', '')->orderBy('ordre')->get()->map(fn ($c) => PhotoArtiste::url($c->photo))->filter()->first();
    }

    private function artiste(string $nom): ?string
    {
        if (trim($nom) === '') {
            return null;
        }
        $photo = Artiste::where('nom', trim($nom))->whereNotNull('photo')->where('photo', '<>', '')->value('photo');

        return $photo ? PhotoArtiste::url($photo) : null;
    }
}
