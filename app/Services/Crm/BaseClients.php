<?php

namespace App\Services\Crm;

use App\Services\EspaceClient\ContratsClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 👥 Base clients du CRM, construite à partir des contrats signés (les pré-contrats restent des prospects) :
 * un client = les contrats d'une même personne, reconnue par son CIN ou, sans CIN, par son téléphone
 * (deux contrats qui partagent l'un ou l'autre sont réunis). Rien n'est recopié : la base suit toujours les contrats.
 */
class BaseClients
{
    private const ANNULE = "COALESCE(statut, '') LIKE 'annul%'";

    /** Services suivis dans les statistiques (en plus de la salle). */
    public const SERVICES = ['troupe' => 'Troupe', 'photographe' => 'Photographe', 'limousine' => 'Limousine', 'prestation' => 'Artistes'];

    private ?Collection $memo = null;

    /** @return Collection<int, object> un objet par client, le plus récent d'abord */
    public function clients(): Collection
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        $contrats = DB::table('reservations as r')->leftJoin('salles as s', function ($j) {
            $j->on('s.id', '=', 'r.service_id')->where('r.type_service', 'salle');
        })->whereNull('r.id_contrat_salle')->where(fn ($q) => $q->whereNull('r.type_contrat')->orWhere('r.type_contrat', '!=', 'pre_contrat'))
            ->whereNotNull('r.date_reservation')
            ->orderByDesc('r.date_reservation')
            ->get(['r.id', 'r.numero', 'r.type_service', 'r.cin', 'r.nom_client', 'r.prenom_client', 'r.telephone', 'r.telephone2', 'r.whatsapp', 'r.email',
                'r.wilaya', 'r.type_evenement', 'r.noms_maries', 'r.date_reservation', 'r.statut', 'r.source_client', 'r.date_creation', 's.nom as salle']);

        // Totaux et services de chaque contrat (le contrat principal et ses services liés, sans les annulés)
        $totaux = DB::table('reservations')->whereRaw('NOT ('.self::ANNULE.')')
            ->selectRaw('COALESCE(id_contrat_salle, id) AS cid, SUM(prix_total) AS total, SUM(avance) AS avance, GROUP_CONCAT(DISTINCT type_service) AS services')
            ->groupByRaw('COALESCE(id_contrat_salle, id)')->get()->keyBy('cid');

        // Même personne : même CIN ou même téléphone (union des deux)
        $parent = [];
        $trouver = function (string $k) use (&$parent, &$trouver): string {
            $parent[$k] ??= $k;

            return $parent[$k] === $k ? $k : ($parent[$k] = $trouver($parent[$k]));
        };
        $unir = function (string $a, string $b) use (&$parent, $trouver) {
            $parent[$trouver($a)] = $trouver($b);
        };
        foreach ($contrats as $c) {
            $cin = preg_replace('/\s+/', '', mb_strtoupper(trim((string) $c->cin)));
            $tel = ContratsClient::normaliser($c->telephone);
            $cles = array_filter([mb_strlen($cin) >= 6 ? "cin:$cin" : null, $tel ? "tel:$tel" : null]);
            $cles = $cles ?: ['nom:'.mb_strtolower(trim($c->prenom_client.' '.$c->nom_client)).':'.$c->id];
            $c->cle = reset($cles);
            foreach ($cles as $k) {
                $unir($k, $c->cle);
            }
        }

        $aujourdhui = today()->toDateString();
        $this->memo = $contrats->groupBy(fn ($c) => $trouver($c->cle))->map(function (Collection $liste) use ($totaux, $aujourdhui) {
            $liste = $liste->map(function ($c) use ($totaux) {
                $t = $totaux->get($c->id);
                $c->annule = str_starts_with(mb_strtolower((string) $c->statut), 'annul');
                $c->total = $c->annule ? 0.0 : (float) ($t->total ?? 0);
                $c->avance = $c->annule ? 0.0 : (float) ($t->avance ?? 0);
                $c->reste = max(0, round($c->total - $c->avance, 3));
                $c->services = $c->annule ? [] : array_values(array_filter(explode(',', (string) ($t->services ?? ''))));

                return $c;
            });
            $actifs = $liste->where('annule', false);
            $recent = $liste->first();
            $prem = fn (string $champ) => $liste->first(fn ($c) => trim((string) $c->{$champ}) !== '')?->{$champ};

            return (object) [
                'id' => substr(md5($recent->cle), 0, 10),
                'nom' => trim($recent->prenom_client.' '.$recent->nom_client) ?: ($recent->noms_maries ?: 'Client'),
                'cin' => $prem('cin'),
                'telephone' => $prem('telephone'),
                'telephone2' => $prem('telephone2'),
                'whatsapp' => $prem('whatsapp'),
                'email' => $prem('email'),
                'wilaya' => $prem('wilaya'),
                'source' => $liste->last(fn ($c) => trim((string) $c->source_client) !== '')?->source_client,
                'contrats' => $liste->values(),
                'nb' => $actifs->count(),
                'nb_annules' => $liste->count() - $actifs->count(),
                'ca' => round($actifs->sum('total'), 3),
                'paye' => round($actifs->sum('avance'), 3),
                'reste' => round($actifs->sum('reste'), 3),
                'premiere' => $actifs->min('date_reservation'),
                'derniere' => $actifs->where('date_reservation', '<', $aujourdhui)->max('date_reservation'),
                'prochaine' => $actifs->where('date_reservation', '>=', $aujourdhui)->min('date_reservation'),
                'depuis' => $liste->min('date_creation'),
                'dernier_ajout' => $liste->max('date_creation'),
                'services' => $actifs->pluck('services')->flatten()->unique()->values()->all(),
                'id_recent' => (int) $recent->id,
            ];
        })->sortByDesc('dernier_ajout')->values();

        return $this->memo;
    }

    /** Statistiques sur les clients (ceux qui ont au moins un contrat non annulé). */
    public function statistiques(?Collection $clients = null): array
    {
        $tous = $clients ?? $this->clients();
        $actifs = $tous->where('nb', '>', 0);
        $n = max(1, $actifs->count());
        $annee = (int) date('Y');
        $repartition = function (Collection $valeurs, int $max = 6) use ($n) {
            $c = $valeurs->map(fn ($v) => trim(html_entity_decode((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: 'Non renseigné')->countBy()->sortDesc();
            $haut = $c->take($max);
            if ($c->count() > $max) {
                $haut['Autres'] = $c->slice($max)->sum();
            }

            return $haut->map(fn ($x, $libelle) => ['libelle' => $libelle, 'n' => $x, 'pc' => (int) round(100 * $x / $n)])->values()->all();
        };
        $nouveaux = $actifs->groupBy(fn ($c) => $c->depuis ? (int) substr($c->depuis, 0, 4) : null)->map->count();

        return [
            'total' => $actifs->count(),
            'nouveaux' => (int) ($nouveaux[$annee] ?? 0),
            'nouveaux_avant' => (int) ($nouveaux[$annee - 1] ?? 0),
            'fideles' => $actifs->where('nb', '>=', 2)->count(),
            'a_venir' => $actifs->whereNotNull('prochaine')->count(),
            'annules' => $tous->where('nb', 0)->count(),
            'ca' => round($actifs->sum('ca'), 3),
            'panier' => round($actifs->sum('ca') / $n, 3),
            'reste' => round($actifs->whereNotNull('prochaine')->sum('reste'), 3),
            'avec_email' => $actifs->filter(fn ($c) => $c->email)->count(),
            'sources' => $repartition($actifs->pluck('source')),
            'wilayas' => $repartition($actifs->pluck('wilaya')),
            'evenements' => $repartition($actifs->map(fn ($c) => $c->contrats->firstWhere('annule', false)?->type_evenement)),
            'services' => collect(self::SERVICES)->map(fn ($libelle, $type) => ['libelle' => $libelle,
                'n' => $k = $actifs->filter(fn ($c) => in_array($type, $c->services, true))->count(), 'pc' => (int) round(100 * $k / $n)])->values()->all(),
            'par_annee' => collect(range($annee - 4, $annee))->mapWithKeys(fn ($a) => [$a => (int) ($nouveaux[$a] ?? 0)])->all(),
        ];
    }

    /** Âge d'une date (pour « client depuis »). */
    public static function depuis(?string $date): ?string
    {
        return $date ? Carbon::parse($date)->locale('fr')->diffForHumans(['parts' => 1, 'syntax' => Carbon::DIFF_ABSOLUTE]) : null;
    }
}
