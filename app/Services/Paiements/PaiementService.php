<?php

namespace App\Services\Paiements;

use App\Exceptions\RegleMetier;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Historique;
use App\Support\Format;
use Illuminate\Support\Facades\DB;

/**
 * Paiements et prix d'une réservation (reprend enregistrer_paiement_service() et
 * recalculer_reste_apres_changement_prix() de l'ancienne application).
 *
 * Tout se fait dans une transaction, avec la ligne de la réservation verrouillée (FOR UPDATE) :
 * deux paiements simultanés ne peuvent pas fausser le reste.
 */
class PaiementService
{
    public function __construct(private readonly Historique $historique) {}

    /** Libellé enregistré dans `paiements.type_service`. */
    public static function libelle(string $typeService): string
    {
        return match ($typeService) {
            'salle' => 'Salle',
            'limousine' => 'Limousine',
            'troupe' => 'Troupe Musicale',
            'prestation' => 'Prestation',
            'photographe' => 'Photographe',
            default => ucfirst($typeService),
        };
    }

    /**
     * Enregistre un paiement.
     *
     * @throws RegleMetier montant invalide, supérieur au reste, ou doublon (QA R04)
     */
    public function enregistrer(Reservation $reservation, float $montant, Utilisateur $par): Paiement
    {
        $montant = round($montant, 3);
        if ($montant <= 0) {
            throw new RegleMetier('Le montant doit être supérieur à 0.', 'montant', 'montant');
        }
        if ($reservation->estPreContrat()) {
            throw new RegleMetier("Une pré-réservation ne reçoit pas de paiement : finalisez d'abord le contrat.", 'montant', 'pre_contrat');
        }

        return DB::transaction(function () use ($reservation, $montant, $par) {
            /** @var Reservation $r */
            $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            $libelle = self::libelle($r->type_service);

            // 🔒 Même paiement envoyé deux fois (double clic, page rechargée) : la ligne est verrouillée, le 2e envoi le voit ici.
            $doublon = Paiement::where('id_reservation', $r->id)
                ->where('montant', $montant)
                ->where('recu_par', $par->nom)
                ->where('date_paiement', '>=', now()->subSeconds((int) config('queenpark.salles.secondes_doublon_paiement')))
                ->exists();
            if ($doublon) {
                throw new RegleMetier(
                    "Ce paiement vient déjà d'être enregistré (même montant, il y a moins d'une minute) : il n'a pas été compté deux fois.",
                    'montant',
                    'doublon',
                );
            }

            $somme = (float) Paiement::where('id_reservation', $r->id)->sum('montant');
            $avance = (float) $r->avance;
            $reste = round((float) $r->prix_total - max($avance, $somme), 3);
            if (round($montant - $reste, 3) > 0) {
                throw new RegleMetier('Le montant ('.Format::montant($montant).') dépasse le reste à payer ('.Format::montant(max(0, $reste)).').', 'montant', 'montant');
            }

            // Ancienne avance pas encore présente dans `paiements` : on l'enregistre d'abord au nom du créateur du contrat.
            $ecart = round($avance - $somme, 3);
            if ($ecart > 0) {
                Paiement::create([
                    'id_reservation' => $r->id, 'type_service' => $libelle, 'montant' => $ecart,
                    'recu_par' => $r->ajoute_par ?: 'Création', 'date_paiement' => now(),
                ]);
                $somme += $ecart;
            }

            $paiement = Paiement::create([
                'id_reservation' => $r->id, 'type_service' => $libelle, 'montant' => $montant,
                'recu_par' => $par->nom, 'date_paiement' => now(),
            ]);

            $nouvelleAvance = round($somme + $montant, 3);
            $r->forceFill(['avance' => $nouvelleAvance, 'reste' => max(0, round((float) $r->prix_total - $nouvelleAvance, 3))])->save();

            $this->historique->noter($r, $par, "Ajout d'un paiement ({$libelle}) : +".Format::montant($montant));
            app(Activite::class)->reservation('paiement', $r, $par, 'Paiement de '.Activite::court($montant).' '.config('queenpark.devise'), 'Reste : '.Format::montant((float) $r->reste));

            return $paiement;
        });
    }

    /**
     * Change le prix total et recalcule le reste.
     * Refusé si le nouveau prix est inférieur à ce qui est déjà encaissé (sinon le reste deviendrait faux, QA SQL03).
     *
     * @throws RegleMetier
     */
    public function changerPrix(Reservation $reservation, float $nouveauPrix): void
    {
        $nouveauPrix = round($nouveauPrix, 3);
        if ($nouveauPrix < 0) {
            throw new RegleMetier('Le prix ne peut pas être négatif.', 'prix_total');
        }

        DB::transaction(function () use ($reservation, $nouveauPrix) {
            $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            $encaisse = max((float) $r->avance, (float) Paiement::where('id_reservation', $r->id)->sum('montant'));

            if (round($encaisse - $nouveauPrix, 3) > 0) {
                throw new RegleMetier('Le nouveau prix ('.Format::montant($nouveauPrix).') est inférieur au montant déjà encaissé ('.Format::montant($encaisse).').', 'prix_total');
            }

            $r->forceFill([
                'prix_total' => $nouveauPrix,
                'avance' => $encaisse,
                'reste' => max(0, round($nouveauPrix - $encaisse, 3)),
            ])->save();
        });
    }
}
