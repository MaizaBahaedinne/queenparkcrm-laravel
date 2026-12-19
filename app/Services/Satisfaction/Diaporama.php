<?php

namespace App\Services\Satisfaction;

use App\Models\Chanteur;
use App\Models\VitrinePhoto;
use App\Models\VitrineSalle;
use App\Services\Tarifs\PhotoArtiste;
use App\Services\Vitrine\Heros;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 📺 Écran TV (bureaux, salle) : un spectacle qui tourne en boucle toute la journée.
 *
 * Ouverture → chiffres → chaque salle → troupe → artistes → photographe → limousine → galerie → « votre date vous attend »,
 * avec un avis des mariés glissé toutes les deux scènes. Les avis sont ceux que l'administration a choisi de montrer
 * (page Satisfaction → « Montrer sur l'écran »), avec seulement les prénoms du couple : l'écran est vu par les visiteurs.
 * Les textes et photos viennent du site vitrine (en-têtes des pages, salles, artistes, médias) : rien à saisir en double.
 */
class Diaporama
{
    /** Un avis entre deux scènes de présentation. */
    private const AVIS_TOUTES_LES = 2;

    /** Avis montrés par tour : au-delà, le tour suivant (rechargement) prend les suivants. */
    private const AVIS_PAR_TOUR = 6;

    /** Artistes montrés, les plus réservés d'abord. */
    private const ARTISTES_MAX = 20;

    public function __construct(private SiteVitrine $site, private Heros $heros) {}

    /**
     * @return list<array<string, mixed>> les scènes dans l'ordre ; chacune a « type » et « duree » (ms)
     */
    public function scenes(): array
    {
        $presentation = array_values(array_filter([
            $this->chiffres(),
            ...$this->salles(),
            $this->troupe(),
            $this->artistes(),
            $this->photographe(),
            $this->limousine(),
            $this->galerie(),
        ]));
        $avis = $this->avis();

        $scenes = [$this->ouverture()];
        foreach ($presentation as $n => $scene) {
            $scenes[] = $scene;
            if ($avis && ($n + 1) % self::AVIS_TOUTES_LES === 0) {
                $scenes[] = array_shift($avis);
            }
        }
        array_push($scenes, ...$avis);
        $scenes[] = $this->final();

        return $scenes;
    }

    private function ouverture(): array
    {
        $h = $this->heros->pour('accueil', 'fr');

        return ['type' => 'ouverture', 'duree' => 9000, 'titre' => $h['titre'], 'intro' => $h['intro'],
            'image' => $h['image'] ?? $this->site->couverture()?->url()];
    }

    /** Les chiffres flatteurs et sûrs (comme l'accueil du site) : pas de scène s'il y en a moins de deux. */
    private function chiffres(): ?array
    {
        [$satisfaction, $nbAvis] = $this->site->satisfaction();
        $salles = $this->site->salles();
        $fetes = $this->site->fetesCelebrees();
        $liste = array_values(array_filter([
            $fetes ? ['valeur' => $fetes, 'suffixe' => '+', 'libelle' => 'fêtes célébrées', 'icone' => 'bi-stars'] : null,
            $satisfaction !== null && $nbAvis >= 5 ? ['valeur' => $satisfaction, 'suffixe' => ' %', 'libelle' => 'de mariés satisfaits', 'icone' => 'bi-heart'] : null,
            ($nb = $salles->unique(fn ($f) => mb_strtolower(SiteVitrine::nomPropre($f->salle->nom)))->count()) ? ['valeur' => $nb, 'suffixe' => '', 'libelle' => $nb > 1 ? 'salles de prestige' : 'salle de prestige', 'icone' => 'bi-building'] : null,
            ($max = (int) $salles->max('capacite')) ? ['valeur' => $max, 'suffixe' => '', 'libelle' => 'invités accueillis', 'icone' => 'bi-people'] : null,
        ]));

        return count($liste) >= 2 ? ['type' => 'chiffres', 'duree' => 9000, 'chiffres' => $liste] : null;
    }

    /** Une scène par salle visible qui a des photos (une salle sans photo ne se montre pas). */
    private function salles(): array
    {
        return $this->site->salles()->filter(fn (VitrineSalle $f) => $f->photos->isNotEmpty())
            ->unique(fn (VitrineSalle $f) => mb_strtolower(SiteVitrine::nomPropre($f->salle->nom)))
            ->values()
            ->map(fn (VitrineSalle $f, int $i) => ['type' => 'salle', 'duree' => 13000, 'numero' => $i + 1,
                'nom' => SiteVitrine::nomPropre($f->salle->nom), 'capacite' => $f->capacite, 'espace' => $f->espace,
                'accroche' => $f->traduit('accroche', 'fr'),
                'photos' => $f->photos->take(4)->map(fn (VitrinePhoto $p) => $p->url())->all()])
            ->all();
    }

    private function troupe(): ?array
    {
        $chanteurs = Chanteur::orderBy('ordre')->orderBy('id')->get()
            ->map(fn (Chanteur $c) => ['nom' => SiteVitrine::nomPropre($c->nom), 'photo' => PhotoArtiste::url($c->photo)])
            ->filter(fn ($c) => $c['photo'] !== null)
            ->unique(fn ($c) => mb_strtolower($c['nom']))->values()->all();
        if (! $chanteurs) {
            return null;
        }
        $h = $this->heros->pour('services', 'fr');

        return ['type' => 'troupe', 'duree' => 14000, 'titre' => config('queenpark.services_lies.troupe.nom_troupe') ?: 'La troupe Queen Park',
            'intro' => 'Musiciens et voix de la maison, pour faire danser vos invités toute la nuit.',
            'image' => $h['image'] ?? $chanteurs[0]['photo'], 'chanteurs' => $chanteurs];
    }

    private function artistes(): ?array
    {
        // Les plus demandés d'abord (nombre de réservations), puis l'ordre du site à égalité
        $reservations = $this->reservationsParArtiste();
        $artistes = $this->site->artistes()
            ->map(fn ($f, $i) => ['nom' => $f->nom(), 'photo' => $f->portrait, 'n' => $reservations[mb_strtolower($f->nom())] ?? 0, 'i' => $i])
            ->sortBy([['n', 'desc'], ['i', 'asc']])
            ->take(self::ARTISTES_MAX)
            ->map(fn ($a) => ['nom' => $a['nom'], 'photo' => $a['photo']])->values()->all();
        if (! $artistes) {
            return null;
        }
        $h = $this->heros->pour('artistes', 'fr');

        // Un portrait toutes les 2,2 s : la scène dure le temps de tous les montrer (entre 12 et 46 s)
        return ['type' => 'artistes', 'duree' => max(12000, 2200 * count($artistes) + 1500), 'pas' => 2200,
            'titre' => $h['titre'], 'intro' => $h['intro'], 'artistes' => $artistes];
    }

    /**
     * Nombre de réservations de chaque artiste (prestations non annulées), par nom en minuscules.
     *
     * @return array<string, int>
     */
    private function reservationsParArtiste(): array
    {
        $compte = [];
        DB::table('reservations')->where('type_service', 'prestation')
            ->whereRaw("COALESCE(statut, '') NOT LIKE 'annul%'")
            ->pluck('options_choisies')
            ->each(function ($json) use (&$compte) {
                $o = json_decode((string) $json, true);
                $nom = is_array($o) && is_scalar($o['artiste'] ?? null) ? mb_strtolower(SiteVitrine::nomPropre((string) $o['artiste'])) : '';
                if ($nom !== '') {
                    $compte[$nom] = ($compte[$nom] ?? 0) + 1;
                }
            });

        return $compte;
    }

    private function photographe(): ?array
    {
        $photos = $this->site->medias('photographe')->toBase()->map->urlPhoto()->filter()->values();
        if ($photos->count() < 3) {
            $photos = $photos->merge($this->site->photosSite(8)->toBase()->map->url())->unique()->values();
        }
        if ($photos->isEmpty()) {
            return null;
        }
        $h = $this->heros->pour('photographe', 'fr');

        return ['type' => 'photographe', 'duree' => 12000, 'titre' => $h['titre'], 'intro' => $h['intro'],
            'photos' => $photos->take(4)->all()];
    }

    private function limousine(): ?array
    {
        $photos = $this->site->medias('limousine')->toBase()->map->urlPhoto()->filter()->values();
        $h = $this->heros->pour('limousine', 'fr');
        $photos = $photos->isEmpty() && $h['image'] ? collect([$h['image']]) : $photos;

        return $photos->isEmpty() ? null : ['type' => 'limousine', 'duree' => 11000, 'pas' => 3500,
            'titre' => $h['titre'], 'intro' => $h['intro'], 'photos' => $photos->take(4)->all()];
    }

    /** Mur de photos qui défilent : seulement avec assez de photos pour remplir l'écran. */
    private function galerie(): ?array
    {
        $photos = $this->site->photosSite(16)->toBase()->map->url()->unique()->values();
        if ($photos->count() < 6) {
            return null;
        }
        // 4 colonnes d'au moins 4 photos (on répète si besoin pour remplir)
        while ($photos->count() < 16) {
            $photos = $photos->merge($photos)->take(16);
        }

        return ['type' => 'galerie', 'duree' => 11000, 'colonnes' => $photos->take(16)->chunk(4)->map->values()->all()];
    }

    /**
     * Les avis choisis, avec photo. Plus le texte est long, plus il reste à l'écran.
     * D'un rechargement à l'autre (toutes les 30 min), on avance dans la liste pour montrer tous les avis dans la journée.
     */
    private function avis(): array
    {
        $tous = $this->site->avis(30);
        if ($tous->isEmpty()) {
            return [];
        }
        $depart = intdiv(now()->timestamp, 1800) * self::AVIS_PAR_TOUR % $tous->count();
        $tour = $tous->slice($depart)->merge($tous->take($depart))->take(self::AVIS_PAR_TOUR);

        return $tour->map(fn ($a) => ['type' => 'avis', 'duree' => 9000 + min(7000, mb_strlen((string) $a->remarque) * 45),
            'couple' => $a->couple ?: 'Nos mariés', 'salle' => $a->salle, 'remarque' => $a->remarque,
            'quand' => $a->date_reservation ? ucfirst(Carbon::parse($a->date_reservation)->translatedFormat('F Y')) : null,
            'notes' => array_filter(['La salle' => (int) $a->note_salle, 'Le service' => (int) $a->note_service], fn ($n) => $n >= 1 && $n <= 5),
            'photo' => route('satisfaction.photo', $a->id)])->values()->all();
    }

    private function final(): array
    {
        return ['type' => 'final', 'duree' => 11000, 'lien' => route('vitrine.accueil', ['langue' => 'fr']),
            'telephones' => config('queenpark.societe.telephones', [])];
    }
}
