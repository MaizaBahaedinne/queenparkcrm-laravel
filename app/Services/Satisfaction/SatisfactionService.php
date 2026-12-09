<?php

namespace App\Services\Satisfaction;

use App\Exceptions\RegleMetier;
use App\Models\Satisfaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Satisfaction des clients (ancien satisfaction.php) :
 *  - les évaluations de fin de soirée (reservation_satisfaction), par salle, avec le choix de la photo sur l'écran diaporama ;
 *  - les avis laissés par les mariés dans leur espace client (clients_avis), avec leurs réclamations.
 * Une note à 0 veut dire « pas notée » : elle ne compte pas dans les moyennes (comme avant).
 */
class SatisfactionService
{
    private const ANNULE = "COALESCE(r.statut, '') LIKE 'annul%'";

    private const AVEC_PHOTO = "COALESCE(rs.photo_client, '') <> ''";

    /** Moyennes par salle (toutes les salles, même sans évaluation). Contrats annulés exclus. */
    public function parSalle(): Collection
    {
        return DB::table('salles as s')
            ->leftJoin('reservations as r', function ($j) {
                $j->on('r.service_id', '=', 's.id')->where('r.type_service', 'salle')->whereRaw('NOT '.self::ANNULE);
            })
            ->leftJoin('reservation_satisfaction as rs', 'rs.id_reservation', '=', 'r.id')
            ->groupBy('s.id', 's.nom')->orderBy('s.nom')
            ->selectRaw('s.id, s.nom, COUNT(rs.id) AS total, AVG(NULLIF(rs.note_salle, 0)) AS salle, AVG(NULLIF(rs.note_service, 0)) AS service')
            ->get();
    }

    /** Chiffres du haut de page. */
    public function resume(): array
    {
        $e = DB::table('reservation_satisfaction as rs')->join('reservations as r', 'r.id', '=', 'rs.id_reservation')
            ->selectRaw('COUNT(*) AS total, AVG(NULLIF(rs.note_salle, 0)) AS salle, AVG(NULLIF(rs.note_service, 0)) AS service,
                SUM(CASE WHEN rs.afficher_diaporama = 1 AND '.self::AVEC_PHOTO.' THEN 1 ELSE 0 END) AS diaporama')
            ->first();
        $a = DB::table('clients_avis')->selectRaw("COUNT(*) AS total, SUM(CASE WHEN COALESCE(TRIM(reclamation), '') <> '' THEN 1 ELSE 0 END) AS reclamations")->first();

        return [
            'evaluations' => (int) $e->total,
            'salle' => $e->salle !== null ? (float) $e->salle : null,
            'service' => $e->service !== null ? (float) $e->service : null,
            'diaporama' => (int) $e->diaporama,
            'avis' => (int) $a->total,
            'reclamations' => (int) $a->reclamations,
        ];
    }

    /** Évaluations de fin de soirée, les plus récentes d'abord (la photo n'est pas chargée : seulement « a une photo »). */
    public function evaluations(?int $salle, int $parPage = 20): LengthAwarePaginator
    {
        return DB::table('reservation_satisfaction as rs')
            ->join('reservations as r', 'r.id', '=', 'rs.id_reservation')
            ->leftJoin('salles as s', 's.id', '=', 'r.service_id')
            ->when($salle, fn ($q) => $q->where('r.type_service', 'salle')->where('r.service_id', $salle))
            ->orderByDesc('rs.date_ajout')->orderByDesc('rs.id')
            ->selectRaw('rs.id, rs.id_reservation, rs.note_salle, rs.note_service, rs.remarque, rs.nom_receptionnaire, rs.relation_receptionnaire, rs.ajoute_par, rs.date_ajout,
                rs.afficher_diaporama, '.self::AVEC_PHOTO.' AS a_photo, r.date_reservation, r.type_service, r.noms_maries, r.nom_client, r.prenom_client, r.statut, s.nom AS salle')
            ->paginate($parPage, pageName: 'page');
    }

    /** Avis des mariés depuis leur espace client. */
    public function avisMaries(bool $reclamationsSeulement, int $parPage = 20): LengthAwarePaginator
    {
        return DB::table('clients_avis as a')
            ->join('reservations as r', 'r.id', '=', 'a.id_reservation')
            ->leftJoin('salles as s', 's.id', '=', 'r.service_id')
            ->when($reclamationsSeulement, fn ($q) => $q->whereRaw("COALESCE(TRIM(a.reclamation), '') <> ''"))
            ->orderByDesc('a.date_avis')
            ->select('a.*', 'r.type_service', 'r.date_reservation', 'r.noms_maries', 'r.nom_client', 'r.prenom_client', 's.nom as salle')
            ->paginate($parPage, pageName: 'page');
    }

    /** Écran TV (ancien diaporama.php) : les 15 dernières évaluations avec photo que l'administration a choisi de montrer. */
    public function diaporamaListe(): Collection
    {
        return DB::table('reservation_satisfaction as rs')->join('reservations as r', 'r.id', '=', 'rs.id_reservation')
            ->leftJoin('salles as s', function ($j) {
                $j->on('s.id', '=', 'r.service_id')->where('r.type_service', 'salle');
            })
            ->where('rs.afficher_diaporama', 1)->whereRaw(self::AVEC_PHOTO)
            ->orderByDesc('rs.id')->limit(15)
            ->get(['rs.id', 'rs.note_salle', 'rs.note_service', 'rs.remarque', 'r.date_reservation', 'r.noms_maries', 'r.nom_client', 'r.prenom_client', 's.nom as salle']);
    }

    /** Montrer ou cacher la photo d'une évaluation sur l'écran diaporama. */
    public function diaporama(Satisfaction $e, bool $afficher): void
    {
        if ($afficher && $this->photo($e) === null) {
            throw new RegleMetier("Cette évaluation n'a pas de photo : rien à montrer sur l'écran.");
        }
        $e->update(['afficher_diaporama' => $afficher]);
    }

    /**
     * La photo d'une évaluation, vérifiée : [contenu binaire, type mime], ou null.
     * Seules les vraies images sont acceptées (data URI ou fichier du dossier uploads/satisfaction).
     *
     * @return array{0: string, 1: string}|null
     */
    public function photo(Satisfaction $e): ?array
    {
        $v = trim((string) $e->photo_client);
        $contenu = null;
        if (preg_match('#^data:image/(png|jpe?g|gif|webp);base64,([A-Za-z0-9+/=\s]+)$#i', $v, $m)) {
            $contenu = strlen($v) <= 8 * 1024 * 1024 ? base64_decode(preg_replace('/\s+/', '', $m[2]), true) : false;
        } elseif (preg_match('#^uploads/satisfaction/([A-Za-z0-9_\-]+\.(jpe?g|png|gif|webp))$#i', $v, $m)) {
            $contenu = Storage::disk('satisfaction')->get($m[1]);
        }
        if (! is_string($contenu) || $contenu === '' || ! ($infos = @getimagesizefromstring($contenu))) {
            return null;
        }

        return [$contenu, $infos['mime']];
    }
}
