<?php

namespace App\Services\Vitrine;

use App\Models\Artiste;
use App\Models\Prospect;
use App\Models\ProspectEchange;
use App\Models\Salle;
use App\Models\VitrineArticle;
use App\Models\VitrineArtiste;
use App\Models\VitrineFaq;
use App\Models\VitrineMedia;
use App\Models\VitrinePhoto;
use App\Models\VitrineSalle;
use App\Models\VitrineTexte;
use App\Services\Activite\Activite;
use App\Services\Salles\Disponibilite;
use App\Services\Tarifs\GrilleTarifaire;
use App\Services\Tarifs\PhotoArtiste;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 🌐 Site vitrine public : il lit les données de l'application, sans jamais montrer un client ni un montant.
 *  - salles : celles de l'application, avec leur fiche publique (capacité, textes, photos) ;
 *  - disponibilité : libre / réservée par créneau (journée, soirée) pour une date ;
 *  - avis : les évaluations que l'administration a choisi de montrer sur l'écran TV (photo + remarque + notes) ;
 *  - demande de devis : devient un prospect « nouveau » du CRM (source « Site web »).
 */
class SiteVitrine
{
    public const LANGUES = ['fr', 'ar', 'en'];

    public const SOURCE = 'Site web';

    /** Créneaux montrés aux visiteurs : [début, fin]. */
    public const CRENEAUX = ['journee' => ['12:00', '19:00'], 'soiree' => ['19:00', '23:59']];

    /** Textes modifiables dans l'administration : clé => [libellé, plusieurs lignes ?]. Le titre de l'accueil est dans « En-têtes des pages ». */
    public const TEXTES = [
        'apropos_titre' => ['À propos : titre', false],
        'apropos_texte' => ['À propos : texte', true],
        'service_troupe' => ['Service : troupe musicale', true],
        'service_artistes' => ['Service : artistes', true],
        'service_photographe' => ['Service : photographe', true],
        'service_limousine' => ['Service : limousine', true],
        'devis_texte' => ['Page devis : texte', true],
    ];

    public const MAX_ANNEES = 3;

    private ?Collection $textes = null;

    public function __construct(private Disponibilite $disponibilite) {}

    /** Texte du site dans la langue : celui écrit dans l'administration, sinon le texte par défaut. */
    public function texte(string $cle, string $langue): string
    {
        $this->textes ??= VitrineTexte::all()->keyBy('cle');
        $ecrit = trim((string) ($this->textes[$cle]->{$langue} ?? ''));

        return $ecrit !== '' ? $ecrit : (string) trans("vitrine.defauts.$cle", [], $langue);
    }

    /** Une fiche publique pour chaque salle active (créée au besoin, visible par défaut). */
    public function fiches(): Collection
    {
        $salles = Salle::where('active', true)->orderBy('id')->get();
        $fiches = VitrineSalle::whereIn('id_salle', $salles->pluck('id'))->get()->keyBy('id_salle');
        foreach ($salles as $i => $s) {
            if (! $fiches->has($s->id)) {
                $fiches[$s->id] = VitrineSalle::create(['id_salle' => $s->id, 'slug' => $this->slugLibre(VitrineSalle::class, $s->nom, $s->id, 'salle'), 'ordre' => $i + 1, 'visible' => true]);
            }
            $fiches[$s->id]->setRelation('salle', $s);
        }

        return $fiches->values()->sortBy([['ordre', 'asc'], ['id_salle', 'asc']])->values();
    }

    /** Les salles montrées aux visiteurs, avec leurs photos. */
    public function salles(): Collection
    {
        $fiches = $this->fiches()->where('visible', true)->values();
        $photos = VitrinePhoto::whereIn('id_salle', $fiches->pluck('id_salle'))->orderBy('ordre')->orderBy('id')->get()->groupBy('id_salle');

        return $fiches->each(fn (VitrineSalle $f) => $f->setRelation('photos', $photos->get($f->id_salle, collect())));
    }

    public function salle(string $slug): ?VitrineSalle
    {
        return $this->salles()->firstWhere('slug', $slug);
    }

    /** Une page publique pour chaque artiste (créée au besoin, visible par défaut), avec son artiste. */
    public function fichesArtistes(): Collection
    {
        $artistes = Artiste::orderBy('ordre')->orderBy('id')->get();
        $fiches = VitrineArtiste::whereIn('id_artiste', $artistes->pluck('id'))->get()->keyBy('id_artiste');
        foreach ($artistes as $i => $a) {
            if (! $fiches->has($a->id)) {
                $fiches[$a->id] = VitrineArtiste::create(['id_artiste' => $a->id, 'slug' => $this->slugLibre(VitrineArtiste::class, $a->nom, $a->id, 'artiste'), 'ordre' => $i + 1, 'visible' => true]);
            }
            $fiches[$a->id]->setRelation('artiste', $a);
        }

        return $fiches->filter(fn ($f) => $f->relationLoaded('artiste'))->values()->sortBy([['ordre', 'asc'], ['id_artiste', 'asc']])->values();
    }

    /**
     * Les artistes montrés aux visiteurs, avec leur portrait et leurs photos et vidéos.
     * Pas de photo du tout : pas montré (sinon une carte avec le logo). Même nom en double (« saif echem (5) » / « (8) ») : un seul.
     */
    public function artistes(): Collection
    {
        $fiches = $this->fichesArtistes()->where('visible', true)->values();
        $medias = VitrineMedia::whereIn('cible', $fiches->map->cible())->orderBy('ordre')->orderBy('id')->get()->groupBy('cible');

        return $fiches->each(function (VitrineArtiste $f) use ($medias) {
            $f->setRelation('medias', $medias->get($f->cible(), collect()));
            $f->portrait = PhotoArtiste::urlOriginal($f->artiste->photo) ?? PhotoArtiste::url($f->artiste->photo) ?? $f->medias->firstWhere('type', 'photo')?->urlPhoto();
        })->filter(fn (VitrineArtiste $f) => $f->portrait !== null)
            ->unique(fn (VitrineArtiste $f) => mb_strtolower($f->nom()))->values();
    }

    /**
     * Nom montré aux visiteurs : sans le numéro de fichier (« saif echem (5) » → « Saif Echem »),
     * avec des majuscules quand il est saisi tout en minuscules (« adel tlili » → « Adel Tlili »).
     */
    public static function nomPropre(?string $nom): string
    {
        $nom = trim((string) preg_replace(['/\s*\(\d+\)\s*$/u', '/\s+/u'], ['', ' '], (string) $nom));

        return $nom !== '' && $nom === mb_strtolower($nom) ? mb_convert_case($nom, MB_CASE_TITLE) : $nom;
    }

    public function artiste(string $slug): ?VitrineArtiste
    {
        return $this->artistes()->firstWhere('slug', $slug);
    }

    /** Photos et vidéos d'une page (photographe, limousine). */
    public function medias(string $cible): Collection
    {
        return VitrineMedia::where('cible', $cible)->orderBy('ordre')->orderBy('id')->get();
    }

    public function galerie(int $nombre = 0): Collection
    {
        return VitrinePhoto::whereNull('id_salle')->orderBy('ordre')->orderBy('id')->when($nombre, fn ($q) => $q->limit($nombre))->get();
    }

    /** Photos pour illustrer une page : celles de la galerie, sinon celles des salles (jamais le logo à la place). */
    public function photosSite(int $nombre): Collection
    {
        $photos = $this->galerie($nombre);

        return $photos->isNotEmpty() ? $photos : VitrinePhoto::orderBy('ordre')->orderBy('id')->limit($nombre)->get();
    }

    /** Questions fréquentes publiées : visibles, avec au moins la question et la réponse en français. */
    public function faq(): Collection
    {
        return VitrineFaq::where('visible', true)->whereNotNull('question_fr')->whereNotNull('reponse_fr')
            ->orderBy('ordre')->orderBy('id')->get();
    }

    /** Articles du blog en ligne et écrits dans cette langue, du plus récent au plus ancien. */
    public function articles(string $langue, ?string $type = null, int $nombre = 0): Collection
    {
        return VitrineArticle::enLigne()->whereNotNull('titre_'.$langue)->where('titre_'.$langue, '!=', '')->whereNotNull('contenu_'.$langue)
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderByDesc('publie_le')->orderByDesc('id')->when($nombre, fn ($q) => $q->limit($nombre))->get();
    }

    /** Photo de couverture du site : la 1re de la galerie, sinon celle d'une salle. */
    public function couverture(): ?VitrinePhoto
    {
        return $this->galerie(1)->first() ?? VitrinePhoto::orderBy('ordre')->orderBy('id')->first();
    }

    /**
     * Les créneaux montrés au visiteur : les formules de la grille tarifaire (Réception, Soirée…, sans prix),
     * ou à défaut journée et soirée.
     *
     * @return array<string, array{nom: string, debut: string, fin: string}>
     */
    public function creneaux(): array
    {
        $formules = app(GrilleTarifaire::class)->formules();
        if ($formules->isEmpty()) {
            return collect(self::CRENEAUX)->map(fn ($h, $cle) => ['nom' => __("vitrine.dispo.$cle"), 'debut' => $h[0], 'fin' => $h[1]])->all();
        }

        return $formules->mapWithKeys(fn ($f) => ['f'.$f->id => ['nom' => (string) $f->nom,
            'debut' => substr((string) $f->heure_debut, 0, 5), 'fin' => substr((string) $f->heure_fin, 0, 5)]])->all();
    }

    /** 16:00 → 16h, 16:30 → 16h30, 23:59 → minuit (dans la langue de la page). */
    public static function heure(string $h, ?string $langue = null): string
    {
        return $h >= '23:59' ? (string) trans('vitrine.dispo.minuit', [], $langue) : ((int) substr($h, 0, 2)).'h'.(substr($h, 3, 2) === '00' ? '' : substr($h, 3, 2));
    }

    /**
     * Pour chaque salle montrée : libre ou réservée, par créneau. Rien d'autre (ni client ni contrat, ni prix).
     *
     * @return list<array{salle: VitrineSalle, creneaux: array<string, bool>}>
     */
    public function disponibilites(string $date): array
    {
        $libres = [];
        foreach ($this->creneaux() as $cle => $c) {
            $libres[$cle] = $this->disponibilite->sallesLibres($date, $c['debut'], $c['fin'])->pluck('id')->all();
        }

        return $this->salles()->map(fn (VitrineSalle $f) => [
            'salle' => $f,
            'creneaux' => array_map(fn (array $ids) => in_array($f->id_salle, $ids, true), $libres),
        ])->all();
    }

    /** Date acceptée pour la recherche : aujourd'hui → 3 ans. null si invalide, sinon 'passe' | 'loin' | 'ok'. */
    public static function controlerDate(string $date): ?string
    {
        try {
            $d = Carbon::createFromFormat('!Y-m-d', $date);
        } catch (\Throwable) {
            return null;
        }
        if ($d->format('Y-m-d') !== $date) {
            return null;
        }

        return match (true) {
            $d->lt(today()) => 'passe',
            $d->gt(today()->addYears(self::MAX_ANNEES)) => 'loin',
            default => 'ok',
        };
    }

    /** Avis montrés : les évaluations choisies pour l'écran TV (avec photo), les plus récentes d'abord. */
    public function avis(int $nombre = 12): Collection
    {
        return DB::table('reservation_satisfaction as rs')->join('reservations as r', 'r.id', '=', 'rs.id_reservation')
            ->leftJoin('salles as s', function ($j) {
                $j->on('s.id', '=', 'r.service_id')->where('r.type_service', 'salle');
            })
            ->where('rs.afficher_diaporama', 1)->whereRaw("COALESCE(rs.photo_client, '') <> ''")
            ->orderByDesc('rs.id')->limit($nombre)
            ->get(['rs.id', 'rs.note_salle', 'rs.note_service', 'rs.remarque', 'r.date_reservation', 'r.noms_maries', 's.nom as salle'])
            ->map(function ($a) {
                // Les visiteurs voient seulement les prénoms du couple (« Sami & Rim »), jamais le nom de famille ni le client
                $a->couple = $this->prenomsCouple((string) $a->noms_maries);
                $a->remarque = self::remarqueParlante($a->remarque);
                $a->salle = $a->salle !== null ? self::nomPropre($a->salle) : null;

                return $a;
            });
    }

    /** Remarque d'un avis, seulement si elle dit quelque chose (« Ras », « ok », « merci »… → null : on ne montre que les notes). */
    public static function remarqueParlante(?string $remarque): ?string
    {
        $r = trim((string) $remarque);
        $mots = trim((string) preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($r)));
        $vides = ['ras', 'r a s', 'rien', 'rien a signaler', 'rien à signaler', 'non', 'ok', 'merci', 'bien', 'tres bien', 'très bien', 'top', 'parfait', 'bon'];

        return mb_strlen($mots) < 12 || in_array($mots, $vides, true) ? null : $r;
    }

    /** « Mariage : Mohamed Ben Ali & Maisa Trabelsi » → « Mohamed & Maisa » ; vide si rien d'utilisable. */
    public function prenomsCouple(string $noms): string
    {
        $noms = trim(preg_replace('/^[^:]{0,20}:\s*/u', '', $noms) ?? '');
        $parts = preg_split('/\s*(?:&|\bet\b|و)\s*/u', $noms) ?: [];
        $prenoms = array_values(array_filter(array_map(fn ($p) => Str::of($p)->trim()->before(' ')->title()->value(), $parts)));

        return implode(' & ', array_slice($prenoms, 0, 2));
    }

    /** Satisfaction moyenne (notes de 1 à 5 des évaluations de fin de soirée) : [pourcentage, nombre d'avis]. */
    public function satisfaction(): array
    {
        $r = DB::table('reservation_satisfaction')->where('note_salle', '>', 0)->where('note_service', '>', 0)
            ->selectRaw('COUNT(*) AS n, AVG((note_salle + note_service) / 2) AS m')->first();

        return [$r && $r->n ? (int) round($r->m / 5 * 100) : null, (int) ($r->n ?? 0)];
    }

    /** Nombre de fêtes déjà célébrées (contrats de salle passés, non annulés) : montré à partir de 50. */
    public function fetesCelebrees(): ?int
    {
        $n = DB::table('reservations')->where('type_service', 'salle')->where('type_contrat', 'contrat')
            ->whereRaw("COALESCE(statut, '') NOT LIKE 'annul%'")->whereDate('date_reservation', '<', today())->count();

        return $n >= 50 ? (int) (floor($n / 50) * 50) : null;
    }

    /**
     * Demande de devis du site → prospect « nouveau » du CRM, avec le message en premier échange.
     *
     * origine : d'où vient la demande (« Page de l'artiste Hamza DJ », « Simulateur Programmer mon mariage ») ;
     * details : lignes de réponses à garder telles quelles (simulateur).
     *
     * @param  array{nom: string, telephone: string, email?: ?string, evenement: string, date?: ?string, id_salle?: ?int, invites?: ?int, services?: list<string>, message?: ?string, origine?: ?string, details?: list<string>}  $d
     */
    public function demanderDevis(array $d, string $langue): Prospect
    {
        return DB::transaction(function () use ($d, $langue) {
            $evenement = (string) trans('vitrine.devis.evenements.'.$d['evenement'], [], 'fr');
            $services = collect($d['services'] ?? [])->map(fn ($s) => (string) trans("vitrine.services.$s", [], 'fr'))->join(', ');
            $notes = collect([
                filled($d['origine'] ?? null) ? 'Origine : '.$d['origine'] : null,
                ...($d['details'] ?? []),
                $services ? "Services : $services" : null,
                filled($d['message'] ?? null) ? 'Message : '.trim($d['message']) : null,
                'Langue du site : '.trans('vitrine.langue', [], $langue),
            ])->filter()->join("\n");

            $p = Prospect::create([
                'nom' => mb_substr(trim($d['nom']), 0, 100),
                'telephone' => mb_substr(trim($d['telephone']), 0, 40),
                'email' => filled($d['email'] ?? null) ? mb_strtolower(trim($d['email'])) : null,
                'source' => self::SOURCE,
                'type_evenement' => mb_substr($evenement, 0, 50),
                'date_souhaitee' => $d['date'] ?? null,
                'id_salle' => $d['id_salle'] ?? null,
                'nombre_invites' => $d['invites'] ?? null,
                'notes' => mb_substr($notes, 0, 2000),
                'statut' => 'nouveau',
                'date_relance' => today(),
                'cree_par' => self::SOURCE,
            ]);
            ProspectEchange::create(['id_prospect' => $p->id, 'type' => 'note', 'par' => self::SOURCE,
                'texte' => mb_substr((filled($d['origine'] ?? null) ? 'Demande reçue sur le site web ('.$d['origine'].").\n" : "Demande de devis reçue sur le site web.\n").$notes, 0, 2000)]);
            app(Activite::class)->client('demande_site', 'Demande du site · '.$p->nom, trim($evenement.($p->date_souhaitee ? ' le '.$p->date_souhaitee->format('d/m/Y') : '').($services ? ' · '.$services : '')), route('crm.prospects.fiche', $p, false));

            return $p;
        });
    }

    /** @param  class-string<VitrineSalle|VitrineArtiste>  $modele */
    private function slugLibre(string $modele, string $nom, int $id, string $prefixe): string
    {
        $slug = Str::limit(Str::slug($nom), 70, '') ?: $prefixe.'-'.$id;

        return $modele::where('slug', $slug)->exists() ? $slug.'-'.$id : $slug;
    }
}
