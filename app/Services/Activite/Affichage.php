<?php

namespace App\Services\Activite;

use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * 🔔 Mise en forme des notifications (cloche et page « Notifications ») :
 * un symbole pour l'action, l'avatar de la personne qui a agi, un titre court et des repères
 * (date, salle, prix, reste) lus sur la réservation, sans le nom du client pour la salle.
 */
class Affichage
{
    /**
     * @param  Collection<int, object>  $lignes  lignes de notifications_activite
     * @return Collection<int, array<string, mixed>>
     */
    public static function preparer(Collection $lignes): Collection
    {
        $reservations = Reservation::with('salle')->whereIn('id', $lignes->pluck('id_reservation')->filter()->unique()->all())->get()->keyBy('id');
        $auteurs = Utilisateur::with('serveur')->whereIn('id', $lignes->pluck('id_auteur')->filter()->unique()->all())->get()->keyBy('id');

        return $lignes->map(function (object $n) use ($reservations, $auteurs) {
            $type = Activite::TYPES[$n->type] ?? ['symbole' => 'bi-bell-fill', 'couleur' => 'bg-qp-700', 'origine' => 'client', 'label' => ''];
            $r = $n->id_reservation ? $reservations[$n->id_reservation] ?? null : null;
            // repères et titre court pour l'équipe et les événements clients ; les espaces partenaires et serveurs gardent leur texte
            $repere = $r && in_array($type['origine'], ['equipe', 'client'], true);
            $texte = $n->texte;
            if ($texte !== null && $n->auteur) {
                // anciennes notifications : « … · par Sonia » ou « Par Sonia »
                $texte = trim((string) preg_replace('/(^|\s·\s)par\s+'.preg_quote($n->auteur, '/').'$/iu', '', $texte)) ?: null;
            }
            if ($repere && $r->type_service === 'salle' && $type['origine'] === 'equipe') {
                $texte = null; // salle : date, salle, prix, reste suffisent
            }

            return [
                'id' => $n->id,
                'type' => $n->type,
                'symbole' => $type['symbole'],
                'couleur' => $type['couleur'],
                'action' => $type['label'],
                'titre' => $repere ? Str::before($n->titre, ' · ') : $n->titre,
                'texte' => $texte,
                'reperes' => $repere ? Activite::reperes($r) : [],
                'annulee' => $r?->estAnnulee() ?? false,
                'auteur' => $n->id_auteur ? $auteurs[$n->id_auteur] ?? null : null,
                'nomAuteur' => $n->auteur,
                'quand' => Carbon::parse($n->cree_le),
                'lu' => $n->lu_le !== null,
                'lien' => $n->lien,
            ];
        });
    }
}
