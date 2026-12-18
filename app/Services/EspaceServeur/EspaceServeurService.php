<?php

namespace App\Services\EspaceServeur;

use App\Models\Reservation;
use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Support\Interfaces;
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
            ->whereIn('rs.id_reservation', $soirees->pluck('id'))->orderBy('s.nom')->get(['rs.id_reservation', 's.id', 's.nom', 's.photo'])->groupBy('id_reservation');

        return $soirees->each(fn ($r) => $r->setRelation('equipeServeurs', $equipes->get($r->id, collect())));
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
