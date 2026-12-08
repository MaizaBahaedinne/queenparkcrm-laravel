<?php

namespace App\Services\Salaires;

use App\Exceptions\RegleMetier;
use App\Models\Serveur;
use App\Services\Statistiques\SalairesService;
use Illuminate\Support\Facades\DB;

/**
 * Avances sur salaire du personnel mensuel (ancien comptabilite.php).
 * Le cycle de paie va du 06 au 05 du mois suivant ; au début de chaque cycle, les avances repartent de zéro.
 * Chaque changement laisse une note « Ajouté / Modifié par … le d/m/Y à H:i ».
 */
class AvancesService
{
    public const MAXIMUM = 9_999_999;

    /** Remet les avances à zéro pour les salariés pas encore passés au cycle en cours. Renvoie le nombre de remises. */
    public function remettreAZero(): int
    {
        return DB::table('serveurs')->where('type_employe', 'personnel')
            ->whereRaw("COALESCE(dernier_reset, '') <> ?", [SalairesService::cycle()])
            ->update(['avance' => 0, 'dernier_reset' => SalairesService::cycle(), 'derniere_avance_note' => '']);
    }

    /** Ajoute un montant à l'avance déjà donnée. */
    public function ajouter(Serveur $employe, mixed $montant, string $auteur): Serveur
    {
        $montant = $this->montant($montant);
        if ($montant <= 0) {
            throw new RegleMetier("Le montant de l'avance doit être supérieur à 0.", 'montant');
        }

        return $this->ecrire($employe, fn (float $actuelle) => $actuelle + $montant, "Ajouté par $auteur");
    }

    /** Corrige l'avance : remplace le total par le montant exact (0 pour l'annuler). */
    public function fixer(Serveur $employe, mixed $montant, string $auteur): Serveur
    {
        $montant = $this->montant($montant);
        if ($montant < 0) {
            throw new RegleMetier("Le montant de l'avance ne peut pas être négatif.", 'montant');
        }

        return $this->ecrire($employe, fn () => $montant, "Modifié par $auteur");
    }

    private function montant(mixed $montant): float
    {
        $v = is_string($montant) ? str_replace([' ', ','], ['', '.'], trim($montant)) : $montant;
        if (! is_numeric($v)) {
            throw new RegleMetier('Indiquez un montant valide.', 'montant');
        }
        if ((float) $v > self::MAXIMUM) {
            throw new RegleMetier('Ce montant est trop élevé.', 'montant');
        }

        return round((float) $v, 3);
    }

    private function ecrire(Serveur $employe, callable $calcul, string $note): Serveur
    {
        return DB::transaction(function () use ($employe, $calcul, $note) {
            $e = Serveur::whereKey($employe->getKey())->lockForUpdate()->first();
            if (! $e || ! $e->estPersonnelMensuel()) {
                throw new RegleMetier("Cet employé n'est pas (ou plus) un salarié par mois.");
            }
            $cycle = SalairesService::cycle();
            // Avance d'un cycle passé pas encore remise à zéro : on repart de 0.
            $actuelle = $e->dernier_reset === $cycle ? (float) $e->avance : 0.0;
            $nouvelle = round($calcul($actuelle), 3);
            if ($nouvelle > self::MAXIMUM) {
                throw new RegleMetier('Ce montant est trop élevé.', 'montant');
            }
            $e->update(['avance' => $nouvelle, 'dernier_reset' => $cycle, 'derniere_avance_note' => $note.' le '.now()->format('d/m/Y à H:i')]);

            return $e;
        });
    }
}
