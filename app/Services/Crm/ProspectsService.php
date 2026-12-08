<?php

namespace App\Services\Crm;

use App\Models\Prospect;
use App\Models\ProspectEchange;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;

/**
 * 🎯 Suivi des prospects : fiche, échanges (appel, WhatsApp, visite, note), statut, relances,
 * passage en pré-réservation (devis) puis « gagné » dès que la pré-réservation devient un contrat.
 */
class ProspectsService
{
    private function par(Utilisateur $u): string
    {
        return mb_substr($u->nom ?: $u->email, 0, 100);
    }

    /** @param array<string, mixed> $donnees */
    public function enregistrer(array $donnees, ?Prospect $prospect, Utilisateur $u): Prospect
    {
        return DB::transaction(function () use ($donnees, $prospect, $u) {
            if ($prospect) {
                $prospect->update($donnees);

                return $prospect;
            }
            $prospect = Prospect::create($donnees + ['statut' => 'nouveau', 'cree_par' => $this->par($u)]);
            $this->noter($prospect, 'note', 'Prospect ajouté'.($prospect->source ? " (source : {$prospect->source})" : '').'.', $u);

            return $prospect;
        });
    }

    /** Un échange : un prospect « nouveau » contacté passe à « contacté » ; la prochaine relance est notée. */
    public function ajouterEchange(Prospect $p, string $type, string $texte, ?string $dateRelance, Utilisateur $u): ProspectEchange
    {
        return DB::transaction(function () use ($p, $type, $texte, $dateRelance, $u) {
            $echange = $this->noter($p, $type, $texte, $u);
            $p->date_relance = $dateRelance ?: null;
            if ($p->statut === 'nouveau' && in_array($type, ['appel', 'whatsapp', 'visite'], true)) {
                $this->changerStatut($p, 'contacte', null, $u);
            }
            $p->save();

            return $echange;
        });
    }

    public function changerStatut(Prospect $p, string $statut, ?string $motif, Utilisateur $u): void
    {
        if ($p->statut === $statut) {
            return;
        }
        $avant = $p->infosStatut()['label'];
        $p->statut = $statut;
        $p->motif_perte = $statut === 'perdu' ? $motif : null;
        if (! $p->estOuvert()) {
            $p->date_relance = null;
        }
        $p->save();
        $this->noter($p, 'statut', "$avant → {$p->infosStatut()['label']}".($statut === 'perdu' && $motif ? " ($motif)" : ''), $u);
    }

    /** La pré-réservation (devis) faite pour ce prospect. */
    public function lierReservation(Prospect $p, Reservation $r, Utilisateur $u): void
    {
        $p->id_reservation = $r->id;
        $p->save();
        $this->noter($p, 'note', 'Pré-réservation (devis) créée : Salle N° '.($r->numero ?: $r->id).'.', $u);
        if (in_array($p->statut, ['nouveau', 'contacte', 'visite'], true)) {
            $this->changerStatut($p, 'devis', null, $u);
        }
    }

    /** Prospects dont la pré-réservation est devenue un contrat (non annulé) : « gagné ». */
    public function suivreReservations(): int
    {
        $gagnes = Prospect::ouverts()->whereNotNull('id_reservation')
            ->whereHas('reservation', fn ($q) => $q->actives()->contrats())->get();
        foreach ($gagnes as $p) {
            $p->update(['statut' => 'gagne', 'date_relance' => null]);
            ProspectEchange::create(['id_prospect' => $p->id, 'type' => 'statut', 'texte' => 'Devis → Gagné (contrat signé)', 'par' => 'Queen Park']);
        }

        return $gagnes->count();
    }

    /** Un e-mail envoyé depuis la page E-mails : noté dans les échanges ; un prospect « nouveau » passe à « contacté ». */
    public function noterEmail(Prospect $p, string $sujet, Utilisateur $u): void
    {
        DB::transaction(function () use ($p, $sujet, $u) {
            $this->noter($p, 'email', 'E-mail envoyé : « '.$sujet.' ».', $u);
            if ($p->statut === 'nouveau') {
                $this->changerStatut($p, 'contacte', null, $u);
            }
        });
    }

    private function noter(Prospect $p, string $type, string $texte, Utilisateur $u): ProspectEchange
    {
        return ProspectEchange::create(['id_prospect' => $p->id, 'type' => $type, 'texte' => mb_substr($texte, 0, 2000), 'par' => $this->par($u)]);
    }
}
