<?php

namespace App\Services\EspaceServeur;

use App\Models\Reservation;
use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Services\JourJ\JourJService;
use App\Support\Interfaces;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Espace d'un compte « serveur » (ancien dashboard_serveur.php et voir_reservation.php).
 * Le compte est relié à sa fiche du personnel (serveurs.id_utilisateur, sinon par le même nom pour les anciens comptes) :
 *  - chef d'équipe (type_acces « permanent ») : les soirées des 30 prochains jours, choisit l'équipe, voit les demandes importantes ;
 *  - personnel mensuel : les soirées des 7 prochains jours, sans ouvrir les fiches ;
 *  - serveur occasionnel : seulement les soirées où il est affecté.
 */
class EspaceServeurService
{
    public const JOURS_CHEF = 30;

    public const JOURS_PERSONNEL = 7;

    /** Fiche du personnel d'un compte « serveur » (null pour tout autre compte). */
    public function fiche(Utilisateur $u): ?Serveur
    {
        if (! $u->estServeur()) {
            // super admin : aperçu de l'espace du serveur choisi (menu « Changer d'interface »)
            return $u->estSuperAdmin() && ($id = (int) session(Interfaces::APERCU_SERVEUR)) ? Serveur::find($id) : null;
        }

        return Serveur::where('id_utilisateur', $u->id)->first()
            ?? ($u->nom !== '' ? Serveur::whereNull('id_utilisateur')->where('nom', $u->nom)->first() : null);
    }

    /** chef · personnel · occasionnel */
    public function profil(?Serveur $s): string
    {
        return match (true) {
            $s?->estPersonnelMensuel() => 'personnel',
            (bool) $s?->estChef() => 'chef',
            default => 'occasionnel',
        };
    }

    /** Soirées à venir (salle, non annulées) que ce compte voit, avec leur équipe. */
    public function soirees(?Serveur $s): Collection
    {
        $profil = $this->profil($s);
        $q = Reservation::with('salle')->where('type_service', 'salle')->actives()->whereDate('date_reservation', '>=', today())
            ->orderBy('date_reservation')->orderBy('heure_debut');
        match ($profil) {
            'chef' => $q->whereDate('date_reservation', '<=', today()->addDays(self::JOURS_CHEF)),
            'personnel' => $q->whereDate('date_reservation', '<=', today()->addDays(self::JOURS_PERSONNEL)),
            default => $q->whereIn('id', DB::table('reservation_serveurs')->select('id_reservation')->where('id_serveur', $s?->id ?? 0))->contrats(),
        };
        $soirees = $q->get();
        $equipes = DB::table('reservation_serveurs as rs')->join('serveurs as s', 's.id', '=', 'rs.id_serveur')
            ->whereIn('rs.id_reservation', $soirees->pluck('id'))->get(['rs.id_reservation', 's.id', 's.nom', 's.photo'])->groupBy('id_reservation');
        // le chef d'équipe est toujours dans l'équipe de chaque soirée de salle
        $chefs = JourJService::chefs()->map(fn ($c) => (object) ['id' => $c->id, 'nom' => $c->nom, 'photo' => $c->photo]);

        return $soirees->each(fn ($r) => $r->setRelation('equipeServeurs',
            JourJService::avecChefs($equipes->get($r->id, collect())->map(fn ($s) => (object) ['id' => $s->id, 'nom' => $s->nom, 'photo' => $s->photo]), true, $chefs)));
    }

    /**
     * Chiffres de l'équipe pour le chef d'équipe (contrats de salle non annulés) :
     * soirées et invités du mois, soirées sans équipe dans les 30 jours, et soirées faites par chaque membre (mois, année).
     *
     * @return array{soirees_mois: int, a_venir_mois: int, invites_mois: int, sans_equipe: int, membres: int, affectations_mois: int,
     *               classement: Collection<int, object>}
     */
    public function statistiquesEquipe(?Carbon $mois = null): array
    {
        $salle = fn () => Reservation::query()->where('type_service', 'salle')->actives()->contrats();
        $debutMois = ($mois ?? today())->copy()->startOfMonth();
        $finMois = $debutMois->copy()->endOfMonth();
        // présences : soirées déjà passées (jusqu'à aujourd'hui) du mois choisi, et de son année
        $finPresences = $finMois->lt(today()) ? $finMois : today();

        $duMois = $salle()->whereBetween('date_reservation', [$debutMois->toDateString(), $finMois->toDateString()]);
        $soireesMois = (clone $duMois)->count();
        $aVenirMois = (clone $duMois)->whereDate('date_reservation', '>=', today())->count();
        $invitesMois = (int) (clone $duMois)->sum('nombre_invites');

        // « sans équipe » : personne d'autre que le chef (affecté d'office partout)
        $idsChefs = JourJService::chefs()->pluck('id')->map(fn ($v) => (int) $v)->all();
        $sansEquipe = $salle()->whereDate('date_reservation', '>=', today())->whereDate('date_reservation', '<=', today()->addDays(self::JOURS_CHEF))
            ->whereNotExists(fn ($q) => $q->from('reservation_serveurs')->whereColumn('reservation_serveurs.id_reservation', 'reservations.id')
                ->when($idsChefs, fn ($q) => $q->whereNotIn('reservation_serveurs.id_serveur', $idsChefs)))
            ->count();

        // le chef est compté sur toutes les soirées de salle déjà passées
        $soireesChef = [
            'mois' => $salle()->whereBetween('date_reservation', [$debutMois->toDateString(), $finPresences->toDateString()])->count(),
            'annee' => $salle()->whereYear('date_reservation', $debutMois->year)->whereDate('date_reservation', '<=', today())->count(),
        ];

        $personnel = JourJService::personnelDeService();
        $affectations = DB::table('reservation_serveurs as rs')->join('reservations as r', 'r.id', '=', 'rs.id_reservation')
            ->where('r.type_service', 'salle')
            ->where(fn ($q) => $q->whereNull('r.statut')->orWhere('r.statut', 'not like', 'annul%'))
            ->whereYear('r.date_reservation', $debutMois->year)
            ->whereDate('r.date_reservation', '<=', today())
            ->selectRaw('rs.id_serveur, COUNT(*) AS annee, SUM(CASE WHEN r.date_reservation BETWEEN ? AND ? THEN 1 ELSE 0 END) AS mois', [$debutMois->toDateString(), $finPresences->toDateString()])
            ->groupBy('rs.id_serveur')->get()->keyBy('id_serveur');

        $classement = $personnel->map(fn ($s) => (object) [
            'id' => $s->id, 'nom' => $s->nom, 'photo' => $s->photo, 'poste' => $s->poste,
            'est_chef' => $chef = in_array((int) $s->id, $idsChefs, true),
            'mois' => $chef ? $soireesChef['mois'] : (int) ($affectations[$s->id]->mois ?? 0),
            'annee' => $chef ? $soireesChef['annee'] : (int) ($affectations[$s->id]->annee ?? 0),
        ])->sortBy([['mois', 'desc'], ['annee', 'desc'], ['nom', 'asc']])->values();

        return [
            'soirees_mois' => $soireesMois,
            'a_venir_mois' => $aVenirMois,
            'invites_mois' => $invitesMois,
            'sans_equipe' => $sansEquipe,
            'membres' => $personnel->count(),
            'affectations_mois' => (int) $classement->sum('mois'),
            'classement' => $classement,
        ];
    }

    /** Ce compte peut-il ouvrir la soirée (entrées, sorties, évaluation) ? Le personnel mensuel, non. */
    public function peutOuvrir(?Serveur $s, Reservation $r): bool
    {
        if (! $s || $r->type_service !== 'salle' || $r->estAnnulee() || $r->estPreContrat() || $s->estPersonnelMensuel()) {
            return false;
        }

        return $s->estChef() || DB::table('reservation_serveurs')->where('id_reservation', $r->id)->where('id_serveur', $s->id)->exists();
    }
}
